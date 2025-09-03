// Important References Page JavaScript
document.addEventListener('DOMContentLoaded', function() {
    initializeReferences();
    createFloatingParticles();
    startTypingAnimation();
});

function initializeReferences() {
    // Initialize with retry mechanism
    let retryCount = 0;
    const maxRetries = 3;
    
    function retryLoadReferences() {
         if (retryCount < maxRetries) {
             retryCount++;
             console.log(`Retrying references load... Attempt ${retryCount}/${maxRetries}`);
             showNotification(`إعادة محاولة تحميل المراجع... المحاولة ${retryCount}/${maxRetries}`, 'info');
             setTimeout(() => {
                 loadReferencesWithRetry();
             }, 2000 * retryCount); // Increasing delay
         } else {
             showNotification('فشل في تحميل المراجع بعد عدة محاولات. يرجى تحديث الصفحة.', 'error');
         }
     }
    
    function loadReferencesWithRetry() {
        return new Promise((resolve, reject) => {
            const loadingSpinner = document.getElementById('loadingSpinner');
            const referencesContainer = document.getElementById('referencesContainer');
            const noReferences = document.getElementById('noReferences');
            
            // Show loading
            if (loadingSpinner) loadingSpinner.classList.remove('hidden');
            if (referencesContainer) referencesContainer.classList.add('hidden');
            if (noReferences) noReferences.classList.add('hidden');
            
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=get_references'
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.text();
            })
            .then(text => {
                if (loadingSpinner) loadingSpinner.classList.add('hidden');
                
                let data;
                try {
                    data = JSON.parse(text);
                } catch (e) {
                    console.error('Invalid JSON response:', text);
                    throw new Error('استجابة غير صحيحة من الخادم');
                }
                
                if (data.success) {
                    const hasReferences = data.data && Object.values(data.data).some(arr => Array.isArray(arr) && arr.length > 0);
                    
                    if (hasReferences) {
                        displayReferences(data.data);
                        if (referencesContainer) referencesContainer.classList.remove('hidden');
                        const totalCount = getTotalReferencesCount(data.data);
                        showNotification(`تم تحميل ${totalCount} مرجع بنجاح`, 'success');
                    } else {
                        if (noReferences) noReferences.classList.remove('hidden');
                    }
                    retryCount = 0; // Reset on success
                    resolve(data);
                } else {
                    showNotification(data.message || 'خطأ في تحميل البيانات', 'error');
                    if (noReferences) noReferences.classList.remove('hidden');
                    reject(new Error(data.message));
                }
            })
            .catch(error => {
                console.error('Error loading references:', error);
                if (loadingSpinner) loadingSpinner.classList.add('hidden');
                if (noReferences) noReferences.classList.remove('hidden');
                if (retryCount === 0) {
                    showNotification('خطأ في الاتصال بالخادم. يرجى التحقق من إعدادات قاعدة البيانات.', 'error');
                }
                reject(error);
            });
        });
    }
    
    // Initial load with retry
    loadReferencesWithRetry().catch(() => {
        retryLoadReferences();
    });
    
    setupEventListeners();
    
    // Auto-refresh every 60 seconds with retry mechanism
    setInterval(() => {
        retryCount = 0; // Reset for periodic refresh
        loadReferencesWithRetry().catch(() => {
            retryLoadReferences();
        });
    }, 60000);
}

function setupEventListeners() {
    // Add reference button (Admin only)
    const addReferenceBtn = document.getElementById('addReferenceBtn');
    if (addReferenceBtn) {
        addReferenceBtn.addEventListener('click', openAddReferenceModal);
    }
    
    // Modal controls
    const closeModal = document.getElementById('closeModal');
    const cancelModal = document.getElementById('cancelModal');
    const addReferenceModal = document.getElementById('addReferenceModal');
    
    if (closeModal) {
        closeModal.addEventListener('click', closeAddReferenceModal);
    }
    
    if (cancelModal) {
        cancelModal.addEventListener('click', closeAddReferenceModal);
    }
    
    if (addReferenceModal) {
        addReferenceModal.addEventListener('click', function(e) {
            if (e.target === addReferenceModal) {
                closeAddReferenceModal();
            }
        });
    }
    
    // Reference type change
    const referenceType = document.getElementById('referenceType');
    if (referenceType) {
        referenceType.addEventListener('change', updateFormLabels);
    }
    
    // Add reference form
    const addReferenceForm = document.getElementById('addReferenceForm');
    if (addReferenceForm) {
        addReferenceForm.addEventListener('submit', handleAddReference);
    }
}

function loadReferences() {
    const loadingSpinner = document.getElementById('loadingSpinner');
    const referencesContainer = document.getElementById('referencesContainer');
    const noReferences = document.getElementById('noReferences');
    
    // Show loading
    if (loadingSpinner) loadingSpinner.classList.remove('hidden');
    if (referencesContainer) referencesContainer.classList.add('hidden');
    if (noReferences) noReferences.classList.add('hidden');
    
    fetch(window.location.href, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=get_references'
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.text();
    })
    .then(text => {
        if (loadingSpinner) loadingSpinner.classList.add('hidden');
        
        let data;
        try {
            data = JSON.parse(text);
        } catch (e) {
            console.error('Invalid JSON response:', text);
            throw new Error('استجابة غير صحيحة من الخادم');
        }
        
        if (data.success) {
            const hasReferences = data.data && Object.values(data.data).some(arr => Array.isArray(arr) && arr.length > 0);
            
            if (hasReferences) {
                displayReferences(data.data);
                if (referencesContainer) referencesContainer.classList.remove('hidden');
                showNotification(`تم تحميل ${getTotalReferencesCount(data.data)} مرجع بنجاح`, 'success');
            } else {
                if (noReferences) noReferences.classList.remove('hidden');
            }
        } else {
            showNotification(data.message || 'خطأ في تحميل البيانات', 'error');
            if (noReferences) noReferences.classList.remove('hidden');
        }
    })
    .catch(error => {
        console.error('Error loading references:', error);
        if (loadingSpinner) loadingSpinner.classList.add('hidden');
        if (noReferences) noReferences.classList.remove('hidden');
        showNotification('خطأ في الاتصال بالخادم. يرجى التحقق من إعدادات قاعدة البيانات.', 'error');
    });
}

function getTotalReferencesCount(data) {
    if (!data) return 0;
    return Object.values(data).reduce((total, arr) => {
        return total + (Array.isArray(arr) ? arr.length : 0);
    }, 0);
}

function displayReferences(references) {
    displayBankAccounts(references.bank_account);
    displayImportantLinks(references.important_link);
    displayPortfolioLinks(references.portfolio_link);
}

function displayBankAccounts(accounts) {
    const container = document.getElementById('bankAccounts');
    container.innerHTML = '';
    
    if (accounts.length === 0) {
        container.innerHTML = '<p class="text-gray-400 text-center py-4">لا توجد حسابات بنكية مضافة</p>';
        return;
    }
    
    accounts.forEach((account, index) => {
        const accountElement = createReferenceItem(
            account,
            'fas fa-university',
            '#10b981',
            'رقم الحساب',
            index
        );
        container.appendChild(accountElement);
    });
}

function displayImportantLinks(links) {
    const container = document.getElementById('importantLinks');
    container.innerHTML = '';
    
    if (links.length === 0) {
        container.innerHTML = '<p class="text-gray-400 text-center py-4">لا توجد روابط مهمة مضافة</p>';
        return;
    }
    
    links.forEach((link, index) => {
        const linkElement = createReferenceItem(
            link,
            'fas fa-link',
            '#3b82f6',
            'الرابط',
            index
        );
        container.appendChild(linkElement);
    });
}

function displayPortfolioLinks(portfolios) {
    const container = document.getElementById('portfolioLinks');
    container.innerHTML = '';
    
    if (portfolios.length === 0) {
        container.innerHTML = '<p class="text-gray-400 text-center py-4">لا توجد أعمال سابقة مضافة</p>';
        return;
    }
    
    portfolios.forEach((portfolio, index) => {
        const portfolioElement = createReferenceItem(
            portfolio,
            'fas fa-briefcase',
            '#f59e0b',
            'رابط العمل',
            index
        );
        container.appendChild(portfolioElement);
    });
}

function createReferenceItem(reference, icon, color, valueLabel, index) {
    const item = document.createElement('div');
    item.className = 'reference-item glass-effect rounded-lg p-4';
    
    // Add staggered animation
    setTimeout(() => {
        item.style.opacity = '0';
        item.style.transform = 'translateY(20px)';
        item.style.transition = 'all 0.5s ease';
        setTimeout(() => {
            item.style.opacity = '1';
            item.style.transform = 'translateY(0)';
        }, 50);
    }, index * 100);
    
    const isAdmin = document.getElementById('addReferenceBtn') !== null;
    
    item.innerHTML = `
        <div class="flex items-center justify-between">
            <div class="flex items-center flex-1">
                <div class="w-12 h-12 rounded-full flex items-center justify-center mr-4" 
                     style="background: linear-gradient(135deg, ${color}20, ${color}40); border: 1px solid ${color}60;">
                    <i class="${icon}" style="color: ${color};"></i>
                </div>
                <div class="flex-1">
                    <h3 class="font-bold text-lg mb-1">${reference.title}</h3>
                    <div class="flex items-center mb-2">
                        <span class="text-sm text-purple-300 mr-2">${valueLabel}:</span>
                        <span class="text-white font-mono bg-gray-800 px-2 py-1 rounded text-sm" id="value-${reference.id}">${reference.content || reference.value || 'غير محدد'}</span>
                    </div>
                    ${reference.url ? `<p class="text-sm text-gray-300">${reference.url}</p>` : ''}
                </div>
            </div>
            <div class="flex items-center space-x-2 space-x-reverse">
                <button onclick="copyToClipboard('${reference.content || reference.value || ''}', ${reference.id}, event)" 
                        class="copy-btn glass-effect rounded-lg px-3 py-2 text-white hover:bg-green-600 transition-all duration-300">
                    <i class="fas fa-copy mr-1"></i>
                    نسخ
                </button>
                ${isAdmin ? `
                <button onclick="deleteReference(${reference.id})" 
                        class="glass-effect rounded-lg px-3 py-2 text-white hover:bg-red-600 transition-all duration-300">
                    <i class="fas fa-trash mr-1"></i>
                    حذف
                </button>
                ` : ''}
            </div>
        </div>
    `;
    
    return item;
}

function copyToClipboard(text, referenceId, event) {
    // Store event coordinates for copy effect
    window.lastCopyEvent = event;
    
    // Try modern clipboard API first
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(() => {
            copySuccess(referenceId);
        }).catch(err => {
            console.error('Clipboard API failed: ', err);
            fallbackCopyTextToClipboard(text, referenceId);
        });
    } else {
        // Fallback for older browsers or non-secure contexts
        fallbackCopyTextToClipboard(text, referenceId);
    }
}

function fallbackCopyTextToClipboard(text, referenceId) {
    const textArea = document.createElement('textarea');
    textArea.value = text;
    
    // Avoid scrolling to bottom
    textArea.style.top = '0';
    textArea.style.left = '0';
    textArea.style.position = 'fixed';
    textArea.style.opacity = '0';
    
    document.body.appendChild(textArea);
    textArea.focus();
    textArea.select();
    
    try {
        const successful = document.execCommand('copy');
        if (successful) {
            copySuccess(referenceId);
        } else {
            showNotification('فشل في النسخ - يرجى النسخ يدوياً', 'error');
        }
    } catch (err) {
        console.error('Fallback copy failed: ', err);
        showNotification('فشل في النسخ - يرجى النسخ يدوياً', 'error');
    }
    
    document.body.removeChild(textArea);
}

function copySuccess(referenceId) {
    // Add copy success animation
    const valueElement = document.getElementById(`value-${referenceId}`);
    if (valueElement) {
        valueElement.classList.add('copy-success');
        setTimeout(() => {
            valueElement.classList.remove('copy-success');
        }, 600);
    }
    
    showNotification('تم النسخ بنجاح ✅', 'success');
    
    // Create copy effect particles
    createCopyEffect();
}

function createCopyEffect() {
    const particles = [];
    const particleCount = 8;
    
    // Get cursor position from stored event or use center of screen
    const clientX = window.lastCopyEvent ? window.lastCopyEvent.clientX : window.innerWidth / 2;
    const clientY = window.lastCopyEvent ? window.lastCopyEvent.clientY : window.innerHeight / 2;
    
    for (let i = 0; i < particleCount; i++) {
        const particle = document.createElement('div');
        particle.style.position = 'fixed';
        particle.style.width = '6px';
        particle.style.height = '6px';
        particle.style.background = '#10b981';
        particle.style.borderRadius = '50%';
        particle.style.pointerEvents = 'none';
        particle.style.zIndex = '9999';
        
        // Position at cursor
        particle.style.left = clientX + 'px';
        particle.style.top = clientY + 'px';
        
        document.body.appendChild(particle);
        particles.push(particle);
        
        // Animate particle
        const angle = (i / particleCount) * Math.PI * 2;
        const velocity = 50;
        const vx = Math.cos(angle) * velocity;
        const vy = Math.sin(angle) * velocity;
        
        let x = clientX;
        let y = clientY;
        let opacity = 1;
        
        const animate = () => {
            x += vx * 0.02;
            y += vy * 0.02;
            opacity -= 0.02;
            
            particle.style.left = x + 'px';
            particle.style.top = y + 'px';
            particle.style.opacity = opacity;
            
            if (opacity > 0) {
                requestAnimationFrame(animate);
            } else {
                if (document.body.contains(particle)) {
                    document.body.removeChild(particle);
                }
            }
        };
        
        requestAnimationFrame(animate);
    }
}

function deleteReference(referenceId) {
    if (!confirm('هل أنت متأكد من حذف هذا المرجع؟')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'delete_reference');
    formData.append('reference_id', referenceId);
    
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(data.message, 'success');
            loadReferences(); // Reload references
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error deleting reference:', error);
        showNotification('خطأ في حذف المرجع', 'error');
    });
}

function openAddReferenceModal() {
    const modal = document.getElementById('addReferenceModal');
    if (modal) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        
        // Reset form
        document.getElementById('addReferenceForm').reset();
        updateFormLabels();
    }
}

function closeAddReferenceModal() {
    const modal = document.getElementById('addReferenceModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
}

function updateFormLabels() {
    const referenceType = document.getElementById('referenceType').value;
    const valueLabel = document.getElementById('valueLabel');
    const referenceValue = document.getElementById('referenceValue');
    const referenceTitle = document.getElementById('referenceTitle');
    
    switch (referenceType) {
        case 'bank_account':
            valueLabel.textContent = 'رقم الحساب';
            referenceValue.placeholder = 'رقم الحساب أو المحفظة';
            referenceTitle.placeholder = 'مثال: البنك الأهلي';
            break;
        case 'important_link':
            valueLabel.textContent = 'الرابط';
            referenceValue.placeholder = 'https://example.com';
            referenceTitle.placeholder = 'مثال: موقع الشركة';
            break;
        case 'portfolio_link':
            valueLabel.textContent = 'رابط العمل';
            referenceValue.placeholder = 'https://portfolio-example.com';
            referenceTitle.placeholder = 'مثال: موقع شركة ABC';
            break;
        default:
            valueLabel.textContent = 'القيمة';
            referenceValue.placeholder = 'رقم الحساب أو الرابط';
            referenceTitle.placeholder = 'عنوان المرجع';
    }
}

function handleAddReference(e) {
    e.preventDefault();
    
    const formData = new FormData();
    formData.append('action', 'add_reference');
    formData.append('reference_type', document.getElementById('referenceType').value);
    formData.append('title', document.getElementById('referenceTitle').value);
    formData.append('value', document.getElementById('referenceValue').value);
    formData.append('description', document.getElementById('referenceDescription').value);
    
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(data.message, 'success');
            closeAddReferenceModal();
            loadReferences(); // Reload references
            
            // Create celebration effect
            createCelebrationEffect();
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error adding reference:', error);
        showNotification('خطأ في إضافة المرجع', 'error');
    });
}

function createCelebrationEffect() {
    const colors = ['#10b981', '#3b82f6', '#f59e0b', '#8b45db'];
    const particleCount = 20;
    
    for (let i = 0; i < particleCount; i++) {
        const particle = document.createElement('div');
        particle.style.position = 'fixed';
        particle.style.width = '8px';
        particle.style.height = '8px';
        particle.style.background = colors[Math.floor(Math.random() * colors.length)];
        particle.style.borderRadius = '50%';
        particle.style.pointerEvents = 'none';
        particle.style.zIndex = '9999';
        
        // Start from center of screen
        particle.style.left = '50%';
        particle.style.top = '50%';
        
        document.body.appendChild(particle);
        
        // Animate particle
        const angle = (i / particleCount) * Math.PI * 2;
        const velocity = Math.random() * 100 + 50;
        const vx = Math.cos(angle) * velocity;
        const vy = Math.sin(angle) * velocity;
        
        let x = window.innerWidth / 2;
        let y = window.innerHeight / 2;
        let opacity = 1;
        
        const animate = () => {
            x += vx * 0.02;
            y += vy * 0.02;
            vy += 2; // Gravity
            opacity -= 0.015;
            
            particle.style.left = x + 'px';
            particle.style.top = y + 'px';
            particle.style.opacity = opacity;
            
            if (opacity > 0 && y < window.innerHeight + 50) {
                requestAnimationFrame(animate);
            } else {
                document.body.removeChild(particle);
            }
        };
        
        requestAnimationFrame(animate);
    }
}

function showNotification(message, type = 'info') {
    const notification = document.getElementById('notification');
    const icon = document.getElementById('notificationIcon');
    const messageElement = document.getElementById('notificationMessage');
    
    // Set icon and color based on type
    if (type === 'success') {
        icon.className = 'fas fa-check-circle mr-2 text-green-400';
        notification.style.background = 'rgba(16, 185, 129, 0.2)';
        notification.style.borderColor = 'rgba(16, 185, 129, 0.4)';
    } else if (type === 'error') {
        icon.className = 'fas fa-exclamation-circle mr-2 text-red-400';
        notification.style.background = 'rgba(239, 68, 68, 0.2)';
        notification.style.borderColor = 'rgba(239, 68, 68, 0.4)';
    } else {
        icon.className = 'fas fa-info-circle mr-2 text-blue-400';
        notification.style.background = 'rgba(59, 130, 246, 0.2)';
        notification.style.borderColor = 'rgba(59, 130, 246, 0.4)';
    }
    
    messageElement.textContent = message;
    
    // Show notification
    notification.style.transform = 'translateX(0)';
    
    // Hide after 3 seconds
    setTimeout(() => {
        notification.style.transform = 'translateX(-100%)';
    }, 3000);
}

function createFloatingParticles() {
    const particlesContainer = document.getElementById('particles');
    const particleCount = 15;
    
    for (let i = 0; i < particleCount; i++) {
        const particle = document.createElement('div');
        particle.className = 'particle';
        
        // Random size between 4px and 12px
        const size = Math.random() * 8 + 4;
        particle.style.width = size + 'px';
        particle.style.height = size + 'px';
        
        // Random position
        particle.style.left = Math.random() * 100 + '%';
        particle.style.top = Math.random() * 100 + '%';
        
        // Random animation delay
        particle.style.animationDelay = Math.random() * 6 + 's';
        
        // Random animation duration
        particle.style.animationDuration = (Math.random() * 3 + 4) + 's';
        
        particlesContainer.appendChild(particle);
    }
}

function startTypingAnimation() {
    const title = document.getElementById('pageTitle');
    const text = 'المراجع المهمة';
    title.textContent = '';
    title.style.width = '0';
    
    setTimeout(() => {
        title.style.width = '100%';
        let i = 0;
        const typeInterval = setInterval(() => {
            if (i < text.length) {
                title.textContent += text.charAt(i);
                i++;
            } else {
                clearInterval(typeInterval);
                // Remove typing cursor after animation
                setTimeout(() => {
                    title.style.borderRight = 'none';
                }, 1000);
            }
        }, 150);
    }, 500);
}

// Utility function to refresh data
function refreshData() {
    let retryCount = 0;
    const maxRetries = 3;
    
    function retryRefresh() {
         if (retryCount < maxRetries) {
             retryCount++;
             console.log(`Retrying data refresh... Attempt ${retryCount}/${maxRetries}`);
             showNotification(`إعادة محاولة تحديث البيانات... المحاولة ${retryCount}/${maxRetries}`, 'info');
             setTimeout(() => {
                 loadReferencesWithRetry();
             }, 1000 * retryCount);
         } else {
             showNotification('فشل في تحديث البيانات بعد عدة محاولات. يرجى المحاولة لاحقاً.', 'error');
         }
     }
    
    function loadReferencesWithRetry() {
        return new Promise((resolve, reject) => {
            const loadingSpinner = document.getElementById('loadingSpinner');
            const referencesContainer = document.getElementById('referencesContainer');
            const noReferences = document.getElementById('noReferences');
            
            // Show loading
            if (loadingSpinner) loadingSpinner.classList.remove('hidden');
            if (referencesContainer) referencesContainer.classList.add('hidden');
            if (noReferences) noReferences.classList.add('hidden');
            
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=get_references'
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.text();
            })
            .then(text => {
                if (loadingSpinner) loadingSpinner.classList.add('hidden');
                
                let data;
                try {
                    data = JSON.parse(text);
                } catch (e) {
                    console.error('Invalid JSON response:', text);
                    throw new Error('استجابة غير صحيحة من الخادم');
                }
                
                if (data.success) {
                    const hasReferences = data.data && Object.values(data.data).some(arr => Array.isArray(arr) && arr.length > 0);
                    
                    if (hasReferences) {
                        displayReferences(data.data);
                        if (referencesContainer) referencesContainer.classList.remove('hidden');
                    } else {
                        if (noReferences) noReferences.classList.remove('hidden');
                    }
                    retryCount = 0; // Reset on success
                    resolve(data);
                } else {
                    showNotification(data.message || 'خطأ في تحميل البيانات', 'error');
                    if (noReferences) noReferences.classList.remove('hidden');
                    reject(new Error(data.message));
                }
            })
            .catch(error => {
                console.error('Error refreshing references:', error);
                if (loadingSpinner) loadingSpinner.classList.add('hidden');
                if (noReferences) noReferences.classList.remove('hidden');
                if (retryCount === 0) {
                    showNotification('خطأ في تحديث البيانات. يرجى المحاولة مرة أخرى.', 'error');
                }
                reject(error);
            });
        });
    }
    
    // Start refresh with retry
     loadReferencesWithRetry().then(() => {
         showNotification('تم تحديث البيانات', 'success');
     }).catch(() => {
         retryRefresh();
     });
 }

// Export functions for potential external use
window.referenceFunctions = {
    refreshData,
    loadReferences,
    showNotification,
    copyToClipboard
};