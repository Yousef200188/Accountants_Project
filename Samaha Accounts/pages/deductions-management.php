<?php

session_start();
require_once '../config/database.php';

// التحقق من تسجيل الدخول والصلاحيات
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

$pdo = getConnection();

// معالجة طلبات AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_deduction') {
        try {
            $employee_id = $_POST['employee_id'];
            $deduction_type = $_POST['deduction_type'];
            $amount = $_POST['amount'];
            $reason = empty($_POST['reason']) ? 'غياب' : $_POST['reason'];
            $absence_date = $_POST['absence_date'] ?? null;
            $absence_type = $_POST['absence_type'] ?? null;
            $stmt = $pdo->prepare("
                INSERT INTO deductions (employee_id, deduction_type, amount, reason, absence_date, absence_type, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");

            $stmt->execute([$employee_id, $deduction_type, $amount, $reason, $absence_date, $absence_type]);

            echo json_encode(['success' => true, 'message' => 'تم حفظ الخصم بنجاح']);
            exit();
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'حدث خطأ أثناء حفظ الخصم']);
            exit();
        }
    }

    if ($action === 'get_deductions') {
        try {
            $stmt = $pdo->query("
                SELECT d.*, e.name as employee_name 
                FROM deductions d 
                JOIN employees e ON d.employee_id = e.id 
                ORDER BY d.created_at DESC
            ");

            $deductions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'deductions' => $deductions]);
            exit();
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'حدث خطأ أثناء جلب البيانات']);
            exit();
        }
    }
}

// جلب جميع الموظفين
try {
    $stmt = $pdo->query("SELECT * FROM employees WHERE is_active = 1 ORDER BY name");
    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $employees = [];
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الخصومات - نظام سماحة المحاسبي</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@200;300;400;500;700;800;900&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="icon" type="image/x-icon" href="../assets/favicon.ico">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        'arabic': ['Tajawal', 'Cairo', 'Segoe UI', 'Tahoma', 'sans-serif']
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
    <div class="mr-64 min-h-screen relative z-10">
        <!-- Header -->
        <header class="glass-card border-b border-white/20 p-6">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <!-- Mobile Sidebar Toggle -->
                    <button id="sidebarToggle"
                        class="md:hidden ml-4 p-2 rounded-lg glass-card border border-white/20 text-white hover:bg-white/10 transition-all duration-300">
                        <div class="sidebar-toggle-icon">
                            <span class="block w-6 h-0.5 bg-white mb-1 transition-all duration-300"></span>
                            <span class="block w-6 h-0.5 bg-white mb-1 transition-all duration-300"></span>
                            <span class="block w-6 h-0.5 bg-white transition-all duration-300"></span>
                        </div>
                    </button>

                    <div>
                        <h1 class="text-3xl font-bold text-white mb-2 typing-effect">إدارة الخصومات</h1>
                        <p class="text-purple-200">إدارة خصومات الموظفين والغيابات</p>
                    </div>
                </div>
                <div class="text-left">
                    <p class="text-white font-semibold">مرحباً، <?php echo htmlspecialchars($_SESSION['username']); ?>
                    </p>
                    <p class="text-purple-200 text-sm" id="current-time"></p>
                </div>
            </div>
        </header>

        <!-- Content -->
        <div class="p-6 space-y-6">
            <!-- Step 1: Employee Selection -->
            <div id="step1" class="glass-card p-6 border border-white/20 rounded-xl">
                <h2 class="text-2xl font-bold text-white mb-6 flex items-center">
                    <i class="fas fa-user-check ml-3 text-blue-400"></i>
                    الخطوة الأولى: اختيار الموظف
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                    <?php foreach ($employees as $employee): ?>
                        <div class="employee-card glass-card p-4 border border-white/20 rounded-xl hover:border-purple-400/50 transition-all duration-300 cursor-pointer transform hover:scale-105"
                            data-employee-id="<?php echo $employee['id']; ?>"
                            data-employee-name="<?php echo htmlspecialchars($employee['name']); ?>">
                            <div class="text-center">
                                <div
                                    class="w-20 h-20 mx-auto mb-4 rounded-full bg-gradient-to-br from-purple-400 to-blue-500 flex items-center justify-center">

                                    <?php if ($employee['profile_photo']) { ?>
                                        <img src="../<?php echo htmlspecialchars($employee['profile_photo']); ?>"
                                            alt="صورة <?php echo htmlspecialchars($employee['name']); ?>"
                                            class="w-20 h-20 rounded-full object-cover border-2 border-purple-400">
                                    <?php } else { ?>
                                        <i class="fas fa-user text-white text-2xl"></i>
                                    <?php } ?>
                                </div>
                                <h3 class="text-white font-semibold mb-3"><?php echo htmlspecialchars($employee['name']); ?>
                                </h3>
                                <button
                                    class="select-employee-btn w-full bg-gradient-to-r from-purple-500 to-blue-500 text-white py-2 px-4 rounded-lg hover:from-purple-600 hover:to-blue-600 transition-all duration-300">
                                    <i class="fas fa-check ml-2"></i>
                                    اختيار
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Step 2: Deduction Form -->
            <div id="step2" class="glass-card p-6 border border-white/20 rounded-xl hidden">
                <h2 class="text-2xl font-bold text-white mb-6 flex items-center">
                    <i class="fas fa-minus-circle ml-3 text-red-400"></i>
                    الخطوة الثانية: إدخال بيانات الخصم
                </h2>

                <div class="mb-6 p-4 bg-blue-500/20 border border-blue-400/30 rounded-lg">
                    <p class="text-white">
                        <i class="fas fa-user ml-2 text-blue-400"></i>
                        الموظف المختار: <span id="selected-employee-name" class="font-semibold"></span>
                    </p>
                </div>

                <form id="deduction-form" class="space-y-6">
                    <input type="hidden" id="employee-id" name="employee_id">

                    <!-- نوع الخصم -->
                    <div>
                        <label class="block text-white font-semibold mb-3">
                            <i class="fas fa-list ml-2 text-purple-400"></i>
                            نوع الخصم
                        </label>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <label
                                class="deduction-type-option glass-input p-4 border border-white/20 rounded-lg cursor-pointer hover:border-purple-400/50 transition-all duration-300">
                                <input type="radio" name="deduction_type" value="general" class="hidden">
                                <div class="flex items-center">
                                    <i class="fas fa-minus-circle text-orange-400 text-xl ml-3"></i>
                                    <div>
                                        <h3 class="text-white font-semibold">خصم عام</h3>
                                        <p class="text-gray-300 text-sm">خصم لأسباب عامة</p>
                                    </div>
                                </div>
                            </label>

                            <label
                                class="deduction-type-option glass-input p-4 border border-white/20 rounded-lg cursor-pointer hover:border-purple-400/50 transition-all duration-300">
                                <input type="radio" name="deduction_type" value="absence" class="hidden">
                                <div class="flex items-center">
                                    <i class="fas fa-calendar-times text-red-400 text-xl ml-3"></i>
                                    <div>
                                        <h3 class="text-white font-semibold">غياب</h3>
                                        <p class="text-gray-300 text-sm">خصم بسبب الغياب</p>
                                    </div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- حقول الخصم العام -->
                    <div id="general-fields" class="hidden space-y-4">
                        <div>
                            <label class="block text-white font-semibold mb-2">
                                <i class="fas fa-comment ml-2 text-yellow-400"></i>
                                سبب الخصم
                            </label>
                            <input type="text" name="reason"
                                class="glass-input w-full p-3 border border-white/20 rounded-lg bg-white/5 text-white placeholder-gray-300 focus:border-purple-400 focus:outline-none transition-all duration-300"
                                placeholder="أدخل سبب الخصم...">
                        </div>
                    </div>

                    <!-- حقول الغياب -->
                    <div id="absence-fields" class="hidden space-y-4">
                        <div>
                            <label class="block text-white font-semibold mb-2">
                                <i class="fas fa-calendar ml-2 text-blue-400"></i>
                                تاريخ الغياب
                            </label>
                            <input type="date" name="absence_date"
                                class="glass-input w-full p-3 border border-white/20 rounded-lg bg-white/5 text-white focus:border-purple-400 focus:outline-none transition-all duration-300">
                        </div>

                        <div>
                            <label class="block text-white font-semibold mb-3">
                                <i class="fas fa-clock ml-2 text-green-400"></i>
                                نوع الغياب
                            </label>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <label
                                    class="absence-type-option glass-input p-3 border border-white/20 rounded-lg cursor-pointer hover:border-purple-400/50 transition-all duration-300">
                                    <input type="radio" name="absence_type" value="half_day" class="hidden">
                                    <div class="text-center">
                                        <i class="fas fa-clock text-yellow-400 text-lg mb-2"></i>
                                        <p class="text-white font-semibold">نصف يوم</p>
                                    </div>
                                </label>

                                <label
                                    class="absence-type-option glass-input p-3 border border-white/20 rounded-lg cursor-pointer hover:border-purple-400/50 transition-all duration-300">
                                    <input type="radio" name="absence_type" value="full_day" class="hidden">
                                    <div class="text-center">
                                        <i class="fas fa-calendar-day text-orange-400 text-lg mb-2"></i>
                                        <p class="text-white font-semibold">يوم كامل</p>
                                    </div>
                                </label>

                                <label
                                    class="absence-type-option glass-input p-3 border border-white/20 rounded-lg cursor-pointer hover:border-purple-400/50 transition-all duration-300">
                                    <input type="radio" name="absence_type" value="multiple_days" class="hidden">
                                    <div class="text-center">
                                        <i class="fas fa-calendar-week text-red-400 text-lg mb-2"></i>
                                        <p class="text-white font-semibold">عدة أيام</p>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- المبلغ -->
                    <div>
                        <label class="block text-white font-semibold mb-2">
                            <i class="fas fa-dollar-sign ml-2 text-green-400"></i>
                            مبلغ الخصم
                        </label>
                        <input type="number" name="amount" step="0.01" min="0"
                            class="glass-input w-full p-3 border border-white/20 rounded-lg bg-white/5 text-white placeholder-gray-300 focus:border-purple-400 focus:outline-none transition-all duration-300"
                            placeholder="أدخل مبلغ الخصم..." required>
                    </div>

                    <!-- أزرار التحكم -->
                    <div class="flex gap-4">
                        <button type="submit"
                            class="flex-1 bg-gradient-to-r from-green-500 to-emerald-500 text-white py-3 px-6 rounded-lg hover:from-green-600 hover:to-emerald-600 transition-all duration-300 font-semibold">
                            <i class="fas fa-save ml-2"></i>
                            حفظ الخصم
                        </button>

                        <button type="button" id="back-to-step1"
                            class="bg-gradient-to-r from-gray-500 to-gray-600 text-white py-3 px-6 rounded-lg hover:from-gray-600 hover:to-gray-700 transition-all duration-300 font-semibold">
                            <i class="fas fa-arrow-right ml-2"></i>
                            العودة
                        </button>
                    </div>
                </form>
            </div>

            <!-- Step 3: Deductions List -->
            <div id="step3" class="glass-card p-6 border border-white/20 rounded-xl">
                <h2 class="text-2xl font-bold text-white mb-6 flex items-center">
                    <i class="fas fa-list ml-3 text-purple-400"></i>
                    الخصومات الحالية
                </h2>

                <div id="deductions-list" class="space-y-4">
                    <!-- سيتم تحميل الخصومات هنا -->
                </div>
            </div>
        </div>
    </div>

    <!-- Success Notification -->
    <div id="success-notification"
        class="fixed top-4 left-4 bg-gradient-to-r from-green-500 to-emerald-500 text-white p-4 rounded-lg shadow-lg transform -translate-x-full transition-transform duration-300 z-50">
        <div class="flex items-center">
            <i class="fas fa-check-circle text-xl ml-3"></i>
            <span id="success-message">تم حفظ الخصم بنجاح</span>
        </div>
    </div>

    <!-- Error Notification -->
    <div id="error-notification"
        class="fixed top-4 left-4 bg-gradient-to-r from-red-500 to-pink-500 text-white p-4 rounded-lg shadow-lg transform -translate-x-full transition-transform duration-300 z-50">
        <div class="flex items-center">
            <i class="fas fa-exclamation-circle text-xl ml-3"></i>
            <span id="error-message">حدث خطأ</span>
        </div>
    </div>

    <script src="../js/deductions-management.js"></script>
    <script src="../js/sidebar.js"></script>
</body>

</html>