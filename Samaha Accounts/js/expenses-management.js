document.addEventListener('DOMContentLoaded', function() {
    // Initialize current date
    const currentDate = new Date();
    const currentMonth = currentDate.getMonth() + 1;
    const currentYear = currentDate.getFullYear();
    
    // Set default values
    document.getElementById('monthFilter').value = currentMonth;
    document.getElementById('yearFilter').value = currentYear;
    
    // Load initial data
    loadServiceExpenses();
    loadGeneralExpenses();
    
    // Event listeners
    document.getElementById('applyFilters').addEventListener('click', function() {
        loadServiceExpenses();
        loadGeneralExpenses();
    });
    
    document.getElementById('generalExpenseForm').addEventListener('submit', handleGeneralExpenseSubmit);
    document.getElementById('serviceExpenseForm').addEventListener('submit', handleServiceExpenseSubmit);
    document.getElementById('closeModal').addEventListener('click', closeModal);
    
    // Close modal when clicking outside
    document.getElementById('serviceExpenseModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeModal();
        }
    });
    
    function loadServiceExpenses() {
    const month = document.getElementById('monthFilter').value;
    const week = document.getElementById('weekFilter').value;
    const year = document.getElementById('yearFilter').value;

    showNotification('جاري تحميل بيانات الخدمات...', 'info');

    fetch('expenses-management.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=get_service_income&month=${month}&week=${week}&year=${year}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayServiceExpenses(data.data);
            showNotification('تم تحميل بيانات الخدمات بنجاح!', 'success');
        } else {
            showNotification('حدث خطأ في تحميل بيانات الخدمات', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('حدث خطأ في الاتصال', 'error');
    });
}

function displayServiceExpenses(incomes) {
    const container = document.getElementById('serviceExpenses');

    if (incomes.length === 0) {
        container.innerHTML = `
            <div class="text-center py-8">
                <div class="text-6xl mb-4">📭</div>
                <p class="text-purple-300 text-lg">لا توجد خدمات في الفترة المحددة</p>
            </div>
        `;
        return;
    }

    container.innerHTML = incomes.map(income => {
        const hasExpense = income.expense_id != null;
        const statusIcon = hasExpense ? '✅' : '⏳';
        const statusText = hasExpense ? 'تم إدخال المصروف' : 'في انتظار إدخال المصروف';
        const statusColor = hasExpense ? 'text-green-400' : 'text-yellow-400';
        const buttonText = hasExpense ? 'عرض المصروف' : 'إدخال مصروف';
        const buttonColor = hasExpense ? 'from-blue-600 to-blue-800 hover:from-blue-700 hover:to-blue-900' : 'from-red-600 to-red-800 hover:from-red-700 hover:to-red-900';

        return `
            <div class="service-card glass-effect rounded-lg p-4 border border-purple-500/30 hover:border-purple-400/50 transition-all duration-300 slide-in ${hasExpense ? 'border-green-500/50' : ''}">
                <div class="flex justify-between items-start mb-3">
                    <div class="flex-1">
                        <h4 class="text-lg font-bold text-white mb-1">${income.service_name}</h4>
                        <p class="text-purple-200 text-sm mb-1">
                            <span class="text-blue-400">👤</span> ${income.employee_name || 'موظف غير محدد'}
                        </p>
                        <p class="text-purple-200 text-sm mb-2">
                            <span class="text-green-400">📅</span> ${income.income_date}
                        </p>
                        <p class="text-lg font-bold text-green-400 mb-2">
                            <span class="text-green-400">💰</span> ${income.income_amount}
                        </p>
                        ${hasExpense ? `
                            <p class="text-lg font-bold text-red-400">
                                <span class="text-red-400">💸</span> مصروف: ${income.expense_amount}
                            </p>` : ''}
                    </div>
                    <div class="text-right">
                        <div class="text-2xl mb-2">${statusIcon}</div>
                        <p class="text-xs ${statusColor} font-medium">${statusText}</p>
                    </div>
                </div>

                <button class="expense-btn w-full bg-gradient-to-r ${buttonColor} text-white font-bold py-2 px-4 rounded-lg transition-all duration-300 hover:scale-105" 
                        data-income-id="${income.income_id}" 
                        data-service-name="${income.service_name || 'خدمة غير محددة'}" 
                        data-employee-name="${income.employee_name || 'موظف غير محدد'}" 
                        data-amount="${income.income_amount}"
                        data-has-expense="${hasExpense}"
                        data-expense-amount="${income.expense_amount || 0}">
                    <span class="text-lg ml-2">${hasExpense ? '👁️' : '💸'}</span>
                    ${buttonText}
                </button>
            </div>
        `;
    }).join('');

    container.querySelectorAll('.expense-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const incomeId = this.dataset.incomeId;
            const serviceName = this.dataset.serviceName;
            const employeeName = this.dataset.employeeName;
            const amount = this.dataset.amount;
            const hasExpense = this.dataset.hasExpense === 'true';
            const expenseAmount = this.dataset.expenseAmount;

            if (hasExpense) {
                showNotification(`المصروف المسجل: ${formatCurrency(expenseAmount)}`, 'info');
            } else {
                openServiceExpenseModal(incomeId, serviceName, employeeName, amount);
            }
        });
    });
}

    
    function openServiceExpenseModal(incomeId, serviceName, employeeName, amount) {
        document.getElementById('serviceIncomeId').value = incomeId;
        document.getElementById('serviceExpenseAmount').value = '';
        
        document.getElementById('serviceInfo').innerHTML = `
            <div class="space-y-2">
                <p class="text-white"><span class="text-blue-400">🛠️</span> <strong>الخدمة:</strong> ${serviceName}</p>
                <p class="text-white"><span class="text-green-400">👤</span> <strong>الموظف:</strong> ${employeeName}</p>
                <p class="text-white"><span class="text-yellow-400">💰</span> <strong>مبلغ الدخل:</strong> ${formatCurrency(amount)}</p>
            </div>
        `;
        
        document.getElementById('serviceExpenseModal').classList.remove('hidden');
        document.getElementById('serviceExpenseAmount').focus();
    }
    
    function closeModal() {
        document.getElementById('serviceExpenseModal').classList.add('hidden');
    }
    
    function handleServiceExpenseSubmit(e) {
        e.preventDefault();
        
        const incomeId = document.getElementById('serviceIncomeId').value;
        const amount = document.getElementById('serviceExpenseAmount').value;
        
        if (!amount || parseFloat(amount) <= 0) {
            showNotification('يرجى إدخال مبلغ صحيح', 'error');
            return;
        }
        
        fetch('expenses-management.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=add_service_expense&income_id=${incomeId}&amount=${amount}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification(data.message, 'success');
                closeModal();
                loadServiceExpenses(); // Reload to show updated status
            } else {
                showNotification(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('حدث خطأ في الاتصال', 'error');
        });
    }
    
    function handleGeneralExpenseSubmit(e) {
        e.preventDefault();
        
        const reason = document.getElementById('expenseReason').value.trim();
        const amount = document.getElementById('expenseAmount').value;
        
        if (!reason) {
            showNotification('يرجى إدخال سبب المصروف', 'error');
            return;
        }
        
        if (!amount || parseFloat(amount) <= 0) {
            showNotification('يرجى إدخال مبلغ صحيح', 'error');
            return;
        }
        
        fetch('expenses-management.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=add_general_expense&reason=${encodeURIComponent(reason)}&amount=${amount}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification(data.message, 'success');
                document.getElementById('generalExpenseForm').reset();
                loadGeneralExpenses(); // Reload to show new expense
            } else {
                showNotification(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('حدث خطأ في الاتصال', 'error');
        });
    }
    
    function loadGeneralExpenses() {
        const month = document.getElementById('monthFilter').value;
        const week = document.getElementById('weekFilter').value;
        const year = document.getElementById('yearFilter').value;
        
        fetch('expenses-management.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=get_general_expenses&month=${month}&week=${week}&year=${year}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayGeneralExpenses(data.expenses);
            } else {
                showNotification('حدث خطأ في تحميل المصروفات العامة', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('حدث خطأ في الاتصال', 'error');
        });
    }
    
    function displayGeneralExpenses(expenses) {
        const container = document.getElementById('generalExpensesList');
        
        if (expenses.length === 0) {
            container.innerHTML = `
                <div class="text-center py-4">
                    <div class="text-4xl mb-2">📝</div>
                    <p class="text-purple-300">لا توجد مصروفات عامة في الفترة المحددة</p>
                </div>
            `;
            return;
        }
        
        container.innerHTML = expenses.map(expense => `
            <div class="expense-item glass-effect rounded-lg p-3 border border-red-500/30 hover:border-red-400/50 transition-all duration-300 slide-in">
                <div class="flex justify-between items-center">
                    <div class="flex-1">
                        <h5 class="text-white font-semibold mb-1">${expense.reason}</h5>
                        <p class="text-purple-200 text-sm">
                            <span class="text-blue-400">📅</span> ${formatDate(expense.date)}
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="text-lg font-bold text-red-400">
                            <span class="text-red-400">💸</span> ${formatCurrency(expense.amount)}
                        </p>
                    </div>
                </div>
            </div>
        `).join('');
    }
    
    function showNotification(message, type = 'info') {
        const notification = document.getElementById('notification');
        const notificationText = document.getElementById('notification-text');
        
        notificationText.textContent = message;
        
        // Set color based on type
        notification.className = `fixed top-4 right-4 z-50 transition-all duration-300`;
        
        if (type === 'success') {
            notification.querySelector('div').className = 'bg-green-900/80 border border-green-500/50 rounded-lg p-4 text-white shadow-lg backdrop-blur-sm';
        } else if (type === 'error') {
            notification.querySelector('div').className = 'bg-red-900/80 border border-red-500/50 rounded-lg p-4 text-white shadow-lg backdrop-blur-sm';
        } else {
            notification.querySelector('div').className = 'glass-effect rounded-lg p-4 text-white shadow-lg';
        }
        
        notification.classList.remove('hidden');
        
        // Auto hide after 3 seconds
        setTimeout(() => {
            notification.classList.add('hidden');
        }, 3000);
    }
    
    function formatCurrency(amount) {
        return new Intl.NumberFormat('ar-EG').format(amount || 0) + ' ج.م';
    }
    
    function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('ar-SA', {
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
    }
    
    // Add particle effect on page load
    function createParticles() {
        const particleCount = 15;
        
        for (let i = 0; i < particleCount; i++) {
            const particle = document.createElement('div');
            particle.className = 'fixed w-1 h-1 bg-purple-400 rounded-full opacity-20 pointer-events-none';
            particle.style.left = Math.random() * 100 + '%';
            particle.style.top = Math.random() * 100 + '%';
            particle.style.animation = `float ${3 + Math.random() * 4}s ease-in-out infinite`;
            particle.style.animationDelay = Math.random() * 2 + 's';
            
            document.body.appendChild(particle);
        }
    }
    
    // Add floating animation
    const style = document.createElement('style');
    style.textContent = `
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-15px) rotate(180deg); }
        }
    `;
    document.head.appendChild(style);
    
    // Initialize particles
    createParticles();
    
    // Add smooth scroll behavior
    document.documentElement.style.scrollBehavior = 'smooth';
});