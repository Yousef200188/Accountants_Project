<?php

session_start();
require_once '../config/database.php';
$pdo = getConnection();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$user_name = $_SESSION['name'];
// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'get_income_data') {
            $filter_time = $_POST['filter_time'] ?? 'week';
            $filter_service = $_POST['filter_service'] ?? '';
            $filter_employee = $_POST['filter_employee'] ?? '';
            $date_from = $_POST['date_from'] ?? '';
            $date_to = $_POST['date_to'] ?? '';

            // Build WHERE clause based on user role
            $where_conditions = [];
            $params = [];

            // Employee can only see their own records
            if ($user_role !== 'admin') {
                $where_conditions[] = "i.user_id = ?";
                $params[] = $user_id;
            } else if ($filter_employee && $filter_employee !== 'all') {
                $where_conditions[] = "i.user_id = ?";
                $params[] = $filter_employee;
            }

            // Time filter
            if ($filter_time === 'week') {
                $where_conditions[] = "i.created_at >= DATE_SUB(NOW(), INTERVAL 1 WEEK)";
            } elseif ($filter_time === 'month') {
                $where_conditions[] = "i.created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
            } elseif ($filter_time === 'custom' && $date_from && $date_to) {
                $where_conditions[] = "DATE(i.created_at) BETWEEN ? AND ?";
                $params[] = $date_from;
                $params[] = $date_to;
            }

            // Service filter
            if ($filter_service && $filter_service !== 'all') {
                $where_conditions[] = "i.service_id = ?";
                $params[] = $filter_service;
            }

            $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

            $sql = "SELECT i.*, 
                s.name as service_name, 
                s.icon_path as service_icon, 
                COALESCE(s.color, '#8b45db') as service_color,
                c.name as client_name, 
                e.name as employee_name,
                DATE_FORMAT(i.income_date, '%Y-%m-%d') as date,
                DATE_FORMAT(i.income_date, '%W') as day_name
        FROM income i
        LEFT JOIN services s ON i.service_id = s.id
        LEFT JOIN clients c ON i.client_id = c.id
        LEFT JOIN users e ON i.user_id = e.id
        {$where_clause}
        ORDER BY i.income_date DESC";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $income_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            // print_r($income_data);
            echo json_encode(['success' => true, 'data' => $income_data]);
            exit;
        }

        if ($action === 'get_services') {
            $sql = "SELECT id, name, icon_path, color FROM services ORDER BY name";
            $stmt = $pdo->query($sql);
            $services = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['success' => true, 'data' => $services]);
            exit;
        }

        if ($action === 'get_employees') {
            if ($user_role === 'admin') {
                $sql = "SELECT id, name FROM users WHERE role IN ('admin', 'employee') ORDER BY name";
                $stmt = $pdo->query($sql);
                $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

                echo json_encode(['success' => true, 'data' => $employees]);
            } else {
                echo json_encode(['success' => false, 'message' => 'غير مصرح']);
            }
            exit;
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'حدث خطأ: ' . $e->getMessage()]);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>سجل الدخل - سماحة المحاسبي</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@200;300;400;500;700;800;900&display=swap"
        rel="stylesheet">
    <style>
        * {
            font-family: 'Tajawal', sans-serif;
        }

        body {
            background-image: url('../assets/bg.png');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            background-repeat: no-repeat;
        }

        .glass-effect {
            background: rgba(139, 69, 219, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(139, 69, 219, 0.2);
        }

        .glass-card {
            background: rgba(30, 30, 30, 0.8);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(139, 69, 219, 0.3);
        }

        .income-row {
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .income-row:hover {
            background: rgba(139, 69, 219, 0.15);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(139, 69, 219, 0.3);
        }

        .filter-btn {
            transition: all 0.3s ease;
        }

        .filter-btn:hover {
            background: rgba(139, 69, 219, 0.2);
            transform: scale(1.05);
        }

        .filter-btn.active {
            background: linear-gradient(135deg, #8b45db, #a855f7);
            color: white;
        }

        .amount-positive {
            color: #10b981;
            text-shadow: 0 0 10px rgba(16, 185, 129, 0.5);
        }

        .service-icon {
            transition: all 0.3s ease;
        }

        .service-icon:hover {
            transform: rotate(10deg) scale(1.1);
        }

        .floating-particles {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 1;
        }

        .particle {
            position: absolute;
            background: rgba(139, 69, 219, 0.6);
            border-radius: 50%;
            animation: float 6s infinite ease-in-out;
        }

        @keyframes float {

            0%,
            100% {
                transform: translateY(0px) rotate(0deg);
                opacity: 0.7;
            }

            50% {
                transform: translateY(-20px) rotate(180deg);
                opacity: 1;
            }
        }

        .typing-animation {
            overflow: hidden;
            border-right: 3px solid #8b45db;
            white-space: nowrap;
            animation: typing 3s steps(20, end), blink-caret 0.75s step-end infinite;
        }

        @keyframes typing {
            from {
                width: 0;
            }

            to {
                width: 100%;
            }
        }

        @keyframes blink-caret {

            from,
            to {
                border-color: transparent;
            }

            50% {
                border-color: #8b45db;
            }
        }

        .fade-in {
            animation: fadeIn 0.8s ease-in;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>

<body class="min-h-screen text-white">
    <!-- Floating Particles -->
    <div class="floating-particles" id="particles"></div>

    <div class="container mx-auto px-4 py-8 relative z-10">
        <!-- Header -->
        <div class="text-center mb-8">
            <h1 class="text-4xl font-bold mb-2 typing-animation" id="pageTitle">سجل الدخل</h1>
            <p class="text-purple-300">عرض وإدارة سجلات الدخل</p>
        </div>

        <!-- Filters Section -->
        <div class="glass-card rounded-2xl p-6 mb-8 fade-in">
            <h2 class="text-xl font-bold mb-4 text-purple-300">
                <i class="fas fa-filter mr-2"></i>
                الفلاتر
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Time Filter -->
                <div>
                    <label class="block text-sm font-medium mb-2 text-purple-300">الفترة الزمنية</label>
                    <select id="filterTime"
                        class="w-full glass-effect rounded-lg px-4 py-2 text-white focus:outline-none focus:ring-2 focus:ring-purple-500">
                        <option value="week">هذا الأسبوع</option>
                        <option value="month">هذا الشهر</option>
                        <option value="custom">فترة مخصصة</option>
                    </select>
                </div>

                <!-- Service Filter -->
                <div>
                    <label class="block text-sm font-medium mb-2 text-purple-300">الخدمة</label>
                    <select id="filterService"
                        class="w-full glass-effect rounded-lg px-4 py-2 text-white focus:outline-none focus:ring-2 focus:ring-purple-500">
                        <option value="all">جميع الخدمات</option>
                    </select>
                </div>

                <!-- Employee Filter (Admin Only) -->
                <?php if ($user_role === 'admin'): ?>
                    <div>
                        <label class="block text-sm font-medium mb-2 text-purple-300">الموظف</label>
                        <select id="filterEmployee"
                            class="w-full glass-effect rounded-lg px-4 py-2 text-white focus:outline-none focus:ring-2 focus:ring-purple-500">
                            <option value="all">جميع الموظفين</option>
                        </select>
                    </div>
                <?php endif; ?>

                <!-- Apply Filter Button -->
                <div class="flex items-end">
                    <button id="applyFilters"
                        class="w-full filter-btn glass-effect rounded-lg px-4 py-2 text-white font-medium hover:bg-purple-600 transition-all duration-300">
                        <i class="fas fa-search mr-2"></i>
                        تطبيق الفلاتر
                    </button>
                </div>
            </div>

            <!-- Custom Date Range (Hidden by default) -->
            <div id="customDateRange" class="hidden mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-2 text-purple-300">من تاريخ</label>
                    <input type="date" id="dateFrom"
                        class="w-full glass-effect rounded-lg px-4 py-2 text-white focus:outline-none focus:ring-2 focus:ring-purple-500">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2 text-purple-300">إلى تاريخ</label>
                    <input type="date" id="dateTo"
                        class="w-full glass-effect rounded-lg px-4 py-2 text-white focus:outline-none focus:ring-2 focus:ring-purple-500">
                </div>
            </div>
        </div>

        <!-- Income Records Section -->
        <div class="glass-card rounded-2xl p-6 fade-in">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-xl font-bold text-purple-300">
                    <i class="fas fa-list mr-2"></i>
                    سجلات الدخل
                </h2>
                <div class="text-sm text-purple-300">
                    <span id="recordsCount">0</span> سجل
                </div>
            </div>

            <!-- Loading Spinner -->
            <div id="loadingSpinner" class="text-center py-8">
                <i class="fas fa-spinner fa-spin text-3xl text-purple-400"></i>
                <p class="mt-2 text-purple-300">جاري التحميل...</p>
            </div>

            <!-- Income Records Table -->
            <div id="incomeRecords" class="hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-purple-500/30">
                                <th class="text-right py-3 px-4 text-purple-300">الخدمة</th>
                                <th class="text-right py-3 px-4 text-purple-300">العميل</th>
                                <?php if ($user_role === 'admin'): ?>
                                    <th class="text-right py-3 px-4 text-purple-300">الموظف</th>
                                <?php endif; ?>
                                <th class="text-right py-3 px-4 text-purple-300">المبلغ</th>
                                <th class="text-right py-3 px-4 text-purple-300">التاريخ</th>
                            </tr>
                        </thead>
                        <tbody id="incomeTableBody">
                            <!-- Records will be loaded here -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- No Records Message -->
            <div id="noRecords" class="hidden text-center py-8">
                <i class="fas fa-inbox text-4xl text-purple-400 mb-4"></i>
                <p class="text-purple-300">لا توجد سجلات دخل</p>
            </div>
        </div>

        <!-- Back Button -->
        <div class="text-center mt-8">
            <a href="<?php echo $user_role === 'admin' ? '../pages/admin-dashboard.php' : '../pages/employee-dashboard.php'; ?>"
                class="inline-flex items-center glass-effect rounded-lg px-6 py-3 text-white font-medium hover:bg-purple-600 transition-all duration-300">
                <i class="fas fa-arrow-right mr-2"></i>
                العودة للوحة الرئيسية
            </a>
        </div>
    </div>

    <!-- Notification -->
    <div id="notification"
        class="fixed top-4 left-4 glass-effect rounded-lg p-4 text-white transform -translate-x-full transition-transform duration-300 z-50">
        <div class="flex items-center">
            <i id="notificationIcon" class="fas fa-info-circle mr-2"></i>
            <span id="notificationMessage"></span>
        </div>
    </div>

    <script src="../js/income-log.js"></script>
</body>

</html>