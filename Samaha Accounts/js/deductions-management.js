// إدارة الخصومات - JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // المتغيرات العامة
    let selectedEmployeeId = null;
    let selectedEmployeeName = '';
    
    // العناصر
    const step1 = document.getElementById('step1');
    const step2 = document.getElementById('step2');
    const employeeCards = document.querySelectorAll('.employee-card');
    const deductionForm = document.getElementById('deduction-form');
    const deductionTypeOptions = document.querySelectorAll('.deduction-type-option');
    const absenceTypeOptions = document.querySelectorAll('.absence-type-option');
    const generalFields = document.getElementById('general-fields');
    const absenceFields = document.getElementById('absence-fields');
    const backToStep1Btn = document.getElementById('back-to-step1');
    const successNotification = document.getElementById('success-notification');
    const errorNotification = document.getElementById('error-notification');
    
    // تحديث الوقت
    updateDateTime();
    setInterval(updateDateTime, 1000);
    
    // تأثير الكتابة للعنوان
    typeWriter();
    
    // تحميل الخصومات عند بدء الصفحة
    loadDeductions();
    
    // إضافة تأثيرات للبطاقات
    addCardAnimations();
    
    // معالجة اختيار الموظف
    employeeCards.forEach(card => {
        card.addEventListener('click', function() {
            selectedEmployeeId = this.dataset.employeeId;
            selectedEmployeeName = this.dataset.employeeName;
            
            // إزالة التحديد من جميع البطاقات
            employeeCards.forEach(c => c.classList.remove('selected'));
            
            // إضافة التحديد للبطاقة الحالية
            this.classList.add('selected');
            
            // تحديث معلومات الموظف المختار
            document.getElementById('employee-id').value = selectedEmployeeId;
            document.getElementById('selected-employee-name').textContent = selectedEmployeeName;
            
            // الانتقال للخطوة الثانية مع تأثير
            setTimeout(() => {
                step1.style.transform = 'translateX(100%)';
                step1.style.opacity = '0';
                
                setTimeout(() => {
                    step1.classList.add('hidden');
                    step2.classList.remove('hidden');
                    step2.style.transform = 'translateX(-100%)';
                    step2.style.opacity = '0';
                    
                    setTimeout(() => {
                        step2.style.transform = 'translateX(0)';
                        step2.style.opacity = '1';
                    }, 50);
                }, 300);
            }, 200);
        });
    });
    
    // معالجة نوع الخصم
    deductionTypeOptions.forEach(option => {
        option.addEventListener('click', function() {
            const radio = this.querySelector('input[type="radio"]');
            radio.checked = true;
            
            // إزالة التحديد من جميع الخيارات
            deductionTypeOptions.forEach(opt => opt.classList.remove('selected'));
            
            // إضافة التحديد للخيار الحالي
            this.classList.add('selected');
            
            // إظهار/إخفاء الحقول المناسبة
            if (radio.value === 'general') {
                showGeneralFields();
            } else if (radio.value === 'absence') {
                showAbsenceFields();
            }
        });
    });
    
    // معالجة نوع الغياب
    absenceTypeOptions.forEach(option => {
        option.addEventListener('click', function() {
            const radio = this.querySelector('input[type="radio"]');
            radio.checked = true;
            
            // إزالة التحديد من جميع الخيارات
            absenceTypeOptions.forEach(opt => opt.classList.remove('selected'));
            
            // إضافة التحديد للخيار الحالي
            this.classList.add('selected');
        });
    });
    
    // معالجة العودة للخطوة الأولى
    backToStep1Btn.addEventListener('click', function() {
        step2.style.transform = 'translateX(-100%)';
        step2.style.opacity = '0';
        
        setTimeout(() => {
            step2.classList.add('hidden');
            step1.classList.remove('hidden');
            step1.style.transform = 'translateX(100%)';
            step1.style.opacity = '0';
            
            setTimeout(() => {
                step1.style.transform = 'translateX(0)';
                step1.style.opacity = '1';
            }, 50);
        }, 300);
        
        // إعادة تعيين النموذج
        resetForm();
    });
    
    // معالجة إرسال النموذج
    deductionForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        formData.append('action', 'add_deduction');
        
        // إضافة تأثير التحميل
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin ml-2"></i>جاري الحفظ...';
        submitBtn.disabled = true;
        
        fetch('deductions-management.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showSuccessNotification(data.message);
                resetForm();
                loadDeductions();
                
                // العودة للخطوة الأولى
                setTimeout(() => {
                    backToStep1Btn.click();
                }, 1500);
            } else {
                showErrorNotification(data.message);
            }
        })
        .catch(error => {
            showErrorNotification('حدث خطأ في الاتصال');
        })
        .finally(() => {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        });
    });
    
    // الوظائف المساعدة
    function showGeneralFields() {
        absenceFields.classList.add('hidden');
        generalFields.classList.remove('hidden');
        
        // تأثير الظهور
        generalFields.style.opacity = '0';
        generalFields.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            generalFields.style.opacity = '1';
            generalFields.style.transform = 'translateY(0)';
        }, 100);
    }
    
    function showAbsenceFields() {
        generalFields.classList.add('hidden');
        absenceFields.classList.remove('hidden');
        
        // تأثير الظهور
        absenceFields.style.opacity = '0';
        absenceFields.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            absenceFields.style.opacity = '1';
            absenceFields.style.transform = 'translateY(0)';
        }, 100);
    }
    
    function resetForm() {
        deductionForm.reset();
        
        // إزالة التحديدات
        deductionTypeOptions.forEach(opt => opt.classList.remove('selected'));
        absenceTypeOptions.forEach(opt => opt.classList.remove('selected'));
        employeeCards.forEach(card => card.classList.remove('selected'));
        
        // إخفاء الحقول
        generalFields.classList.add('hidden');
        absenceFields.classList.add('hidden');
        
        // إعادة تعيين المتغيرات
        selectedEmployeeId = null;
        selectedEmployeeName = '';
    }
    
    function loadDeductions() {
        const formData = new FormData();
        formData.append('action', 'get_deductions');
        
        fetch('deductions-management.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayDeductions(data.deductions);
            }
        })
        .catch(error => {
            console.error('خطأ في تحميل الخصومات:', error);
        });
    }
    
    function displayDeductions(deductions) {
        const deductionsList = document.getElementById('deductions-list');
        
        if (deductions.length === 0) {
            deductionsList.innerHTML = `
                <div class="text-center py-8">
                    <i class="fas fa-inbox text-gray-400 text-4xl mb-4"></i>
                    <p class="text-gray-400 text-lg">لا توجد خصومات مسجلة</p>
                </div>
            `;
            return;
        }
        
        deductionsList.innerHTML = deductions.map(deduction => {
            const deductionTypeIcon = deduction.deduction_type === 'general' ? 
                '<i class="fas fa-minus-circle text-orange-400"></i>' : 
                '<i class="fas fa-calendar-times text-red-400"></i>';
            
            const deductionTypeName = deduction.deduction_type === 'general' ? 'خصم عام' : 'غياب';
            
            const absenceInfo = deduction.deduction_type === 'absence' && deduction.absence_type ? 
                `<p class="text-gray-300 text-sm">نوع الغياب: ${getAbsenceTypeName(deduction.absence_type)}</p>` : '';
            
            const reasonInfo = deduction.reason ? 
                `<p class="text-gray-300 text-sm">السبب: ${deduction.reason}</p>` : '';
            
            return `
                <div class="deduction-item glass-card p-4 border border-white/20 rounded-lg hover:border-purple-400/50 transition-all duration-300 transform hover:scale-105">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-4 space-x-reverse">
                            <div class="text-2xl">${deductionTypeIcon}</div>
                            <div>
                                <h3 class="text-white font-semibold">${deduction.employee_name}</h3>
                                <p class="text-purple-200">${deductionTypeName}</p>
                                ${reasonInfo}
                                ${absenceInfo}
                                <p class="text-gray-400 text-sm">${formatDate(deduction.created_at)}</p>
                            </div>
                        </div>
                        <div class="text-left">
                            <p class="text-red-400 font-bold text-xl">${deduction.amount} ج.م</p>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
        
        // إضافة تأثيرات للعناصر الجديدة
        const items = deductionsList.querySelectorAll('.deduction-item');
        items.forEach((item, index) => {
            item.style.opacity = '0';
            item.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                item.style.opacity = '1';
                item.style.transform = 'translateY(0)';
            }, index * 100);
        });
    }
    
    function getAbsenceTypeName(type) {
        const types = {
            'half_day': 'نصف يوم',
            'full_day': 'يوم كامل',
            'multiple_days': 'عدة أيام'
        };
        return types[type] || type;
    }
    
    function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('ar-SA', {
            year: 'numeric',
            month: 'long',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }
    
    function showSuccessNotification(message) {
        const notification = successNotification;
        const messageElement = document.getElementById('success-message');
        
        messageElement.textContent = message;
        notification.style.transform = 'translateX(0)';
        
        setTimeout(() => {
            notification.style.transform = 'translateX(-100%)';
        }, 3000);
    }
    
    function showErrorNotification(message) {
        const notification = errorNotification;
        const messageElement = document.getElementById('error-message');
        
        messageElement.textContent = message;
        notification.style.transform = 'translateX(0)';
        
        setTimeout(() => {
            notification.style.transform = 'translateX(-100%)';
        }, 3000);
    }
    
    function updateDateTime() {
        const now = new Date();
        const timeElement = document.getElementById('current-time');
        
        if (timeElement) {
            timeElement.textContent = now.toLocaleString('ar-SA', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        }
    }
    
    function typeWriter() {
        const element = document.querySelector('.typing-effect');
        if (!element) return;
        
        const text = element.textContent;
        element.textContent = '';
        element.style.borderLeft = '2px solid #a855f7';
        
        let i = 0;
        const timer = setInterval(() => {
            element.textContent += text.charAt(i);
            i++;
            
            if (i >= text.length) {
                clearInterval(timer);
                setTimeout(() => {
                    element.style.borderLeft = 'none';
                }, 500);
            }
        }, 100);
    }
    
    function addCardAnimations() {
        // تأثيرات البطاقات
        const cards = document.querySelectorAll('.employee-card, .deduction-type-option, .absence-type-option');
        
        cards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px) scale(1.02)';
                this.style.boxShadow = '0 10px 25px rgba(168, 85, 247, 0.3)';
            });
            
            card.addEventListener('mouseleave', function() {
                if (!this.classList.contains('selected')) {
                    this.style.transform = 'translateY(0) scale(1)';
                    this.style.boxShadow = 'none';
                }
            });
        });
        
        // تأثيرات الحقول
        const inputs = document.querySelectorAll('.glass-input input, .glass-input');
        
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.style.borderColor = '#a855f7';
                this.style.boxShadow = '0 0 0 3px rgba(168, 85, 247, 0.1)';
            });
            
            input.addEventListener('blur', function() {
                this.style.borderColor = 'rgba(255, 255, 255, 0.2)';
                this.style.boxShadow = 'none';
            });
        });
    }
    
    // تأثيرات الجسيمات في الخلفية
    createParticles();
    
    function createParticles() {
        const particlesContainer = document.createElement('div');
        particlesContainer.className = 'fixed inset-0 pointer-events-none z-0';
        document.body.appendChild(particlesContainer);
        
        for (let i = 0; i < 50; i++) {
            const particle = document.createElement('div');
            particle.className = 'absolute w-1 h-1 bg-purple-400 rounded-full opacity-20';
            particle.style.left = Math.random() * 100 + '%';
            particle.style.top = Math.random() * 100 + '%';
            particle.style.animationDelay = Math.random() * 20 + 's';
            particle.style.animationDuration = (Math.random() * 10 + 10) + 's';
            particle.style.animation = 'float ' + particle.style.animationDuration + ' infinite linear';
            
            particlesContainer.appendChild(particle);
        }
    }
});

// CSS للتأثيرات
const style = document.createElement('style');
style.textContent = `
    .selected {
        border-color: #a855f7 !important;
        background: rgba(168, 85, 247, 0.1) !important;
        transform: translateY(-5px) scale(1.02) !important;
        box-shadow: 0 10px 25px rgba(168, 85, 247, 0.3) !important;
    }
    
    .glass-card {
        transition: all 0.3s ease;
    }
    
    .glass-input {
        transition: all 0.3s ease;
    }
    
    @keyframes float {
        0%, 100% {
            transform: translateY(0px) rotate(0deg);
        }
        50% {
            transform: translateY(-20px) rotate(180deg);
        }
    }
    
    .typing-effect {
        animation: blink 1s infinite;
    }
    
    @keyframes blink {
        0%, 50% {
            border-color: transparent;
        }
        51%, 100% {
            border-color: #a855f7;
        }
    }
`;
document.head.appendChild(style);