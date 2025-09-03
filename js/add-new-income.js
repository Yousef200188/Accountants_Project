// Add New Income JavaScript
document.addEventListener('DOMContentLoaded', function() {
    let currentStep = 1;
    let selectedService = null;
    let selectedPaymentMethod = null;
    let formData = {};
    
    // Initialize page
    initializePage();
    
    function initializePage() {
        loadServices();
        setupEventListeners();
        createFloatingParticles();
        
        // Add animation delays for cards
        const cards = document.querySelectorAll('.slide-in');
        cards.forEach((card, index) => {
            card.style.animationDelay = `${index * 0.1}s`;
        });
    }
    
    function setupEventListeners() {
        // Navigation buttons
        document.getElementById('nextToPayment').addEventListener('click', () => goToStep(2));
        document.getElementById('backToService').addEventListener('click', () => goToStep(1));
        document.getElementById('nextToSummary').addEventListener('click', () => goToStep(3));
        document.getElementById('backToPayment').addEventListener('click', () => goToStep(2));
        document.getElementById('saveIncome').addEventListener('click', saveIncome);
        
        // Modal buttons
        document.getElementById('addAnother').addEventListener('click', resetForm);
        document.getElementById('goToDashboard').addEventListener('click', () => {
            window.location.href = 'employee-dashboard.php';
        });
        
        // Form inputs
        document.getElementById('clientName').addEventListener('input', validateStep1);
        document.getElementById('clientPhone').addEventListener('input', validateStep1);
        document.getElementById('totalAmount').addEventListener('input', validateStep2);
        
        // Payment method selection
        document.querySelectorAll('.payment-option').forEach(option => {
            option.addEventListener('click', function() {
                selectPaymentMethod(this.dataset.method);
            });
        });
        
        // Partial payment calculation
        document.getElementById('partialBefore').addEventListener('input', function() {
            const beforePercent = parseFloat(this.value) || 0;
            const afterPercent = 100 - beforePercent;
            document.getElementById('partialAfter').value = afterPercent;
        });
    }
    
    function loadServices() {
        fetch('add-new-income.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=get_services'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayServices(data.services);
            } else {
                showNotification('فشل في تحميل الخدمات', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('حدث خطأ في تحميل الخدمات', 'error');
        });
    }
    
    function displayServices(services) {
        const container = document.getElementById('services-container');
        container.innerHTML = '';
        
        services.forEach(service => {
            const serviceCard = document.createElement('div');
            serviceCard.className = 'service-card glass-effect rounded-lg p-4 border border-purple-300 text-center';
            serviceCard.dataset.serviceId = service.id;
            
            // Display icon based on icon_path or fallback to default
            let iconDisplay = '🔧'; // Default icon
            if (service.icon_path) {
                            iconDisplay = `<i class=" ${service.icon_path ?? 'fas fa-cogs'} text-white text-2xl"></i>`
                // iconDisplay = `<img src="../uploads/services/${service.icon_path}" alt="${service.name}" class="w-8 h-8 mx-auto object-contain" onerror="this.style.display='none'; this.parentNode.innerHTML='🔧';">`;
            }
            
            serviceCard.innerHTML = `
                <div class="text-3xl mb-2">${iconDisplay}</div>
                <h4 class="text-white font-medium">${service.name}</h4>
                <p class="text-purple-300 text-sm">${service.description || 'خدمة متميزة'}</p>
            `;
            
            serviceCard.addEventListener('click', function() {
                selectService(service, this);
            });
            
            container.appendChild(serviceCard);
        });
    }
    
    function selectService(service, element) {
        // Remove previous selection
        document.querySelectorAll('.service-card').forEach(card => {
            card.classList.remove('selected');
        });
        
        // Add selection to current card
        element.classList.add('selected');
        selectedService = service;
        
        // Add celebration effect
        element.classList.add('celebration');
        setTimeout(() => {
            element.classList.remove('celebration');
        }, 2000);
        
        validateStep1();
    }
    
    function selectPaymentMethod(method) {
        // Remove previous selection
        document.querySelectorAll('.payment-option').forEach(option => {
            option.classList.remove('selected');
        });
        
        // Add selection to current option
        document.querySelector(`[data-method="${method}"]`).classList.add('selected');
        selectedPaymentMethod = method;
        
        // Show/hide payment details
        const detailsContainer = document.getElementById('paymentDetails');
        const partialDetails = document.getElementById('partialDetails');
        const customDetails = document.getElementById('customDetails');
        
        detailsContainer.classList.remove('hidden');
        partialDetails.classList.add('hidden');
        customDetails.classList.add('hidden');
        
        if (method === 'partial') {
            partialDetails.classList.remove('hidden');
        } else if (method === 'custom') {
            customDetails.classList.remove('hidden');
        }
        
        validateStep2();
    }
    
    function validateStep1() {
        const clientName = document.getElementById('clientName').value.trim();
        const clientPhone = document.getElementById('clientPhone').value.trim();
        const nextButton = document.getElementById('nextToPayment');
        
        const isValid = selectedService && clientName && clientPhone;
        nextButton.disabled = !isValid;
        
        if (isValid) {
            nextButton.classList.add('pulse-glow');
        } else {
            nextButton.classList.remove('pulse-glow');
        }
    }
    
    function validateStep2() {
        const totalAmount = parseFloat(document.getElementById('totalAmount').value) || 0;
        const nextButton = document.getElementById('nextToSummary');
        
        const isValid = selectedPaymentMethod && totalAmount > 0;
        nextButton.disabled = !isValid;
        
        if (isValid) {
            nextButton.classList.add('pulse-glow');
        } else {
            nextButton.classList.remove('pulse-glow');
        }
    }
    
    function goToStep(step) {
        // Hide all steps
        document.querySelectorAll('.step-content').forEach(content => {
            content.classList.add('hidden');
        });
        
        // Show current step
        document.getElementById(`step${step}`).classList.remove('hidden');
        
        // Update step indicators
        updateStepIndicators(step);
        
        currentStep = step;
        
        // Generate summary if going to step 3
        if (step === 3) {
            generateSummary();
        }
        
        // Add slide animation
        const currentStepElement = document.getElementById(`step${step}`);
        currentStepElement.classList.add('slide-in');
    }
    
    function updateStepIndicators(activeStep) {
        for (let i = 1; i <= 3; i++) {
            const indicator = document.getElementById(`step${i}-indicator`);
            
            if (i < activeStep) {
                indicator.className = 'step-indicator completed w-10 h-10 rounded-full flex items-center justify-center text-sm font-bold';
            } else if (i === activeStep) {
                indicator.className = 'step-indicator active w-10 h-10 rounded-full flex items-center justify-center text-sm font-bold';
            } else {
                indicator.className = 'step-indicator w-10 h-10 rounded-full flex items-center justify-center text-sm font-bold bg-gray-600 text-gray-300';
            }
        }
    }
    
    function generateSummary() {
        const container = document.getElementById('summaryContent');
        const totalAmount = parseFloat(document.getElementById('totalAmount').value) || 0;
        const clientName = document.getElementById('clientName').value.trim();
        const clientPhone = document.getElementById('clientPhone').value.trim();
        const businessName = document.getElementById('businessName').value.trim();
        
        let paymentMethodText = '';
        let paymentDetails = '';
        
        switch (selectedPaymentMethod) {
            case 'full':
                paymentMethodText = 'دفع كامل';
                paymentDetails = 'سيتم دفع المبلغ كاملاً';
                break;
            case 'partial':
                const beforePercent = document.getElementById('partialBefore').value || 50;
                const afterPercent = document.getElementById('partialAfter').value || 50;
                paymentMethodText = 'دفع جزئي';
                paymentDetails = `${beforePercent}% قبل التنفيذ، ${afterPercent}% بعد التنفيذ`;
                break;
            case 'custom':
                const amountBefore = document.getElementById('amountBefore').value || 0;
                const amountAfter = document.getElementById('amountAfter').value || 0;
                const scheduleDays = document.getElementById('scheduleDays').value || 0;
                const scheduleAmount = document.getElementById('scheduleAmount').value || 0;
                paymentMethodText = 'دفع مخصص';
                paymentDetails = `${formatNumber(amountBefore)} ج.م قبل التنفيذ، ${formatNumber(amountAfter)} ج.م بعد التنفيذ`;
                if (scheduleDays && scheduleAmount) {
                    paymentDetails += `، ${formatNumber(scheduleAmount)} ج.م كل ${scheduleDays} يوم`;
                }
                break;
        }
        
        container.innerHTML = `
            <div class="grid md:grid-cols-2 gap-6">
                <div class="glass-effect rounded-lg p-4">
                    <h4 class="text-purple-400 font-medium mb-3 flex items-center">
                        <i class="fas fa-cogs ml-2"></i>
                        الخدمة المحددة
                    </h4>
                    <div class="text-white">
                        <div class="flex items-center mb-2">
                            <span class="text-2xl ml-3">${selectedService.icon_path ? `<img src="../uploads/services/${selectedService.icon_path}" alt="${selectedService.name}" class="w-6 h-6 object-contain" onerror="this.outerHTML='🔧';">` : '🔧'}</span>
                            <span class="font-medium">${selectedService.name}</span>
                        </div>
                        <p class="text-purple-200 text-sm">${selectedService.description || 'خدمة متميزة'}</p>
                    </div>
                </div>
                
                <div class="glass-effect rounded-lg p-4">
                    <h4 class="text-purple-400 font-medium mb-3 flex items-center">
                        <i class="fas fa-user ml-2"></i>
                        معلومات العميل
                    </h4>
                    <div class="text-white space-y-2">
                        <div><span class="text-purple-200">الاسم:</span> ${clientName}</div>
                        <div><span class="text-purple-200">الهاتف:</span> ${clientPhone}</div>
                        ${businessName ? `<div><span class="text-purple-200">النشاط:</span> ${businessName}</div>` : ''}
                    </div>
                </div>
                
                <div class="glass-effect rounded-lg p-4">
                    <h4 class="text-purple-400 font-medium mb-3 flex items-center">
                        <i class="fas fa-credit-card ml-2"></i>
                        طريقة الدفع
                    </h4>
                    <div class="text-white">
                        <div class="font-medium mb-2">${paymentMethodText}</div>
                        <p class="text-purple-200 text-sm">${paymentDetails}</p>
                    </div>
                </div>
                
                <div class="glass-effect rounded-lg p-4">
                    <h4 class="text-purple-400 font-medium mb-3 flex items-center">
                        <i class="fas fa-money-bill-wave ml-2"></i>
                        المبلغ الإجمالي
                    </h4>
                    <div class="text-white">
                        <div class="text-3xl font-bold text-green-400">${formatNumber(totalAmount)} ج.م</div>
                        <p class="text-purple-200 text-sm">جنيه مصري</p>
                    </div>
                </div>
            </div>
        `;
    }
    
    function saveIncome() {
        // Collect form data
        formData = {
            action: 'save_income',
            service_id: selectedService.id,
            client_name: document.getElementById('clientName').value.trim(),
            client_phone: document.getElementById('clientPhone').value.trim(),
            business_name: document.getElementById('businessName').value.trim(),
            total_amount: document.getElementById('totalAmount').value,
            payment_method: selectedPaymentMethod
        };
        
        // Add payment method specific data
        if (selectedPaymentMethod === 'partial') {
            formData.partial_percentage = document.getElementById('partialBefore').value;
        } else if (selectedPaymentMethod === 'custom') {
            formData.amount_before = document.getElementById('amountBefore').value;
            formData.amount_after = document.getElementById('amountAfter').value;
            formData.schedule_days = document.getElementById('scheduleDays').value;
            formData.schedule_amount = document.getElementById('scheduleAmount').value;
        }
        
        // Show loading state
        const saveButton = document.getElementById('saveIncome');
        const originalText = saveButton.innerHTML;
        saveButton.innerHTML = '<i class="fas fa-spinner fa-spin ml-2"></i>جاري الحفظ...';
        saveButton.disabled = true;
        
        // Send data
        const formDataString = Object.keys(formData)
            .map(key => encodeURIComponent(key) + '=' + encodeURIComponent(formData[key]))
            .join('&');
        
        fetch('add-new-income.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: formDataString
        })
        .then(response => response.json())
        .then(data => {
            saveButton.innerHTML = originalText;
            saveButton.disabled = false;
            
            if (data.success) {
                triggerCelebration();
                showSuccessModal();
                showNotification(data.message, 'success');
            } else {
                showNotification(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            saveButton.innerHTML = originalText;
            saveButton.disabled = false;
            showNotification('حدث خطأ في حفظ البيانات', 'error');
        });
    }
    
    function showSuccessModal() {
        document.getElementById('successModal').classList.remove('hidden');
    }
    
    function resetForm() {
        // Hide modal
        document.getElementById('successModal').classList.add('hidden');
        
        // Reset form
        currentStep = 1;
        selectedService = null;
        selectedPaymentMethod = null;
        formData = {};
        
        // Clear inputs
        document.getElementById('clientName').value = '';
        document.getElementById('clientPhone').value = '';
        document.getElementById('businessName').value = '';
        document.getElementById('totalAmount').value = '';
        document.getElementById('partialBefore').value = '';
        document.getElementById('partialAfter').value = '';
        document.getElementById('amountBefore').value = '';
        document.getElementById('amountAfter').value = '';
        document.getElementById('scheduleDays').value = '';
        document.getElementById('scheduleAmount').value = '';
        
        // Reset selections
        document.querySelectorAll('.service-card').forEach(card => {
            card.classList.remove('selected');
        });
        document.querySelectorAll('.payment-option').forEach(option => {
            option.classList.remove('selected');
        });
        
        // Go back to step 1
        goToStep(1);
        
        // Reload services
        loadServices();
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
        
        for (let i = 0; i < 100; i++) {
            createConfetti(confettiContainer);
        }
        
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
            { transform: `translateY(${window.innerHeight + 20}px) rotate(720deg)`, opacity: 0 }
        ], {
            duration: 3000 + Math.random() * 2000,
            easing: 'cubic-bezier(0.25, 0.46, 0.45, 0.94)'
        });
        
        animation.onfinish = () => {
            confetti.remove();
        };
    }
    
    function getRandomColor() {
        const colors = ['#FFD700', '#FF6B6B', '#4ECDC4', '#45B7D1', '#96CEB4', '#FFEAA7', '#DDA0DD', '#98D8C8', '#F093FB', '#F5576C'];
        return colors[Math.floor(Math.random() * colors.length)];
    }
    
    function formatNumber(num) {
        return new Intl.NumberFormat('ar-SA').format(num);
    }
    
    // Add floating particles effect
    function createFloatingParticles() {
        const particleCount = 15;
        
        for (let i = 0; i < particleCount; i++) {
            setTimeout(() => {
                createFloatingParticle();
            }, i * 300);
        }
    }
    
    function createFloatingParticle() {
        const particle = document.createElement('div');
        particle.style.position = 'fixed';
        particle.style.width = '6px';
        particle.style.height = '6px';
        particle.style.backgroundColor = 'rgba(147, 51, 234, 0.4)';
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
                transform: `translateY(-${window.innerHeight + 100}px) translateX(${(Math.random() - 0.5) * 300}px)`, 
                opacity: 1 
            },
            { 
                transform: `translateY(-${window.innerHeight + 200}px) translateX(${(Math.random() - 0.5) * 500}px)`, 
                opacity: 0 
            }
        ], {
            duration: 10000 + Math.random() * 5000,
            easing: 'linear'
        });
        
        animation.onfinish = () => {
            particle.remove();
            // Create a new particle to maintain count
            setTimeout(() => {
                createFloatingParticle();
            }, Math.random() * 5000);
        };
    }
    
    // Add typing animation for title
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
    
    // Apply typing effect to title
    setTimeout(() => {
        const titleElement = document.querySelector('h1');
        if (titleElement) {
            const originalText = titleElement.textContent;
            typeWriter(titleElement, originalText, 80);
        }
    }, 500);
});