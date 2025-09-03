document.addEventListener('DOMContentLoaded', function() {
    // Initialize current date
    const currentDate = new Date();
    const currentMonth = currentDate.getMonth() + 1;
    const currentYear = currentDate.getFullYear();
    
    // Set default values
    document.getElementById('monthSelect').value = currentMonth;
    document.getElementById('yearSelect').value = currentYear;
    
    // Load initial data
    loadWeeklyData();
    
    // Event listeners
    document.getElementById('loadDataBtn').addEventListener('click', loadWeeklyData);
    document.getElementById('closeModal').addEventListener('click', closeModal);
    
    // Close modal when clicking outside
    document.getElementById('weekDetailsModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeModal();
        }
    });
    
    function loadWeeklyData() {
        const month = document.getElementById('monthSelect').value;
        const year = document.getElementById('yearSelect').value;
        
        showNotification('جاري تحميل البيانات الأسبوعية...', 'info');
        
        fetch('weekly-financial-overview.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=get_weekly_data&month=${month}&year=${year}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayWeeklyCards(data.weeks, month, year);
                showNotification('تم تحميل البيانات بنجاح!', 'success');
            } else {
                showNotification('حدث خطأ في تحميل البيانات', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('حدث خطأ في الاتصال', 'error');
        });
    }
    
    function displayWeeklyCards(weeks, month, year) {
        const container = document.getElementById('weeklyCards');
        container.innerHTML = '';
        
        weeks.forEach((week, index) => {
            const profitabilityColor = week.profitability >= 20 ? 'text-green-400' : 
                                     week.profitability >= 10 ? 'text-yellow-400' : 'text-red-400';
            
            const card = document.createElement('div');
            card.className = 'glass-effect rounded-xl p-6 hover-lift cursor-pointer transition-all duration-300';
            card.innerHTML = `
                <div class="text-center">
                    <div class="text-purple-300 text-lg font-bold mb-2">
                        الأسبوع ${week.week}
                    </div>
                    <div class="text-sm text-purple-200 mb-4">
                        من ${week.startDay} إلى ${week.endDay}
                    </div>
                    
                    <!-- Mini Chart -->
                    <div class="mb-4">
                        <canvas id="chart-${week.week}" width="200" height="100"></canvas>
                    </div>
                    
                    <!-- Quick Stats -->
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-green-400">الدخل:</span>
                            <span>${formatCurrency(week.totalIncome)}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-red-400">المصروفات:</span>
                            <span>${formatCurrency(week.totalExpenses)}</span>
                        </div>
                        <div class="flex justify-between font-bold">
                            <span class="${profitabilityColor}">الربحية:</span>
                            <span class="${profitabilityColor}">${week.profitability.toFixed(1)}%</span>
                        </div>
                    </div>
                    
                    <button class="mt-4 w-full bg-gradient-to-r from-purple-600 to-purple-800 hover:from-purple-700 hover:to-purple-900 text-white font-bold py-2 px-4 rounded-lg transition-all duration-300 hover:scale-105">
                        عرض التفاصيل
                    </button>
                </div>
            `;
            
            // Add click event to show details
            card.addEventListener('click', () => showWeekDetails(week.week, month, year));
            
            container.appendChild(card);
            
            // Create mini chart
            setTimeout(() => createMiniChart(week.week, week.totalIncome, week.totalExpenses), 100);
            
            // Add celebration effect for high profitability
            if (week.profitability >= 25) {
                card.classList.add('pulse-glow');
            }
        });
    }
    
    function createMiniChart(weekNumber, income, expenses) {
        const ctx = document.getElementById(`chart-${weekNumber}`);
        if (!ctx) return;
        
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['الدخل', 'المصروفات'],
                datasets: [{
                    data: [income, expenses],
                    backgroundColor: [
                        'rgba(34, 197, 94, 0.8)',
                        'rgba(239, 68, 68, 0.8)'
                    ],
                    borderColor: [
                        'rgba(34, 197, 94, 1)',
                        'rgba(239, 68, 68, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: 'rgba(255, 255, 255, 0.7)',
                            font: {
                                size: 10
                            }
                        },
                        grid: {
                            color: 'rgba(255, 255, 255, 0.1)'
                        }
                    },
                    x: {
                        ticks: {
                            color: 'rgba(255, 255, 255, 0.7)',
                            font: {
                                size: 10
                            }
                        },
                        grid: {
                            color: 'rgba(255, 255, 255, 0.1)'
                        }
                    }
                }
            }
        });
    }
    
    function showWeekDetails(week, month, year) {
        const modal = document.getElementById('weekDetailsModal');
        const title = document.getElementById('modalTitle');
        
        title.textContent = `تفاصيل الأسبوع ${week} - ${getMonthName(month)} ${year}`;
        modal.classList.remove('hidden');
        
        // Show loading
        document.getElementById('financialSummary').innerHTML = '<div class="col-span-4 text-center text-purple-300">جاري تحميل التفاصيل...</div>';
        document.getElementById('incomeDetails').innerHTML = '<div class="text-center text-purple-300">جاري التحميل...</div>';
        document.getElementById('expensesDetails').innerHTML = '<div class="text-center text-purple-300">جاري التحميل...</div>';
        
        fetch('weekly-financial-overview.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=get_week_details&month=${month}&year=${year}&week=${week}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayWeekDetails(data.income, data.expenses);
            } else {
                showNotification('حدث خطأ في تحميل التفاصيل', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('حدث خطأ في الاتصال', 'error');
        });
    }
    
    function displayWeekDetails(income, expenses) {
        // Calculate totals
        const totalIncome = income.reduce((sum, item) => sum + parseFloat(item.amount), 0);
        const totalExpenses = expenses.reduce((sum, item) => sum + parseFloat(item.amount), 0);
        const netProfit = totalIncome - totalExpenses;
        const profitability = totalIncome > 0 ? (netProfit / totalIncome) * 100 : 0;
        
        // Display financial summary
        const summaryContainer = document.getElementById('financialSummary');
        summaryContainer.innerHTML = `
            <div class="glass-effect rounded-lg p-4 text-center">
                <div class="text-2xl font-bold text-green-400">${formatCurrency(totalIncome)}</div>
                <div class="text-sm text-green-300">إجمالي الدخل</div>
            </div>
            <div class="glass-effect rounded-lg p-4 text-center">
                <div class="text-2xl font-bold text-red-400">${formatCurrency(totalExpenses)}</div>
                <div class="text-sm text-red-300">إجمالي المصروفات</div>
            </div>
            <div class="glass-effect rounded-lg p-4 text-center">
                <div class="text-2xl font-bold ${netProfit >= 0 ? 'text-green-400' : 'text-red-400'}">${formatCurrency(netProfit)}</div>
                <div class="text-sm ${netProfit >= 0 ? 'text-green-300' : 'text-red-300'}">صافي الربح</div>
            </div>
            <div class="glass-effect rounded-lg p-4 text-center">
                <div class="text-2xl font-bold ${profitability >= 20 ? 'text-green-400' : profitability >= 10 ? 'text-yellow-400' : 'text-red-400'}">${profitability.toFixed(1)}%</div>
                <div class="text-sm text-purple-300">نسبة الربحية</div>
            </div>
        `;
        
        // Display income details
        const incomeContainer = document.getElementById('incomeDetails');
        if (income.length > 0) {
            incomeContainer.innerHTML = income.map(item => `
                <div class="bg-green-900/20 border border-green-500/30 rounded-lg p-3">
                    <div class="flex justify-between items-center">
                        <div>
                            <div class="font-bold text-green-400">${item.employee_name || 'غير محدد'}</div>
                            <div class="text-sm text-green-300">${item.service_name || 'خدمة غير محددة'}</div>
                            <div class="text-xs text-gray-400">${formatDate(item.date)}</div>
                        </div>
                        <div class="text-lg font-bold text-green-400">${formatCurrency(item.amount)}</div>
                    </div>
                </div>
            `).join('');
        } else {
            incomeContainer.innerHTML = '<div class="text-center text-gray-400">لا توجد إدخالات دخل في هذا الأسبوع</div>';
        }
        
        // Display expenses details
        const expensesContainer = document.getElementById('expensesDetails');
        if (expenses.length > 0) {
            expensesContainer.innerHTML = expenses.map(item => `
                <div class="bg-red-900/20 border border-red-500/30 rounded-lg p-3">
                    <div class="flex justify-between items-center">
                        <div>
                            <div class="font-bold text-red-400">${item.category}</div>
                            <div class="text-xs text-gray-400">${formatDate(item.date)}</div>
                        </div>
                        <div class="text-lg font-bold text-red-400">${formatCurrency(item.amount)}</div>
                    </div>
                </div>
            `).join('');
        } else {
            expensesContainer.innerHTML = '<div class="text-center text-gray-400">لا توجد مصروفات في هذا الأسبوع</div>';
        }
        
        // Trigger celebration effect for high profitability
        if (profitability >= 30) {
            triggerCelebration();
        }
    }
    
    function closeModal() {
        document.getElementById('weekDetailsModal').classList.add('hidden');
    }
    
    function triggerCelebration() {
        const celebration = document.getElementById('celebration');
        celebration.classList.remove('hidden');
        
        // Create confetti
        for (let i = 0; i < 50; i++) {
            setTimeout(() => {
                const confetti = document.createElement('div');
                confetti.className = 'confetti';
                confetti.style.left = Math.random() * 100 + '%';
                confetti.style.backgroundColor = ['#a855f7', '#22c55e', '#f59e0b', '#ef4444'][Math.floor(Math.random() * 4)];
                confetti.style.animationDelay = Math.random() * 2 + 's';
                celebration.appendChild(confetti);
                
                // Remove confetti after animation
                setTimeout(() => {
                    confetti.remove();
                }, 3000);
            }, i * 50);
        }
        
        // Hide celebration after 5 seconds
        setTimeout(() => {
            celebration.classList.add('hidden');
        }, 5000);
        
        showNotification('🎉 تهانينا! ربحية ممتازة هذا الأسبوع!', 'success');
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
    
    function getMonthName(month) {
        const months = [
            '', 'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو',
            'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'
        ];
        return months[parseInt(month)];
    }
    
    // Add particle effect on page load
    function createParticles() {
        const particleCount = 20;
        
        for (let i = 0; i < particleCount; i++) {
            const particle = document.createElement('div');
            particle.className = 'fixed w-1 h-1 bg-purple-400 rounded-full opacity-30 pointer-events-none';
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
            50% { transform: translateY(-20px) rotate(180deg); }
        }
    `;
    document.head.appendChild(style);
    
    // Initialize particles
    createParticles();
});