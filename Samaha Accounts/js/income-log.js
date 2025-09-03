// Income Log Page JavaScript
document.addEventListener('DOMContentLoaded', function () {
    initializeIncomeLog();
    createFloatingParticles();
    startTypingAnimation();
});

function initializeIncomeLog() {
    loadServices();
    loadEmployees();
    loadIncomeData();
    setupEventListeners();
}

function setupEventListeners() {
    // Filter time change
    document.getElementById('filterTime').addEventListener('change', function () {
        const customDateRange = document.getElementById('customDateRange');
        if (this.value === 'custom') {
            customDateRange.classList.remove('hidden');
        } else {
            customDateRange.classList.add('hidden');
            dateFrom.value = '';
            dateTo.value = '';
        }
    });

    // Apply filters button
    document.getElementById('applyFilters').addEventListener('click', function () {
        loadIncomeData();
        showNotification('تم تطبيق الفلاتر بنجاح', 'success');
    });

    // Auto-refresh every 30 seconds
    setInterval(loadIncomeData, 30000);
}

function loadServices() {
    fetch(window.location.href, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=get_services'
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const serviceSelect = document.getElementById('filterService');

                // Clear existing options except "All Services"
                serviceSelect.innerHTML = '<option value="all">جميع الخدمات</option>';

                data.data.forEach(service => {
                    const option = document.createElement('option');
                    option.value = service.id;
                    option.textContent = service.name;
                    serviceSelect.appendChild(option);
                });
            }
        })
        .catch(error => {
            console.error('Error loading services:', error);
            showNotification('خطأ في تحميل الخدمات', 'error');
        });
}

function loadEmployees() {
    const employeeSelect = document.getElementById('filterEmployee');
    if (!employeeSelect) return; // Not admin

    fetch(window.location.href, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=get_employees'
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Clear existing options except "All Employees"
                employeeSelect.innerHTML = '<option value="all">جميع الموظفين</option>';

                data.data.forEach(employee => {
                    const option = document.createElement('option');
                    option.value = employee.id;
                    option.textContent = employee.name;
                    employeeSelect.appendChild(option);
                });
            }
        })
        .catch(error => {
            console.error('Error loading employees:', error);
            showNotification('خطأ في تحميل الموظفين', 'error');
        });
}

function loadIncomeData() {
    const loadingSpinner = document.getElementById('loadingSpinner');
    const incomeRecords = document.getElementById('incomeRecords');
    const noRecords = document.getElementById('noRecords');

    // Show loading
    loadingSpinner.classList.remove('hidden');
    incomeRecords.classList.add('hidden');
    noRecords.classList.add('hidden');

    // Get filter values
    const filterTime = document.getElementById('filterTime').value;
    const filterService = document.getElementById('filterService').value;
    const filterEmployee = document.getElementById('filterEmployee')?.value || '';
    const dateFrom = document.getElementById('dateFrom').value;
    const dateTo = document.getElementById('dateTo').value;

    const formData = new FormData();
    formData.append('action', 'get_income_data');
    formData.append('filter_time', filterTime);
    formData.append('filter_service', filterService);
    formData.append('filter_employee', filterEmployee);
    formData.append('date_from', dateFrom);
    formData.append('date_to', dateTo);

    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
        .then(response => response.json())
        .then(data => {
            loadingSpinner.classList.add('hidden');

            if (data.success) {
                if (data.data.length > 0) {
                    displayIncomeRecords(data.data);
                    incomeRecords.classList.remove('hidden');
                    document.getElementById('recordsCount').textContent = data.data.length;
                } else {
                    noRecords.classList.remove('hidden');
                    document.getElementById('recordsCount').textContent = '0';
                }
            } else {
                showNotification(data.message || 'خطأ في تحميل البيانات', 'error');
                noRecords.classList.remove('hidden');
            }
        })
        .catch(error => {
            console.error('Error loading income data:', error);
            loadingSpinner.classList.add('hidden');
            noRecords.classList.remove('hidden');
            showNotification('خطأ في الاتصال بالخادم', 'error');
        });
}

function displayIncomeRecords(records) {
    const tableBody = document.getElementById('incomeTableBody');
    tableBody.innerHTML = '';

    records.forEach((record, index) => {
        const row = document.createElement('tr');
        row.className = 'income-row border-b border-purple-500/20';

        // Add staggered animation
        setTimeout(() => {
            row.style.opacity = '0';
            row.style.transform = 'translateY(20px)';
            row.style.transition = 'all 0.5s ease';
            setTimeout(() => {
                row.style.opacity = '1';
                row.style.transform = 'translateY(0)';
            }, 50);
        }, index * 100);

        const serviceIconColor = record.service_color || '#8b45db';
        const serviceIcon = record.service_icon || 'fas fa-cog';

        // Check if service_icon is a file path or Font Awesome class
        let iconHTML;
        if (serviceIcon ) {
            // Font Awesome icon
            iconHTML = `<i class="${serviceIcon}" style="color: ${serviceIconColor};"></i>`;
        } else {
            // Default icon
            iconHTML = `<i class="${serviceIcon}" style="color: ${serviceIconColor};"></i>`;
        }

        let rowHTML = `
            <td class="py-4 px-4">
                <div class="flex items-center">
                    <div class="service-icon w-10 h-10 rounded-full flex items-center justify-center mr-3" 
                         style="background: linear-gradient(135deg, ${serviceIconColor}20, ${serviceIconColor}40); border: 1px solid ${serviceIconColor}60;">
                        ${iconHTML}
                    </div>
                    <span class="font-medium">${record.service_name || 'غير محدد'}</span>
                </div>
            </td>
            <td class="py-4 px-4">
                <div class="flex items-center">
                    <i class="fas fa-user text-blue-400 mr-2"></i>
                    <span>${record.client_name || 'غير محدد'}</span>
                </div>
            </td>`;

        // Add employee column for admin
        if (document.getElementById('filterEmployee')) {
            rowHTML += `
            <td class="py-4 px-4">
                <div class="flex items-center">
                    <i class="fas fa-id-badge text-green-400 mr-2"></i>
                    <span>${record.employee_name || 'غير محدد'}</span>
                </div>
            </td>`;
        }
        rowHTML += `
            <td class="py-4 px-4">
                <div class="flex items-center">
                    <i class="fas fa-dollar-sign text-green-400 mr-2"></i>
                    <span class="amount-positive font-bold text-lg">${record.amount}</span>
                </div>
            </td>
            <td class="py-4 px-4">
                <div class="flex flex-col">
                    <span class="font-medium">${record.income_date}</span>
                    <span class="text-sm text-purple-300">${record.income_date}</span>
                </div>
            </td>`;

        row.innerHTML = rowHTML;

        // Add click event for future expansion
        row.addEventListener('click', function () {
            // Future: Show income details modal
            console.log('Income record clicked:', record);
        });

        tableBody.appendChild(row);
    });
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

function translateDayName(englishDay) {
    const dayTranslations = {
        'Sunday': 'الأحد',
        'Monday': 'الإثنين',
        'Tuesday': 'الثلاثاء',
        'Wednesday': 'الأربعاء',
        'Thursday': 'الخميس',
        'Friday': 'الجمعة',
        'Saturday': 'السبت'
    };
    return dayTranslations[englishDay] || englishDay;
}

function showNotification(message, type = 'info') {
    const notification = document.getElementById('notification');
    const icon = document.getElementById('notificationIcon');
    const messageElement = document.getElementById('notificationMessage');

    // Set icon and color based on type
    if (type === 'success') {
        icon.className = 'fas fa-check-circle mr-2 text-green-400';
        notification.style.background = 'rgba(16, 185, 129, 0.2)';
        notification.style.borderColor = 'rgba(16, 185, 129, 0.4)';
    } else if (type === 'error') {
        icon.className = 'fas fa-exclamation-circle mr-2 text-red-400';
        notification.style.background = 'rgba(239, 68, 68, 0.2)';
        notification.style.borderColor = 'rgba(239, 68, 68, 0.4)';
    } else {
        icon.className = 'fas fa-info-circle mr-2 text-blue-400';
        notification.style.background = 'rgba(59, 130, 246, 0.2)';
        notification.style.borderColor = 'rgba(59, 130, 246, 0.4)';
    }

    messageElement.textContent = message;

    // Show notification
    notification.style.transform = 'translateX(0)';

    // Hide after 3 seconds
    setTimeout(() => {
        notification.style.transform = 'translateX(-100%)';
    }, 3000);
}

function createFloatingParticles() {
    const particlesContainer = document.getElementById('particles');
    const particleCount = 15;

    for (let i = 0; i < particleCount; i++) {
        const particle = document.createElement('div');
        particle.className = 'particle';

        // Random size between 4px and 12px
        const size = Math.random() * 8 + 4;
        particle.style.width = size + 'px';
        particle.style.height = size + 'px';

        // Random position
        particle.style.left = Math.random() * 100 + '%';
        particle.style.top = Math.random() * 100 + '%';

        // Random animation delay
        particle.style.animationDelay = Math.random() * 6 + 's';

        // Random animation duration
        particle.style.animationDuration = (Math.random() * 3 + 4) + 's';

        particlesContainer.appendChild(particle);
    }
}

function startTypingAnimation() {
    const title = document.getElementById('pageTitle');
    const text = 'سجل الدخل';
    title.textContent = '';
    title.style.width = '0';

    setTimeout(() => {
        title.style.width = '100%';
        let i = 0;
        const typeInterval = setInterval(() => {
            if (i < text.length) {
                title.textContent += text.charAt(i);
                i++;
            } else {
                clearInterval(typeInterval);
                // Remove typing cursor after animation
                setTimeout(() => {
                    title.style.borderRight = 'none';
                }, 1000);
            }
        }, 150);
    }, 500);
}

// Utility function to refresh data
function refreshData() {
    loadIncomeData();
    showNotification('تم تحديث البيانات', 'success');
}

// Export functions for potential external use
window.incomeLogFunctions = {
    refreshData,
    loadIncomeData,
    showNotification
};