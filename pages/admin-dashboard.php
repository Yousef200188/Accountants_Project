<?php
// session_save_path(__DIR__ . '/../sessions');
// session_save_path(realpath(__DIR__ . '/../../sessions'));
// die(realpath(__DIR__ . '/../../sessions'));
session_start();

// التحقق من تسجيل الدخول والصلاحيات
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

require_once '../config/database.php';
$pdo = getConnection();

// معالجة طلبات AJAX
if (isset($_POST['action']) && $_POST['action'] === 'get_chart_data') {
    $period = $_POST['period'] ?? 'month';

    try {
        $income = [];
        $expenses = [];

        if ($period === 'week') {
            // بيانات الأسبوع الحالي
            $weekStart = date('Y-m-d', strtotime('monday this week'));
            $labels = ['الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت', 'الأحد'];

            for ($i = 0; $i < 7; $i++) {
                $currentDate = date('Y-m-d', strtotime($weekStart . " +$i days"));

                // الدخل اليومي
                $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM income WHERE DATE(created_at) = ?");
                $stmt->execute([$currentDate]);
                $income[] = (float) $stmt->fetch()['total'];

                // المصروفات المرتبطة بالدخل (expenses) في نفس اليوم
                $stmt = $pdo->prepare("
                    SELECT COALESCE(SUM(amount), 0) as total 
                    FROM expenses 
                    WHERE DATE(created_at) = ?
                ");
                $stmt->execute([$currentDate]);
                $serviceExpenses = (float) $stmt->fetch()['total'];

                // المصروفات العامة في نفس اليوم
                $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM general_expenses WHERE DATE(created_at) = ?");
                $stmt->execute([$currentDate]);
                $generalExpenses = (float) $stmt->fetch()['total'];

                $expenses[] = $serviceExpenses + $generalExpenses;
            }

        } else {
            // بيانات الشهر الحالي مقسمة على 4 أسابيع
            $labels = ['الأسبوع 1', 'الأسبوع 2', 'الأسبوع 3', 'الأسبوع 4'];
            $monthStart = date('Y-m-01');

            for ($week = 0; $week < 4; $week++) {
                $weekStart = date('Y-m-d', strtotime($monthStart . " +".($week * 7)." days"));
                $weekEnd = date('Y-m-d', strtotime($weekStart . " +6 days"));

                // الدخل الأسبوعي
                $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM income WHERE DATE(created_at) BETWEEN ? AND ?");
                $stmt->execute([$weekStart, $weekEnd]);
                $income[] = (float) $stmt->fetch()['total'];

                // مصروفات الخدمات المرتبطة بـ income (expenses)
                $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM expenses WHERE DATE(created_at) BETWEEN ? AND ?");
                $stmt->execute([$weekStart, $weekEnd]);
                $serviceExpenses = (float) $stmt->fetch()['total'];

                // مصروفات عامة
                $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM general_expenses WHERE DATE(created_at) BETWEEN ? AND ?");
                $stmt->execute([$weekStart, $weekEnd]);
                $generalExpenses = (float) $stmt->fetch()['total'];

                $expenses[] = $serviceExpenses + $generalExpenses;
            }
        }

        echo json_encode([
            'success' => true,
            'data' => [
                'labels' => $labels,
                'income' => $income,
                'expenses' => $expenses
            ]
        ]);
        exit();

    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'خطأ في قاعدة البيانات']);
        exit();
    }
}


try {
    // مجموع الدخل
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM income");
    $stmt->execute();
    $totalIncome = $stmt->fetch()['total'];

    // مجموع مصروفات الخدمات (مرتبطة بالدخل من خلال income_id)
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM expenses");
    $stmt->execute();
    $totalServiceExpenses = $stmt->fetch()['total'];

    // مجموع المصروفات العامة
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM general_expenses");
    $stmt->execute();
    $totalGeneralExpenses = $stmt->fetch()['total'];

    $totalExpenses = $totalGeneralExpenses + $totalServiceExpenses;
    $totalProfit = $totalIncome - $totalExpenses;

} catch (PDOException $e) {
    $totalIncome = 0;
    $totalExpenses = 0;
    $totalProfit = 0;
}

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم المدير - نظام سماحة المحاسبي</title>
    <link rel="icon" type="image/x-icon" href="../assets/favicon.ico">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@200;300;400;500;700;800;900&display=swap"
        rel="stylesheet">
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
    </style>
</head>

<body class="font-arabic bg-cover bg-center bg-fixed min-h-screen" style="background-image: url('../assets/bg.png');">
    <!-- Overlay -->
    <div class="fixed inset-0 bg-black bg-opacity-40 backdrop-blur-sm"></div>

    <?php include '../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="mr-0 md:mr-64 min-h-screen relative z-10">
        <!-- Header -->
        <header class="glass-card m-4 p-6 rounded-xl border border-white/20">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <img src="../assets/logo.png" alt="شعار سماحة" class="w-26 h-12 ml-4">
                    <div>
                        <h1 class="text-3xl font-bold text-white mb-2">أهلاً بك يا مدير</h1>
                        <p class="text-purple-200">مرحباً بك في لوحة تحكم نظام سماحة المحاسبي</p>
                    </div>
                </div>
                <div class="flex items-center space-x-4 space-x-reverse">
                    <!-- Notification Bell will be added here by notifications.js -->
                    <div class="text-left">
                        <p class="text-white text-lg font-semibold"><?php echo $_SESSION['username']; ?></p>
                        <p class="text-purple-200 text-sm"><?php echo date('Y-m-d H:i'); ?></p>
                    </div>
                </div>
            </div>
        </header>

        <!-- Financial Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 m-4">
            <!-- Income Card -->
            <div class="glass-card p-6 rounded-xl border border-white/20 hover:scale-105 transition-all duration-300">
                <div class="flex items-center justify-between mb-4">
                    <div class="bg-gradient-to-r from-blue-500 to-blue-600 p-3 rounded-lg">
                        <i class="fas fa-arrow-up text-white text-2xl"></i>
                    </div>
                    <div class="text-left">
                        <h3 class="text-blue-300 text-lg font-semibold">إجمالي الدخل</h3>
                        <p class="text-white text-3xl font-bold"><?php echo number_format($totalIncome); ?> جنيه</p>
                    </div>
                </div>
                <button onclick="openModal('income')"
                    class="w-full bg-blue-500/20 hover:bg-blue-500/30 text-blue-300 py-2 px-4 rounded-lg transition-all duration-300">
                    عرض التفاصيل
                </button>
            </div>

            <!-- Expenses Card -->
            <div class="glass-card p-6 rounded-xl border border-white/20 hover:scale-105 transition-all duration-300">
                <div class="flex items-center justify-between mb-4">
                    <div class="bg-gradient-to-r from-red-500 to-red-600 p-3 rounded-lg">
                        <i class="fas fa-arrow-down text-white text-2xl"></i>
                    </div>
                    <div class="text-left">
                        <h3 class="text-red-300 text-lg font-semibold">إجمالي المصروفات</h3>
                        <p class="text-white text-3xl font-bold"><?php echo number_format($totalExpenses); ?> جنيه</p>
                    </div>
                </div>
                <button onclick="openModal('expenses')"
                    class="w-full bg-red-500/20 hover:bg-red-500/30 text-red-300 py-2 px-4 rounded-lg transition-all duration-300">
                    عرض التفاصيل
                </button>
            </div>

            <!-- Profit Card -->
            <div class="glass-card p-6 rounded-xl border border-white/20 hover:scale-105 transition-all duration-300">
                <div class="flex items-center justify-between mb-4">
                    <div class="bg-gradient-to-r from-purple-500 to-purple-600 p-3 rounded-lg">
                        <i class="fas fa-chart-line text-white text-2xl"></i>
                    </div>
                    <div class="text-left">
                        <h3 class="text-purple-300 text-lg font-semibold">صافي الأرباح</h3>
                        <p class="text-white text-3xl font-bold"><?php echo number_format($totalProfit); ?> جنيه</p>
                    </div>
                </div>
                <button onclick="openModal('profit')"
                    class="w-full bg-purple-500/20 hover:bg-purple-500/30 text-purple-300 py-2 px-4 rounded-lg transition-all duration-300">
                    عرض التفاصيل
                </button>
            </div>
        </div>

        <!-- Financial Overview Chart -->
        <div class="m-4">
            <div class="glass-card p-6 rounded-xl border border-white/20">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-2xl font-bold text-white">نظرة عامة على الأداء المالي</h2>
                    <div class="flex space-x-2 space-x-reverse">
                        <select id="chartFilter"
                            class="glass-input px-4 py-2 rounded-lg text-white bg-white/10 border border-white/20">
                            <option value="week">هذا الأسبوع</option>
                            <option value="month" selected>هذا الشهر</option>
                            <option value="custom">فترة مخصصة</option>
                        </select>
                    </div>
                </div>
                <div class="h-96">
                    <canvas id="financialChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal for Details -->
    <div id="detailModal"
        class="fixed inset-0 bg-black/50 backdrop-blur-sm hidden z-50 flex items-center justify-center">
        <div
            class="glass-card p-8 rounded-xl border border-white/20 max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-6">
                <h3 id="modalTitle" class="text-2xl font-bold text-white"></h3>
                <button onclick="closeModal()" class="text-white hover:text-red-300 text-2xl">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="mb-6">
                <select id="modalFilter"
                    class="glass-input px-4 py-2 rounded-lg text-white bg-white/10 border border-white/20 w-full">
                    <option value="week">هذا الأسبوع</option>
                    <option value="month">هذا الشهر</option>
                    <option value="custom">فترة مخصصة</option>
                </select>
            </div>

            <div class="h-64 mb-6">
                <canvas id="modalChart"></canvas>
            </div>

            <div id="modalSummary" class="text-white">
                <!-- Summary content will be populated by JavaScript -->
            </div>
        </div>
    </div>

    <script src="../js/admin-dashboard.js"></script>
    <script src="../js/notifications.js"></script>
    <script src="../js/sidebar.js"></script>
</body>

</html>