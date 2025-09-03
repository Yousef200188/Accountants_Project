<?php

require_once '../config/database.php';
$pdo = getConnection();

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'get_weekly_data':
                $month = $_POST['month'];
                $year = $_POST['year'];

                $weeks = [];
                $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);
                $totalWeeks = ceil($daysInMonth / 7);

                for ($week = 1; $week <= $totalWeeks; $week++) {
                    $startDay = ($week - 1) * 7 + 1;
                    $endDay = min($week * 7, $daysInMonth);

                    $startDate = "$year-$month-" . str_pad($startDay, 2, '0', STR_PAD_LEFT);
                    $endDate = "$year-$month-" . str_pad($endDay, 2, '0', STR_PAD_LEFT);

                    // Get income data
                    $incomeQuery = "SELECT SUM(amount) as total_income FROM income WHERE income_date BETWEEN ? AND ?";
                    $stmt = $pdo->prepare($incomeQuery);
                    $stmt->execute([$startDate, $endDate]);
                    $totalIncome = $stmt->fetchColumn() ?: 0;

                    // Get expenses data
                    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM expenses WHERE DATE(created_at) BETWEEN ? AND ?");
                    $stmt->execute([$startDate, $endDate]);
                    $serviceExpenses = (float) $stmt->fetch()['total'];
    
                    // مصروفات عامة
                    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM general_expenses WHERE DATE(created_at) BETWEEN ? AND ?");
                    $stmt->execute([$startDate, $endDate]);
                    $generalExpenses = (float) $stmt->fetch()['total'];
    
                    $totalExpenses = $serviceExpenses + $generalExpenses;
                    
                    $netProfit = $totalIncome - $totalExpenses;
                    $profitability = $totalIncome > 0 ? ($netProfit / $totalIncome) * 100 : 0;

                    $weeks[] = [
                        'week' => $week,
                        'startDay' => $startDay,
                        'endDay' => $endDay,
                        'totalIncome' => (float) $totalIncome,
                        'totalExpenses' => (float) $totalExpenses,
                        'netProfit' => (float) $netProfit,
                        'profitability' => round($profitability, 2)
                    ];
                }

                echo json_encode(['success' => true, 'weeks' => $weeks]);
                exit();
            case 'get_week_details':
                $month = $_POST['month'];
                $year = $_POST['year'];
                $week = $_POST['week'];

                $startDay = ($week - 1) * 7 + 1;
                $endDay = min($week * 7, cal_days_in_month(CAL_GREGORIAN, $month, $year));

                $startDateTime = "$year-$month-" . str_pad($startDay, 2, '0', STR_PAD_LEFT);
                $endDateTime = "$year-$month-" . str_pad($endDay, 2, '0', STR_PAD_LEFT);
                
                $startDate = $startDateTime . ' 00:00:00';     // بداية اليوم
                $endDate = $endDateTime . ' 23:59:59'; 

                // Get detailed income data
                $incomeQuery = "SELECT i.*, e.name as employee_name, s.name as service_name 
                              FROM income i 
                              LEFT JOIN users e ON i.user_id = e.id 
                              LEFT JOIN services s ON i.service_id = s.id 
                              WHERE i.income_date BETWEEN ? AND ? 
                              ORDER BY i.income_date DESC";
                $stmt = $pdo->prepare($incomeQuery);
                $stmt->execute([$startDate, $endDate]);
                $incomeDetails = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Get detailed expenses data
                $expensesQuery = "SELECT * , reason as category , created_at as data FROM general_expenses WHERE date BETWEEN ? AND ? ORDER BY date DESC";
                $stmt = $pdo->prepare($expensesQuery);
                $stmt->execute([$startDate, $endDate]);
                $generalExpensesDetails = $stmt->fetchAll(PDO::FETCH_ASSOC);
                // print_r($generalExpensesDetails);
                
                $expensesQuery = "SELECT 
                    expenses.*, 
                    services.name AS category
                FROM expenses
                JOIN income ON expenses.income_id = income.id
                JOIN services ON income.service_id = services.id
                WHERE expenses.date BETWEEN ? AND ?
                ORDER BY expenses.date DESC";
                $stmt = $pdo->prepare($expensesQuery);
                $stmt->execute([$startDate, $endDate]);
                $expensesDetails = $stmt->fetchAll(PDO::FETCH_ASSOC);
                // echo '<pre>';
                $mergedExpenses = array_merge($generalExpensesDetails, $expensesDetails);

                usort($mergedExpenses, function ($a, $b) {
                    return strtotime($b['date']) <=> strtotime($a['date']);
                });
                echo json_encode([
                    'success' => true,
                    'income' => $incomeDetails,
                    'expenses' => $mergedExpenses,
                ]);
                exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>العرض المالي الأسبوعي - سماحة المحاسبي</title>
    <link rel="icon" type="image/x-icon" href="../assets/favicon.ico">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@200;300;400;500;700;800;900&display=swap"
        rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'glass': 'rgba(255, 255, 255, 0.1)',
                        'glass-border': 'rgba(255, 255, 255, 0.2)',
                        'purple-glass': 'rgba(147, 51, 234, 0.1)',
                        'purple-border': 'rgba(147, 51, 234, 0.3)'
                    },
                    backdropBlur: {
                        'xs': '2px'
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
            background-image: url('../assets/bg.png');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            background-repeat: no-repeat;
        }

        .glass-effect {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .purple-glass {
            background: rgba(147, 51, 234, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(147, 51, 234, 0.3);
        }

        .hover-lift {
            transition: all 0.3s ease;
        }

        .hover-lift:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(147, 51, 234, 0.3);
        }

        .typing-animation {
            overflow: hidden;
            border-right: 2px solid #a855f7;
            white-space: nowrap;
            animation: typing 2s steps(40, end), blink-caret 0.75s step-end infinite;
        }

        @keyframes typing {
            from {
                width: 0
            }

            to {
                width: 100%
            }
        }

        @keyframes blink-caret {

            from,
            to {
                border-color: transparent
            }

            50% {
                border-color: #a855f7
            }
        }

        .celebration {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 9999;
        }

        .confetti {
            position: absolute;
            width: 10px;
            height: 10px;
            background: #a855f7;
            animation: confetti-fall 3s linear infinite;
        }

        @keyframes confetti-fall {
            0% {
                transform: translateY(-100vh) rotate(0deg);
                opacity: 1;
            }

            100% {
                transform: translateY(100vh) rotate(720deg);
                opacity: 0;
            }
        }

        .pulse-glow {
            animation: pulse-glow 2s ease-in-out infinite alternate;
        }

        @keyframes pulse-glow {
            from {
                box-shadow: 0 0 20px rgba(147, 51, 234, 0.5);
            }

            to {
                box-shadow: 0 0 40px rgba(147, 51, 234, 0.8);
            }
        }
    </style>
</head>

<body class="min-h-screen text-white">
    <!-- Celebration Effect Container -->
    <div id="celebration" class="celebration hidden"></div>

    <!-- Notification -->
    <div id="notification" class="fixed top-4 right-4 z-50 hidden">
        <div class="glass-effect rounded-lg p-4 text-white shadow-lg">
            <p id="notification-text"></p>
        </div>
    </div>

    <div class="container mx-auto px-4 py-8">
        <!-- Header -->
        <div class="text-center mb-8">
            <h1 class="text-4xl font-bold mb-4 typing-animation text-purple-300">العرض المالي الأسبوعي</h1>
            <p class="text-lg text-purple-200">تتبع الأداء المالي الأسبوعي لشركتك</p>
        </div>

        <!-- Month and Year Selection -->
        <div class="glass-effect rounded-xl p-6 mb-8 hover-lift">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-purple-200 text-sm font-medium mb-2">اختر الشهر</label>
                    <select id="monthSelect"
                        class="w-full p-3 rounded-lg bg-purple-900/30 border border-purple-500/30 text-white focus:outline-none focus:ring-2 focus:ring-purple-500">
                        <option value="1">يناير</option>
                        <option value="2">فبراير</option>
                        <option value="3">مارس</option>
                        <option value="4">أبريل</option>
                        <option value="5">مايو</option>
                        <option value="6">يونيو</option>
                        <option value="7">يوليو</option>
                        <option value="8">أغسطس</option>
                        <option value="9">سبتمبر</option>
                        <option value="10">أكتوبر</option>
                        <option value="11">نوفمبر</option>
                        <option value="12">ديسمبر</option>
                    </select>
                </div>
                <div>
                    <label class="block text-purple-200 text-sm font-medium mb-2">اختر السنة</label>
                    <select id="yearSelect"
                        class="w-full p-3 rounded-lg bg-purple-900/30 border border-purple-500/30 text-white focus:outline-none focus:ring-2 focus:ring-purple-500">
                        <option value="2023">2023</option>
                        <option value="2024" selected>2024</option>
                        <option value="2025">2025</option>
                    </select>
                </div>
            </div>
            <button id="loadDataBtn"
                class="mt-4 w-full bg-gradient-to-r from-purple-600 to-purple-800 hover:from-purple-700 hover:to-purple-900 text-white font-bold py-3 px-6 rounded-lg transition-all duration-300 hover:scale-105">
                تحميل البيانات الأسبوعية
            </button>
        </div>

        <!-- Weekly Cards Container -->
        <div id="weeklyCards" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4 mt-6">
            <!-- Weekly cards will be generated here -->
        </div>

        <!-- Week Details Modal -->
        <div id="weekDetailsModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden">
            <div class="flex items-center justify-center min-h-screen p-4">
                <div class="glass-effect rounded-xl p-6 max-w-6xl w-full max-h-[90vh] overflow-y-auto">
                    <div class="flex justify-between items-center mb-6">
                        <h2 id="modalTitle" class="text-2xl font-bold text-purple-300"></h2>
                        <button id="closeModal" class="text-white hover:text-purple-300 text-2xl">&times;</button>
                    </div>

                    <!-- Financial Summary -->
                    <div id="financialSummary" class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                        <!-- Summary cards will be generated here -->
                    </div>

                    <!-- Income and Expenses Details -->
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <!-- Income Details -->
                        <div class="glass-effect rounded-lg p-4">
                            <h3 class="text-xl font-bold text-green-400 mb-4 flex items-center">
                                <span class="text-2xl ml-2">💰</span>
                                تفاصيل الدخل
                            </h3>
                            <div id="incomeDetails" class="space-y-3">
                                <!-- Income items will be generated here -->
                            </div>
                        </div>

                        <!-- Expenses Details -->
                        <div class="glass-effect rounded-lg p-4">
                            <h3 class="text-xl font-bold text-red-400 mb-4 flex items-center">
                                <span class="text-2xl ml-2">💸</span>
                                تفاصيل المصروفات
                            </h3>
                            <div id="expensesDetails" class="space-y-3">
                                <!-- Expense items will be generated here -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/weekly-financial-overview.js"></script>
</body>

</html>