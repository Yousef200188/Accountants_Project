<?php

session_start();

// التحقق من تسجيل الدخول والصلاحيات
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'account_manager'])) {
    header('Location: ../index.php');
    exit();
}

require_once '../config/database.php';
$pdo = getConnection();

// معالجة طلبات AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    $action = $_POST['action'] ?? '';
    
    try {
        $pdo = getConnection();
        
        switch ($action) {
            case 'get_employee_details':
                $employee_id = $_POST['employee_id'] ?? 0;
                $start_date = $_POST['start_date'] ?? date('Y-m-d', strtotime('-7 days'));
                $end_date = $_POST['end_date'] ?? date('Y-m-d');
                // جلب بيانات الموظف
                $stmt = $pdo->prepare("
                    SELECT e.*, 
                           COALESCE(e.monthly_salary, 0) as monthly_salary,
                           COALESCE(e.weekly_salary, 0) as weekly_salary,
                           COALESCE(e.commission_type, 'percentage') as commission_type,
                           COALESCE(e.commission_value, 0) as commission_value
                    FROM employees e
                    WHERE e.id = ? AND e.is_active = 1
                ");
                $stmt->execute([$employee_id]);
                $employee = $stmt->fetch();
                // echo '<pre>';
                // var_dump($employee);
                // die();
                if (!$employee) {
                    echo json_encode(['success' => false, 'message' => 'الموظف غير موجود']);
                    exit();
                }
                $user = 'SELECT * FROM users WHERE username = ?';
                $stmt = $pdo->prepare($user);
                $stmt->execute([$employee['username']]);
                $user = $stmt->fetch();
                
                // جلب الدخل في الفترة المحددة
                $stmt = $pdo->prepare("
                    SELECT i.*, s.name as service_name, c.name as client_name
                    FROM income i
                    LEFT JOIN services s ON i.service_id = s.id
                    LEFT JOIN clients c ON i.client_id = c.id
                    WHERE i.user_id = ? AND i.income_date BETWEEN ? AND ?
                    ORDER BY i.income_date DESC
                ");
                $stmt->execute([$user['id'], $start_date, $end_date]);
                $income_records = $stmt->fetchAll();
                
                // حساب إجمالي الدخل
                $total_income = array_sum(array_column($income_records, 'amount'));
                
                // جلب الخصومات في الفترة المحددة
                $stmt = $pdo->prepare("
                    SELECT *
                    FROM deductions
                    WHERE employee_id = ? 
                    ORDER BY created_at DESC
                ");
                $stmt->execute([$employee_id]);
                $deductions = $stmt->fetchAll();
                // حساب إجمالي الخصومات
                $total_deductions = array_sum(array_column($deductions, 'amount'));
                
                // جلب قواعد المكافآت
                $stmt = $pdo->prepare("
                    SELECT *
                    FROM bonus_rules
                    WHERE employee_id = ? AND is_active = 1
                ");
                $stmt->execute([$employee_id]);
                $bonus_rules = $stmt->fetchAll();
                
                // حساب العمولة
                $commission_amount = 0;
                if ($employee['commission_type'] === 'percentage') {
                    $commission_amount = ($total_income * $employee['commission_value']) / 100;
                } else {
                    $commission_amount = $employee['commission_value'];
                }
                
                // حساب المكافآت
                $bonus_amount = 0;
                foreach ($bonus_rules as $rule) {
                    if ($rule['condition_type'] === 'sales_target' && $total_income >= $rule['condition_value']) {
                        if ($rule['rule_type'] === 'percentage') {
                            $bonus_amount += ($total_income * $rule['rule_value']) / 100;
                        } else {
                            $bonus_amount += $rule['rule_value'];
                        }
                    }
                }
                
                // حساب الراتب (أسبوعي أو شهري)
                $salary = 0;
                $days_in_period = (strtotime($end_date) - strtotime($start_date)) / (60 * 60 * 24) + 1;
                if ($employee['weekly_salary'] > 0) {
                    $salary = ($employee['weekly_salary'] / 7) * $days_in_period;
                } else {
                    $salary = ($employee['monthly_salary'] / 30) * $days_in_period;
                }
                
                // الإجمالي النهائي
                $total_final = $salary + $commission_amount + $bonus_amount - $total_deductions;
                
                echo json_encode([
                    'success' => true,
                    'employee' => $employee,
                    'income_records' => $income_records,
                    'deductions' => $deductions,
                    'bonus_rules' => $bonus_rules,
                    'summary' => [
                        'total_income' => $total_income,
                        'total_deductions' => $total_deductions,
                        'commission_amount' => $commission_amount,
                        'bonus_amount' => $bonus_amount,
                        'salary' => $salary,
                        'total_final' => $total_final
                    ]
                ]);
                break;
                
            case 'get_employees_filtered':
                $start_date = $_POST['start_date'] ?? date('Y-m-d', strtotime('-7 days'));
                $end_date = $_POST['end_date'] ?? date('Y-m-d');
                $stmt = $pdo->prepare("SELECT e.*, COALESCE(e.profile_photo, '../assets/default-avatar.png') as profile_photo FROM employees e WHERE e.is_active = 1 AND (e.updated_at BETWEEN ? AND ?) ORDER BY e.name");
                $stmt->execute([$start_date, $end_date]);
                $employees = $stmt->fetchAll();
                echo json_encode(['success' => true, 'employees' => $employees]);
                exit();
                
            default:
                echo json_encode(['success' => false, 'message' => 'عملية غير صحيحة']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'حدث خطأ: ' . $e->getMessage()]);
    }
    exit();
}

// جلب جميع الموظفين النشطين
try {
    $pdo = getConnection();
    $stmt = $pdo->query("
        SELECT e.*, 
               COALESCE(e.profile_photo, '../assets/default-avatar.png') as profile_photo
        FROM employees e
        WHERE e.is_active = 1
        ORDER BY e.name
    ");
    $employees = $stmt->fetchAll();
} catch (Exception $e) {
    $employees = [];
    error_log("Error fetching employees: " . $e->getMessage());
}
// تحديد بداية ونهاية الأسبوع الحالي (من السبت إلى الخميس)
$today = new DateTime();
$dayOfWeek = (int)$today->format('w'); // 0: الأحد، 6: السبت
$startOfWeek = clone $today;
$startOfWeek->modify('-' . (($dayOfWeek + 1) % 7) . ' days');
$startOfWeek->setTime(0, 0, 0);
$endOfWeek = clone $startOfWeek;
$endOfWeek->modify('+5 days');
$endOfWeek->setTime(23, 59, 59);

// تعديل الراتب ليكون صفر إذا كان تاريخ التحديث خارج الأسبوع الحالي
foreach ($employees as &$employee) {
    $dateField = isset($employee['updated_at']) ? $employee['updated_at'] : (isset($employee['created_at']) ? $employee['created_at'] : null);
    if ($dateField) {
        $updateDate = new DateTime($dateField);
        if ($updateDate < $startOfWeek || $updateDate > $endOfWeek) {
            $employee['weekly_salary'] = 0;
            $employee['monthly_salary'] = 0;
            $employee['salary'] = 0;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>حسابات الموظفين - نظام سماحة المحاسبي</title>
    <link rel="icon" type="image/x-icon" href="../assets/favicon.ico">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@200;300;400;500;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        'arabic': ['Tajawal', 'Arial', 'sans-serif']
                    }
                }
            }
        }
    </script>
    <style>
        * {
            font-family: 'Tajawal', sans-serif;
        }
        
        body {
            color: white;
        }
        * {
            color: inherit;
        }
        .employee-card {
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .employee-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(147, 51, 234, 0.3);
        }
        .preloader {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 9999;
        }
        .spinner {
            border: 4px solid rgba(147, 51, 234, 0.3);
            border-top: 4px solid #9333ea;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 1000;
        }
        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .modal-content {
            max-width: 90vw;
            max-height: 90vh;
            overflow-y: auto;
        }
    </style>
</head>
<body class="font-arabic bg-cover bg-center bg-fixed min-h-screen" style="background-image: url('../assets/bg.png');">
    <!-- خلفية مظلمة شفافة -->
    <div class="fixed inset-0 bg-black bg-opacity-40 backdrop-blur-sm"></div>
    
    <!-- Sidebar Overlay for Mobile -->
    <div id="sidebarOverlay" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-40 hidden md:hidden"></div>
    
    <!-- الشريط الجانبي -->
    <?php include '../includes/sidebar.php'; ?>
    
    <!-- Preloader -->
    <div id="preloader" class="preloader">
        <div class="flex items-center justify-center h-full">
            <div class="text-center">
                <div class="spinner mx-auto mb-4"></div>
                <p class="text-white text-lg">جاري تجميع بيانات الموظف...</p>
            </div>
        </div>
    </div>
    
    <!-- المحتوى الرئيسي -->
    <div class="mr-0 md:mr-64 p-8 relative z-10">
        <!-- Header -->
        <header class="mb-8">
            <div class="flex justify-between items-center">
                <div class="flex items-center">
                    <!-- Mobile Sidebar Toggle -->
                    <button id="sidebarToggle" class="md:hidden ml-4 p-2 rounded-lg glass-card border border-white/20 text-white hover:bg-white/10 transition-all duration-300">
                        <div class="sidebar-toggle-icon">
                            <span class="block w-6 h-0.5 bg-white mb-1 transition-all duration-300"></span>
                            <span class="block w-6 h-0.5 bg-white mb-1 transition-all duration-300"></span>
                            <span class="block w-6 h-0.5 bg-white transition-all duration-300"></span>
                        </div>
                    </button>
                    
                    <div>
                        <h1 class="text-4xl font-bold text-white mb-2">حسابات الموظفين</h1>
                        <p class="text-purple-200">عرض وإدارة حسابات جميع الموظفين</p>
                    </div>
                </div>
            </div>
        </header>
        
        <!-- فلتر التاريخ -->
        <div class="glass-card p-6 rounded-xl border border-white/20 mb-8">
            <h2 class="text-2xl font-bold text-white mb-4 flex items-center">
                <i class="fas fa-calendar-alt ml-3 text-blue-400"></i>
                فلتر التاريخ
            </h2>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-white font-semibold mb-2">من تاريخ</label>
                    <input type="date" id="startDate" 
                           class="glass-input w-full p-3 rounded-lg text-white border border-white/20 focus:border-purple-400 transition-all duration-300"
                           value="<?php echo date('Y-m-d', strtotime('-7 days')); ?>">
                </div>
                
                <div>
                    <label class="block text-white font-semibold mb-2">إلى تاريخ</label>
                    <input type="date" id="endDate" 
                           class="glass-input w-full p-3 rounded-lg text-white border border-white/20 focus:border-purple-400 transition-all duration-300"
                           value="<?php echo date('Y-m-d'); ?>">
                </div>
                
                <div class="flex items-end">
                    <button id="applyFilter" 
                            class="add-button w-full px-6 py-3 rounded-lg text-white font-semibold hover:scale-105 transition-all duration-300 flex items-center justify-center">
                        <i class="fas fa-filter ml-2"></i>
                        تطبيق الفلتر
                    </button>
                </div>
            </div>
        </div>
        
        <!-- كروت الموظفين -->
        <div class="glass-card p-8 rounded-xl border border-white/20">
            <h2 class="text-2xl font-bold text-white mb-6 flex items-center">
                <i class="fas fa-users ml-3 text-green-400"></i>
                الموظفين
            </h2>
            
            <?php if (empty($employees)): ?>
            <div class="text-center py-12">
                <i class="fas fa-user-slash text-6xl text-gray-400 mb-4"></i>
                <p class="text-gray-400 text-lg">لا يوجد موظفين مسجلين</p>
            </div>
            <?php else: ?>
            <div id="employeesGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <?php foreach ($employees as $employee): ?>
                <div class="employee-card glass-card p-6 rounded-xl border border-white/20 hover:scale-105 transition-all duration-300"
                     data-employee-id="<?php echo $employee['id']; ?>">
                    <!-- صورة الموظف -->
                    <div class="flex justify-center mb-4">
                        <img src="<?php echo !empty($employee['profile_photo']) && file_exists('../' . $employee['profile_photo']) ? '../' . htmlspecialchars($employee['profile_photo']) : '../assets/default-avatar.png'; ?>" 
                             alt="صورة <?php echo htmlspecialchars($employee['name']); ?>" 
                             class="w-20 h-20 rounded-full border-2 border-purple-400 object-cover"
                             onerror="this.src='../assets/default-avatar.png'; this.onerror=null;">
                    </div>
                    
                    <!-- اسم الموظف -->
                    <h3 class="text-xl font-bold text-white text-center mb-2">
                        <?php echo htmlspecialchars($employee['name']); ?>
                    </h3>
                    
                    <!-- المنصب -->
                    <p class="text-purple-200 text-center mb-4">
                        <?php echo htmlspecialchars($employee['position'] ?? 'موظف'); ?>
                    </p>
                    
                    <!-- معلومات سريعة -->
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-gray-300">الراتب الشهري:</span>
                            <span class="text-green-400"><?php echo number_format($employee['monthly_salary'] ?? 0); ?> ج.م</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-300">العمولة:</span>
                            <span class="text-blue-400">
                                <?php 
                                if ($employee['commission_type'] === 'percentage') {
                                    echo $employee['commission_value'] . '%';
                                } else {
                                    echo number_format($employee['commission_value']) . ' ج.م';
                                }
                                ?>
                            </span>
                        </div>
                    </div>
                    
                    <!-- زر عرض التفاصيل -->
                    <div class="mt-4 text-center">
                        <button class="view-details-btn bg-purple-600/70 hover:bg-purple-600/90 px-4 py-2 rounded-lg text-white transition-all duration-300">
                            <i class="fas fa-eye ml-1"></i>
                            عرض التفاصيل
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- مودال تفاصيل الموظف -->
    <div id="employeeModal" class="modal">
        <div class="modal-content glass-card rounded-xl border border-white/20 p-8 m-4 w-full">
            <!-- رأس المودال -->
            <div class="flex justify-between items-center mb-6">
                <h2 id="modalTitle" class="text-2xl font-bold text-white">تفاصيل حساب الموظف</h2>
                <button id="closeModal" class="text-white hover:text-red-400 transition-colors duration-300">
                    <i class="fas fa-times text-2xl"></i>
                </button>
            </div>
            
            <!-- محتوى المودال -->
            <div id="modalContent">
                <!-- سيتم ملؤه بواسطة JavaScript -->
            </div>
        </div>
    </div>
    
    <!-- رسائل التنبيه -->
    <div id="notification" class="fixed top-4 left-4 right-4 z-60 hidden">
        <div class="glass-card p-4 rounded-lg text-white text-center border">
            <span id="notificationText"></span>
        </div>
    </div>
    
    <script src="../js/employee-accounts.js"></script>
    <script src="../js/sidebar.js"></script>
</body>
</html>