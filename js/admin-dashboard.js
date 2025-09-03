// متغيرات عامة
let financialChart;
let modalChart;
let currentModalType = '';

// بيانات الرسوم البيانية من قاعدة البيانات
let chartData = {
    week: {
        labels: ['السبت', 'الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة'],
        income: [],
        expenses: []
    },
    month: {
        labels: ['الأسبوع 1', 'الأسبوع 2', 'الأسبوع 3', 'الأسبوع 4'],
        income: [],
        expenses: []
    }
};

// جلب البيانات الحقيقية من قاعدة البيانات
async function fetchRealData(period = 'month') {
    try {
        const response = await fetch('../pages/admin-dashboard.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=get_chart_data&period=${period}`
        });
        
        if (response.ok) {
            const data = await response.json();
            if (data.success) {
                chartData[period] = data.data;
                return data.data;
            }
        }
    } catch (error) {
        console.error('خطأ في جلب البيانات:', error);
    }
    
    // في حالة فشل جلب البيانات، استخدم بيانات افتراضية
    return {
        labels: period === 'week' ? 
            ['السبت', 'الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة'] :
            ['الأسبوع 1', 'الأسبوع 2', 'الأسبوع 3', 'الأسبوع 4'],
        income: period === 'week' ? [0, 0, 0, 0, 0, 0, 0] : [0, 0, 0, 0],
        expenses: period === 'week' ? [0, 0, 0, 0, 0, 0, 0] : [0, 0, 0, 0]
    };
}

// تهيئة الصفحة عند التحميل
document.addEventListener('DOMContentLoaded', async function() {
    await loadInitialData();
    initializeCharts();
    setupEventListeners();
    setupSidebar();
});

// تحميل البيانات الأولية
async function loadInitialData() {
    const monthData = await fetchRealData('month');
    const weekData = await fetchRealData('week');
    
    chartData.month = monthData;
    chartData.week = weekData;
}

// إعداد الرسوم البيانية
function initializeCharts() {
    // الرسم البياني الرئيسي
    const ctx = document.getElementById('financialChart').getContext('2d');
    financialChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: chartData.month.labels,
            datasets: [{
                label: 'الدخل',
                data: chartData.month.income,
                borderColor: 'rgb(59, 130, 246)',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                tension: 0.4,
                fill: true
            }, {
                label: 'المصروفات',
                data: chartData.month.expenses,
                borderColor: 'rgb(239, 68, 68)',
                backgroundColor: 'rgba(239, 68, 68, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    labels: {
                        color: 'white',
                        font: {
                            family: 'Tajawal'
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        color: 'rgba(255, 255, 255, 0.7)',
                        callback: function(value) {
                            return value.toLocaleString() + ' جنيه';
                        }
                    },
                    grid: {
                        color: 'rgba(255, 255, 255, 0.1)'
                    }
                },
                x: {
                    ticks: {
                        color: 'rgba(255, 255, 255, 0.7)'
                    },
                    grid: {
                        color: 'rgba(255, 255, 255, 0.1)'
                    }
                }
            }
        }
    });
}

// إعداد مستمعي الأحداث
function setupEventListeners() {
    // فلتر الرسم البياني الرئيسي
    document.getElementById('chartFilter').addEventListener('change', function() {
        updateMainChart(this.value);
    });
    
    // فلتر النافذة المنبثقة
    document.getElementById('modalFilter').addEventListener('change', function() {
        updateModalChart(this.value);
    });
    
    // إغلاق النافذة المنبثقة عند النقر خارجها
    document.getElementById('detailModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeModal();
        }
    });
}

// إعداد القائمة الجانبية
function setupSidebar() {
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    
    sidebarToggle.addEventListener('click', function() {
        sidebar.classList.toggle('-translate-x-full');
    });
    
    // إغلاق القائمة الجانبية عند النقر خارجها في الهاتف
    document.addEventListener('click', function(e) {
        if (window.innerWidth < 768 && !sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
            sidebar.classList.add('-translate-x-full');
        }
    });
}

// تحديث الرسم البياني الرئيسي
async function updateMainChart(period) {
    const data = await fetchRealData(period);
    
    financialChart.data.labels = data.labels;
    financialChart.data.datasets[0].data = data.income;
    financialChart.data.datasets[1].data = data.expenses;
    financialChart.update('active');
}

// فتح النافذة المنبثقة
function openModal(type) {
    currentModalType = type;
    const modal = document.getElementById('detailModal');
    const modalTitle = document.getElementById('modalTitle');
    
    // تحديد عنوان النافذة
    switch(type) {
        case 'income':
            modalTitle.textContent = 'تفاصيل الدخل';
            break;
        case 'expenses':
            modalTitle.textContent = 'تفاصيل المصروفات';
            break;
        case 'profit':
            modalTitle.textContent = 'تفاصيل الأرباح';
            break;
    }
    
    modal.classList.remove('hidden');
    
    // إنشاء الرسم البياني للنافذة المنبثقة
    setTimeout(() => {
        createModalChart(type);
        updateModalSummary(type, 'month');
    }, 100);
}

// إغلاق النافذة المنبثقة
function closeModal() {
    const modal = document.getElementById('detailModal');
    modal.classList.add('hidden');
    
    // تدمير الرسم البياني
    if (modalChart) {
        modalChart.destroy();
        modalChart = null;
    }
}

// إنشاء رسم بياني للنافذة المنبثقة
function createModalChart(type) {
    const ctx = document.getElementById('modalChart').getContext('2d');
    
    let data, color, label;
    
    switch(type) {
        case 'income':
            data = chartData.month.income;
            color = 'rgb(59, 130, 246)';
            label = 'الدخل';
            break;
        case 'expenses':
            data = chartData.month.expenses;
            color = 'rgb(239, 68, 68)';
            label = 'المصروفات';
            break;
        case 'profit':
            data = chartData.month.income.map((income, index) => income - chartData.month.expenses[index]);
            color = 'rgb(147, 51, 234)';
            label = 'الأرباح';
            break;
    }
    
    modalChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: chartData.month.labels,
            datasets: [{
                label: label,
                data: data,
                backgroundColor: color.replace('rgb', 'rgba').replace(')', ', 0.6)'),
                borderColor: color,
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    labels: {
                        color: 'white',
                        font: {
                            family: 'Tajawal'
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        color: 'rgba(255, 255, 255, 0.7)',
                        callback: function(value) {
                            return value.toLocaleString() + ' جنيه';
                        }
                    },
                    grid: {
                        color: 'rgba(255, 255, 255, 0.1)'
                    }
                },
                x: {
                    ticks: {
                        color: 'rgba(255, 255, 255, 0.7)'
                    },
                    grid: {
                        color: 'rgba(255, 255, 255, 0.1)'
                    }
                }
            }
        }
    });
}

// تحديث رسم بياني النافذة المنبثقة
async function updateModalChart(period) {
    if (!modalChart) return;
    
    const data = await fetchRealData(period);
    let chartData_;
    
    switch(currentModalType) {
        case 'income':
            chartData_ = data.income;
            break;
        case 'expenses':
            chartData_ = data.expenses;
            break;
        case 'profit':
            chartData_ = data.income.map((income, index) => income - data.expenses[index]);
            break;
    }
    
    modalChart.data.labels = data.labels;
    modalChart.data.datasets[0].data = chartData_;
    modalChart.update('active');
    
    updateModalSummary(currentModalType, period, data);
}

// تحديث ملخص النافذة المنبثقة
function updateModalSummary(type, period, data = null) {
    const summaryDiv = document.getElementById('modalSummary');
    if (!data) {
        data = chartData[period] || chartData.month;
    }
    
    let values, total, average, title;
    
    switch(type) {
        case 'income':
            values = data.income;
            title = 'الدخل';
            break;
        case 'expenses':
            values = data.expenses;
            title = 'المصروفات';
            break;
        case 'profit':
            values = data.income.map((income, index) => income - data.expenses[index]);
            title = 'الأرباح';
            break;
    }
    
    total = values.reduce((sum, value) => sum + value, 0);
    average = total / values.length;
    
    const periodText = period === 'week' ? 'هذا الأسبوع' : 'هذا الشهر';
    
    summaryDiv.innerHTML = `
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="glass-card p-4 rounded-lg border border-white/20">
                <h4 class="text-purple-300 text-sm font-semibold mb-2">إجمالي ${title}</h4>
                <p class="text-white text-2xl font-bold">${total.toLocaleString()} جنيه</p>
            </div>
            <div class="glass-card p-4 rounded-lg border border-white/20">
                <h4 class="text-purple-300 text-sm font-semibold mb-2">المتوسط</h4>
                <p class="text-white text-2xl font-bold">${Math.round(average).toLocaleString()} جنيه</p>
            </div>
            <div class="glass-card p-4 rounded-lg border border-white/20">
                <h4 class="text-purple-300 text-sm font-semibold mb-2">الفترة</h4>
                <p class="text-white text-lg font-semibold">${periodText}</p>
            </div>
        </div>
        
        <div class="mt-6">
            <h4 class="text-white text-lg font-semibold mb-4">تفاصيل ${title} حسب الفترة:</h4>
            <div class="space-y-2">
                ${data.labels.map((label, index) => `
                    <div class="flex justify-between items-center p-3 glass-card rounded-lg border border-white/10">
                        <span class="text-purple-200">${label}</span>
                        <span class="text-white font-semibold">${values[index].toLocaleString()} جنيه</span>
                    </div>
                `).join('')}
            </div>
        </div>
    `;
}

// تأثيرات إضافية للقائمة الجانبية
document.querySelectorAll('.sidebar-item').forEach(item => {
    item.addEventListener('mouseenter', function() {
        this.style.transform = 'translateX(-5px)';
    });
    
    item.addEventListener('mouseleave', function() {
        this.style.transform = 'translateX(0)';
    });
});

// تأثيرات للبطاقات
document.querySelectorAll('.glass-card').forEach(card => {
    card.addEventListener('mouseenter', function() {
        this.style.boxShadow = '0 25px 50px -12px rgba(0, 0, 0, 0.5)';
    });
    
    card.addEventListener('mouseleave', function() {
        this.style.boxShadow = '';
    });
});

// تحديث الوقت كل دقيقة
setInterval(() => {
    const timeElement = document.querySelector('header .text-left p:last-child');
    if (timeElement) {
        const now = new Date();
        timeElement.textContent = now.toLocaleString('ar-EG', {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit'
        });
    }
}, 60000);