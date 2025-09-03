<?php

require_once '../config/database.php';
$pdo = getConnection();

// التحقق من تسجيل الدخول
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit();
}

// معالجة طلبات AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    try {
        switch ($_POST['action']) {
            case 'search_clients':
                $search = '%' . $_POST['search'] . '%';
                $service_status = $_POST['service_status'] ?? '';
                $payment_status = $_POST['payment_status'] ?? '';

                $query = "SELECT c.*, s.name as service_name,
                         CASE 
                             WHEN c.total_paid >= c.total_amount THEN 'مدفوع بالكامل'
                             WHEN c.total_paid > 0 THEN 'مدفوع جزئياً'
                             ELSE 'غير مدفوع'
                         END as payment_status,
                         CASE 
                             WHEN c.service_end_date < CURDATE() THEN 'منتهية'
                             WHEN c.service_start_date <= CURDATE() AND c.service_end_date >= CURDATE() THEN 'نشطة'
                             ELSE 'لم تبدأ'
                         END as service_status
                         FROM clients c 
                         LEFT JOIN services s ON c.service_id = s.id 
                         WHERE c.status = 'active' AND c.name LIKE ?";

                $params = [$search];

                if ($service_status) {
                    if ($service_status === 'active') {
                        $query .= " AND c.service_start_date <= CURDATE() AND c.service_end_date >= CURDATE()";
                    } elseif ($service_status === 'expired') {
                        $query .= " AND c.service_end_date < CURDATE()";
                    }
                }

                if ($payment_status) {
                    if ($payment_status === 'paid_full') {
                        $query .= " AND c.total_paid >= c.total_amount";
                    } elseif ($payment_status === 'partial') {
                        $query .= " AND c.total_paid > 0 AND c.total_paid < c.total_amount";
                    } elseif ($payment_status === 'unpaid') {
                        $query .= " AND c.total_paid = 0";
                    }
                }

                $query .= " ORDER BY c.created_at DESC";

                $stmt = $pdo->prepare($query);
                $stmt->execute($params);
                $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

                echo json_encode([
                    'success' => true,
                    'clients' => $clients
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

// جلب جميع العملاء
$stmt = $pdo->prepare("
    SELECT c.*, s.name as service_name,
    CASE 
        WHEN c.total_paid >= c.total_amount THEN 'مدفوع بالكامل'
        WHEN c.total_paid > 0 THEN 'مدفوع جزئياً'
        ELSE 'غير مدفوع'
    END as payment_status,
    CASE 
        WHEN c.service_end_date < CURDATE() THEN 'منتهية'
        WHEN c.service_start_date <= CURDATE() AND c.service_end_date >= CURDATE() THEN 'نشطة'
        ELSE 'لم تبدأ'
    END as service_status
    FROM clients c 
    LEFT JOIN services s ON c.service_id = s.id 
    WHERE c.status = 'active'
    ORDER BY c.created_at DESC
");
$stmt->execute();
$clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

// حساب الإحصائيات
$stats = [
    'total' => count($clients),
    'active' => count(array_filter($clients, fn($c) => $c['service_status'] === 'نشطة')),
    'paid_full' => count(array_filter($clients, fn($c) => $c['payment_status'] === 'مدفوع بالكامل')),
    'unpaid' => count(array_filter($clients, fn($c) => $c['payment_status'] === 'غير مدفوع'))
];
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة العملاء - سماحة المحاسبي</title>
    <link rel="icon" type="image/x-icon" href="../assets/favicon.ico">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@200;300;400;500;700;800;900&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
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
            color: white !important;
        }

        * {
            color: inherit !important;
        }

        .glass-effect {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .client-card {
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .client-card:hover {
            transform: translateY(-5px) scale(1.02);
            box-shadow: 0 20px 40px rgba(147, 51, 234, 0.3);
        }

        .status-badge {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {

            0%,
            100% {
                opacity: 1;
            }

            50% {
                opacity: 0.8;
            }
        }

        .search-container {
            position: relative;
        }

        .search-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(147, 51, 234, 0.1), rgba(79, 70, 229, 0.1));
            border-radius: 1rem;
            z-index: -1;
        }
    </style>
</head>

<body class="min-h-screen text-white">
    <!-- Overlay -->
    <div class="fixed inset-0 bg-black bg-opacity-40 backdrop-blur-sm"></div>

    <?php include '../includes/sidebar.php'; ?>

    <!-- Header -->
    <header class="glass-effect border-b border-white/20 sticky top-0 z-40">
        <div class="container mx-auto px-6 py-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-4 space-x-reverse">
                    <img src="../assets/logo.png" alt="Logo" class="h-12 w-12 rounded-full">
                    <div>
                        <h1 id="page-title"
                            class="text-2xl font-bold bg-gradient-to-r from-purple-400 to-pink-400 bg-clip-text text-transparent">
                            إدارة العملاء
                        </h1>
                        <p class="text-purple-200 text-sm">نظام سماحة المحاسبي</p>
                    </div>
                </div>

                <div class="flex items-center space-x-4 space-x-reverse">
                    <div class="text-left">
                        <p class="text-sm text-purple-200">مرحباً،
                            <?php echo htmlspecialchars($_SESSION['username']); ?></p>
                        <p class="text-xs text-purple-300"><?php echo date('Y/m/d'); ?></p>
                    </div>
                    <a href="../index.php"
                        class="bg-red-500/20 hover:bg-red-500/30 text-red-300 px-4 py-2 rounded-lg transition-all duration-300 hover:scale-105">
                        <i class="fas fa-sign-out-alt ml-2"></i>تسجيل الخروج
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Navigation -->
    <nav class="glass-effect border-b border-white/10">
        <div class="container mx-auto px-6 py-3">
            <div class="flex space-x-6 space-x-reverse">
                <a href="../pages/admin-dashboard.php"
                    class="text-purple-300 hover:text-white transition-colors duration-300">
                    <i class="fas fa-home ml-2"></i>الرئيسية
                </a>
                <a href="employee-management.php"
                    class="text-purple-300 hover:text-white transition-colors duration-300">
                    <i class="fas fa-users ml-2"></i>إدارة الموظفين
                </a>
                <a href="services-management.php"
                    class="text-purple-300 hover:text-white transition-colors duration-300">
                    <i class="fas fa-cogs ml-2"></i>إدارة الخدمات
                </a>
                <a href="salaries-management.php"
                    class="text-purple-300 hover:text-white transition-colors duration-300">
                    <i class="fas fa-money-bill-wave ml-2"></i>إدارة الرواتب
                </a>
                <span class="text-white border-b-2 border-purple-400 pb-1">
                    <i class="fas fa-user-friends ml-2"></i>إدارة العملاء
                </span>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="mr-0 md:mr-64 min-h-screen relative z-10">
        <main class="container mx-auto px-6 py-8">
            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="glass-effect rounded-xl p-6 text-center">
                    <div class="text-3xl font-bold text-purple-400 mb-2"><?php echo $stats['total']; ?></div>
                    <div class="text-purple-200">إجمالي العملاء</div>
                    <i class="fas fa-users text-purple-400 text-2xl mt-2"></i>
                </div>

                <div class="glass-effect rounded-xl p-6 text-center">
                    <div class="text-3xl font-bold text-green-400 mb-2"><?php echo $stats['active']; ?></div>
                    <div class="text-green-200">خدمات نشطة</div>
                    <i class="fas fa-check-circle text-green-400 text-2xl mt-2"></i>
                </div>

                <div class="glass-effect rounded-xl p-6 text-center">
                    <div class="text-3xl font-bold text-blue-400 mb-2"><?php echo $stats['paid_full']; ?></div>
                    <div class="text-blue-200">مدفوع بالكامل</div>
                    <i class="fas fa-money-check-alt text-blue-400 text-2xl mt-2"></i>
                </div>

                <div class="glass-effect rounded-xl p-6 text-center">
                    <div class="text-3xl font-bold text-red-400 mb-2"><?php echo $stats['unpaid']; ?></div>
                    <div class="text-red-200">غير مدفوع</div>
                    <i class="fas fa-exclamation-triangle text-red-400 text-2xl mt-2"></i>
                </div>
            </div>

            <!-- Search and Filters -->
            <div class="glass-effect rounded-xl p-6 mb-8 search-container">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <!-- Search Bar -->
                    <div class="md:col-span-2">
                        <div class="relative">
                            <input type="text" id="searchInput" placeholder="البحث عن عميل..."
                                class="w-full bg-white/10 border border-white/20 rounded-lg px-4 py-3 pr-12 text-white placeholder-purple-300 focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-transparent transition-all duration-300">
                            <i
                                class="fas fa-search absolute right-4 top-1/2 transform -translate-y-1/2 text-purple-400"></i>
                        </div>
                    </div>

                    <!-- Service Status Filter -->
                    <div>
                        <select id="serviceStatusFilter"
                            class="w-full bg-white/10 border border-white/20 rounded-lg px-4 py-3 text-white focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-transparent transition-all duration-300">
                            <option value="">جميع الخدمات</option>
                            <option value="active">خدمات نشطة</option>
                            <option value="expired">خدمات منتهية</option>
                        </select>
                    </div>

                    <!-- Payment Status Filter -->
                    <div>
                        <select id="paymentStatusFilter"
                            class="w-full bg-white/10 border border-white/20 rounded-lg px-4 py-3 text-white focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-transparent transition-all duration-300">
                            <option value="">جميع حالات الدفع</option>
                            <option value="paid_full">مدفوع بالكامل</option>
                            <option value="partial">مدفوع جزئياً</option>
                            <option value="unpaid">غير مدفوع</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Clients Grid -->
            <div id="clientsGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($clients as $client): ?>
                    <div class="client-card glass-effect rounded-xl p-6" data-client-id="<?php echo $client['id']; ?>">
                        <!-- Client Header -->
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center space-x-3 space-x-reverse">
                                <div
                                    class="w-12 h-12 bg-gradient-to-br from-purple-500 to-pink-500 rounded-full flex items-center justify-center">
                                    <i class="fas fa-user text-white text-lg"></i>
                                </div>
                                <div>
                                    <h3 class="text-lg font-semibold text-white">
                                        <?php echo htmlspecialchars($client['name']); ?></h3>
                                    <p class="text-purple-300 text-sm">
                                        <?php echo htmlspecialchars($client['service_name'] ?? 'غير محدد'); ?></p>
                                </div>
                            </div>

                            <!-- Service Status -->
                            <?php if ($client['service_status'] === 'نشطة'): ?>
                                <span
                                    class="status-badge bg-green-500/20 text-green-300 px-3 py-1 rounded-full text-xs font-medium">
                                    <i class="fas fa-check-circle ml-1"></i>نشطة
                                </span>
                            <?php elseif ($client['service_status'] === 'منتهية'): ?>
                                <span
                                    class="status-badge bg-red-500/20 text-red-300 px-3 py-1 rounded-full text-xs font-medium">
                                    <i class="fas fa-times-circle ml-1"></i>منتهية
                                </span>
                            <?php else: ?>
                                <span
                                    class="status-badge bg-yellow-500/20 text-yellow-300 px-3 py-1 rounded-full text-xs font-medium">
                                    <i class="fas fa-clock ml-1"></i>لم تبدأ
                                </span>
                            <?php endif; ?>
                        </div>

                        <!-- Client Info -->
                        <div class="space-y-3">
                            <!-- Phone -->
                            <div class="flex items-center justify-between">
                                <span class="text-purple-200 text-sm">رقم الهاتف:</span>
                                <span
                                    class="text-white font-medium"><?php echo htmlspecialchars($client['phone']); ?></span>
                            </div>

                            <!-- Last Payment Date -->
                            <div class="flex items-center justify-between">
                                <span class="text-purple-200 text-sm">آخر دفع:</span>
                                <span class="text-white font-medium">
                                    <?php echo $client['updated_at'] ? date('Y/m/d', strtotime($client['updated_at'])) : 'لا يوجد'; ?>
                                </span>
                            </div>

                            <!-- Payment Status -->
                            <div class="flex items-center justify-between">
                                <span class="text-purple-200 text-sm">حالة الدفع:</span>
                                <?php
                                $payment_status = $client['payment_status'];
                                $payment_text = '';
                                $payment_class = '';
                                $payment_icon = '';

                                switch ($payment_status) {
                                    case 'مدفوع بالكامل':
                                        $payment_text = 'مدفوع بالكامل';
                                        $payment_class = 'text-green-300';
                                        $payment_icon = 'fas fa-check-circle';
                                        break;
                                    case 'مدفوع جزئياً':
                                        $payment_text = 'مدفوع جزئياً';
                                        $payment_class = 'text-yellow-300';
                                        $payment_icon = 'fas fa-clock';
                                        break;
                                    default:
                                        $payment_text = 'غير مدفوع';
                                        $payment_class = 'text-red-300';
                                        $payment_icon = 'fas fa-exclamation-triangle';
                                }
                                ?>
                                <span class="<?php echo $payment_class; ?> font-medium">
                                    <i class="<?php echo $payment_icon; ?> ml-1"></i><?php echo $payment_text; ?>
                                </span>
                            </div>

                            <!-- Payment Amount -->
                            <div class="flex items-center justify-between">
                                <span class="text-purple-200 text-sm">المبلغ:</span>
                                <span class="text-white font-medium">
                                    <?php echo number_format($client['total_paid']); ?> /
                                    <?php echo number_format($client['total_amount']); ?> ج.م
                                </span>
                            </div>
                        </div>

                        <!-- Progress Bar -->
                        <div class="mt-4">
                            <div class="flex justify-between text-xs text-purple-300 mb-1">
                                <span>نسبة الدفع</span>
                                <span><?php echo $client['total_amount'] > 0 ? round(($client['total_paid'] / $client['total_amount']) * 100) : 0; ?>%</span>
                            </div>
                            <div class="w-full bg-white/10 rounded-full h-2">
                                <div class="bg-gradient-to-r from-purple-500 to-pink-500 h-2 rounded-full transition-all duration-500"
                                    style="width: <?php echo $client['total_amount'] > 0 ? min(($client['total_paid'] / $client['total_amount']) * 100, 100) : 0; ?>%">
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- No Results Message -->
            <div id="noResults" class="hidden text-center py-12">
                <div class="glass-effect rounded-xl p-8">
                    <i class="fas fa-search text-purple-400 text-6xl mb-4"></i>
                    <h3 class="text-xl font-semibold text-white mb-2">لا توجد نتائج</h3>
                    <p class="text-purple-300">لم يتم العثور على عملاء يطابقون معايير البحث</p>
                </div>
            </div>
        </main>
    </div>

    <!-- Loading Overlay -->
    <div id="loadingOverlay"
        class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden flex items-center justify-center">
        <div class="glass-effect rounded-xl p-8 text-center">
            <i class="fas fa-spinner fa-spin text-purple-400 text-4xl mb-4"></i>
            <p class="text-white text-lg">جاري التحميل...</p>
        </div>
    </div>

    <!-- إشعار النجاح/الخطأ -->
    <div id="notification"
        class="fixed top-4 left-1/2 transform -translate-x-1/2 backdrop-blur-sm bg-green-500/90 text-white px-6 py-3 rounded-lg shadow-lg z-50 hidden">
        <i class="fas fa-check-circle ml-2"></i>
        <span id="notificationText">تم الحفظ بنجاح</span>
    </div>

    <script src="../js/clients-management.js"></script>
</body>

</html>