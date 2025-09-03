<?php

require_once '../config/database.php';
$pdo = getConnection();

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'get_service_income':
                $week = $_POST['week'] ?? null;
                $month = $_POST['month'] ?? null;
                $year = $_POST['year'] ?? date('Y');

                $whereClause = "WHERE 1=1";
                $params = [];

                if ($month && $year) {
                    $whereClause .= " AND MONTH(i.income_date) = ? AND YEAR(i.income_date) = ?";
                    $params[] = $month;
                    $params[] = $year;

                    if ($week) {
                        $startDay = ($week - 1) * 7 + 1;
                        $endDay = min($week * 7, cal_days_in_month(CAL_GREGORIAN, $month, $year));
                        $whereClause .= " AND DAY(i.income_date) BETWEEN ? AND ?";
                        $params[] = $startDay;
                        $params[] = $endDay;
                    }
                }

                $query = "SELECT 
        i.id AS income_id,
        i.amount AS income_amount,
        i.income_date,
        i.user_id,
        
        s.id AS service_id,
        s.name AS service_name,
        s.description AS service_description,

        u.name AS employee_name,

        e.id AS expense_id,
        e.amount AS expense_amount,
        e.notes AS expense_notes

    FROM income i
    LEFT JOIN services s ON i.service_id = s.id
    LEFT JOIN users u ON i.user_id = u.id
    LEFT JOIN expenses e ON i.id = e.income_id
    $whereClause
    ORDER BY i.income_date DESC";

                $stmt = $pdo->prepare($query);
                $stmt->execute($params);
                $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
                // print_r(value: $result);
                echo json_encode(['success' => true, 'data' => $result]);
                exit;


            case 'add_service_expense':
                $income_id = $_POST['income_id'];
                $amount = $_POST['amount'];

                // try {
                $pdo->beginTransaction();


                // print_r($service);
                // 1. أضف المصروف إلى جدول expenses
                $stmt = $pdo->prepare("INSERT INTO expenses (amount, income_id) VALUES (?,?)");
                $stmt->execute([$amount, $income_id]);
                $expense_id = $pdo->lastInsertId();

                // 2. جيب الـ service_id من جدول income



                $pdo->commit();
                echo json_encode(['success' => true, 'message' => 'تم حفظ المصروف وربطه بالخدمة بنجاح']);


                exit;


            case 'add_general_expense':
                $reason = $_POST['reason'];
                $amount = $_POST['amount'];

                try {
                    $stmt = $pdo->prepare("INSERT INTO general_expenses (reason, amount, notes) VALUES (?, ?, 'مصروف عام')");
                    $stmt->execute([$reason, $amount]);

                    echo json_encode(['success' => true, 'message' => 'تم حفظ المصروف العام بنجاح']);
                } catch (Exception $e) {
                    echo json_encode(['success' => false, 'message' => 'حدث خطأ في حفظ المصروف العام']);
                }
                exit;

            case 'get_general_expenses':
                $week = $_POST['week'] ?? null;
                $month = $_POST['month'] ?? null;
                $year = $_POST['year'] ?? date('Y');

                $whereClause = "WHERE 1=1";
                $params = [];

                if ($month && $year) {
                    $whereClause .= " AND MONTH(date) = ? AND YEAR(date) = ?";
                    $params[] = $month;
                    $params[] = $year;

                    if ($week) {
                        $startDay = ($week - 1) * 7 + 1;
                        $endDay = min($week * 7, cal_days_in_month(CAL_GREGORIAN, $month, $year));
                        $whereClause .= " AND DAY(date) BETWEEN ? AND ?";
                        $params[] = $startDay;
                        $params[] = $endDay;
                    }
                }

                $query = "SELECT * FROM general_expenses $whereClause ORDER BY date DESC";
                $stmt = $pdo->prepare($query);
                $stmt->execute($params);
                $expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);

                echo json_encode(['success' => true, 'expenses' => $expenses]);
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
    <title>إدارة المصروفات - سماحة المحاسبي</title>
    <link rel="icon" type="image/x-icon" href="../assets/favicon.ico">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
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

        .pulse-success {
            animation: pulse-success 1s ease-in-out;
        }

        @keyframes pulse-success {
            0% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.05);
                box-shadow: 0 0 20px rgba(34, 197, 94, 0.5);
            }

            100% {
                transform: scale(1);
            }
        }

        .slide-in {
            animation: slide-in 0.5s ease-out;
        }

        @keyframes slide-in {
            from {
                opacity: 0;
                transform: translateX(20px);
            }

            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
    </style>
</head>

<body class="min-h-screen text-white">
    <!-- Notification -->
    <div id="notification" class="fixed top-4 right-4 z-50 hidden">
        <div class="glass-effect rounded-lg p-4 text-white shadow-lg">
            <p id="notification-text"></p>
        </div>
    </div>

    <div class="container mx-auto px-4 py-8">
        <!-- Header -->
        <div class="text-center mb-8">
            <h1 class="text-4xl font-bold mb-4 typing-animation text-purple-300">إدارة المصروفات</h1>
            <p class="text-lg text-purple-200">إدارة مصروفات الخدمات والمصروفات العامة</p>
        </div>

        <!-- Filters -->
        <div class="glass-effect rounded-xl p-6 mb-8 hover-lift">
            <h2 class="text-2xl font-bold text-purple-300 mb-4 flex items-center">
                <span class="text-2xl ml-2">🔍</span>
                المرشحات
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <label class="block text-purple-200 text-sm font-medium mb-2">الشهر</label>
                    <select id="monthFilter"
                        class="w-full p-3 rounded-lg bg-purple-900/30 border border-purple-500/30 text-white focus:outline-none focus:ring-2 focus:ring-purple-500">
                        <option value="">جميع الشهور</option>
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
                    <label class="block text-purple-200 text-sm font-medium mb-2">الأسبوع</label>
                    <select id="weekFilter"
                        class="w-full p-3 rounded-lg bg-purple-900/30 border border-purple-500/30 text-white focus:outline-none focus:ring-2 focus:ring-purple-500">
                        <option value="">جميع الأسابيع</option>
                        <option value="1">الأسبوع الأول</option>
                        <option value="2">الأسبوع الثاني</option>
                        <option value="3">الأسبوع الثالث</option>
                        <option value="4">الأسبوع الرابع</option>
                    </select>
                </div>
                <div>
                    <label class="block text-purple-200 text-sm font-medium mb-2">السنة</label>
                    <select id="yearFilter"
                        class="w-full p-3 rounded-lg bg-purple-900/30 border border-purple-500/30 text-white focus:outline-none focus:ring-2 focus:ring-purple-500">
                        <option value="2023">2023</option>
                        <option value="2024" selected>2024</option>
                        <option value="2025">2025</option>
                    </select>
                </div>
            </div>
            <button id="applyFilters"
                class="mt-4 w-full bg-gradient-to-r from-purple-600 to-purple-800 hover:from-purple-700 hover:to-purple-900 text-white font-bold py-3 px-6 rounded-lg transition-all duration-300 hover:scale-105">
                تطبيق المرشحات
            </button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Service Expenses Section -->
            <div class="glass-effect rounded-xl p-6 hover-lift">
                <h2 class="text-2xl font-bold text-purple-300 mb-6 flex items-center">
                    <span class="text-2xl ml-2">🛠️</span>
                    المصروفات المتعلقة بالخدمات
                </h2>
                <div id="serviceExpenses" class="space-y-4">
                    <!-- Service expense cards will be generated here -->
                </div>
            </div>

            <!-- General Expenses Section -->
            <div class="glass-effect rounded-xl p-6 hover-lift">
                <h2 class="text-2xl font-bold text-purple-300 mb-6 flex items-center">
                    <span class="text-2xl ml-2">💰</span>
                    المصروفات العامة
                </h2>

                <!-- General Expense Form -->
                <form id="generalExpenseForm" class="mb-6 space-y-4">
                    <div>
                        <label class="block text-purple-200 text-sm font-medium mb-2">السبب</label>
                        <input type="text" id="expenseReason" required
                            class="w-full p-3 rounded-lg bg-purple-900/30 border border-purple-500/30 text-white placeholder-purple-300 focus:outline-none focus:ring-2 focus:ring-purple-500"
                            placeholder="أدخل سبب المصروف">
                    </div>
                    <div>
                        <label class="block text-purple-200 text-sm font-medium mb-2">قيمة الصرف</label>
                        <input type="number" id="expenseAmount" required step="0.01" min="0"
                            class="w-full p-3 rounded-lg bg-purple-900/30 border border-purple-500/30 text-white placeholder-purple-300 focus:outline-none focus:ring-2 focus:ring-purple-500"
                            placeholder="0.00">
                    </div>
                    <button type="submit"
                        class="w-full bg-gradient-to-r from-green-600 to-green-800 hover:from-green-700 hover:to-green-900 text-white font-bold py-3 px-6 rounded-lg transition-all duration-300 hover:scale-105">
                        <span class="text-lg ml-2">💾</span>
                        حفظ المصروف العام
                    </button>
                </form>

                <!-- General Expenses List -->
                <div>
                    <h3 class="text-lg font-bold text-purple-300 mb-4 flex items-center">
                        <span class="text-lg ml-2">📋</span>
                        قائمة المصروفات العامة
                    </h3>
                    <div id="generalExpensesList" class="space-y-3 max-h-96 overflow-y-auto">
                        <!-- General expenses will be listed here -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Service Expense Modal -->
    <div id="serviceExpenseModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="glass-effect rounded-xl p-6 max-w-md w-full">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-xl font-bold text-purple-300">إدخال مصروف الخدمة</h3>
                    <button id="closeModal" class="text-white hover:text-purple-300 text-2xl">&times;</button>
                </div>

                <div id="serviceInfo" class="mb-4 p-4 bg-blue-900/20 border border-blue-500/30 rounded-lg">
                    <!-- Service info will be displayed here -->
                </div>

                <form id="serviceExpenseForm">
                    <input type="hidden" id="serviceIncomeId">
                    <div class="mb-4">
                        <label class="block text-purple-200 text-sm font-medium mb-2">مبلغ المصروف</label>
                        <input type="number" id="serviceExpenseAmount" required step="0.01" min="0"
                            class="w-full p-3 rounded-lg bg-purple-900/30 border border-purple-500/30 text-white placeholder-purple-300 focus:outline-none focus:ring-2 focus:ring-purple-500"
                            placeholder="0.00">
                    </div>
                    <button type="submit"
                        class="w-full bg-gradient-to-r from-red-600 to-red-800 hover:from-red-700 hover:to-red-900 text-white font-bold py-3 px-6 rounded-lg transition-all duration-300 hover:scale-105">
                        <span class="text-lg ml-2">💸</span>
                        حفظ المصروف
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="../js/expenses-management.js"></script>
</body>

</html>