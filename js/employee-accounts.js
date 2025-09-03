document.addEventListener('DOMContentLoaded', function() {
    // عناصر DOM
    const employeeCards = document.querySelectorAll('.employee-card');
    const modal = document.getElementById('employeeModal');
    const closeModal = document.getElementById('closeModal');
    const modalContent = document.getElementById('modalContent');
    const modalTitle = document.getElementById('modalTitle');
    const preloader = document.getElementById('preloader');
    const applyFilterBtn = document.getElementById('applyFilter');
    const startDateInput = document.getElementById('startDate');
    const endDateInput = document.getElementById('endDate');
    
    let currentEmployeeId = null;
    
    // إضافة مستمعي الأحداث لكروت الموظفين
    employeeCards.forEach(card => {
        card.addEventListener('click', function() {
            const employeeId = this.dataset.employeeId;
            const employeeName = this.querySelector('h3').textContent;
            
            currentEmployeeId = employeeId;
            modalTitle.textContent = `تفاصيل حساب ${employeeName}`;
            
            loadEmployeeDetails(employeeId);
        });
        
        // تأثيرات بصرية للكروت
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-10px) scale(1.02)';
            this.style.boxShadow = '0 15px 35px rgba(147, 51, 234, 0.4)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
            this.style.boxShadow = '0 5px 15px rgba(147, 51, 234, 0.2)';
        });
    });
    
    // إغلاق المودال
    closeModal.addEventListener('click', function() {
        modal.classList.remove('show');
        setTimeout(() => {
            modal.style.display = 'none';
        }, 300);
    });
    
    // إغلاق المودال عند النقر خارجه
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            closeModal.click();
        }
    });
    
    // تطبيق الفلتر
    applyFilterBtn.addEventListener('click', function() {
        const startDate = startDateInput.value;
        const endDate = endDateInput.value;
        // التحقق من صحة التواريخ
        if (new Date(startDate) > new Date(endDate)) {
            showNotification('تاريخ البداية يجب أن يكون قبل تاريخ النهاية', 'error');
            return;
        }
        // جلب الموظفين المطابقين للفترة
        const formData = new FormData();
        formData.append('action', 'get_employees_filtered');
        formData.append('start_date', startDate);
        formData.append('end_date', endDate);
        fetch('employee-accounts.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayFilteredEmployees(data.employees);
            } else {
                showNotification(data.message || 'لم يتم العثور على موظفين مطابقين', 'error');
            }
        })
        .catch(error => {
            showNotification('حدث خطأ في الاتصال بالخادم', 'error');
        });
    });

    // دالة عرض الموظفين المطابقين للفلتر
    function displayFilteredEmployees(employees) {
        const grid = document.getElementById('employeesGrid');
        if (!grid) return;
        grid.innerHTML = '';
        if (employees.length === 0) {
            grid.innerHTML = '<div class="text-center text-gray-400 py-8">لا يوجد موظفين في الفترة المحددة</div>';
            return;
        }
        employees.forEach(employee => {
            grid.innerHTML += `
                <div class="glass-card p-6 rounded-xl hover:scale-105 transition-all duration-300 employee-card" data-employee-id="${employee.id}">
                    <div class="flex justify-center mb-4">
                        ${employee.profile_photo && employee.profile_photo !== '../assets/default-avatar.png' ? `<img src="../${employee.profile_photo}" alt="صورة ${employee.name}" class="w-20 h-20 rounded-full object-cover border-2 border-purple-400">` : `<div class="w-20 h-20 rounded-full bg-gradient-to-r from-purple-500 to-pink-500 flex items-center justify-center text-white text-2xl font-bold">${employee.name.charAt(0)}</div>`}
                    </div>
                    <h3 class="text-xl font-bold text-white text-center mb-2">${employee.name}</h3>
                    <div class="text-center text-gray-300 mb-4 space-y-1">
                        <p><i class="fas fa-money-bill-wave ml-1"></i> الراتب: ${employee.salary} ج.م</p>
                        <p><i class="fas fa-percentage ml-1"></i> النسبة: ${employee.commission}%</p>
                        <p><i class="fas fa-user ml-1"></i> المستخدم: ${employee.username}</p>
                        ${employee.is_account_manager ? '<p class="text-green-400"><i class="fas fa-crown ml-1"></i> مدير حسابات</p>' : ''}
                    </div>
                </div>
            `;
        });
    }
    
    // دالة تحميل تفاصيل الموظف
    function loadEmployeeDetails(employeeId) {
        showPreloader();
        
        const startDate = startDateInput.value;
        const endDate = endDateInput.value;
        
        // التحقق من صحة التواريخ
        if (new Date(startDate) > new Date(endDate)) {
            showNotification('تاريخ البداية يجب أن يكون قبل تاريخ النهاية', 'error');
            hidePreloader();
            return;
        }
        
        const formData = new FormData();
        formData.append('action', 'get_employee_details');
        formData.append('employee_id', employeeId);
        formData.append('start_date', startDate);
        formData.append('end_date', endDate);
        
        fetch('employee-accounts.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            hidePreloader();
            
            if (data.success) {
                displayEmployeeDetails(data);
                modal.style.display = 'flex';
                setTimeout(() => {
                    modal.classList.add('show');
                }, 10);
            } else {
                showNotification(data.message || 'حدث خطأ في تحميل البيانات', 'error');
            }
        })
        .catch(error => {
            hidePreloader();
            console.error('Error:', error);
            showNotification('حدث خطأ في الاتصال بالخادم', 'error');
        });
    }
    
    // دالة عرض تفاصيل الموظف
    function displayEmployeeDetails(data) {
        const { employee, income_records, deductions, bonus_rules, summary } = data;
        
        const html = `
            <!-- معلومات الموظف الأساسية -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                <!-- صورة ومعلومات أساسية -->
                <div class="glass-card p-6 rounded-xl border border-white/20">
                    <div class="text-center">
                        <img src="../${employee.profile_photo}" alt="صورة ${employee.name}" 
                             class="w-24 h-24 rounded-full border-2 border-purple-400 object-cover mx-auto mb-4"
                             onerror="this.src='../assets/default-avatar.png'">
                        <h3 class="text-xl font-bold text-white mb-2">${employee.name}</h3>
                        <p class="text-purple-200 mb-4">${employee.position || 'موظف'}</p>
                        <div class="text-sm space-y-2">
                            <div class="flex justify-between">
                                <span class="text-gray-300">اسم المستخدم:</span>
                                <span class="text-white">${employee.username}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-300">تاريخ التسجيل:</span>
                                <span class="text-white">${formatDate(employee.created_at)}</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- ملخص الحساب -->
                <div class="lg:col-span-2 glass-card p-6 rounded-xl border border-white/20">
                    <h4 class="text-lg font-bold text-white mb-4 flex items-center">
                        <i class="fas fa-calculator ml-2 text-green-400"></i>
                        ملخص الحساب (${formatDate(startDateInput.value)} - ${formatDate(endDateInput.value)})
                    </h4>
                    
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                        <div class="text-center p-4 bg-green-600/20 rounded-lg border border-green-400/30">
                            <i class="fas fa-money-bill-wave text-2xl text-green-400 mb-2"></i>
                            <p class="text-green-400 font-bold text-lg">${formatCurrency(summary.total_income)}</p>
                            <p class="text-gray-300 text-sm">إجمالي الدخل</p>
                        </div>
                        
                        <div class="text-center p-4 bg-blue-600/20 rounded-lg border border-blue-400/30">
                            <i class="fas fa-coins text-2xl text-blue-400 mb-2"></i>
                            <p class="text-blue-400 font-bold text-lg">${formatCurrency(summary.salary)}</p>
                            <p class="text-gray-300 text-sm">الراتب</p>
                        </div>
                        
                        <div class="text-center p-4 bg-purple-600/20 rounded-lg border border-purple-400/30">
                            <i class="fas fa-percentage text-2xl text-purple-400 mb-2"></i>
                            <p class="text-purple-400 font-bold text-lg">${formatCurrency(summary.commission_amount)}</p>
                            <p class="text-gray-300 text-sm">العمولة</p>
                        </div>
                        
                        <div class="text-center p-4 bg-yellow-600/20 rounded-lg border border-yellow-400/30">
                            <i class="fas fa-gift text-2xl text-yellow-400 mb-2"></i>
                            <p class="text-yellow-400 font-bold text-lg">${formatCurrency(summary.bonus_amount)}</p>
                            <p class="text-gray-300 text-sm">المكافآت</p>
                        </div>
                        
                        <div class="text-center p-4 bg-red-600/20 rounded-lg border border-red-400/30">
                            <i class="fas fa-minus-circle text-2xl text-red-400 mb-2"></i>
                            <p class="text-red-400 font-bold text-lg">${formatCurrency(summary.total_deductions)}</p>
                            <p class="text-gray-300 text-sm">الخصومات</p>
                        </div>
                        
                        <div class="text-center p-4 bg-gradient-to-r from-purple-600/30 to-blue-600/30 rounded-lg border border-purple-400/50">
                            <i class="fas fa-wallet text-2xl text-white mb-2"></i>
                            <p class="text-white font-bold text-xl">${formatCurrency(summary.total_final)}</p>
                            <p class="text-gray-300 text-sm">الإجمالي النهائي</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- تفاصيل الدخل -->
            <div class="mb-8">
                <h4 class="text-lg font-bold text-white mb-4 flex items-center">
                    <i class="fas fa-chart-line ml-2 text-green-400"></i>
                    تفاصيل الدخل
                </h4>
                
                ${income_records.length > 0 ? `
                    <div class="glass-card p-6 rounded-xl border border-white/20">
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="border-b border-white/20">
                                        <th class="text-right p-3 text-gray-300">التاريخ</th>
                                        <th class="text-right p-3 text-gray-300">الخدمة</th>
                                        <th class="text-right p-3 text-gray-300">المبلغ</th>
                                        <th class="text-right p-3 text-gray-300">الوصف</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${income_records.map(record => `
                                        <tr class="border-b border-white/10 hover:bg-white/5">
                                            <td class="p-3 text-white">${formatDate(record.income_date)}</td>
                                            <td class="p-3 text-blue-400">${record.service_name || record.service_name || 'غير محدد'}</td>
                                            <td class="p-3 text-green-400 font-bold">${formatCurrency(record.amount)}</td>
                                            <td class="p-3 text-gray-300">${record.description || '-'}</td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        </div>
                    </div>
                ` : `
                    <div class="glass-card p-8 rounded-xl border border-white/20 text-center">
                        <i class="fas fa-chart-line text-4xl text-gray-400 mb-4"></i>
                        <p class="text-gray-400">لا توجد سجلات دخل في هذه الفترة</p>
                    </div>
                `}
            </div>
            
            <!-- تفاصيل الخصومات -->
            <div class="mb-8">
                <h4 class="text-lg font-bold text-white mb-4 flex items-center">
                    <i class="fas fa-minus-circle ml-2 text-red-400"></i>
                    تفاصيل الخصومات
                </h4>
                
                ${deductions.length > 0 ? `
                    <div class="glass-card p-6 rounded-xl border border-white/20">
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="border-b border-white/20">
                                        <th class="text-right p-3 text-gray-300">التاريخ</th>
                                        <th class="text-right p-3 text-gray-300">المبلغ</th>
                                        <th class="text-right p-3 text-gray-300">السبب</th>
                                        <th class="text-right p-3 text-gray-300">الوصف</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${deductions.map(deduction => `
                                        <tr class="border-b border-white/10 hover:bg-white/5">
                                            <td class="p-3 text-white">${formatDate(deduction.created_at)}</td>
                                            <td class="p-3 text-red-400 font-bold">${formatCurrency(deduction.amount)}</td>
                                            <td class="p-3 text-yellow-400">${deduction.reason || 'غير محدد'}</td>
                                            <td class="p-3 text-gray-300">${deduction.description || '-'}</td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        </div>
                    </div>
                ` : `
                    <div class="glass-card p-8 rounded-xl border border-white/20 text-center">
                        <i class="fas fa-check-circle text-4xl text-green-400 mb-4"></i>
                        <p class="text-green-400">لا توجد خصومات في هذه الفترة</p>
                    </div>
                `}
            </div>
            
            <!-- قواعد المكافآت -->
            <div>
                <h4 class="text-lg font-bold text-white mb-4 flex items-center">
                    <i class="fas fa-trophy ml-2 text-yellow-400"></i>
                    قواعد المكافآت
                </h4>
                
                ${bonus_rules.length > 0 ? `
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        ${bonus_rules.map(rule => `
                            <div class="glass-card p-4 rounded-xl border border-white/20">
                                <div class="flex items-center justify-between mb-2">
                                    <h5 class="font-bold text-white">${rule.rule_name}</h5>
                                    <span class="px-2 py-1 rounded text-xs ${
                                        rule.condition_type === 'sales_target' && summary.total_income >= rule.condition_value 
                                        ? 'bg-green-600/30 text-green-400 border border-green-400/50' 
                                        : 'bg-gray-600/30 text-gray-400 border border-gray-400/50'
                                    }">
                                        ${rule.condition_type === 'sales_target' && summary.total_income >= rule.condition_value ? 'مُحقق' : 'غير مُحقق'}
                                    </span>
                                </div>
                                <p class="text-gray-300 text-sm mb-2">${rule.description || ''}</p>
                                <div class="text-xs space-y-1">
                                    <div class="flex justify-between">
                                        <span class="text-gray-400">الشرط:</span>
                                        <span class="text-white">${formatCurrency(rule.condition_value)} مبيعات</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-400">المكافأة:</span>
                                        <span class="text-yellow-400">
                                            ${rule.rule_type === 'percentage' ? rule.rule_value + '%' : formatCurrency(rule.rule_value)}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                ` : `
                    <div class="glass-card p-8 rounded-xl border border-white/20 text-center">
                        <i class="fas fa-trophy text-4xl text-gray-400 mb-4"></i>
                        <p class="text-gray-400">لا توجد قواعد مكافآت محددة لهذا الموظف</p>
                    </div>
                `}
            </div>
        `;
        
        modalContent.innerHTML = html;
    }
    
    // دالة عرض/إخفاء Preloader
    function showPreloader() {
        preloader.style.display = 'flex';
    }
    
    function hidePreloader() {
        preloader.style.display = 'none';
    }
    
    // دالة عرض الإشعارات
    function showNotification(message, type = 'info') {
        const notification = document.getElementById('notification');
        const notificationText = document.getElementById('notificationText');
        
        notificationText.textContent = message;
        
        // تحديد لون الإشعار حسب النوع
        const notificationDiv = notification.querySelector('div');
        notificationDiv.className = 'glass-card p-4 rounded-lg text-white text-center border';
        
        if (type === 'error') {
            notificationDiv.classList.add('border-red-400', 'bg-red-600/20');
        } else if (type === 'success') {
            notificationDiv.classList.add('border-green-400', 'bg-green-600/20');
        } else {
            notificationDiv.classList.add('border-blue-400', 'bg-blue-600/20');
        }
        
        notification.classList.remove('hidden');
        
        setTimeout(() => {
            notification.classList.add('hidden');
        }, 5000);
    }
    
    // دوال مساعدة للتنسيق
    function formatCurrency(amount) {
        return new Intl.NumberFormat('ar-EG').format(amount || 0) + ' ج.م';
    }
    
    function formatDate(dateString) {
        if (!dateString) return '-';
        
        const date = new Date(dateString);
        return new Intl.DateTimeFormat('ar-SA', {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit'
        }).format(date);
    }
    
    // تأثيرات بصرية إضافية
    function addVisualEffects() {
        // تأثير التحميل للكروت
        const cards = document.querySelectorAll('.glass-card');
        cards.forEach((card, index) => {
            card.style.animationDelay = `${index * 0.1}s`;
            card.classList.add('fade-in');
        });
        
        // تأثير الجسيمات في الخلفية
        createParticles();
    }
    
    function createParticles() {
        const particleContainer = document.createElement('div');
        particleContainer.className = 'fixed inset-0 pointer-events-none z-0';
        document.body.appendChild(particleContainer);
        
        for (let i = 0; i < 50; i++) {
            const particle = document.createElement('div');
            particle.className = 'absolute w-1 h-1 bg-purple-400/30 rounded-full';
            particle.style.left = Math.random() * 100 + '%';
            particle.style.top = Math.random() * 100 + '%';
            particle.style.animation = `float ${3 + Math.random() * 4}s ease-in-out infinite`;
            particle.style.animationDelay = Math.random() * 2 + 's';
            particleContainer.appendChild(particle);
        }
    }
    
    // تطبيق التأثيرات البصرية عند تحميل الصفحة
    addVisualEffects();
    
    // جلب بيانات أول موظف تلقائياً عند تحميل الصفحة
    if (employeeCards.length > 0) {
        const firstEmployeeId = employeeCards[0].dataset.employeeId;
        currentEmployeeId = firstEmployeeId;
        loadEmployeeDetails(firstEmployeeId);
    }
});

// إضافة CSS للتأثيرات
const style = document.createElement('style');
style.textContent = `
    @keyframes float {
        0%, 100% { transform: translateY(0px) rotate(0deg); }
        50% { transform: translateY(-20px) rotate(180deg); }
    }
    
    .glass-input {
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(10px);
    }
    
    .glass-input:focus {
        background: rgba(255, 255, 255, 0.15);
        outline: none;
        box-shadow: 0 0 20px rgba(147, 51, 234, 0.3);
    }
    
    .add-button {
        background: linear-gradient(135deg, #9333ea, #7c3aed);
        box-shadow: 0 4px 15px rgba(147, 51, 234, 0.3);
    }
    
    .add-button:hover {
        background: linear-gradient(135deg, #7c3aed, #6d28d9);
        box-shadow: 0 6px 20px rgba(147, 51, 234, 0.4);
    }
`;
document.head.appendChild(style);