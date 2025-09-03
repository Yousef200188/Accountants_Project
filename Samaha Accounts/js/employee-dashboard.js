// Employee Dashboard JavaScript
document.addEventListener('DOMContentLoaded', function() {
    let currentView = 'weekly';
    let employeeData = null;
    
    // Initialize dashboard with retry mechanism
    initializeDashboard();
    
    // Retry mechanism for failed requests
    let retryCount = 0;
    const maxRetries = 3;
    
    function retryInitialization() {
        if (retryCount < maxRetries) {
            retryCount++;
            console.log(`Retrying initialization... Attempt ${retryCount}/${maxRetries}`);
              showNotification(`إعادة محاولة تحميل البيانات... المحاولة ${retryCount}/${maxRetries}`, 'info');
            setTimeout(() => {
                initializeDashboard();
            }, 2000 * retryCount); // Increasing delay
        } else {
            showNotification('فشل في تحميل البيانات بعد عدة محاولات. يرجى تحديث الصفحة.', 'error');
        }
    }
    
    // Event listeners
    document.getElementById('weeklyBtn').addEventListener('click', () => switchView('weekly'));
    document.getElementById('monthlyBtn').addEventListener('click', () => switchView('monthly'));
    document.getElementById('photoInput').addEventListener('change', handlePhotoUpload);
    
    function initializeDashboard() {
        Promise.all([
            loadIncomeDataWithRetry(),
            loadEmployeeStatusWithRetry()
        ]).then(() => {
            retryCount = 0; // Reset retry count on success
        }).catch(() => {
            retryInitialization();
        });
        
        // Add animation delays for cards
        const cards = document.querySelectorAll('.slide-in');
        cards.forEach((card, index) => {
            card.style.animationDelay = `${index * 0.1}s`;
        });
    }
    
    function loadIncomeDataWithRetry() {
        return new Promise((resolve, reject) => {
            const action = currentView === 'weekly' ? 'get_weekly_income' : 'get_monthly_income';
            
            fetch('employee-dashboard.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=${action}`
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.text();
            })
            .then(text => {
                let data;
                try {
                    data = JSON.parse(text);
                } catch (e) {
                    console.error('Invalid JSON response:', text);
                    throw new Error('استجابة غير صحيحة من الخادم');
                }
                
                if (data.success) {
                    // console.log('Income data loaded successfully:', data);
                    const income = parseFloat(data.income) || 0;
                    animateNumber('incomeAmount', income, 'ج.م');
                    resolve(data);
                } else {
                    showNotification(data.message || 'فشل في تحميل بيانات الدخل', 'error');
                    reject(new Error(data.message));
                }
            })
            .catch(error => {
                console.error('Error loading income:', error);
                if (retryCount === 0) {
                    showNotification('حدث خطأ في تحميل البيانات. يرجى التحقق من الاتصال بقاعدة البيانات.', 'error');
                }
                reject(error);
            });
        });
    }
    
    function loadEmployeeStatusWithRetry() {
        return new Promise((resolve, reject) => {
            fetch('employee-dashboard.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=get_employee_status'
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.text();
            })
            .then(text => {
                let data;
                try {
                    data = JSON.parse(text);
                } catch (e) {
                    console.error('Invalid JSON response:', text);
                    throw new Error('استجابة غير صحيحة من الخادم');
                }
                
                if (data.success) {
                    employeeData = data;
                    updateEmployeeStatus(data);
                    resolve(data);
                } else {
                    showNotification(data.message || 'فشل في تحميل حالة الموظف', 'error');
                    reject(new Error(data.message));
                }
            })
            .catch(error => {
                console.error('Error loading employee status:', error);
                if (retryCount === 0) {
                    showNotification('حدث خطأ في تحميل البيانات. يرجى التحقق من الاتصال بقاعدة البيانات.', 'error');
                }
                reject(error);
            });
        });
    }
    
    function switchView(view) {
        currentView = view;
        
        // Update button states
        const weeklyBtn = document.getElementById('weeklyBtn');
        const monthlyBtn = document.getElementById('monthlyBtn');
        if (view === 'weekly') {
            weeklyBtn.classList.add('bg-purple-600');
            weeklyBtn.classList.remove('text-purple-200');
            monthlyBtn.classList.remove('bg-purple-600');
            monthlyBtn.classList.add('text-purple-200');
            document.getElementById('incomeLabel').textContent = 'إجمالي الدخل الأسبوعي';
        } else {
            monthlyBtn.classList.add('bg-purple-600');
            monthlyBtn.classList.remove('text-purple-200');
            weeklyBtn.classList.remove('bg-purple-600');
            weeklyBtn.classList.add('text-purple-200');
            document.getElementById('incomeLabel').textContent = 'إجمالي الدخل الشهري';
        }
        
        // Load new data with retry mechanism
        retryCount = 0; // Reset retry count for new request
        loadIncomeDataWithRetry().catch(() => {
            retryInitialization();
        });
    }
    
    function loadIncomeData() {
        const action = currentView === 'weekly' ? 'get_weekly_income' : 'get_monthly_income';
        
        fetch('employee-dashboard.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=${action}`
        })
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.text();
        })
        .then(text => {
            let data;
            try {
                data = JSON.parse(text);
            } catch (e) {
                console.error('Invalid JSON response:', text);
                throw new Error('استجابة غير صحيحة من الخادم');
            }
            
            if (data.success) {
                const income = parseFloat(data.income) || 0;
                animateNumber('incomeAmount', income, 'ج.م');
            } else {
                showNotification(data.message || 'فشل في تحميل بيانات الدخل', 'error');
            }
        })
        .catch(error => {
            console.error('Error loading income:', error);
            showNotification('حدث خطأ في تحميل البيانات. يرجى التحقق من الاتصال بقاعدة البيانات.', 'error');
        });
    }
    
    function loadEmployeeStatus() {
        fetch('employee-dashboard.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=get_employee_status'
        })
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.text();
        })
        .then(text => {
            let data;
            try {
                data = JSON.parse(text);
            } catch (e) {
                console.error('Invalid JSON response:', text);
                throw new Error('استجابة غير صحيحة من الخادم');
            }
            
            if (data.success) {
                employeeData = data;
                updateEmployeeStatus(data);
            } else {
                showNotification(data.message || 'فشل في تحميل حالة الموظف', 'error');
            }
        })
        .catch(error => {
            console.error('Error loading employee status:', error);
            showNotification('حدث خطأ في تحميل البيانات. يرجى التحقق من الاتصال بقاعدة البيانات.', 'error');
        });
    }
    
    function updateEmployeeStatus(data) {
        // Update deductions
        document.getElementById('absenceDeduction').textContent = 
            formatNumber(data.deductions.absence_deduction) + ' ج.م';
        document.getElementById('generalDeduction').textContent = 
            formatNumber(data.deductions.general_deduction) + ' ج.م';
        
        // Update bonus progress
        const progressBar = document.getElementById('bonusProgressBar');
        const progressText = document.getElementById('bonusProgressText');
        const bonusAmount = document.getElementById('bonusAmount');
        
        progressBar.style.width = data.bonus_progress + '%';
        progressText.textContent = data.bonus_progress + '%';
        bonusAmount.textContent = 'المكافأة: ' + data.total_rule_values_less_than_next_bonus + ' ج.م';
        
        // Add celebration effect if bonus is achieved
        if (data.bonus_progress >= 100) {
            triggerCelebration();
            progressBar.classList.add('celebration');
        }
        
        // Add glow effect for high progress
        if (data.bonus_progress >= 75) {
            progressBar.style.boxShadow = '0 0 20px rgba(255, 215, 0, 0.6)';
        }
    }
    
    function handlePhotoUpload(event) {
        const file = event.target.files[0];
        console.log('Selected file:', file);
        if (!file) return;
        
        // Validate file type
        if (!file.type.startsWith('image/')) {
            showNotification('يرجى اختيار ملف صورة صحيح', 'error');
            return;
        }
        
        // Validate file size (max 5MB)
        if (file.size > 5 * 1024 * 1024) {
            showNotification('حجم الصورة كبير جداً. الحد الأقصى 5 ميجابايت', 'error');
            return;
        }
        
        const formData = new FormData();
        formData.append('action', 'upload_photo');
        formData.append('photo', file);
        
        // Show loading state
        const profilePhoto = document.getElementById('profilePhoto');
        profilePhoto.style.opacity = '0.5';
        
        fetch('employee-dashboard.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            profilePhoto.style.opacity = '1';
            
            if (data.success) {
                profilePhoto.src = data.photo_url;
                showNotification(data.message, 'success');
                
                // Add update animation
                profilePhoto.classList.add('celebration');
                setTimeout(() => {
                    profilePhoto.classList.remove('celebration');
                }, 2000);
            } else {
                showNotification(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            profilePhoto.style.opacity = '1';
            showNotification('حدث خطأ في رفع الصورة', 'error');
        });
    }
    
    function animateNumber(elementId, targetValue, suffix = '') {
        const element = document.getElementById(elementId);
        const startValue = 0;
        const duration = 1000;
        const startTime = performance.now();
        
        function updateNumber(currentTime) {
            const elapsed = currentTime - startTime;
            const progress = Math.min(elapsed / duration, 1);
            
            // Easing function for smooth animation
            const easeOutQuart = 1 - Math.pow(1 - progress, 4);
            const currentValue = startValue + (targetValue - startValue) * easeOutQuart;
            
            element.textContent = formatNumber(Math.floor(currentValue)) + ' ' + suffix;
            
            if (progress < 1) {
                requestAnimationFrame(updateNumber);
            } else {
                element.textContent = formatNumber(targetValue) + ' ' + suffix;
            }
        }
        
        requestAnimationFrame(updateNumber);
    }
    
    function formatNumber(num) {
        return new Intl.NumberFormat('ar-EG').format(num);
    }
    
    function showNotification(message, type = 'info') {
        const notification = document.getElementById('notification');
        const notificationText = document.getElementById('notification-text');
        
        notificationText.textContent = message;
        
        // Set color based on type
        notification.className = 'fixed top-4 right-4 z-50 transition-all duration-300';
        
        if (type === 'success') {
            notification.querySelector('.glass-effect').classList.add('border-green-400');
        } else if (type === 'error') {
            notification.querySelector('.glass-effect').classList.add('border-red-400');
        } else {
            notification.querySelector('.glass-effect').classList.add('border-blue-400');
        }
        
        notification.classList.remove('hidden');
        
        // Auto hide after 3 seconds
        setTimeout(() => {
            notification.classList.add('hidden');
            // Reset classes
            notification.querySelector('.glass-effect').classList.remove('border-green-400', 'border-red-400', 'border-blue-400');
        }, 3000);
    }
    
    function triggerCelebration() {
        // Create confetti effect
        const confettiContainer = document.getElementById('confetti-container');
        
        for (let i = 0; i < 50; i++) {
            createConfetti(confettiContainer);
        }
        
        // Show celebration message
        showNotification('🎉 تهانينا! لقد حققت المكافأة المطلوبة!', 'success');
        
        // Add celebration sound effect (optional)
        // playSound('celebration');
    }
    
    function createConfetti(container) {
        const confetti = document.createElement('div');
        confetti.style.position = 'absolute';
        confetti.style.width = '10px';
        confetti.style.height = '10px';
        confetti.style.backgroundColor = getRandomColor();
        confetti.style.left = Math.random() * 100 + '%';
        confetti.style.top = '-10px';
        confetti.style.borderRadius = '50%';
        confetti.style.pointerEvents = 'none';
        confetti.style.zIndex = '1000';
        
        container.appendChild(confetti);
        
        // Animate confetti falling
        const animation = confetti.animate([
            { transform: 'translateY(0) rotate(0deg)', opacity: 1 },
            { transform: `translateY(${window.innerHeight + 20}px) rotate(360deg)`, opacity: 0 }
        ], {
            duration: 3000 + Math.random() * 2000,
            easing: 'cubic-bezier(0.25, 0.46, 0.45, 0.94)'
        });
        
        animation.onfinish = () => {
            confetti.remove();
        };
    }
    
    function getRandomColor() {
        const colors = ['#FFD700', '#FF6B6B', '#4ECDC4', '#45B7D1', '#96CEB4', '#FFEAA7', '#DDA0DD', '#98D8C8'];
        return colors[Math.floor(Math.random() * colors.length)];
    }
    
    // Add floating particles effect
    function createFloatingParticles() {
        const particleCount = 20;
        
        for (let i = 0; i < particleCount; i++) {
            setTimeout(() => {
                createFloatingParticle();
            }, i * 200);
        }
    }
    
    function createFloatingParticle() {
        const particle = document.createElement('div');
        particle.style.position = 'fixed';
        particle.style.width = '4px';
        particle.style.height = '4px';
        particle.style.backgroundColor = 'rgba(147, 51, 234, 0.6)';
        particle.style.borderRadius = '50%';
        particle.style.pointerEvents = 'none';
        particle.style.zIndex = '1';
        particle.style.left = Math.random() * 100 + '%';
        particle.style.top = '100%';
        
        document.body.appendChild(particle);
        
        const animation = particle.animate([
            { 
                transform: 'translateY(0) translateX(0)', 
                opacity: 0 
            },
            { 
                transform: `translateY(-${window.innerHeight + 100}px) translateX(${(Math.random() - 0.5) * 200}px)`, 
                opacity: 1 
            },
            { 
                transform: `translateY(-${window.innerHeight + 200}px) translateX(${(Math.random() - 0.5) * 400}px)`, 
                opacity: 0 
            }
        ], {
            duration: 8000 + Math.random() * 4000,
            easing: 'linear'
        });
        
        animation.onfinish = () => {
            particle.remove();
        };
    }
    
    // Start floating particles
    createFloatingParticles();
    
    // Auto-refresh every 30 seconds with retry mechanism
    setInterval(() => {
        retryCount = 0; // Reset retry count for periodic refresh
        Promise.all([
            loadIncomeDataWithRetry(),
            loadEmployeeStatusWithRetry()
        ]).catch(() => {
            retryInitialization();
        });
    }, 30000);
    
    // Add typing animation for welcome message
    function typeWriter(element, text, speed = 100) {
        let i = 0;
        element.textContent = '';
        
        function type() {
            if (i < text.length) {
                element.textContent += text.charAt(i);
                i++;
                setTimeout(type, speed);
            }
        }
        
        type();
    }
    
    // Apply typing effect to welcome message
    setTimeout(() => {
        const welcomeElement = document.querySelector('h1');
        if (welcomeElement) {
            const originalText = welcomeElement.textContent;
            typeWriter(welcomeElement, originalText, 50);
        }
    }, 1000);
});