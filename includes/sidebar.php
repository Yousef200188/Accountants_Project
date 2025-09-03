<?php
// sidebar.php - نظام الشريط الجانبي الموحد

// التحقق من الجلسة
// if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
//     // تجنب الإعادة التوجيه المتكررة
//     if (basename($_SERVER['PHP_SELF']) !== 'index.php') {
//         header('Location: ../index.php');
//         exit();
//     }
// }

$current_page = basename($_SERVER['PHP_SELF']);
$user_role = $_SESSION['role'] ?? 'employee';
$username = $_SESSION['username'] ?? 'مستخدم';

// قائمة عناصر الشريط الجانبي للمسؤول
$admin_menu_items = [
    [
        'title' => 'لوحة التحكم',
        'icon' => 'fas fa-home',
        'url' => '../pages/admin-dashboard.php',
        'color' => 'text-blue-400'
    ],
    [
        'title' => 'إدارة الموظفين',
        'icon' => 'fas fa-users',
        'url' => 'employee-management.php',
        'color' => 'text-green-400'
    ],
    [
        'title' => 'إدارة الخدمات',
        'icon' => 'fas fa-cogs',
        'url' => 'services-management.php',
        'color' => 'text-purple-400'
    ],
    [
        'title' => 'إدارة الخصومات',
        'icon' => 'fas fa-minus-circle',
        'url' => 'deductions-management.php',
        'color' => 'text-red-400'
    ],
    [
        'title' => 'إدارة الرواتب والعمولات',
        'icon' => 'fas fa-money-bill-wave',
        'url' => 'salaries-management.php',
        'color' => 'text-yellow-400'
    ],
    [
        'title' => 'إدارة العملاء',
        'icon' => 'fas fa-user-tie',
        'url' => 'clients-management.php',
        'color' => 'text-indigo-400'
    ],
    [        'title' => 'حسابات الموظفين',        'icon' => 'fas fa-calculator',        'url' => 'employee-accounts.php',        'color' => 'text-cyan-400'    ],
    [
        'title' => 'الحسابات الأسبوعية',
        'icon' => 'fas fa-chart-line',
        'url' => 'weekly-financial-overview.php',
        'color' => 'text-emerald-400'
    ],
    [
        'title' => 'إدارة المصروفات',
        'icon' => 'fas fa-receipt',
        'url' => 'expenses-management.php',
        'color' => 'text-orange-400'
    ],
    [
        'title' => 'المراجع المهمة',
        'icon' => 'fas fa-bookmark',
        'url' => 'important-references.php',
        'color' => 'text-pink-400'
    ],
    [
        'title' => 'إدارة الرسائل الجاهزة',
        'icon' => 'fas fa-envelope',
        'url' => 'ready-messages.php',
        'color' => 'text-teal-400'
    ],
    [
        'title' => 'CRM العملاء',
        'icon' => 'fas fa-tasks',
        'url' => 'crm-kanban.php',
        'color' => 'text-violet-400'
    ],
    [
        'title' => 'سجل الدخل',
        'icon' => 'fas fa-list-alt',
        'url' => 'income-log.php',
        'color' => 'text-lime-400'
    ]
];

// قائمة عناصر الشريط الجانبي للموظف
$employee_menu_items = [
    [
        'title' => 'لوحة التحكم',
        'icon' => 'fas fa-home',
        'url' => 'employee-dashboard.php',
        'color' => 'text-blue-400'
    ],
    [
        'title' => 'إضافة دخل جديد',
        'icon' => 'fas fa-coins',
        'url' => 'add-new-income.php',
        'color' => 'text-emerald-400'
    ],
    [
        'title' => 'سجل الدخل',
        'icon' => 'fas fa-chart-line',
        'url' => 'income-log.php',
        'color' => 'text-blue-400'
    ],
    [
        'title' => 'CRM العملاء',
        'icon' => 'fas fa-tasks',
        'url' => 'crm-kanban.php',
        'color' => 'text-violet-400'
    ],
    [
        'title' => 'المراجع المهمة',
        'icon' => 'fas fa-bookmark',
        'url' => 'important-references.php',
        'color' => 'text-pink-400'
    ]
];

// إضافة صفحة حسابات الموظفين لمدير الحسابات
if ($user_role === 'account_manager') {
    $employee_menu_items[] = [
        'title' => 'حسابات الموظفين',
        'icon' => 'fas fa-calculator',
        'url' => 'employee-accounts.php',
        'color' => 'text-cyan-400'
    ];
}

// اختيار القائمة المناسبة حسب الدور
$menu_items = ($user_role === 'admin') ? $admin_menu_items : $employee_menu_items;

// دالة للتحقق من الصفحة النشطة
function isActivePage($url, $current_page) {
    return basename($url) === $current_page;
}
?>

<!-- Sidebar -->
<div id="sidebar" class="fixed right-0 top-0 h-full w-64 glass-card border-l border-white/20 transform transition-all duration-300 z-50 sidebar-container overflow-y-auto custom-scrollbar">
    <!-- Fixed Header Section -->
    <div class="sticky top-0 bg-gradient-to-b from-black/80 to-transparent backdrop-blur-md z-10 p-6 pb-4">
        <!-- Logo and Title -->
        <div class="flex items-center mb-6 logo-section">
            <img src="../assets/logo.png" alt="شعار سماحة" class="w-23 h-10 ml-1 logo-image">
            
        </div>
        
        <!-- User Info -->
        <div class="p-3 bg-white/5 rounded-lg border border-white/10 user-info">
            <div class="flex items-center">
                <div class="w-10 h-10 bg-gradient-to-br from-purple-500 to-blue-500 rounded-full flex items-center justify-center ml-3">
                    <i class="fas fa-user text-white text-sm"></i>
                </div>
                <div>
                    <p class="text-white font-semibold text-sm"><?php echo htmlspecialchars($username); ?></p>
                    <p class="text-purple-200 text-xs"><?php echo $user_role === 'admin' ? 'مدير النظام' : 'موظف'; ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Scrollable Content -->
    <div class="px-6 pb-6">
        <!-- Navigation Menu -->
        <nav class="space-y-2 navigation-menu">
            <?php foreach ($menu_items as $item): ?>
                <a href="<?php echo $item['url']; ?>" 
                   class="sidebar-item flex items-center p-3 rounded-lg text-white hover:bg-white/10 transition-all duration-300 group <?php echo isActivePage($item['url'], $current_page) ? 'bg-white/20 border border-white/30 active-item' : ''; ?>"
                   data-page="<?php echo basename($item['url'], '.php'); ?>">
                    <i class="<?php echo $item['icon']; ?> ml-3 <?php echo $item['color']; ?> group-hover:scale-110 transition-transform duration-300"></i>
                    <span class="sidebar-text"><?php echo $item['title']; ?></span>
                    <?php if (isActivePage($item['url'], $current_page)): ?>
                        <div class="mr-auto w-2 h-2 bg-purple-400 rounded-full animate-pulse"></div>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
            
            <!-- Logout Button -->
            <a href="../index.php?logout=1" 
               class="sidebar-item flex items-center p-3 rounded-lg text-red-300 hover:bg-red-500/20 transition-all duration-300 mt-8 group logout-btn">
                <i class="fas fa-sign-out-alt ml-3 group-hover:scale-110 transition-transform duration-300"></i>
                <span class="sidebar-text">تسجيل الخروج</span>
            </a>
        </nav>
    </div>
    

</div>

<!-- Mobile Sidebar Toggle -->
<button id="sidebarToggle" class="fixed top-4 right-4 z-50 md:hidden glass-card p-3 rounded-lg text-white hover:bg-white/10 transition-all duration-300">
    <i class="fas fa-bars sidebar-toggle-icon"></i>
</button>

<!-- Sidebar Overlay for Mobile -->
<div id="sidebarOverlay" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-40 hidden md:hidden transition-opacity duration-300"></div>

<style>
/* Sidebar Styles */
.sidebar-container {
    background: rgba(30, 30, 30, 0.95);
    backdrop-filter: blur(20px);
    border-left: 1px solid rgba(147, 51, 234, 0.3);
    box-shadow: -10px 0 30px rgba(0, 0, 0, 0.3);
}

.logo-section {
    animation: slideInRight 0.6s ease-out;
}

.user-info {
    animation: slideInRight 0.8s ease-out;
}

.navigation-menu {
    animation: slideInRight 1s ease-out;
}

.sidebar-item {
    position: relative;
    overflow: hidden;
}

.sidebar-item::before {
    content: '';
    position: absolute;
    top: 0;
    right: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(147, 51, 234, 0.2), transparent);
    transition: right 0.6s ease;
}

.sidebar-item:hover::before {
    right: 100%;
}

.active-item {
    background: linear-gradient(135deg, rgba(147, 51, 234, 0.3), rgba(59, 130, 246, 0.2));
    border: 1px solid rgba(147, 51, 234, 0.5);
    box-shadow: 0 0 20px rgba(147, 51, 234, 0.3);
}

.active-item::after {
    content: '';
    position: absolute;
    left: 0;
    top: 50%;
    transform: translateY(-50%);
    width: 4px;
    height: 60%;
    background: linear-gradient(to bottom, #9333ea, #3b82f6);
    border-radius: 0 2px 2px 0;
}

.logout-btn:hover {
    transform: translateX(-5px);
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .sidebar-container {
        transform: translateX(100%);
    }
    
    .sidebar-container.show {
        transform: translateX(0);
    }
    
    .sidebar-text {
        font-size: 0.9rem;
    }
}

/* Animations */
@keyframes slideInRight {
    from {
        opacity: 0;
        transform: translateX(30px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.sidebar-toggle-icon {
    transition: transform 0.3s ease;
}

.sidebar-toggle-icon.active {
    transform: rotate(90deg);
}

/* Hover Effects */
.logo-image {
    transition: transform 0.3s ease;
}

.logo-section:hover .logo-image {
    transform: rotate(360deg);
}

.sidebar-item i {
    transition: all 0.3s ease;
}

.sidebar-item:hover i {
    text-shadow: 0 0 10px currentColor;
}

/* Custom Scrollbar Styling */
.custom-scrollbar {
    scrollbar-width: thin;
    scrollbar-color: rgba(147, 51, 234, 0.6) rgba(255, 255, 255, 0.1);
}

.custom-scrollbar::-webkit-scrollbar {
    width: 8px;
}

.custom-scrollbar::-webkit-scrollbar-track {
    background: rgba(0, 0, 0, 0.2);
    border-radius: 10px;
    margin: 10px 0;
    box-shadow: inset 0 0 5px rgba(0, 0, 0, 0.3);
}

.custom-scrollbar::-webkit-scrollbar-thumb {
    background: linear-gradient(45deg, rgba(147, 51, 234, 0.8), rgba(59, 130, 246, 0.8));
    border-radius: 10px;
    border: 1px solid rgba(255, 255, 255, 0.1);
    box-shadow: 0 0 10px rgba(147, 51, 234, 0.5);
    transition: all 0.3s ease;
}

.custom-scrollbar::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(45deg, rgba(147, 51, 234, 1), rgba(59, 130, 246, 1));
    box-shadow: 0 0 15px rgba(147, 51, 234, 0.8);
    transform: scaleY(1.1);
}

.custom-scrollbar::-webkit-scrollbar-thumb:active {
    background: linear-gradient(45deg, rgba(168, 85, 247, 1), rgba(79, 172, 254, 1));
    box-shadow: 0 0 20px rgba(147, 51, 234, 1);
}

/* Scroll Indicator */
.sidebar-container::before {
    content: '';
    position: fixed;
    top: 0;
    right: 0;
    width: 2px;
    height: 100%;
    background: linear-gradient(to bottom, transparent, rgba(147, 51, 234, 0.3), transparent);
    z-index: 60;
    pointer-events: none;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.sidebar-container:hover::before {
    opacity: 1;
}

/* Smooth Scrolling */
.sidebar-container {
    scroll-behavior: smooth;
}

/* Mouse Wheel Enhancement */
.sidebar-container {
    overscroll-behavior: contain;
}
</style>

<script src="../js/sidebar.js"></script>