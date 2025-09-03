// CRM Kanban JavaScript
document.addEventListener('DOMContentLoaded', function() {
    initializeKanban();
    createFloatingParticles();
    setupEventListeners();
    
    // Add retry mechanism for loading leads
    let retryCount = 0;
    const maxRetries = 3;
    
    async function loadLeadsWithRetry() {
        try {
            await loadLeads();
        } catch (error) {
            retryCount++;
            if (retryCount < maxRetries) {
                console.log(`Retrying to load leads (${retryCount}/${maxRetries})...`);
                setTimeout(loadLeadsWithRetry, 2000 * retryCount);
            } else {
                showNotification('فشل في تحميل البيانات بعد عدة محاولات. يرجى تحديث الصفحة.', 'error');
            }
        }
    }
    
    loadLeadsWithRetry();
});

// Helper functions
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function showLoadingState(show) {
    const stages = ['initial_contact', 'understanding_needs', 'proposal', 'followup', 'client_acquired'];
    stages.forEach(stage => {
        const container = document.getElementById(`stage-${stage}`);
        if (container) {
            if (show) {
                container.innerHTML = `
                    <div class="text-center text-gray-400 py-8">
                        <i class="fas fa-spinner fa-spin text-3xl mb-2"></i>
                        <p class="text-sm">جاري التحميل...</p>
                    </div>
                `;
            }
        }
    });
}

let draggedElement = null;
let currentLeads = [];

// Initialize Kanban board
function initializeKanban() {
    console.log('تم تهيئة لوحة CRM Kanban');
    
    // Setup drag and drop for columns
    const columns = document.querySelectorAll('.kanban-column');
    columns.forEach(column => {
        column.addEventListener('dragover', handleDragOver);
        column.addEventListener('drop', handleDrop);
        column.addEventListener('dragenter', handleDragEnter);
        column.addEventListener('dragleave', handleDragLeave);
    });
    
    // Initialize drag and drop for existing cards
    reinitializeDragAndDrop();
}

// Reinitialize drag and drop for all cards
function reinitializeDragAndDrop() {
    const cards = document.querySelectorAll('.kanban-card');
    cards.forEach(card => {
        // Remove existing listeners to prevent duplicates
        card.removeEventListener('dragstart', handleDragStart);
        card.removeEventListener('dragend', handleDragEnd);
        
        // Add fresh listeners
        card.addEventListener('dragstart', handleDragStart);
        card.addEventListener('dragend', handleDragEnd);
        
        // Ensure draggable attribute is set
        card.draggable = true;
    });
}

// Setup event listeners
function setupEventListeners() {
    // Add lead button
    document.getElementById('addLeadBtn').addEventListener('click', openAddLeadModal);
    
    // Modal close buttons
    document.getElementById('closeModal').addEventListener('click', closeAddLeadModal);
    document.getElementById('cancelModal').addEventListener('click', closeAddLeadModal);
    document.getElementById('closeMessageModal').addEventListener('click', closeMessageModal);
    document.getElementById('closeMessageModalBtn').addEventListener('click', closeMessageModal);
    
    // Form submission
    document.getElementById('addLeadForm').addEventListener('submit', handleAddLead);
    
    // Copy message button
    document.getElementById('copyMessage').addEventListener('click', copyTemplateMessage);
    
    // Close modals when clicking outside
    document.getElementById('addLeadModal').addEventListener('click', function(e) {
        if (e.target === this) closeAddLeadModal();
    });
    
    document.getElementById('messageModal').addEventListener('click', function(e) {
        if (e.target === this) closeMessageModal();
    });
}

// Load leads from server
async function loadLeads() {
    try {
        showLoadingState(true);
        
        const formData = new FormData();
        formData.append('action', 'get_leads');
        
        console.log('Loading leads from server');
        
        const response = await fetch(window.location.pathname, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Cache-Control': 'no-cache'
            }
        });
        
        console.log('Load leads response status:', response.status);
        
        if (!response.ok) {
            throw new Error(`خطأ HTTP: ${response.status} - ${response.statusText}`);
        }
        
        const responseText = await response.text();
        console.log('Raw response:', responseText);
        
        let data;
        try {
            data = JSON.parse(responseText);
        } catch (parseError) {
            console.error('JSON parse error:', parseError);
            console.error('Response text:', responseText);
            throw new Error('استجابة غير صحيحة من الخادم - تحقق من إعدادات قاعدة البيانات');
        }
        
        console.log('Load leads response data:', data);
        
        if (data.success) {
            currentLeads = data.leads || [];
            displayLeads(data.leads || []);
            showNotification(`تم تحميل ${data.leads ? data.leads.length : 0} عميل بنجاح`, 'success');
        } else {
            showNotification(data.message || 'خطأ في تحميل البيانات', 'error');
        }
    } catch (error) {
        console.error('Error loading leads:', error);
        showNotification(`خطأ في الاتصال: ${error.message}`, 'error');
        // Show empty state
        displayLeads([]);
    } finally {
        showLoadingState(false);
    }
}

// Display leads in their respective columns
function displayLeads(leads) {
    // Clear all columns
    const stages = ['initial_contact', 'understanding_needs', 'proposal', 'followup', 'client_acquired'];
    stages.forEach(stage => {
        const container = document.getElementById(`stage-${stage}`);
        if (container) {
            container.innerHTML = '';
        }
    });
    
    if (!leads || leads.length === 0) {
        // Show empty state message
        stages.forEach(stage => {
            const container = document.getElementById(`stage-${stage}`);
            if (container) {
                const emptyMessage = document.createElement('div');
                emptyMessage.className = 'text-center text-gray-400 py-8';
                emptyMessage.innerHTML = `
                    <i class="fas fa-inbox text-3xl mb-2 opacity-50"></i>
                    <p class="text-sm">لا توجد عملاء في هذه المرحلة</p>
                `;
                container.appendChild(emptyMessage);
            }
        });
        return;
    }
    
    // Add leads to their respective columns
    leads.forEach((lead, index) => {
        try {
            const leadCard = createLeadCard(lead);
            const container = document.getElementById(`stage-${lead.stage}`);
            if (container) {
                // Remove empty message if exists
                const emptyMessage = container.querySelector('.text-center');
                if (emptyMessage) {
                    emptyMessage.remove();
                }
                
                container.appendChild(leadCard);
                
                // Staggered animation
                setTimeout(() => {
                    leadCard.style.opacity = '1';
                    leadCard.style.transform = 'translateY(0)';
                }, index * 100);
            }
        } catch (error) {
            console.error('Error creating lead card:', error, lead);
        }
    });
}

// Create lead card element
function createLeadCard(lead) {
    if (!lead || !lead.id) {
        console.error('Invalid lead data:', lead);
        return document.createElement('div');
    }
    
    const card = document.createElement('div');
    card.className = `kanban-card glass-effect rounded-xl p-4 text-white stage-${lead.stage || 'initial_contact'} opacity-0 transform translate-y-4 transition-all duration-500`;
    card.draggable = true;
    card.dataset.leadId = lead.id;
    card.dataset.stage = lead.stage || 'initial_contact';
    
    const stageColors = {
        'initial_contact': 'bg-blue-400',
        'understanding_needs': 'bg-green-400',
        'proposal': 'bg-yellow-400',
        'followup': 'bg-red-400',
        'client_acquired': 'bg-purple-400'
    };
    
    const clientName = escapeHtml(lead.client_name || 'عميل غير محدد');
    const phone = escapeHtml(lead.phone || 'غير محدد');
    const industry = lead.industry ? escapeHtml(lead.industry) : null;
    
    card.innerHTML = `
        <div class="flex justify-between items-start mb-3">
            <h4 class="font-semibold text-lg">${clientName}</h4>
            <div class="w-3 h-3 rounded-full ${stageColors[lead.stage] || 'bg-gray-400'}"></div>
        </div>
        
        ${industry ? `<p class="text-purple-200 text-sm mb-2"><i class="fas fa-building ml-1"></i> ${industry}</p>` : ''}
        
        <p class="text-purple-200 text-sm mb-4">
            <i class="fas fa-phone ml-1"></i> ${phone}
        </p>
        
        <div class="flex justify-between items-center">
            <button class="magic-message-btn bg-gradient-to-r from-purple-500 to-pink-500 hover:from-purple-600 hover:to-pink-600 text-white px-3 py-2 rounded-lg text-sm font-medium transition-all duration-300 transform hover:scale-105" data-stage="${lead.stage || 'initial_contact'}">
                <i class="fas fa-magic ml-1"></i>
                رسالة جاهزة
            </button>
            <span class="text-xs text-gray-400">${formatDate(lead.created_at)}</span>
        </div>
    `;
    
    // Add drag event listeners
    card.addEventListener('dragstart', handleDragStart);
    card.addEventListener('dragend', handleDragEnd);
    
    // Add magic message button listener
    const magicBtn = card.querySelector('.magic-message-btn');
    if (magicBtn) {
        magicBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            showTemplateMessage(lead.stage || 'initial_contact');
        });
    }
    
    return card;
}

// Drag and drop handlers with enhanced visual effects
function handleDragStart(e) {
    draggedElement = e.target;
    
    // Enhanced visual feedback
    e.target.style.opacity = '0.7';
    e.target.style.transform = 'rotate(5deg) scale(1.05)';
    e.target.style.zIndex = '1000';
    e.target.style.boxShadow = '0 15px 30px rgba(147, 51, 234, 0.5)';
    
    // Add dragging class for visual feedback
    e.target.classList.add('dragging');
    
    // Create ghost element for better visual feedback
    const ghost = e.target.cloneNode(true);
    ghost.style.opacity = '0.3';
    ghost.style.transform = 'scale(0.9)';
    ghost.style.position = 'absolute';
    ghost.style.pointerEvents = 'none';
    ghost.id = 'drag-ghost';
    document.body.appendChild(ghost);
    
    // Add ripple effect
    createRippleEffect(e.target);
}

function handleDragEnd(e) {
    // Reset all visual effects
    e.target.style.opacity = '1';
    e.target.style.transform = 'rotate(0deg) scale(1)';
    e.target.style.zIndex = 'auto';
    e.target.style.boxShadow = 'none';
    e.target.style.pointerEvents = 'auto';
    e.target.classList.remove('dragging');
    
    // Ensure draggable attribute is maintained
    e.target.draggable = true;
    
    // Remove ghost element
    const ghost = document.getElementById('drag-ghost');
    if (ghost) {
        ghost.remove();
    }
    
    // Remove drag-over effects from all columns
    document.querySelectorAll('.kanban-column').forEach(col => {
        col.classList.remove('drag-over');
        col.style.animation = '';
    });
    
    // Reset draggedElement after a short delay to ensure all operations complete
    setTimeout(() => {
        draggedElement = null;
    }, 50);
}

function handleDragOver(e) {
    e.preventDefault();
    
    // Update ghost position
    const ghost = document.getElementById('drag-ghost');
    if (ghost) {
        ghost.style.left = e.clientX + 'px';
        ghost.style.top = e.clientY + 'px';
    }
}

function handleDragEnter(e) {
    e.preventDefault();
    if (e.target.classList.contains('kanban-column') || e.target.classList.contains('leads-container')) {
        const column = e.target.closest('.kanban-column');
        column.classList.add('drag-over');
        
        // Add pulsing effect
        column.style.animation = 'pulse 0.5s ease-in-out';
        setTimeout(() => {
            column.style.animation = '';
        }, 500);
    }
}

function handleDragLeave(e) {
    if (!e.target.closest('.kanban-column').contains(e.relatedTarget)) {
        e.target.closest('.kanban-column').classList.remove('drag-over');
    }
}

async function handleDrop(e) {
    e.preventDefault();
    
    const column = e.target.closest('.kanban-column');
    if (!column || !draggedElement) return;
    
    column.classList.remove('drag-over');
    
    const newStage = column.dataset.stage;
    const leadId = draggedElement.dataset.leadId;
    const oldStage = draggedElement.dataset.stage;
    
    if (newStage === oldStage) return;
    
    // Show loading state
    draggedElement.style.opacity = '0.7';
    draggedElement.style.pointerEvents = 'none';
    
    // Move card immediately for better UX
    const targetContainer = column.querySelector('.leads-container');
    if (targetContainer) {
        targetContainer.appendChild(draggedElement);
        draggedElement.dataset.stage = newStage;
        draggedElement.className = draggedElement.className.replace(/stage-\w+/, `stage-${newStage}`);
    }
    
    try {
        // Update stage on server
        const formData = new FormData();
        formData.append('action', 'update_stage');
        formData.append('lead_id', leadId);
        formData.append('new_stage', newStage);
        
        console.log('Sending request to update stage:', { leadId, newStage });
        
        const response = await fetch(window.location.pathname, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Cache-Control': 'no-cache'
            }
        });
        
        console.log('Response status:', response.status);
        
        if (!response.ok) {
            throw new Error(`خطأ HTTP: ${response.status} - ${response.statusText}`);
        }
        
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            const text = await response.text();
            console.error('Response is not JSON:', text);
            throw new Error('استجابة غير صحيحة من الخادم');
        }
        
        const data = await response.json();
        console.log('Response data:', data);
        
        if (data.success) {
            // Card already moved for better UX, just confirm success
            
            // Enhanced visual feedback with animations
            const motivationalMessages = {
                'understanding_needs': 'ممتاز! تقدم رائع في فهم احتياجات العميل 🎯',
                'proposal': 'أحسنت! حان وقت تقديم عرض مميز 📋',
                'followup': 'استمر في المتابعة، النجاح قريب! ⏰',
                'client_acquired': 'مبروك! تم اكتساب عميل جديد 🎉'
            };
            
            const message = motivationalMessages[newStage] || 'تم تحديث مرحلة العميل بنجاح';
            showNotification(message, 'success');
            
            // Enhanced celebration effects
            if (newStage === 'client_acquired') {
                createConfetti();
                createFireworks();
                playSuccessSound();
            } else {
                createSparkles(draggedElement);
            }
            
            // Card animation after successful move
            draggedElement.style.animation = 'cardSuccess 0.6s ease-out';
            setTimeout(() => {
                draggedElement.style.animation = '';
                
                // Reload leads to ensure data consistency
                loadLeads();
            }, 600);
            
        } else {
            showNotification(data.message || 'خطأ في تحديث المرحلة', 'error');
        }
    } catch (error) {
        console.error('Error updating stage:', error);
        showNotification(`خطأ في الاتصال بالخادم: ${error.message}`, 'error');
    } finally {
        // Reset loading state
        draggedElement.style.opacity = '1';
        draggedElement.style.pointerEvents = 'auto';
        
        // Reinitialize drag and drop for all cards to ensure smooth operation
        setTimeout(() => {
            reinitializeDragAndDrop();
        }, 100);
    }
}

// Modal functions
function openAddLeadModal() {
    document.getElementById('addLeadModal').classList.add('show');
    document.getElementById('clientName').focus();
}

function closeAddLeadModal() {
    document.getElementById('addLeadModal').classList.remove('show');
    document.getElementById('addLeadForm').reset();
}

function closeMessageModal() {
    document.getElementById('messageModal').classList.remove('show');
}

// Handle add lead form submission
async function handleAddLead(e) {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    formData.append('action', 'add_lead');
    
    // Show loading state
    const submitBtn = e.target.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    submitBtn.textContent = 'جاري الإضافة...';
    submitBtn.disabled = true;
    
    try {
        console.log('Adding new lead with form data');
        
        const response = await fetch(window.location.pathname, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Cache-Control': 'no-cache'
            }
        });
        
        console.log('Add lead response status:', response.status);
        
        if (!response.ok) {
            throw new Error(`خطأ HTTP: ${response.status} - ${response.statusText}`);
        }
        
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            const text = await response.text();
            console.error('Response is not JSON:', text);
            throw new Error('استجابة غير صحيحة من الخادم');
        }
        
        const data = await response.json();
        console.log('Add lead response data:', data);
        
        if (data.success) {
            // Add new lead to the board
            const leadCard = createLeadCard(data.lead);
            
            const container = document.getElementById(`stage-${data.lead.stage}`);
            container.appendChild(leadCard);
            
            // Animate new card
            setTimeout(() => {
                leadCard.style.opacity = '1';
                leadCard.style.transform = 'translateY(0)';
                
                // Reinitialize drag and drop for all cards including the new one
                reinitializeDragAndDrop();
            }, 100);
            
            // Show success message and confetti
            showNotification(data.message, 'success');
            createConfetti();
            
            // Close modal
            closeAddLeadModal();
            
            // Reload all leads to ensure data consistency
            setTimeout(() => {
                loadLeads();
            }, 500);
            
        } else {
            showNotification(data.message || 'خطأ في إضافة العميل', 'error');
        }
    } catch (error) {
        console.error('Error adding lead:', error);
        showNotification(`خطأ في الاتصال بالخادم: ${error.message}`, 'error');
    } finally {
        // Reset button state
        submitBtn.textContent = originalText;
        submitBtn.disabled = false;
    }
}

// Show template message
async function showTemplateMessage(stage) {
    try {
        const formData = new FormData();
        formData.append('action', 'get_template_message');
        formData.append('stage', stage);
        
        console.log('Getting template message for stage:', stage);
        
        const response = await fetch(window.location.pathname, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Cache-Control': 'no-cache'
            }
        });
        
        console.log('Template message response status:', response.status);
        
        if (!response.ok) {
            throw new Error(`خطأ HTTP: ${response.status} - ${response.statusText}`);
        }
        
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            const text = await response.text();
            console.error('Response is not JSON:', text);
            throw new Error('استجابة غير صحيحة من الخادم');
        }
        
        const data = await response.json();
        console.log('Template message response data:', data);
        
        const messageTextarea = document.getElementById('templateMessage');
        
        if (data.success) {
            messageTextarea.value = data.message;
            document.getElementById('copyMessage').disabled = false;
        } else {
            messageTextarea.value = 'لا توجد رسالة جاهزة لهذه المرحلة';
            document.getElementById('copyMessage').disabled = true;
        }
        
        document.getElementById('messageModal').classList.add('show');
        
    } catch (error) {
        console.error('Error getting template message:', error);
        showNotification(`خطأ في تحميل الرسالة: ${error.message}`, 'error');
    }
}

// Copy template message to clipboard
async function copyTemplateMessage() {
    const messageTextarea = document.getElementById('templateMessage');
    const message = messageTextarea.value;
    
    if (!message || message === 'لا توجد رسالة جاهزة لهذه المرحلة') {
        showNotification('لا توجد رسالة للنسخ', 'error');
        return;
    }
    
    try {
        await navigator.clipboard.writeText(message);
        showNotification('✅ تم نسخ الرسالة', 'success');
        
        // Visual feedback
        const copyBtn = document.getElementById('copyMessage');
        const originalText = copyBtn.innerHTML;
        copyBtn.innerHTML = '<i class="fas fa-check ml-2"></i>تم النسخ';
        copyBtn.classList.add('bg-green-600');
        
        setTimeout(() => {
            copyBtn.innerHTML = originalText;
            copyBtn.classList.remove('bg-green-600');
        }, 2000);
        
    } catch (error) {
        console.error('Error copying to clipboard:', error);
        showNotification('خطأ في نسخ الرسالة', 'error');
    }
}

// Utility functions
function formatDate(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diffTime = Math.abs(now - date);
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    
    if (diffDays === 1) {
        return 'اليوم';
    } else if (diffDays === 2) {
        return 'أمس';
    } else if (diffDays <= 7) {
        return `منذ ${diffDays} أيام`;
    } else {
        return date.toLocaleDateString('ar-SA');
    }
}

// Show notification
function showNotification(message, type = 'success') {
    const notification = document.getElementById('notification');
    notification.textContent = message;
    notification.className = `notification ${type}`;
    notification.classList.add('show');
    
    setTimeout(() => {
        notification.classList.remove('show');
    }, 4000);
}

// Enhanced confetti effect - محسن للأداء
function createConfetti() {
    const colors = ['#9333EA', '#EC4899', '#10B981', '#F59E0B', '#EF4444', '#06B6D4', '#8B5CF6'];
    
    for (let i = 0; i < 50; i++) { // تقليل العدد لتحسين الأداء
        const confetti = document.createElement('div');
        confetti.className = 'confetti';
        confetti.style.position = 'fixed';
        confetti.style.left = Math.random() * 100 + 'vw';
        confetti.style.top = '-10px';
        confetti.style.width = (Math.random() * 6 + 3) + 'px';
        confetti.style.height = (Math.random() * 6 + 3) + 'px';
        confetti.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
        confetti.style.borderRadius = Math.random() > 0.5 ? '50%' : '0';
        confetti.style.zIndex = '9999';
        confetti.style.pointerEvents = 'none';
        confetti.style.animation = `confetti-fall ${Math.random() * 2 + 1.5}s linear forwards`;
        confetti.style.animationDelay = Math.random() * 1 + 's';
        confetti.style.willChange = 'transform';
        confetti.style.transform = 'translateZ(0)';
        
        document.body.appendChild(confetti);
        
        setTimeout(() => {
            if (confetti.parentNode) {
                confetti.remove();
            }
        }, 3500);
    }
}

// Create fireworks effect - محسن للأداء
function createFireworks() {
    const colors = ['#9333EA', '#EC4899', '#10B981', '#F59E0B', '#EF4444'];
    
    for (let i = 0; i < 3; i++) { // تقليل العدد
        setTimeout(() => {
            const firework = document.createElement('div');
            firework.style.position = 'fixed';
            firework.style.left = Math.random() * 80 + 10 + '%';
            firework.style.top = Math.random() * 50 + 25 + '%';
            firework.style.width = '3px';
            firework.style.height = '3px';
            firework.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
            firework.style.borderRadius = '50%';
            firework.style.zIndex = '9999';
            firework.style.pointerEvents = 'none';
            
            document.body.appendChild(firework);
            
            // Create explosion مع تقليل العدد
            for (let j = 0; j < 8; j++) {
                const spark = document.createElement('div');
                spark.style.position = 'absolute';
                spark.style.width = '2px';
                spark.style.height = '2px';
                spark.style.backgroundColor = firework.style.backgroundColor;
                spark.style.borderRadius = '50%';
                spark.style.left = '50%';
                spark.style.top = '50%';
                spark.style.willChange = 'transform';
                spark.style.transform = 'translateZ(0)';
                
                const angle = (j * 45) * Math.PI / 180;
                const distance = Math.random() * 40 + 15;
                
                spark.style.animation = `firework-spark 0.8s ease-out forwards`;
                spark.style.setProperty('--end-x', Math.cos(angle) * distance + 'px');
                spark.style.setProperty('--end-y', Math.sin(angle) * distance + 'px');
                
                firework.appendChild(spark);
            }
            
            setTimeout(() => {
                if (firework.parentNode) {
                    firework.remove();
                }
            }, 1500);
        }, i * 200);
    }
}

// Create sparkles effect - محسن للأداء
function createSparkles(element) {
    const rect = element.getBoundingClientRect();
    const colors = ['#9333EA', '#EC4899', '#10B981', '#F59E0B'];
    
    for (let i = 0; i < 6; i++) { // تقليل العدد
        const sparkle = document.createElement('div');
        sparkle.style.position = 'fixed';
        sparkle.style.left = rect.left + Math.random() * rect.width + 'px';
        sparkle.style.top = rect.top + Math.random() * rect.height + 'px';
        sparkle.style.width = '3px';
        sparkle.style.height = '3px';
        sparkle.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
        sparkle.style.borderRadius = '50%';
        sparkle.style.zIndex = '9999';
        sparkle.style.pointerEvents = 'none';
        sparkle.style.animation = 'sparkle 0.6s ease-out forwards';
        sparkle.style.animationDelay = i * 0.08 + 's';
        sparkle.style.willChange = 'transform, opacity';
        sparkle.style.transform = 'translateZ(0)';
        
        document.body.appendChild(sparkle);
        
        setTimeout(() => {
            if (sparkle.parentNode) {
                sparkle.remove();
            }
        }, 800);
    }
}

// Create ripple effect
function createRippleEffect(element) {
    const ripple = document.createElement('div');
    ripple.style.position = 'absolute';
    ripple.style.borderRadius = '50%';
    ripple.style.background = 'rgba(147, 51, 234, 0.3)';
    ripple.style.transform = 'scale(0)';
    ripple.style.animation = 'ripple 0.6s linear';
    ripple.style.left = '50%';
    ripple.style.top = '50%';
    ripple.style.width = '20px';
    ripple.style.height = '20px';
    ripple.style.marginLeft = '-10px';
    ripple.style.marginTop = '-10px';
    ripple.style.pointerEvents = 'none';
    
    element.style.position = 'relative';
    element.appendChild(ripple);
    
    setTimeout(() => {
        if (ripple.parentNode) {
            ripple.remove();
        }
    }, 600);
}

// Play success sound (optional)
function playSuccessSound() {
    // Create audio context for success sound
    try {
        const audioContext = new (window.AudioContext || window.webkitAudioContext)();
        const oscillator = audioContext.createOscillator();
        const gainNode = audioContext.createGain();
        
        oscillator.connect(gainNode);
        gainNode.connect(audioContext.destination);
        
        oscillator.frequency.setValueAtTime(523.25, audioContext.currentTime); // C5
        oscillator.frequency.setValueAtTime(659.25, audioContext.currentTime + 0.1); // E5
        oscillator.frequency.setValueAtTime(783.99, audioContext.currentTime + 0.2); // G5
        
        gainNode.gain.setValueAtTime(0.1, audioContext.currentTime);
        gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.5);
        
        oscillator.start(audioContext.currentTime);
        oscillator.stop(audioContext.currentTime + 0.5);
    } catch (error) {
        // Audio not supported or blocked
        console.log('Audio not available');
    }
}

// Create floating particles - محسن للأداء
function createFloatingParticles() {
    const particlesContainer = document.querySelector('.floating-particles');
    
    for (let i = 0; i < 10; i++) { // تقليل العدد
        const particle = document.createElement('div');
        particle.className = 'particle';
        
        const size = Math.random() * 4 + 2;
        particle.style.width = size + 'px';
        particle.style.height = size + 'px';
        particle.style.left = Math.random() * 100 + '%';
        particle.style.top = Math.random() * 100 + '%';
        particle.style.animationDelay = Math.random() * 4 + 's';
        particle.style.animationDuration = (Math.random() * 3 + 3) + 's';
        particle.style.willChange = 'transform';
        particle.style.transform = 'translateZ(0)';
        
        particlesContainer.appendChild(particle);
    }
}

// Apply typing animation to title
function applyTypingAnimation() {
    const title = document.querySelector('.typing-animation');
    if (title) {
        const text = title.textContent;
        title.textContent = '';
        title.style.width = '0';
        
        setTimeout(() => {
            title.style.width = '100%';
            let i = 0;
            const typeInterval = setInterval(() => {
                title.textContent += text.charAt(i);
                i++;
                if (i >= text.length) {
                    clearInterval(typeInterval);
                    setTimeout(() => {
                        title.style.borderRight = 'none';
                    }, 1000);
                }
            }, 100);
        }, 500);
    }
}

// Add CSS animations dynamically
function addCustomAnimations() {
    const style = document.createElement('style');
    style.textContent = `
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.02); }
        }
        
        @keyframes cardSuccess {
            0% { transform: scale(1); }
            50% { transform: scale(1.1) rotate(2deg); }
            100% { transform: scale(1) rotate(0deg); }
        }
        
        @keyframes sparkle {
            0% { transform: scale(0) rotate(0deg); opacity: 1; }
            50% { transform: scale(1) rotate(180deg); opacity: 0.8; }
            100% { transform: scale(0) rotate(360deg); opacity: 0; }
        }
        
        @keyframes ripple {
            to { transform: scale(4); opacity: 0; }
        }
        
        @keyframes firework-spark {
            0% { transform: translate(0, 0) scale(1); opacity: 1; }
            100% { transform: translate(var(--end-x), var(--end-y)) scale(0); opacity: 0; }
        }
        
        .dragging {
            transition: all 0.3s ease !important;
        }
        
        .drag-over {
            background: rgba(147, 51, 234, 0.15) !important;
            border: 2px dashed rgba(147, 51, 234, 0.6) !important;
            transform: scale(1.02) !important;
        }
    `;
    document.head.appendChild(style);
}

// Initialize typing animation when page loads
document.addEventListener('DOMContentLoaded', function() {
    addCustomAnimations();
    setTimeout(applyTypingAnimation, 1000);
});