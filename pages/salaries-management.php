<?php

session_start();
require_once '../config/database.php';
$pdo = getConnection();

// التحقق من تسجيل الدخول والصلاحيات
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit();
}

// معالجة طلبات AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    try {
        switch ($_POST['action']) {
            case 'update_salary':
                $employee_id = $_POST['employee_id'];
                $monthly_salary = floatval($_POST['monthly_salary']);
                $weekly_salary = floatval($_POST['weekly_salary']);
                
                // حساب القيم التلقائية
                if ($monthly_salary && !$weekly_salary) {
                    $weekly_salary = $monthly_salary / 4;
                } elseif ($weekly_salary && !$monthly_salary) {
                    $monthly_salary = $weekly_salary * 4;
                }
                
                $stmt = $pdo->prepare("UPDATE employees SET monthly_salary = ?, weekly_salary = ? WHERE id = ?");
                $stmt->execute([$monthly_salary, $weekly_salary, $employee_id]);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'تم تحديث الراتب بنجاح',
                    'monthly_salary' => $monthly_salary,
                    'weekly_salary' => $weekly_salary
                ]);
                exit();
                
            case 'update_commission':
                $employee_id = $_POST['employee_id'];
                $commission_type = $_POST['commission_type'];
                $commission_value = floatval($_POST['commission_value']);
                
                $stmt = $pdo->prepare("UPDATE employees SET commission_type = ?, commission_value = ? WHERE id = ?");
                $stmt->execute([$commission_type, $commission_value, $employee_id]);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'تم تحديث العمولة بنجاح'
                ]);
                exit();
                
            case 'add_bonus_rule':
                $employee_id = $_POST['employee_id'];
                $condition_type = $_POST['condition_type'];
                $condition_value = floatval($_POST['condition_value']);
                $bonus_amount = floatval($_POST['bonus_amount']);
                
                $stmt = $pdo->prepare("INSERT INTO bonus_rules (employee_id, rule_name, rule_type, rule_value, condition_type, condition_value) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$employee_id, 'قاعدة مكافأة تلقائية', 'fixed_amount', $bonus_amount, 'sales_target', $condition_value]);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'تم إضافة قاعدة المكافأة بنجاح'
                ]);
                exit();
                
            case 'delete_bonus_rule':
                $rule_id = $_POST['rule_id'];
                
                $stmt = $pdo->prepare("DELETE FROM bonus_rules WHERE id = ?");
                $stmt->execute([$rule_id]);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'تم حذف قاعدة المكافأة بنجاح'
                ]);
                exit();
        }
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'حدث خطأ: ' . $e->getMessage()
        ]);
        exit();
    }
}

// جلب بيانات الموظفين
try {
    $stmt = $pdo->query("SELECT * FROM employees ORDER BY name");
    $employees = $stmt->fetchAll();
} catch (PDOException $e) {
    $employees = [];
}

// جلب قواعد المكافآت
try {
    $stmt = $pdo->query("SELECT br.*, e.name as employee_name FROM bonus_rules br JOIN employees e ON br.employee_id = e.id WHERE br.is_active = 1 ORDER BY e.name");
    $bonus_rules = $stmt->fetchAll();
} catch (PDOException $e) {
    $bonus_rules = [];
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الرواتب والعمولات - نظام سماحة المحاسبي</title>
    <link rel="icon" type="image/x-icon" href="../assets/favicon.ico">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@200;300;400;500;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        * {
            font-family: 'Tajawal', sans-serif;
        }
    </style>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        'arabic': ['Tajawal', 'Cairo', 'sans-serif']
                    }
                }
            }
        }
    </script>
</head>
<body class="font-arabic bg-cover bg-center bg-fixed min-h-screen" style="background-image: url('../assets/bg.png');">
    <!-- Overlay -->
    <div class="fixed inset-0 bg-black/30 backdrop-blur-sm"></div>
    
    <!-- Sidebar Overlay for Mobile -->
    <div id="sidebarOverlay" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-40 hidden md:hidden"></div>
    
    <!-- Include Sidebar -->
    <?php include '../includes/sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="md:mr-64 min-h-screen relative z-10">
        <!-- Header -->
        <header class="glass-card border-b border-white/20 p-6">
            <div class="flex items-center justify-between">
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
                        <h1 id="page-title" class="text-3xl font-bold text-white mb-2 typing-effect">إدارة الرواتب والعمولات</h1>
                        <p class="text-purple-200">إدارة رواتب الموظفين والعمولات وقواعد المكافآت</p>
                    </div>
                </div>
                <div class="text-left">
                    <p class="text-white font-semibold">مرحباً، <?php echo htmlspecialchars($_SESSION['username']); ?></p>
                    <p class="text-purple-200 text-sm" id="current-time"></p>
                </div>
            </div>
        </header>
        
        <!-- Content -->
        <div class="p-6 space-y-6">
        
        <!-- Employee Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
            <?php foreach ($employees as $employee): ?>
            <div class="employee-card bg-white/10 backdrop-blur-md rounded-2xl p-6 border border-white/20 hover:bg-white/15 transition-all duration-300 cursor-pointer" data-employee-id="<?php echo $employee['id']; ?>">
                <div class="flex items-center mb-4">
                    <div class="w-16 h-16 bg-gradient-to-br from-purple-500 to-blue-500 rounded-full flex items-center justify-center ml-4">
                        <!-- <i class="fas fa-user text-white text-xl"></i> -->
                        <?php if ($employee['profile_photo']) { ?>
                                        <img src="../<?php echo htmlspecialchars($employee['profile_photo']); ?>"
                                            alt="صورة <?php echo htmlspecialchars($employee['name']); ?>"
                                            class="w-20 rounded-full object-cover border-2 border-purple-400">
                                    <?php } else { ?>
                                        <i class="fas fa-user text-white text-xl"></i>
                                    <?php } ?>
                    </div>
                    <div>
                        <h3 class="text-white font-bold text-lg"><?php echo htmlspecialchars($employee['name']); ?></h3>
                        <p class="text-purple-300 text-sm"><?php echo htmlspecialchars($employee['position']); ?></p>
                    </div>
                </div>
                
                <div class="space-y-3">
                    <div class="flex justify-between items-center">
                        <span class="text-white/70">الراتب الشهري:</span>
                        <span class="text-green-300 font-bold"><?php echo number_format($employee['monthly_salary'] ?? 0); ?> ج.م</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-white/70">الراتب الأسبوعي:</span>
                        <span class="text-blue-300 font-bold"><?php echo number_format($employee['weekly_salary'] ?? 0); ?> ج.م</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-white/70">العمولة:</span>
                        <span class="text-yellow-300 font-bold">
                            <?php 
                            if ($employee['commission_type'] === 'percentage') {
                                echo $employee['commission_value'] . '%';
                            } else {
                                echo number_format($employee['commission_value'] ?? 0) . ' ج.م';
                            }
                            ?>
                        </span>
                    </div>
                </div>
                
                <button class="w-full mt-4 bg-gradient-to-r from-purple-600 to-blue-600 text-white py-2 rounded-lg hover:shadow-lg transition-all duration-300">
                    <i class="fas fa-edit ml-2"></i>
                    تعديل البيانات
                </button>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Bonus Rules Section -->
        <div class="bg-white/10 backdrop-blur-md rounded-2xl p-6 border border-white/20 mb-8">
            <h2 class="text-2xl font-bold text-white mb-6">
                <i class="fas fa-gift text-yellow-400 ml-2"></i>
                قواعد المكافآت
            </h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php foreach ($bonus_rules as $rule): ?>
                <div class="bg-white/5 rounded-lg p-4 border border-white/10">
                    <div class="flex justify-between items-start mb-2">
                        <h4 class="text-white font-semibold"><?php echo htmlspecialchars($rule['employee_name']); ?></h4>
                        <button class="delete-bonus-rule text-red-400 hover:text-red-300" data-rule-id="<?php echo $rule['id']; ?>">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                    <p class="text-purple-300 text-sm mb-2">
                        إذا كان الدخل > <?php echo number_format($rule['condition_value']); ?> ج.م
                    </p>
                    <p class="text-green-300 font-bold">
                        مكافأة: <?php echo number_format($rule['rule_value']); ?> ج.م
                    </p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <!-- Employee Details Modal -->
    <div id="employeeModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white/10 backdrop-blur-md rounded-2xl p-8 border border-white/20 w-full max-w-2xl">
                <div class="flex justify-between items-center mb-6">
                    <h2 id="modalTitle" class="text-2xl font-bold text-white">تعديل بيانات الموظف</h2>
                    <button id="closeModal" class="text-white/70 hover:text-white">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                
                <form id="salaryForm" class="space-y-6">
                    <input type="hidden" id="employeeId" name="employee_id">
                    
                    <!-- Salary Section -->
                    <div class="bg-white/5 rounded-lg p-6">
                        <h3 class="text-xl font-bold text-white mb-4">
                            <i class="fas fa-money-bill-wave text-green-400 ml-2"></i>
                            الراتب
                        </h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-white/70 mb-2">الراتب الشهري (ج.م)</label>
                                <input type="number" id="monthlySalary" name="monthly_salary" class="w-full bg-white/10 border border-white/20 rounded-lg px-4 py-3 text-white placeholder-white/50 focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="0">
                            </div>
                            <div>
                                <label class="block text-white/70 mb-2">الراتب الأسبوعي (ج.م)</label>
                                <input type="number" id="weeklySalary" name="weekly_salary" class="w-full bg-white/10 border border-white/20 rounded-lg px-4 py-3 text-white placeholder-white/50 focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="0">
                            </div>
                        </div>
                        
                        <button type="button" id="updateSalary" class="mt-4 bg-gradient-to-r from-green-600 to-emerald-600 text-white px-6 py-2 rounded-lg hover:shadow-lg transition-all duration-300">
                            <i class="fas fa-save ml-2"></i>
                            حفظ الراتب
                        </button>
                    </div>
                    
                    <!-- Commission Section -->
                    <div class="bg-white/5 rounded-lg p-6">
                        <h3 class="text-xl font-bold text-white mb-4">
                            <i class="fas fa-percentage text-yellow-400 ml-2"></i>
                            العمولة
                        </h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-white/70 mb-2">نوع العمولة</label>
                                <select id="commissionType" name="commission_type" class="w-full bg-white/10 border border-white/20 rounded-lg px-4 py-3 text-white focus:outline-none focus:ring-2 focus:ring-purple-500">
                                    <option value="fixed">مبلغ ثابت</option>
                                    <option value="percentage">نسبة مئوية</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-white/70 mb-2">قيمة العمولة</label>
                                <input type="number" id="commissionValue" name="commission_value" class="w-full bg-white/10 border border-white/20 rounded-lg px-4 py-3 text-white placeholder-white/50 focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="0">
                            </div>
                        </div>
                        
                        <button type="button" id="updateCommission" class="mt-4 bg-gradient-to-r from-yellow-600 to-orange-600 text-white px-6 py-2 rounded-lg hover:shadow-lg transition-all duration-300">
                            <i class="fas fa-save ml-2"></i>
                            حفظ العمولة
                        </button>
                    </div>
                    
                    <!-- Bonus Rules Section -->
                    <div class="bg-white/5 rounded-lg p-6">
                        <h3 class="text-xl font-bold text-white mb-4">
                            <i class="fas fa-gift text-purple-400 ml-2"></i>
                            إضافة قاعدة مكافأة
                        </h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-white/70 mb-2">شرط المكافأة (الدخل أكبر من)</label>
                                <input type="number" id="conditionValue" name="condition_value" class="w-full bg-white/10 border border-white/20 rounded-lg px-4 py-3 text-white placeholder-white/50 focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="6000">
                            </div>
                            <div>
                                <label class="block text-white/70 mb-2">مقدار المكافأة (ج.م)</label>
                                <input type="number" id="bonusAmount" name="bonus_amount" class="w-full bg-white/10 border border-white/20 rounded-lg px-4 py-3 text-white placeholder-white/50 focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="200">
                            </div>
                        </div>
                        
                        <button type="button" id="addBonusRule" class="mt-4 bg-gradient-to-r from-purple-600 to-pink-600 text-white px-6 py-2 rounded-lg hover:shadow-lg transition-all duration-300">
                            <i class="fas fa-plus ml-2"></i>
                            إضافة قاعدة المكافأة
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- إشعار النجاح/الخطأ -->
    <div id="notification" class="fixed top-4 left-1/2 transform -translate-x-1/2 backdrop-blur-sm bg-green-500/90 text-white px-6 py-3 rounded-lg shadow-lg z-50 hidden">
        <i class="fas fa-check-circle ml-2"></i>
        <span id="notificationText">تم الحفظ بنجاح</span>
    </div>

    <script src="../js/salaries-management.js"></script>
    <script src="../js/sidebar.js"></script>
</body>
</html>