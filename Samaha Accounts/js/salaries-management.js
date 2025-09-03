// إدارة الرواتب والعمولات - JavaScript

// متغيرات عامة
let currentEmployeeId = null;
let isLoading = false;

// تهيئة الصفحة
document.addEventListener('DOMContentLoaded', function() {
    initializeEventListeners();
    createParticleEffect();
    animatePageElements();
    typeWriterEffect();
});

// تهيئة مستمعي الأحداث
function initializeEventListeners() {
    // بطاقات الموظفين
    document.querySelectorAll('.employee-card').forEach(card => {
        card.addEventListener('click', function() {
            const employeeId = this.dataset.employeeId;
            openEmployeeModal(employeeId);
        });
        
        // تأثيرات التمرير
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px) scale(1.02)';
            this.style.boxShadow = '0 20px 40px rgba(147, 51, 234, 0.3)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
            this.style.boxShadow = 'none';
        });
    });
    
    // إغلاق النافذة المنبثقة
    document.getElementById('closeModal').addEventListener('click', closeEmployeeModal);
    document.getElementById('employeeModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeEmployeeModal();
        }
    });
    
    // أزرار الحفظ
    document.getElementById('updateSalary').addEventListener('click', updateSalary);
    document.getElementById('updateCommission').addEventListener('click', updateCommission);
    document.getElementById('addBonusRule').addEventListener('click', addBonusRule);
    
    // حساب الراتب التلقائي
    document.getElementById('monthlySalary').addEventListener('input', function() {
        if (this.value && !document.getElementById('weeklySalary').value) {
            document.getElementById('weeklySalary').value = (this.value / 4).toFixed(2);
        }
    });
    
    document.getElementById('weeklySalary').addEventListener('input', function() {
        if (this.value && !document.getElementById('monthlySalary').value) {
            document.getElementById('monthlySalary').value = (this.value * 4).toFixed(2);
        }
    });
    
    // حذف قواعد المكافآت
    document.querySelectorAll('.delete-bonus-rule').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            const ruleId = this.dataset.ruleId;
            deleteBonusRule(ruleId);
        });
    });
    
    // تأثيرات الأزرار
    document.querySelectorAll('button').forEach(btn => {
        btn.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px)';
            this.style.boxShadow = '0 10px 20px rgba(0, 0, 0, 0.3)';
        });
        
        btn.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
            this.style.boxShadow = 'none';
        });
    });
}

// فتح نافذة تعديل الموظف
function openEmployeeModal(employeeId) {
    currentEmployeeId = employeeId;
    const card = document.querySelector(`[data-employee-id="${employeeId}"]`);
    const employeeName = card.querySelector('h3').textContent;
    
    // تحديث عنوان النافذة
    document.getElementById('modalTitle').textContent = `تعديل بيانات ${employeeName}`;
    document.getElementById('employeeId').value = employeeId;
    
    // جلب البيانات الحالية
    loadEmployeeData(employeeId);
    
    // إظهار النافذة مع تأثير
    const modal = document.getElementById('employeeModal');
    modal.classList.remove('hidden');
    modal.style.opacity = '0';
    modal.style.transform = 'scale(0.9)';
    
    setTimeout(() => {
        modal.style.transition = 'all 0.3s ease-out';
        modal.style.opacity = '1';
        modal.style.transform = 'scale(1)';
    }, 10);
}

// إغلاق نافذة تعديل الموظف
function closeEmployeeModal() {
    const modal = document.getElementById('employeeModal');
    modal.style.transition = 'all 0.3s ease-in';
    modal.style.opacity = '0';
    modal.style.transform = 'scale(0.9)';
    
    setTimeout(() => {
        modal.classList.add('hidden');
        currentEmployeeId = null;
        clearForm();
    }, 300);
}

// تحميل بيانات الموظف
function loadEmployeeData(employeeId) {
    const card = document.querySelector(`[data-employee-id="${employeeId}"]`);
    
    // استخراج البيانات من البطاقة
    const salaryInfo = card.querySelectorAll('.text-green-300, .text-blue-300, .text-yellow-300');
    
    if (salaryInfo[0]) {
        const monthlyText = salaryInfo[0].textContent.replace(/[^0-9]/g, '');
        document.getElementById('monthlySalary').value = monthlyText || '';
    }
    
    if (salaryInfo[1]) {
        const weeklyText = salaryInfo[1].textContent.replace(/[^0-9]/g, '');
        document.getElementById('weeklySalary').value = weeklyText || '';
    }
    
    if (salaryInfo[2]) {
        const commissionText = salaryInfo[2].textContent;
        if (commissionText.includes('%')) {
            document.getElementById('commissionType').value = 'percentage';
            document.getElementById('commissionValue').value = commissionText.replace(/[^0-9]/g, '');
        } else {
            document.getElementById('commissionType').value = 'fixed';
            document.getElementById('commissionValue').value = commissionText.replace(/[^0-9]/g, '');
        }
    }
}

// تحديث الراتب
function updateSalary() {
    if (isLoading) return;
    
    const monthlySalary = document.getElementById('monthlySalary').value;
    const weeklySalary = document.getElementById('weeklySalary').value;
    
    if (!monthlySalary && !weeklySalary) {
        showNotification('يرجى إدخال راتب شهري أو أسبوعي', 'error');
        return;
    }
    
    isLoading = true;
    const btn = document.getElementById('updateSalary');
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin ml-2"></i>جاري الحفظ...';
    btn.disabled = true;
    
    const formData = new FormData();
    formData.append('action', 'update_salary');
    formData.append('employee_id', currentEmployeeId);
    formData.append('monthly_salary', monthlySalary);
    formData.append('weekly_salary', weeklySalary);
    
    fetch('salaries-management.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('تم تحديث الراتب بنجاح');
            updateEmployeeCard(currentEmployeeId, 'salary', data);
            
            // تحديث القيم المحسوبة
            document.getElementById('monthlySalary').value = data.monthly_salary;
            document.getElementById('weeklySalary').value = data.weekly_salary;
        } else {
            showNotification('حدث خطأ أثناء التحديث', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('حدث خطأ في الاتصال', 'error');
    })
    .finally(() => {
        isLoading = false;
        btn.innerHTML = originalText;
        btn.disabled = false;
    });
}

// تحديث العمولة
function updateCommission() {
    if (isLoading) return;
    
    const commissionType = document.getElementById('commissionType').value;
    const commissionValue = document.getElementById('commissionValue').value;
    
    if (!commissionValue) {
        showNotification('يرجى إدخال قيمة العمولة', 'error');
        return;
    }
    
    isLoading = true;
    const btn = document.getElementById('updateCommission');
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin ml-2"></i>جاري الحفظ...';
    btn.disabled = true;
    
    const formData = new FormData();
    formData.append('action', 'update_commission');
    formData.append('employee_id', currentEmployeeId);
    formData.append('commission_type', commissionType);
    formData.append('commission_value', commissionValue);
    
    fetch('salaries-management.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('تم تحديث العمولة بنجاح');
            updateEmployeeCard(currentEmployeeId, 'commission', {
                type: commissionType,
                value: commissionValue
            });
        } else {
            showNotification('حدث خطأ أثناء التحديث', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('حدث خطأ في الاتصال', 'error');
    })
    .finally(() => {
        isLoading = false;
        btn.innerHTML = originalText;
        btn.disabled = false;
    });
}

// إضافة قاعدة مكافأة
function addBonusRule() {
    if (isLoading) return;
    
    const conditionValue = document.getElementById('conditionValue').value;
    const bonusAmount = document.getElementById('bonusAmount').value;
    
    if (!conditionValue || !bonusAmount) {
        showNotification('يرجى إدخال جميع بيانات المكافأة', 'error');
        return;
    }
    
    isLoading = true;
    const btn = document.getElementById('addBonusRule');
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin ml-2"></i>جاري الإضافة...';
    btn.disabled = true;
    
    const formData = new FormData();
    formData.append('action', 'add_bonus_rule');
    formData.append('employee_id', currentEmployeeId);
    formData.append('condition_type', 'income_greater_than');
    formData.append('condition_value', conditionValue);
    formData.append('bonus_amount', bonusAmount);
    
    fetch('salaries-management.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('تم إضافة قاعدة المكافأة بنجاح');
            document.getElementById('conditionValue').value = '';
            document.getElementById('bonusAmount').value = '';
            
            // إعادة تحميل الصفحة لإظهار القاعدة الجديدة
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            showNotification('حدث خطأ أثناء الإضافة', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('حدث خطأ في الاتصال', 'error');
    })
    .finally(() => {
        isLoading = false;
        btn.innerHTML = originalText;
        btn.disabled = false;
    });
}

// حذف قاعدة مكافأة
function deleteBonusRule(ruleId) {
    if (!confirm('هل أنت متأكد من حذف هذه القاعدة؟')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'delete_bonus_rule');
    formData.append('rule_id', ruleId);
    
    fetch('salaries-management.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        console.log(data);
        if (data.success) {
            showNotification('تم حذف القاعدة بنجاح');
            
            // إخفاء العنصر مع تأثير
            const ruleElement = document.querySelector(`[data-rule-id="${ruleId}"]`).closest('.bg-white\\/5');
            ruleElement.style.transition = 'all 0.3s ease-out';
            ruleElement.style.opacity = '0';
            ruleElement.style.transform = 'scale(0.8)';
            
            setTimeout(() => {
                ruleElement.remove();
            }, 300);
        } else {
            showNotification('حدث خطأ أثناء الحذف', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('حدث خطأ في الاتصال', 'error');
    });
}

// تحديث بطاقة الموظف
function updateEmployeeCard(employeeId, type, data) {
    const card = document.querySelector(`[data-employee-id="${employeeId}"]`);
    
    if (type === 'salary') {
        const salaryElements = card.querySelectorAll('.text-green-300, .text-blue-300');
        if (salaryElements[0]) {
            salaryElements[0].textContent = `${Number(data.monthly_salary).toLocaleString()} ج.م`;
        }
        if (salaryElements[1]) {
            salaryElements[1].textContent = `${Number(data.weekly_salary).toLocaleString()} ج.م`;
        }
    } else if (type === 'commission') {
        const commissionElement = card.querySelector('.text-yellow-300');
        if (commissionElement) {
            if (data.type === 'percentage') {
                commissionElement.textContent = `${data.value}%`;
            } else {
                commissionElement.textContent = `${Number(data.value).toLocaleString()} ج.م`;
            }
        }
    }
    
    // تأثير تحديث البطاقة
    card.style.transition = 'all 0.3s ease-out';
    card.style.transform = 'scale(1.05)';
    card.style.boxShadow = '0 20px 40px rgba(34, 197, 94, 0.3)';
    
    setTimeout(() => {
        card.style.transform = 'scale(1)';
        card.style.boxShadow = 'none';
    }, 300);
}

// مسح النموذج
function clearForm() {
    document.getElementById('monthlySalary').value = '';
    document.getElementById('weeklySalary').value = '';
    document.getElementById('commissionType').value = 'fixed';
    document.getElementById('commissionValue').value = '';
    document.getElementById('conditionValue').value = '';
    document.getElementById('bonusAmount').value = '';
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
    // تحريك البطاقات
    const cards = document.querySelectorAll('.employee-card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(30px)';
        
        setTimeout(() => {
            card.style.transition = 'all 0.6s ease-out';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 100);
    });
    
    // تحريك قسم المكافآت
    const bonusSection = document.querySelector('.bg-white\/10.backdrop-blur-md');
    if (bonusSection) {
        bonusSection.style.opacity = '0';
        bonusSection.style.transform = 'translateY(30px)';
        
        setTimeout(() => {
            bonusSection.style.transition = 'all 0.6s ease-out';
            bonusSection.style.opacity = '1';
            bonusSection.style.transform = 'translateY(0)';
        }, cards.length * 100 + 200);
    }
}

// تأثير الجسيمات في الخلفية
function createParticleEffect() {
    const particleContainer = document.createElement('div');
    particleContainer.className = 'fixed inset-0 pointer-events-none z-10';
    document.body.appendChild(particleContainer);
    
    for (let i = 0; i < 50; i++) {
        const particle = document.createElement('div');
        particle.className = 'absolute w-1 h-1 bg-purple-400/30 rounded-full';
        particle.style.left = Math.random() * 100 + '%';
        particle.style.top = Math.random() * 100 + '%';
        particle.style.animationDelay = Math.random() * 20 + 's';
        particle.style.animation = 'float 20s infinite linear';
        
        particleContainer.appendChild(particle);
    }
}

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
    
    .employee-card {
        transition: all 0.3s ease-out;
    }
    
    .employee-card:hover {
        transform: translateY(-5px) scale(1.02);
        box-shadow: 0 20px 40px rgba(147, 51, 234, 0.3);
    }
    
    button {
        transition: all 0.3s ease-out;
    }
    
    button:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.3);
    }
    
    input:focus, select:focus {
        transform: scale(1.02);
        box-shadow: 0 0 20px rgba(168, 85, 247, 0.3);
    }
`;
document.head.appendChild(style);