// إدارة العملاء - JavaScript

// متغيرات عامة
let searchTimeout = null;
let isLoading = false;
let allClients = [];

// تهيئة الصفحة
document.addEventListener('DOMContentLoaded', function() {
    initializeEventListeners();
    createParticleEffect();
    animatePageElements();
    typeWriterEffect();
    loadAllClients();
});

// تهيئة مستمعي الأحداث
function initializeEventListeners() {
    // شريط البحث
    const searchInput = document.getElementById('searchInput');
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            performSearch();
        }, 300);
    });
    
    // مرشحات
    document.getElementById('serviceStatusFilter').addEventListener('change', performSearch);
    document.getElementById('paymentStatusFilter').addEventListener('change', performSearch);
    
    // بطاقات العملاء
    document.querySelectorAll('.client-card').forEach(card => {
        // تأثيرات التمرير
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px) scale(1.02)';
            this.style.boxShadow = '0 20px 40px rgba(147, 51, 234, 0.3)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
            this.style.boxShadow = 'none';
        });
        
        // النقر على البطاقة
        card.addEventListener('click', function() {
            const clientId = this.dataset.clientId;
            showClientDetails(clientId);
        });
    });
    
    // تأثيرات الحقول
    document.querySelectorAll('input, select').forEach(element => {
        element.addEventListener('focus', function() {
            this.style.transform = 'scale(1.02)';
            this.style.boxShadow = '0 0 20px rgba(168, 85, 247, 0.3)';
        });
        
        element.addEventListener('blur', function() {
            this.style.transform = 'scale(1)';
            this.style.boxShadow = 'none';
        });
    });
}

// تحميل جميع العملاء
function loadAllClients() {
    const clientCards = document.querySelectorAll('.client-card');
    allClients = Array.from(clientCards).map(card => {
        return {
            element: card,
            id: card.dataset.clientId,
            name: card.querySelector('h3').textContent.toLowerCase(),
            serviceStatus: card.querySelector('.status-badge').textContent.includes('نشطة') ? 'active' : 'expired',
            paymentStatus: getPaymentStatusFromCard(card)
        };
    });
}

// استخراج حالة الدفع من البطاقة
function getPaymentStatusFromCard(card) {
    const paymentText = card.querySelector('.text-green-300, .text-yellow-300, .text-red-300');
    if (!paymentText) return 'unpaid';
    
    const text = paymentText.textContent;
    if (text.includes('مدفوع بالكامل')) return 'paid_full';
    if (text.includes('مدفوع جزئياً')) return 'partial';
    return 'unpaid';
}

// تنفيذ البحث والتصفية
function performSearch() {
    if (isLoading) return;
    
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    const serviceStatus = document.getElementById('serviceStatusFilter').value;
    const paymentStatus = document.getElementById('paymentStatusFilter').value;
    
    // إخفاء جميع البطاقات أولاً
    const allCards = document.querySelectorAll('.client-card');
    allCards.forEach(card => {
        card.style.display = 'none';
    });
    
    // تصفية العملاء
    let filteredClients = allClients.filter(client => {
        // فلترة النص
        const matchesSearch = !searchTerm || client.name.includes(searchTerm);
        
        // فلترة حالة الخدمة
        const matchesServiceStatus = !serviceStatus || 
            (serviceStatus === 'active' && client.serviceStatus === 'active') ||
            (serviceStatus === 'expired' && client.serviceStatus === 'expired');
        
        // فلترة حالة الدفع
        const matchesPaymentStatus = !paymentStatus || 
            (paymentStatus === 'paid_full' && client.paymentStatus === 'paid_full') ||
            (paymentStatus === 'partial' && client.paymentStatus === 'partial') ||
            (paymentStatus === 'unpaid' && client.paymentStatus === 'unpaid');
        
        return matchesSearch && matchesServiceStatus && matchesPaymentStatus;
    });
    
    // إظهار النتائج المفلترة
    if (filteredClients.length > 0) {
        filteredClients.forEach((client, index) => {
            setTimeout(() => {
                client.element.style.display = 'block';
                client.element.style.opacity = '0';
                client.element.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    client.element.style.transition = 'all 0.4s ease-out';
                    client.element.style.opacity = '1';
                    client.element.style.transform = 'translateY(0)';
                }, 50);
            }, index * 100);
        });
        
        document.getElementById('noResults').classList.add('hidden');
    } else {
        // إظهار رسالة عدم وجود نتائج
        document.getElementById('noResults').classList.remove('hidden');
        document.getElementById('noResults').style.opacity = '0';
        document.getElementById('noResults').style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            document.getElementById('noResults').style.transition = 'all 0.4s ease-out';
            document.getElementById('noResults').style.opacity = '1';
            document.getElementById('noResults').style.transform = 'translateY(0)';
        }, 100);
    }
    
    // تحديث عداد النتائج
    updateResultsCount(filteredClients.length);
}

// تحديث عداد النتائج
function updateResultsCount(count) {
    // يمكن إضافة عداد للنتائج في المستقبل
    console.log(`تم العثور على ${count} عميل`);
}

// عرض تفاصيل العميل
function showClientDetails(clientId) {
    // تأثير النقر
    const card = document.querySelector(`[data-client-id="${clientId}"]`);
    card.style.transition = 'all 0.2s ease-out';
    card.style.transform = 'scale(0.98)';
    
    setTimeout(() => {
        card.style.transform = 'scale(1)';
    }, 200);
    
    // يمكن إضافة نافذة منبثقة لتفاصيل العميل في المستقبل
    showNotification(`تم النقر على العميل رقم ${clientId}`);
}

// إظهار الإشعارات
function showNotification(message, type = 'success') {
    const notification = document.getElementById('notification');
    const notificationText = document.getElementById('notificationText');
    
    notificationText.textContent = message;
    
    // تغيير لون الإشعار حسب النوع
    notification.className = `fixed top-4 left-1/2 transform -translate-x-1/2 backdrop-blur-sm text-white px-6 py-3 rounded-lg shadow-lg z-50`;
    
    if (type === 'error') {
        notification.classList.add('bg-red-500/90');
        notification.querySelector('i').className = 'fas fa-exclamation-circle ml-2';
    } else {
        notification.classList.add('bg-green-500/90');
        notification.querySelector('i').className = 'fas fa-check-circle ml-2';
    }
    
    // إظهار الإشعار
    notification.classList.remove('hidden');
    notification.style.opacity = '0';
    notification.style.transform = 'translate(-50%, -20px)';
    
    setTimeout(() => {
        notification.style.transition = 'all 0.3s ease-out';
        notification.style.opacity = '1';
        notification.style.transform = 'translate(-50%, 0)';
    }, 10);
    
    // إخفاء الإشعار
    setTimeout(() => {
        notification.style.transition = 'all 0.3s ease-in';
        notification.style.opacity = '0';
        notification.style.transform = 'translate(-50%, -20px)';
        
        setTimeout(() => {
            notification.classList.add('hidden');
        }, 300);
    }, 3000);
}

// إظهار/إخفاء شاشة التحميل
function showLoading() {
    const overlay = document.getElementById('loadingOverlay');
    overlay.classList.remove('hidden');
    overlay.style.opacity = '0';
    
    setTimeout(() => {
        overlay.style.transition = 'opacity 0.3s ease-out';
        overlay.style.opacity = '1';
    }, 10);
}

function hideLoading() {
    const overlay = document.getElementById('loadingOverlay');
    overlay.style.transition = 'opacity 0.3s ease-in';
    overlay.style.opacity = '0';
    
    setTimeout(() => {
        overlay.classList.add('hidden');
    }, 300);
}

// تأثير الكتابة المتحركة
function typeWriterEffect() {
    const title = document.getElementById('page-title');
    const text = title.textContent;
    title.textContent = '';
    title.style.borderLeft = '2px solid #a855f7';
    
    let i = 0;
    const timer = setInterval(() => {
        title.textContent += text.charAt(i);
        i++;
        
        if (i >= text.length) {
            clearInterval(timer);
            setTimeout(() => {
                title.style.borderLeft = 'none';
            }, 500);
        }
    }, 100);
}

// تحريك عناصر الصفحة
function animatePageElements() {
    // تحريك بطاقات الإحصائيات
    const statsCards = document.querySelectorAll('.grid > div');
    statsCards.forEach((card, index) => {
        if (card.querySelector('.text-3xl')) { // التأكد من أنها بطاقة إحصائية
            card.style.opacity = '0';
            card.style.transform = 'translateY(30px)';
            
            setTimeout(() => {
                card.style.transition = 'all 0.6s ease-out';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 100);
        }
    });
    
    // تحريك قسم البحث
    const searchSection = document.querySelector('.search-container');
    if (searchSection) {
        searchSection.style.opacity = '0';
        searchSection.style.transform = 'translateY(30px)';
        
        setTimeout(() => {
            searchSection.style.transition = 'all 0.6s ease-out';
            searchSection.style.opacity = '1';
            searchSection.style.transform = 'translateY(0)';
        }, 400);
    }
    
    // تحريك بطاقات العملاء
    const clientCards = document.querySelectorAll('.client-card');
    clientCards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(30px)';
        
        setTimeout(() => {
            card.style.transition = 'all 0.6s ease-out';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, 600 + (index * 50));
    });
}

// تأثير الجسيمات في الخلفية
function createParticleEffect() {
    const particleContainer = document.createElement('div');
    particleContainer.className = 'fixed inset-0 pointer-events-none z-10';
    document.body.appendChild(particleContainer);
    
    for (let i = 0; i < 30; i++) {
        const particle = document.createElement('div');
        particle.className = 'absolute w-1 h-1 bg-purple-400/20 rounded-full';
        particle.style.left = Math.random() * 100 + '%';
        particle.style.top = Math.random() * 100 + '%';
        particle.style.animationDelay = Math.random() * 20 + 's';
        particle.style.animation = 'float 25s infinite linear';
        
        particleContainer.appendChild(particle);
    }
}

// تحديث البيانات كل 30 ثانية
setInterval(() => {
    if (!isLoading) {
        // يمكن إضافة تحديث تلقائي للبيانات هنا
        console.log('تحديث البيانات...');
    }
}, 30000);

// إضافة تأثيرات CSS للحركة
const style = document.createElement('style');
style.textContent = `
    @keyframes float {
        0% {
            transform: translateY(100vh) rotate(0deg);
            opacity: 0;
        }
        10% {
            opacity: 1;
        }
        90% {
            opacity: 1;
        }
        100% {
            transform: translateY(-100vh) rotate(360deg);
            opacity: 0;
        }
    }
    
    .client-card {
        transition: all 0.3s ease-out;
    }
    
    .client-card:hover {
        transform: translateY(-5px) scale(1.02);
        box-shadow: 0 20px 40px rgba(147, 51, 234, 0.3);
    }
    
    input:focus, select:focus {
        transform: scale(1.02);
        box-shadow: 0 0 20px rgba(168, 85, 247, 0.3);
    }
    
    .status-badge {
        animation: pulse 2s infinite;
    }
    
    @keyframes pulse {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.8; }
    }
    
    .search-container::before {
        animation: shimmer 3s ease-in-out infinite;
    }
    
    @keyframes shimmer {
        0%, 100% { opacity: 0.1; }
        50% { opacity: 0.2; }
    }
    
    /* تأثيرات شريط التقدم */
    .client-card .bg-gradient-to-r {
        animation: progressGlow 2s ease-in-out infinite alternate;
    }
    
    @keyframes progressGlow {
        from { box-shadow: 0 0 5px rgba(147, 51, 234, 0.5); }
        to { box-shadow: 0 0 15px rgba(147, 51, 234, 0.8); }
    }
`;
document.head.appendChild(style);

// معالجة الأخطاء العامة
window.addEventListener('error', function(e) {
    console.error('خطأ في JavaScript:', e.error);
    showNotification('حدث خطأ غير متوقع', 'error');
});

// تحسين الأداء - تأخير تحميل الصور
function lazyLoadImages() {
    const images = document.querySelectorAll('img[data-src]');
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                img.src = img.dataset.src;
                img.removeAttribute('data-src');
                imageObserver.unobserve(img);
            }
        });
    });
    
    images.forEach(img => imageObserver.observe(img));
}

// تهيئة تحميل الصور المؤجل
if ('IntersectionObserver' in window) {
    lazyLoadImages();
}