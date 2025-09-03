// متغيرات عامة
const serviceForm = document.getElementById('serviceForm');
const notification = document.getElementById('notification');
// معالجة إرسال النموذج
serviceForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const formData = new FormData(serviceForm);
    
    // التحقق من البيانات المطلوبة
    if (!formData.get('service_name').trim()) {
        showNotification('يرجى إدخال اسم الخدمة', 'error');
        return;
    }
    
    try {
        const response = await fetch('services-management.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        if (result.success) {
            showNotification(result.message, 'success');
            serviceForm.reset();
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            showNotification(result.message || 'حدث خطأ غير متوقع', 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('حدث خطأ في الاتصال', 'error');
    }
});


// حذف خدمة
async function deleteService(serviceId) {
    if (!confirm('هل أنت متأكد من حذف هذه الخدمة؟')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'delete_service');
    formData.append('service_id', serviceId);
    
    try {
        const response = await fetch('services-management.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification(result.message, 'success');
            // إزالة البطاقة مع الأنيميشن
            const card = document.querySelector(`[onclick="deleteService(${serviceId})"]`).closest('.service-card');
            if (card) {
                card.style.transform = 'scale(0)';
                card.style.opacity = '0';
                setTimeout(() => {
                    card.remove();
                    // التحقق من وجود خدمات أخرى
                    checkEmptyServices();
                }, 300);
            }
        } else {
            showNotification(result.message || 'حدث خطأ في الحذف', 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('حدث خطأ في الاتصال', 'error');
    }
}

// التحقق من وجود خدمات وإظهار رسالة فارغة إذا لزم الأمر
function checkEmptyServices() {
    const serviceCards = document.querySelectorAll('.service-card');
    const servicesContainer = document.querySelector('.glass-card:last-child');
    
    if (serviceCards.length === 0) {
        const emptyMessage = `
            <div class="text-center py-12">
                <i class="fas fa-inbox text-6xl text-gray-400 mb-4"></i>
                <p class="text-gray-400 text-lg">لا توجد خدمات مضافة حتى الآن</p>
                <p class="text-gray-500">ابدأ بإضافة خدمة جديدة من الأعلى</p>
            </div>
        `;
        
        const gridContainer = servicesContainer.querySelector('.grid');
        if (gridContainer) {
            gridContainer.innerHTML = emptyMessage;
            gridContainer.classList.remove('grid', 'grid-cols-1', 'md:grid-cols-2', 'lg:grid-cols-3', 'xl:grid-cols-4', 'gap-6');
        }
    }
}

// إظهار رسائل التنبيه
function showNotification(message, type = 'info') {
    const notificationText = document.getElementById('notificationText');
    notificationText.textContent = message;
    
    // إزالة الألوان السابقة
    notification.querySelector('.glass-card').classList.remove('border-green-500', 'border-red-500', 'border-blue-500');
    
    // إضافة اللون المناسب
    if (type === 'success') {
        notification.querySelector('.glass-card').classList.add('border-green-500');
    } else if (type === 'error') {
        notification.querySelector('.glass-card').classList.add('border-red-500');
    } else {
        notification.querySelector('.glass-card').classList.add('border-blue-500');
    }
    
    // إظهار التنبيه
    notification.classList.remove('hidden');
    
    // إخفاء التنبيه بعد 3 ثوان
    setTimeout(() => {
        notification.classList.add('hidden');
    }, 3000);
}

// تأثيرات إضافية عند تحميل الصفحة
document.addEventListener('DOMContentLoaded', () => {
    // تأثير الظهور التدريجي للبطاقات
    const cards = document.querySelectorAll('.service-card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            card.style.transition = 'all 0.5s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 100);
    });
    
    // تأثير التركيز على حقول الإدخال
    const inputs = document.querySelectorAll('.glass-input');
    inputs.forEach(input => {
        input.addEventListener('focus', () => {
            input.style.transform = 'scale(1.02)';
            input.style.boxShadow = '0 0 20px rgba(147, 51, 234, 0.3)';
        });
        
        input.addEventListener('blur', () => {
            input.style.transform = 'scale(1)';
            input.style.boxShadow = 'none';
        });
    });
    
    // تأثير التمرير للأزرار
    const buttons = document.querySelectorAll('.glass-button, button');
    buttons.forEach(button => {
        button.addEventListener('mouseenter', () => {
            button.style.transform = 'scale(1.05)';
        });
        
        button.addEventListener('mouseleave', () => {
            button.style.transform = 'scale(1)';
        });
    });
    
    // تأثير الكتابة للعنوان
    const title = document.querySelector('h1');
    if (title) {
        const originalText = title.textContent;
        typeWriter(title, originalText, 80);
    }
});

// تأثير الكتابة محسن للأداء
function typeWriter(element, text, speed = 80) {
    let i = 0;
    element.innerHTML = '';
    element.style.willChange = 'contents';
    
    function type() {
        if (i < text.length) {
            element.innerHTML += text.charAt(i);
            i++;
            setTimeout(type, speed);
        } else {
            element.style.willChange = 'auto';
        }
    }
    
    type();
}

// تأثيرات إضافية للتفاعل محسنة للأداء
let isMouseMoveThrottled = false;
document.addEventListener('mousemove', (e) => {
    if (isMouseMoveThrottled) return;
    isMouseMoveThrottled = true;
    
    requestAnimationFrame(() => {
        const cards = document.querySelectorAll('.service-card');
        
        cards.forEach(card => {
            const rect = card.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            
            if (x >= 0 && x <= rect.width && y >= 0 && y <= rect.height) {
                const centerX = rect.width / 2;
                const centerY = rect.height / 2;
                const rotateX = (y - centerY) / 15;
                const rotateY = (centerX - x) / 15;
                
                card.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale(1.02) translateZ(0)`;
            } else {
                card.style.transform = 'perspective(1000px) rotateX(0deg) rotateY(0deg) scale(1) translateZ(0)';
            }
        });
        
        isMouseMoveThrottled = false;
    });
});

// إضافة تأثيرات الجسيمات للخلفية محسن للأداء
function createParticles() {
    const particlesContainer = document.createElement('div');
    particlesContainer.className = 'fixed inset-0 pointer-events-none z-0';
    document.body.appendChild(particlesContainer);
    
    // تقليل عدد الجسيمات لتحسين الأداء
    for (let i = 0; i < 20; i++) {
        const particle = document.createElement('div');
        particle.className = 'absolute w-1 h-1 bg-purple-400 rounded-full opacity-15';
        particle.style.left = Math.random() * 100 + '%';
        particle.style.top = Math.random() * 100 + '%';
        particle.style.animationDelay = Math.random() * 5 + 's';
        particle.style.animation = 'float 8s infinite linear';
        particle.style.willChange = 'transform';
        particle.style.transform = 'translateZ(0)';
        
        particlesContainer.appendChild(particle);
    }
}

// تشغيل تأثير الجسيمات
createParticles();