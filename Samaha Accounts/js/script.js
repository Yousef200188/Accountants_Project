// متغيرات العناصر
const loginForm = document.getElementById('loginForm');
const loginBtn = document.getElementById('loginBtn');
const preloader = document.getElementById('preloader');
const progressBar = document.getElementById('progressBar');
const statusText = document.getElementById('statusText');
const usernameInput = document.getElementById('username');
const passwordInput = document.getElementById('password');
const btnText = document.getElementById('btnText');

// رسائل التحميل
const loadingMessages = [
    'جاري التحقق من بياناتك...',
    'جاري التحقق من قاعدة البيانات...',
    '✅ تم تسجيل الدخول بنجاح، يتم تحويلك الآن...'
];

// تأثير التحميل التدريجي
function showPreloader() {
    preloader.classList.remove('hidden');
    loginBtn.classList.add('loading');
    btnText.style.opacity = '0.5';
    
    let currentStep = 0;
    let progress = 0;
    
    const interval = setInterval(() => {
        if (currentStep < loadingMessages.length) {
            statusText.textContent = loadingMessages[currentStep];
            
            // تحديث شريط التقدم
            const targetProgress = ((currentStep + 1) / loadingMessages.length) * 100;
            
            const progressInterval = setInterval(() => {
                progress += 2;
                progressBar.style.width = progress + '%';
                
                if (progress >= targetProgress) {
                    clearInterval(progressInterval);
                    currentStep++;
                    
                    if (currentStep === loadingMessages.length) {
                        clearInterval(interval);
                    }
                }
            }, 50);
        }
    }, 1500);
}

// معالجة نجاح تسجيل الدخول
function handleLoginSuccess(role) {
    // تأثير النجاح
    loginBtn.classList.add('success-button');
    btnText.textContent = '✅ تم تسجيل الدخول بنجاح';
    
    // التحويل حسب نوع المستخدم
    setTimeout(() => {
        if (role === 'admin') {
            window.location.href = '/pages/admin-dashboard.php';
        } else {
            window.location.href = '/pages/employee-dashboard.php';
        }
    }, 1500);
}

// معالجة خطأ تسجيل الدخول
function handleLoginError(message) {
    preloader.classList.add('hidden');
    loginBtn.classList.remove('loading');
    btnText.style.opacity = '1';
    btnText.textContent = 'تسجيل الدخول';
    
    // إظهار رسالة خطأ
    statusText.textContent = '❌ ' + message;
    statusText.style.color = '#ff6b6b';
    statusText.classList.remove('hidden');
    
    // إخفاء رسالة الخطأ بعد 3 ثوان
    setTimeout(() => {
        statusText.classList.add('hidden');
        statusText.style.color = 'rgba(255, 255, 255, 0.9)';
    }, 3000);
    
    // تأثير اهتزاز للكارت
    const loginCard = document.querySelector('.glass-card');
    loginCard.style.animation = 'shake 0.5s ease-in-out';
    
    setTimeout(() => {
        loginCard.style.animation = '';
    }, 500);
}

// معالجة إرسال النموذج
loginForm.addEventListener('submit', function(e) {
    e.preventDefault();
    
    const username = usernameInput.value.trim();
    const password = passwordInput.value.trim();
    
    // التحقق من صحة البيانات
    if (!username || !password) {
        handleLoginError('يرجى إدخال اسم المستخدم وكلمة المرور');
        return;
    }
    
    // بدء عملية التحميل
    showPreloader();
    
    // إرسال البيانات عبر AJAX
    const formData = new FormData();
    formData.append('username', username);
    formData.append('password', password);
    formData.append('ajax', '1');
    
    fetch('index.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            handleLoginSuccess(data.role);
        } else {
            handleLoginError(data.message || 'حدث خطأ غير متوقع');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        handleLoginError('خطأ في الاتصال بالخادم');
    });
});

// تأثيرات إضافية للحقول
usernameInput.addEventListener('focus', function() {
    this.parentElement.classList.add('focused');
});

usernameInput.addEventListener('blur', function() {
    if (!this.value) {
        this.parentElement.classList.remove('focused');
    }
});

passwordInput.addEventListener('focus', function() {
    this.parentElement.classList.add('focused');
});

passwordInput.addEventListener('blur', function() {
    if (!this.value) {
        this.parentElement.classList.remove('focused');
    }
});

// تأثير الكتابة للنص الترحيبي
function typeWriter(element, text, speed = 100) {
    let i = 0;
    element.innerHTML = '';
    
    function type() {
        if (i < text.length) {
            element.innerHTML += text.charAt(i);
            i++;
            setTimeout(type, speed);
        }
    }
    
    type();
}

// تشغيل تأثير الكتابة عند تحميل الصفحة
window.addEventListener('load', function() {
    const welcomeText = document.querySelector('.welcome-text');
    if (welcomeText) {
        typeWriter(welcomeText, 'مرحباً بك في نظام سماحة', 150);
    }
});

// تأثيرات الجسيمات (اختيارية)
function createParticle() {
    const particle = document.createElement('div');
    particle.className = 'particle';
    particle.style.left = Math.random() * 100 + 'vw';
    particle.style.animationDuration = Math.random() * 3 + 2 + 's';
    particle.style.opacity = Math.random();
    document.body.appendChild(particle);
    
    setTimeout(() => {
        particle.remove();
    }, 5000);
}

// إنشاء جسيمات بشكل دوري
setInterval(createParticle, 300);