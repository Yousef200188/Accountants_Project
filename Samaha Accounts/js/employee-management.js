// متغيرات عامة
const modal = document.getElementById('employeeModal');
const modalContent = document.getElementById('modalContent');
const addEmployeeBtn = document.getElementById('addEmployeeBtn');
const closeModal = document.getElementById('closeModal');
const cancelBtn = document.getElementById('cancelBtn');
const employeeForm = document.getElementById('employeeForm');
const notification = document.getElementById('notification');

// فتح النافذة المنبثقة لإضافة موظف جديد
addEmployeeBtn.addEventListener('click', () => {
    openModal('add');
});

// إغلاق النافذة المنبثقة
closeModal.addEventListener('click', closeModalHandler);
cancelBtn.addEventListener('click', closeModalHandler);

// إغلاق النافذة عند النقر خارجها
modal.addEventListener('click', (e) => {
    if (e.target === modal) {
        closeModalHandler();
    }
});

// معالجة إرسال النموذج
employeeForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const formData = new FormData(employeeForm);
    const action = formData.get('action');
    
    // التحقق من كلمة المرور للموظف الجديد
    if (action === 'add_employee' && !formData.get('password')) {
        showNotification('يرجى إدخال كلمة المرور', 'error');
        return;
    }
    
    // التحقق من نوع الملف إذا تم رفع صورة
    const photoFile = formData.get('profile_photo');
    if (photoFile && photoFile.size > 0) {
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        if (!allowedTypes.includes(photoFile.type)) {
            showNotification('يرجى اختيار صورة صالحة (JPG, PNG, GIF)', 'error');
            return;
        }
        
        // التحقق من حجم الملف (5MB كحد أقصى)
        if (photoFile.size > 5 * 1024 * 1024) {
            showNotification('حجم الصورة كبير جداً. الحد الأقصى 5MB', 'error');
            return;
        }
    }
    
    try {
        const response = await fetch('employee-management.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification(result.message, 'success');
            closeModalHandler();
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

// معالجة أزرار التعديل
document.addEventListener('click', (e) => {
    if (e.target.closest('.edit-btn')) {
        const btn = e.target.closest('.edit-btn');
        const employeeData = JSON.parse(btn.dataset.employee);
        openModal('edit', employeeData);
    }
    
    // معالجة أزرار الحذف
    if (e.target.closest('.delete-btn')) {
        const btn = e.target.closest('.delete-btn');
        const employeeId = btn.dataset.employeeId;
        deleteEmployee(employeeId);
    }
    
    // معالجة أزرار تعيين مدير الحسابات
    if (e.target.closest('.account-manager-btn')) {
        const btn = e.target.closest('.account-manager-btn');
        const employeeId = btn.dataset.employeeId;
        toggleAccountManager(employeeId);
    }
});

// فتح النافذة المنبثقة
function openModal(mode, employeeData = null) {
    const modalTitle = document.getElementById('modalTitle');
    const formAction = document.getElementById('formAction');
    const employeeId = document.getElementById('employeeId');
    const submitText = document.getElementById('submitText');
    const passwordHint = document.getElementById('passwordHint');
    const passwordField = document.getElementById('employeePassword');
    
    // إعادة تعيين النموذج
    employeeForm.reset();
    
    if (mode === 'add') {
        modalTitle.textContent = 'إضافة موظف جديد';
        formAction.value = 'add_employee';
        submitText.textContent = 'إضافة';
        passwordField.required = true;
        passwordHint.classList.add('hidden');
    } else if (mode === 'edit') {
        modalTitle.textContent = 'تعديل بيانات الموظف';
        formAction.value = 'update_employee';
        submitText.textContent = 'تحديث';
        passwordField.required = false;
        passwordHint.classList.remove('hidden');
        
        // ملء البيانات
        employeeId.value = employeeData.id;
        document.getElementById('employeeName').value = employeeData.name;
        document.getElementById('employeeSalary').value = employeeData.salary;
        document.getElementById('employeeCommission').value = employeeData.commission;
        document.getElementById('employeeUsername').value = employeeData.username;
    }
    
    // إظهار النافذة مع الأنيميشن
    modal.classList.remove('hidden');
    setTimeout(() => {
        modalContent.classList.remove('scale-95', 'opacity-0');
        modalContent.classList.add('scale-100', 'opacity-100');
    }, 10);
}

// إغلاق النافذة المنبثقة
function closeModalHandler() {
    modalContent.classList.remove('scale-100', 'opacity-100');
    modalContent.classList.add('scale-95', 'opacity-0');
    
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 300);
}

// حذف موظف
async function deleteEmployee(employeeId) {
    if (!confirm('هل أنت متأكد من حذف هذا الموظف؟')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'delete_employee');
    formData.append('employee_id', employeeId);
    
    try {
        const response = await fetch('employee-management.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification(result.message, 'success');
            // إزالة البطاقة مع الأنيميشن
            const card = document.querySelector(`[data-employee-id="${employeeId}"]`);
            if (card) {
                card.style.transform = 'scale(0)';
                card.style.opacity = '0';
                setTimeout(() => {
                    card.remove();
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

// تبديل صلاحية مدير الحسابات
async function toggleAccountManager(employeeId) {
    const formData = new FormData();
    formData.append('action', 'toggle_account_manager');
    formData.append('employee_id', employeeId);
    
    try {
        const response = await fetch('employee-management.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification(result.message, 'success');
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            showNotification(result.message || 'حدث خطأ في التحديث', 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('حدث خطأ في الاتصال', 'error');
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

// تأثيرات إضافية للبطاقات
document.addEventListener('DOMContentLoaded', () => {
    // تأثير الظهور التدريجي للبطاقات
    const cards = document.querySelectorAll('.employee-card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            card.style.transition = 'all 0.5s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 100);
    });
    
    // تأثيرات التمرير للأزرار
    const buttons = document.querySelectorAll('.edit-btn, .delete-btn, .account-manager-btn');
    buttons.forEach(button => {
        button.addEventListener('mouseenter', () => {
            button.style.transform = 'scale(1.1)';
        });
        
        button.addEventListener('mouseleave', () => {
            button.style.transform = 'scale(1)';
        });
    });
});

// تأثير الكتابة للعنوان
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

// تطبيق تأثير الكتابة على العنوان
document.addEventListener('DOMContentLoaded', () => {
    const title = document.querySelector('h1');
    if (title) {
        const originalText = title.textContent;
        typeWriter(title, originalText, 80);
    }
});