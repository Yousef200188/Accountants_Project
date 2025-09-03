<?php

session_start();



// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employee') {
    
    // تنظيف الجلسة في حالة وجود بيانات غير صحيحة
    session_unset();
    session_destroy();
    header('Location: ../index.php');
    exit();
}

// print_r($_SESSION);
// die();
require_once '../config/database.php';
$pdo = getConnection();

// التحقق من وجود الموظف في قاعدة البيانات
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
    $stmt->execute([$_SESSION['username']]);
    $employee_data = $stmt->fetch();

    if (!$employee_data) {
        session_destroy();
        header('Location: ../index.php');
        exit();
    }
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    header('Location: ../index.php');
    exit();
}

// معالجة طلبات AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    $action = $_POST['action'] ?? '';
    $sql = "SELECT id FROM employees WHERE username = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$_SESSION['username']]);
    $employee = $stmt->fetch();
    $employee_id = $employee['id'];

    try {
        if ($_SESSION['table'] == 'users') {
            $sql = "SELECT * FROM employees WHERE username = ? AND is_active = 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$_SESSION['username']]);
            $employee = $stmt->fetch();
            // var_dump($employee);
        }
        $id = $employee_id;
        switch ($action) {
            case 'get_weekly_income':
                $week = $_POST['week'] ?? date('W');
                $year = $_POST['year'] ?? date('Y');

                $stmt = $pdo->prepare("
                    SELECT COALESCE(SUM(amount), 0) as total_income 
                    FROM income 
                    WHERE user_id = ? AND YEAR(income_date) = ? AND WEEK(income_date, 1) = ?
                ");
                $stmt->execute([$_SESSION['user_id'], $year, $week]);
                $result = $stmt->fetch();

                echo json_encode([
                    'success' => true,
                    'income' => $result['total_income'] ?? 0
                ]);
                break;

            case 'get_monthly_income':
                $month = $_POST['month'] ?? date('n');
                $year = $_POST['year'] ?? date('Y');

                $stmt = $pdo->prepare("
                    SELECT COALESCE(SUM(amount), 0) as total_income 
                    FROM income 
                    WHERE user_id = ? AND YEAR(income_date) = ? AND MONTH(income_date) = ?
                ");
                $stmt->execute([$_SESSION['user_id'], $year, $month]);
                $result = $stmt->fetch();
                echo json_encode([
                    'success' => true,
                    'income' => $result['total_income'] ?? 0
                ]);
                break;

            case 'get_employee_status':
                // جلب بيانات الموظف

                $stmt = $pdo->prepare("
                            SELECT 
                            e.*, 
                            COALESCE(e.weekly_salary, 0) as weekly_salary,
                            COALESCE(e.commission, 0) as commission_percentage,
                            COALESCE(e.commission_value, 0) as commission_amount,
                            COALESCE(e.bonus_threshold, 0) as bonus_threshold,
                            
                            (
                                SELECT SUM(i.amount) 
                                FROM income i 
                                WHERE i.user_id = ?  AND YEARWEEK(i.income_date, 7) = YEARWEEK(CURDATE(), 7)
                            ) as income_amount,
                        
                            (
                                SELECT b.condition_value
                                FROM bonus_rules b
                                WHERE b.employee_id = e.id
                                  AND b.condition_value > (
                                      SELECT SUM(i.amount)
                                      FROM income i
                                      WHERE i.user_id = ? AND YEARWEEK(i.income_date, 7) = YEARWEEK(CURDATE(), 7)
                                  )
                                ORDER BY b.condition_value ASC
                                LIMIT 1
                            ) as next_bonus_condition,
                            
                            (
                                SELECT b.rule_value
                                FROM bonus_rules b
                                WHERE b.employee_id = e.id
                                  AND b.condition_value > (
                                      SELECT SUM(i.amount)
                                      FROM income i
                                      WHERE i.user_id = ? AND YEARWEEK(i.income_date, 7) = YEARWEEK(CURDATE(), 7)
                                  )
                                ORDER BY b.condition_value ASC
                                LIMIT 1
                            ) as next_bonus_rule_value,
                            
                            (
                              SELECT SUM(b2.rule_value)
                              FROM bonus_rules b2
                              WHERE b2.employee_id = e.id
                                AND b2.condition_value < (
                                  SELECT MIN(b3.condition_value)
                                  FROM bonus_rules b3
                                  WHERE b3.employee_id = e.id
                                    AND b3.condition_value > (
                                      SELECT IFNULL(SUM(i.amount), 0)
                                      FROM income i
                                      WHERE i.user_id = ? AND YEARWEEK(i.income_date, 7) = YEARWEEK(CURDATE(), 7)
                                    )
                                )
                            ) AS total_rule_values_less_than_next_bonus
                                                        
                        
                        FROM employees e
                        WHERE e.id = ? AND e.is_active = 1
                ");
                
                
               
                $stmt->execute([$_SESSION['user_id'] , $id , $_SESSION['user_id'] , $_SESSION['user_id'] , $id]);
                $employee = $stmt->fetch();
                
                
                
                
                 $stmt = $pdo->prepare("SELECT condition_value from bonus_rules WHERE employee_id = ? ORDER BY condition_value DESC LIMIT 1");
                $stmt->execute([$id ]);
                $condition = $stmt->fetch(PDO::FETCH_ASSOC);
                $cvalue = $condition['condition_value'] ?? null;
                $employee['next_bonus_condition'] = $employee['next_bonus_condition'] ?? $cvalue;
                
                $employee['total_rule_values_less_than_next_bonus'] = $employee['total_rule_values_less_than_next_bonus'] ?? 0;

                // حساب الخصومات
                $stmt = $pdo->prepare("
                    SELECT 
                        COALESCE(SUM(CASE WHEN reason LIKE '%غياب%' THEN amount ELSE 0 END), 0) as absence_deduction,
                        COALESCE(SUM(CASE WHEN reason NOT LIKE '%غياب%' THEN amount ELSE 0 END), 0) as general_deduction
                    FROM deductions 
                    WHERE employee_id = ? AND YEAR(created_at) = ? AND WEEK(created_at, 1) = ?
                ");
                $stmt->execute([$id, date('Y'), date('W')]);
                $deductions = $stmt->fetch();
                // var_dump($deductions);
                // حساب الدخل الأسبوعي الحالي
                $stmt = $pdo->prepare("
                    SELECT COALESCE(SUM(amount), 0) as weekly_income 
                    FROM income 
                    WHERE user_id = ? AND YEAR(income_date) = ? AND WEEK(income_date, 1) = ?
                ");
                $stmt->execute([$_SESSION['user_id'], date('Y'), date('W')]);
                $income_result = $stmt->fetch();
                $weekly_income = $income_result['weekly_income'];

                // حساب نسبة التقدم نحو المكافأة
                $bonus_progress = min(100, ($employee['income_amount'] / $employee['next_bonus_condition']) * 100);
                
                
                $next_bonus_condition = $employee['next_bonus_condition'];
                $next_bonus_rule_value = $employee['next_bonus_rule_value'];
                
                if($bonus_progress == 100){
                    $stmt = $pdo->prepare("
                                            SELECT SUM(rule_value)
                                            FROM bonus_rules 
                                            WHERE employee_id = ?
                                             ");
                    $stmt->execute([$id]);
                    $total_rule_values_less_than_next_bonus = $stmt->fetchColumn();
                    
                } else {
                    
                $total_rule_values_less_than_next_bonus = $employee['total_rule_values_less_than_next_bonus'];
                }
                
               
                
                echo json_encode([
                    'success' => true,
                    'employee' => $employee,
                    'deductions' => $deductions,
                    'weekly_income' => $weekly_income,
                    'bonus_progress' => round($bonus_progress, 1),
                    'next_bonus_condition' => $next_bonus_condition,
                    'next_bonus_rule_value' => $next_bonus_rule_value,
                    'total_rule_values_less_than_next_bonus' => $total_rule_values_less_than_next_bonus,
                ]);
                break;

            case 'upload_photo':
                if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                    $upload_dir = '../uploads/profiles/';
                    $employee = 'SELECT * FROM employees WHERE id = ?';
                    $stmt = $pdo->prepare($employee);
                    $stmt->execute([$employee_id]);
                    $employee = $stmt->fetch();
                    if($employee['profile_photo']) {
                        // حذف الصورة القديمة إذا كانت موجودة
                        $old_photo_path = '../' . $employee['profile_photo'];
                        if (file_exists($old_photo_path)) {
                            unlink($old_photo_path);
                        }
                    }
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }

                    $file_extension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                    $new_filename = 'employee_' . $employee_id . '_' . time() . '.' . $file_extension;
                    $upload_path = $upload_dir . $new_filename;

                    if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_path)) {
                        // تحديث مسار الصورة في قاعدة البيانات
                        $stmt = $pdo->prepare("UPDATE employees SET profile_photo = ? WHERE id = ?");
                        $stmt->execute(['uploads/profiles/' . $new_filename, $_SESSION['user_id']]);

                        echo json_encode([
                            'success' => true,
                            'message' => 'تم تحديث الصورة الشخصية بنجاح',
                            'photo_url' => '../uploads/profiles/' . $new_filename
                        ]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'فشل في رفع الصورة']);
                    }
                } else {
                    echo json_encode(['success' => false, 'message' => 'لم يتم اختيار صورة صحيحة']);
                }
                break;

            default:
                echo json_encode(['success' => false, 'message' => 'عملية غير صحيحة']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'حدث خطأ: ' . $e->getMessage()]);
    }
    exit();
}

// جلب بيانات الموظف للعرض الأولي
$table = $_SESSION['table'];

if ($table == 'users') {
    $sql = "SELECT * FROM employees WHERE username = ? AND is_active = 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$_SESSION['username']]);
    $employee = $stmt->fetch();
    // var_dump($employee);
}
$stmt = $pdo->prepare("
    SELECT e.*, 
           COALESCE(e.weekly_salary, 0) as weekly_salary,
           COALESCE(e.monthly_salary, 0) as monthly_salary,
           COALESCE(e.commission, 0) as commission_percentage,
           COALESCE(e.commission_value, 0) as commission_amount
    FROM employees e
    WHERE e.id = ? AND e.is_active = 1
");
$id = $employee['id'] ?? $_SESSION['user_id'];
$stmt->execute([$id]);
$employee = $stmt->fetch();
if (!$employee) {
    header('Location: ../index.php');
    exit();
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
$dateField = isset($employee['updated_at']) ? $employee['updated_at'] : (isset($employee['created_at']) ? $employee['created_at'] : null);
if ($dateField) {
    $updateDate = new DateTime($dateField);
    if ($updateDate < $startOfWeek || $updateDate > $endOfWeek) {
        $employee['weekly_salary'] = 0;
        $employee['monthly_salary'] = 0;
        $employee['salary'] = 0;
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم الموظف - سماحة المحاسبي</title>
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
            background: rgba(139, 69, 19, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(147, 51, 234, 0.2);
        }

        .slide-in {
            animation: slideIn 0.6s ease-out;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .number-animation {
            transition: all 0.5s ease;
        }

        .progress-bar {
            transition: width 1s ease-in-out;
        }

        .celebration {
            animation: celebration 2s ease-in-out;
        }

        @keyframes celebration {

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.1);
            }
        }

        .profile-photo {
            transition: all 0.3s ease;
        }

        .profile-photo:hover {
            transform: scale(1.05);
            box-shadow: 0 0 20px rgba(147, 51, 234, 0.5);
        }
    </style>
</head>

<body class="min-h-screen text-white">
    <!-- Overlay -->
    <div class="fixed inset-0 bg-black bg-opacity-40 backdrop-blur-sm"></div>

    <?php include '../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="mr-0 md:mr-64 min-h-screen relative z-10">
        <!-- Header -->
        <div class="container mx-auto px-4 py-6">
            <div class="glass-effect rounded-lg p-6 mb-6 slide-in">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-4 space-x-reverse">
                        <img src="../assets/logo.png" alt="Logo" class="h-26 w-12 rounded-full">
                        <div class="relative">
                            <?php if ($employee['profile_photo']) { ?>
                                <img id="profilePhoto" src="../<?php echo htmlspecialchars($employee['profile_photo']); ?>"
                                    alt="صورة <?php echo htmlspecialchars($employee['name']); ?>"
                                    onclick="document.getElementById('photoInput').click()"
                                    class="w-20 h-20 rounded-full object-cover border-2 border-purple-400">
                            <?php } else { ?>
                                <i class="fas fa-user text-white text-2xl"></i>
                            <?php } ?>
                            <div class="absolute -bottom-1 -right-1 bg-purple-600 rounded-full p-1 cursor-pointer"
                                onclick="document.getElementById('photoInput').click()">
                                <i class="fas fa-camera text-xs text-white"></i>
                            </div>
                            <input type="file" id="photoInput" accept="image/*" class="hidden">
                        </div>
                        <div>
                            <h1 class="text-2xl font-bold text-white mb-1">
                                يوم جميل يا <?php echo htmlspecialchars($employee['name']); ?> 🌟
                            </h1>
                            <p class="text-purple-200">مرحباً بك في لوحة التحكم الخاصة بك</p>
                        </div>
                    </div>
                    <div class="text-left">
                        <p class="text-purple-200 text-sm">التاريخ</p>
                        <p class="text-white font-semibold"><?php echo date('Y/m/d'); ?></p>
                    </div>
                </div>
            </div>

            <!-- Income Card -->
            <div class="glass-effect rounded-lg p-6 mb-6 slide-in">
                <div class="flex items-center justify-between mb-4">
                    <h2 id="weakMonthHead" class="text-xl font-bold text-white flex items-center">
                        <span class="text-green-400 ml-2">💰</span>
                        دخلك هذا الأسبوع
                    </h2>
                    <div class="flex bg-purple-900/50 rounded-lg p-1">
                        <button id="weeklyBtn"
                            class="px-4 py-2 rounded-md bg-purple-600 text-white transition-all duration-300">
                            هذا الأسبوع
                        </button>
                        <button id="monthlyBtn"
                            class="px-4 py-2 rounded-md text-purple-200 hover:text-white transition-all duration-300">
                            هذا الشهر
                        </button>
                    </div>
                </div>

                <div class="text-center">
                    <div id="incomeAmount" class="text-4xl font-bold text-green-400 number-animation mb-2">
                        0 ج.م
                    </div>
                    <p id="incomeLabel" class="text-purple-200">إجمالي الدخل الأسبوعي</p>
                </div>
            </div>

            <!-- Status Card -->
            <div class="glass-effect rounded-lg p-6 mb-6 slide-in">
                <h2 class="text-xl font-bold text-white mb-4 flex items-center">
                    <span class="text-blue-400 ml-2">📊</span>
                    حالتك هذا الأسبوع
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    <div class="bg-purple-900/30 rounded-lg p-4">
                        <div class="flex items-center justify-between">
                            <span class="text-purple-200">الراتب الأسبوعي</span>
                            <span class="text-blue-400">💼</span>
                        </div>
                        <div id="weeklySalary" class="text-xl font-bold text-white mt-1">
                            <?php echo number_format($employee['weekly_salary'], 0); ?> ج.م
                        </div>
                    </div>

                    <div class="bg-purple-900/30 rounded-lg p-4">
                        <div class="flex items-center justify-between">
                            <span class="text-purple-200">العمولة</span>
                            <span class="text-green-400">📈</span>
                        </div>
                        <div id="commission" class="text-xl font-bold text-green-400 mt-1">
                            <?php
                            if ($employee['commission_percentage'] > 0) {
                                echo $employee['commission_percentage'] . '%';
                            } else {
                                echo number_format($employee['commission_amount'], 0) . ' ج.م';
                            }
                            ?>
                        </div>
                    </div>

                    <div class="bg-purple-900/30 rounded-lg p-4">
                        <div class="flex items-center justify-between">
                            <span class="text-purple-200">خصم الغياب</span>
                            <span class="text-red-400">⏰</span>
                        </div>
                        <div id="absenceDeduction" class="text-xl font-bold text-red-400 mt-1">
                            0 ج.م
                        </div>
                    </div>

                    <div class="bg-purple-900/30 rounded-lg p-4">
                        <div class="flex items-center justify-between">
                            <span class="text-purple-200">خصم عام</span>
                            <span class="text-red-400">💸</span>
                        </div>
                        <div id="generalDeduction" class="text-xl font-bold text-red-400 mt-1">
                            0 ج.م
                        </div>
                    </div>
                </div>

                <!-- Bonus Progress -->
                <div class="bg-purple-900/30 rounded-lg p-4">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-purple-200">التقدم نحو المكافأة</span>
                        <span class="text-yellow-400">🎯</span>
                    </div>
                    <div class="w-full bg-purple-800/50 rounded-full h-4 mb-2">
                        <div id="bonusProgressBar"
                            class="bg-gradient-to-r from-yellow-400 to-yellow-600 h-4 rounded-full progress-bar"
                            style="width: 0%"></div>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span id="bonusProgressText" class="text-purple-200">0%</span>
                        <span id="bonusAmount" class="text-yellow-400">المكافأة: 0 ج.م</span>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <a href="../pages/add-new-income.php"
                    class="glass-effect rounded-lg p-6 text-center hover:bg-purple-900/30 transition-all duration-300 hover:scale-105 slide-in group">
                    <div
                        class="text-4xl mb-3 text-emerald-400 group-hover:text-emerald-300 transition-colors duration-300">
                        <i class="fas fa-coins"></i>
                    </div>
                    <h3 class="text-lg font-bold text-white mb-2">إضافة دخل جديد</h3>
                    <p class="text-purple-200 text-sm">سجل دخل جديد من خدماتك</p>
                </a>

                <a href="../pages/income-log.php"
                    class="glass-effect rounded-lg p-6 text-center hover:bg-purple-900/30 transition-all duration-300 hover:scale-105 slide-in group">
                    <div class="text-4xl mb-3 text-blue-400 group-hover:text-blue-300 transition-colors duration-300">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h3 class="text-lg font-bold text-white mb-2">سجل الدخل</h3>
                    <p class="text-purple-200 text-sm">عرض تاريخ دخلك الكامل</p>
                </a>
            </div>
        </div>
    </div>

    <!-- Notification -->
    <div id="notification" class="fixed top-4 right-4 z-50 hidden transition-all duration-300">
        <div class="glass-effect rounded-lg p-4 text-white shadow-lg">
            <p id="notification-text"></p>
        </div>
    </div>

    <!-- Confetti Container -->
    <div id="confetti-container" class="fixed inset-0 pointer-events-none z-40"></div>

    <script src="../js/employee-dashboard.js"></script>
    <script src="../js/notifications.js"></script>
    <script src="../js/sidebar.js"></script>
</body>

</html>