<?php

session_start();
require_once '../config/database.php';
$pdo = getConnection();
// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'get_services':
            try {
                $stmt = $pdo->query("SELECT * FROM services WHERE is_active = 1 ORDER BY name");
                $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
                echo json_encode(['success' => true, 'services' => $services]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'فشل في تحميل الخدمات']);
            }
            exit;
            
        case 'save_income':
            try {
                // var_dump($_POST);
                // die();
                $pdo->beginTransaction();
                $today = date('Y-m-d');
                // Validate required fields
                $required_fields = ['service_id', 'client_name', 'client_phone', 'total_amount', 'payment_method'];
                foreach ($required_fields as $field) {
                    if (empty($_POST[$field])) {
                        throw new Exception('جميع الحقول مطلوبة');
                    }
                }
                
                // Insert or update client
                $stmt = $pdo->prepare("SELECT id FROM clients WHERE phone = ?");
                $stmt->execute([$_POST['client_phone']]);
                $client = $stmt->fetch();
                
                if ($client) {
                    $client_id = $client['id'];
                    // Update client info
                    $stmt = $pdo->prepare("UPDATE clients SET name = ?, business_name = ? WHERE id = ?");
                    $stmt->execute([$_POST['client_name'], $_POST['business_name'] ?? '', $client_id]);
                } else {
                    // Insert new client
                    $stmt = $pdo->prepare("INSERT INTO clients (name, phone, business_name, total_amount, created_at) VALUES (?, ?, ?,? , NOW())");
                    $stmt->execute([$_POST['client_name'], $_POST['client_phone'], $_POST['business_name'] ?? '' , $_POST['total_amount']]);
                    $client_id = $pdo->lastInsertId();
                }
                
                // Insert income record
                $stmt = $pdo->prepare("
                    INSERT INTO income (user_id, service_id, client_id, amount , payment_method, 
                                      payment_details,income_date, status , created_at) 
                    VALUES (?, ?, ?, ?, ?, ?,? , 'pending', NOW())
                ");
                
                $payment_details = json_encode([
                    'method' => $_POST['payment_method'],
                    'partial_percentage' => $_POST['partial_percentage'] ?? null,
                    'amount_before' => $_POST['amount_before'] ?? null,
                    'amount_after' => $_POST['amount_after'] ?? null,
                    'schedule_days' => $_POST['schedule_days'] ?? null,
                    'schedule_amount' => $_POST['schedule_amount'] ?? null
                ]);
                
                $stmt->execute([
                    $_SESSION['user_id'],
                    $_POST['service_id'],
                    $client_id,
                    $_POST['total_amount'],
                    $_POST['payment_method'],
                    $payment_details,
                    $today,
                ]);
                
                $pdo->commit();
                echo json_encode(['success' => true, 'message' => '🎉 عمل عظيم! تم حفظ الدخل بنجاح']);
                
            } catch (Exception $e) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            exit;
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إضافة دخل جديد - سماحة المحاسبي</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@200;300;400;500;700;800;900&display=swap" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap');
        
        * {
            font-family: 'Tajawal', sans-serif;
        }
        
        body {
            background: url('../assets/bg.png') center/cover fixed;
            min-height: 100vh;
        }
        
        .glass-effect {
            background: rgba(15, 15, 35, 0.8);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(147, 51, 234, 0.3);
            box-shadow: 0 8px 32px rgba(147, 51, 234, 0.1);
        }
        
        .glass-card {
            background: rgba(30, 30, 60, 0.9);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(147, 51, 234, 0.2);
            transition: all 0.3s ease;
        }
        
        .glass-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(147, 51, 234, 0.2);
            border-color: rgba(147, 51, 234, 0.4);
        }
        
        .service-card {
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .service-card.selected {
            background: rgba(147, 51, 234, 0.3);
            border-color: rgba(147, 51, 234, 0.6);
            transform: scale(1.05);
        }
        
        .payment-option {
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .payment-option.selected {
            background: rgba(147, 51, 234, 0.2);
            border-color: rgba(147, 51, 234, 0.5);
        }
        
        .step-indicator {
            transition: all 0.3s ease;
        }
        
        .step-indicator.active {
            background: linear-gradient(135deg, #9333ea, #7c3aed);
            color: white;
        }
        
        .step-indicator.completed {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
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
        
        .celebration {
            animation: celebration 2s ease-in-out;
        }
        
        @keyframes celebration {
            0%, 100% { transform: scale(1); }
            25% { transform: scale(1.1) rotate(5deg); }
            50% { transform: scale(1.2) rotate(-5deg); }
            75% { transform: scale(1.1) rotate(3deg); }
        }
        
        .pulse-glow {
            animation: pulseGlow 2s infinite;
        }
        
        @keyframes pulseGlow {
            0%, 100% { box-shadow: 0 0 20px rgba(147, 51, 234, 0.3); }
            50% { box-shadow: 0 0 40px rgba(147, 51, 234, 0.6); }
        }
        
        .floating {
            animation: floating 3s ease-in-out infinite;
        }
        
        @keyframes floating {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
    </style>
</head>
<body class="min-h-screen">
    <!-- Background Particles -->
    <div id="particles-container" class="fixed inset-0 pointer-events-none z-0"></div>
    
    <!-- Main Container -->
    <div class="min-h-screen p-4 relative z-10">
        <!-- Header -->
        <div class="glass-effect rounded-2xl p-6 mb-6 slide-in">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-4 space-x-reverse">
                    <div class="w-12 h-12 bg-gradient-to-r from-purple-600 to-purple-800 rounded-full flex items-center justify-center floating">
                        <i class="fas fa-plus text-white text-xl"></i>
                    </div>
                    <div>
                        <h1 class="text-2xl font-bold text-white">إضافة دخل جديد</h1>
                        <p class="text-purple-200">إدارة الدخل والعملاء</p>
                    </div>
                </div>
                <a href="employee-dashboard.php" class="glass-card px-4 py-2 rounded-lg text-purple-200 hover:text-white transition-colors">
                    <i class="fas fa-arrow-right ml-2"></i>
                    العودة للوحة التحكم
                </a>
            </div>
        </div>
        
        <!-- Steps Indicator -->
        <div class="glass-effect rounded-2xl p-6 mb-6 slide-in">
            <div class="flex items-center justify-center space-x-8 space-x-reverse">
                <div class="flex items-center">
                    <div id="step1-indicator" class="step-indicator active w-10 h-10 rounded-full flex items-center justify-center text-sm font-bold">
                        1
                    </div>
                    <span class="mr-3 text-white font-medium">اختيار الخدمة والعميل</span>
                </div>
                <div class="w-16 h-1 bg-purple-600 rounded"></div>
                <div class="flex items-center">
                    <div id="step2-indicator" class="step-indicator w-10 h-10 rounded-full flex items-center justify-center text-sm font-bold bg-gray-600 text-gray-300">
                        2
                    </div>
                    <span class="mr-3 text-gray-300 font-medium">طريقة الدفع</span>
                </div>
                <div class="w-16 h-1 bg-gray-600 rounded"></div>
                <div class="flex items-center">
                    <div id="step3-indicator" class="step-indicator w-10 h-10 rounded-full flex items-center justify-center text-sm font-bold bg-gray-600 text-gray-300">
                        3
                    </div>
                    <span class="mr-3 text-gray-300 font-medium">الملخص والحفظ</span>
                </div>
            </div>
        </div>
        
        <!-- Step 1: Service & Client Selection -->
        <div id="step1" class="step-content">
            <div class="grid lg:grid-cols-2 gap-6">
                <!-- Services Selection -->
                <div class="glass-card rounded-2xl p-6 slide-in">
                    <h3 class="text-xl font-bold text-white mb-4 flex items-center">
                        <i class="fas fa-cogs text-purple-400 ml-3"></i>
                        اختيار الخدمة
                    </h3>
                    <div id="services-container" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Services will be loaded here -->
                    </div>
                </div>
                
                <!-- Client Information -->
                <div class="glass-card rounded-2xl p-6 slide-in">
                    <h3 class="text-xl font-bold text-white mb-4 flex items-center">
                        <i class="fas fa-user text-purple-400 ml-3"></i>
                        معلومات العميل
                    </h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-purple-200 text-sm font-medium mb-2">اسم العميل *</label>
                            <input type="text" id="clientName" class="w-full px-4 py-3 glass-effect rounded-lg text-white placeholder-purple-300 focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="أدخل اسم العميل">
                        </div>
                        <div>
                            <label class="block text-purple-200 text-sm font-medium mb-2">رقم الهاتف *</label>
                            <input type="tel" id="clientPhone" class="w-full px-4 py-3 glass-effect rounded-lg text-white placeholder-purple-300 focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="05xxxxxxxx">
                        </div>
                        <div>
                            <label class="block text-purple-200 text-sm font-medium mb-2">اسم النشاط التجاري (اختياري)</label>
                            <input type="text" id="businessName" class="w-full px-4 py-3 glass-effect rounded-lg text-white placeholder-purple-300 focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="اسم المتجر أو الشركة">
                        </div>
                    </div>
                    <button id="nextToPayment" class="w-full mt-6 bg-gradient-to-r from-purple-600 to-purple-800 text-white py-3 rounded-lg font-medium hover:from-purple-700 hover:to-purple-900 transition-all duration-300 disabled:opacity-50 disabled:cursor-not-allowed" disabled>
                        <i class="fas fa-arrow-left ml-2"></i>
                        التالي: طريقة الدفع
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Step 2: Payment Method -->
        <div id="step2" class="step-content hidden">
            <div class="glass-card rounded-2xl p-6 slide-in">
                <h3 class="text-xl font-bold text-white mb-6 flex items-center">
                    <i class="fas fa-credit-card text-purple-400 ml-3"></i>
                    تحديد طريقة الدفع
                </h3>
                
                <!-- Total Amount -->
                <div class="mb-6">
                    <label class="block text-purple-200 text-sm font-medium mb-2">المبلغ الإجمالي *</label>
                    <input type="number" id="totalAmount" class="w-full px-4 py-3 glass-effect rounded-lg text-white placeholder-purple-300 focus:outline-none focus:ring-2 focus:ring-purple-500 text-2xl font-bold" placeholder="0.00" min="0" step="0.01">
                    <span class="text-purple-300 text-sm">جنيه مصري</span>
                </div>
                
                <!-- Payment Methods -->
                <div class="grid md:grid-cols-3 gap-4 mb-6">
                    <div class="payment-option glass-effect rounded-lg p-4 border border-purple-300" data-method="full">
                        <div class="text-center">
                            <i class="fas fa-money-bill-wave text-green-400 text-2xl mb-2"></i>
                            <h4 class="text-white font-medium">دفع كامل</h4>
                            <p class="text-purple-300 text-sm">دفع المبلغ كاملاً</p>
                        </div>
                    </div>
                    <div class="payment-option glass-effect rounded-lg p-4 border border-purple-300" data-method="partial">
                        <div class="text-center">
                            <i class="fas fa-percentage text-yellow-400 text-2xl mb-2"></i>
                            <h4 class="text-white font-medium">دفع جزئي</h4>
                            <p class="text-purple-300 text-sm">نسبة قبل وبعد التسليم</p>
                        </div>
                    </div>
                    <div class="payment-option glass-effect rounded-lg p-4 border border-purple-300" data-method="custom">
                        <div class="text-center">
                            <i class="fas fa-calendar-alt text-blue-400 text-2xl mb-2"></i>
                            <h4 class="text-white font-medium">دفع مخصص</h4>
                            <p class="text-purple-300 text-sm">جدولة مخصصة للدفع</p>
                        </div>
                    </div>
                </div>
                
                <!-- Payment Details -->
                <div id="paymentDetails" class="hidden">
                    <!-- Partial Payment Details -->
                    <div id="partialDetails" class="hidden space-y-4">
                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-purple-200 text-sm font-medium mb-2">نسبة الدفع قبل التنفيذ (%)</label>
                                <input type="number" id="partialBefore" class="w-full px-4 py-3 glass-effect rounded-lg text-white" placeholder="50" min="0" max="100">
                            </div>
                            <div>
                                <label class="block text-purple-200 text-sm font-medium mb-2">نسبة الدفع بعد التنفيذ (%)</label>
                                <input type="number" id="partialAfter" class="w-full px-4 py-3 glass-effect rounded-lg text-white" placeholder="50" min="0" max="100" readonly>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Custom Payment Details -->
                    <div id="customDetails" class="hidden space-y-4">
                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-purple-200 text-sm font-medium mb-2">مبلغ قبل التنفيذ</label>
                                <input type="number" id="amountBefore" class="w-full px-4 py-3 glass-effect rounded-lg text-white" placeholder="0.00" min="0" step="0.01">
                            </div>
                            <div>
                                <label class="block text-purple-200 text-sm font-medium mb-2">مبلغ بعد التنفيذ</label>
                                <input type="number" id="amountAfter" class="w-full px-4 py-3 glass-effect rounded-lg text-white" placeholder="0.00" min="0" step="0.01">
                            </div>
                        </div>
                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-purple-200 text-sm font-medium mb-2">كل كم يوم</label>
                                <input type="number" id="scheduleDays" class="w-full px-4 py-3 glass-effect rounded-lg text-white" placeholder="30" min="1">
                            </div>
                            <div>
                                <label class="block text-purple-200 text-sm font-medium mb-2">مبلغ الدفعة</label>
                                <input type="number" id="scheduleAmount" class="w-full px-4 py-3 glass-effect rounded-lg text-white" placeholder="0.00" min="0" step="0.01">
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="flex space-x-4 space-x-reverse mt-6">
                    <button id="backToService" class="flex-1 glass-effect text-purple-200 py-3 rounded-lg font-medium hover:text-white transition-colors">
                        <i class="fas fa-arrow-right ml-2"></i>
                        السابق
                    </button>
                    <button id="nextToSummary" class="flex-1 bg-gradient-to-r from-purple-600 to-purple-800 text-white py-3 rounded-lg font-medium hover:from-purple-700 hover:to-purple-900 transition-all duration-300 disabled:opacity-50 disabled:cursor-not-allowed" disabled>
                        <i class="fas fa-arrow-left ml-2"></i>
                        التالي: الملخص
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Step 3: Summary & Save -->
        <div id="step3" class="step-content hidden">
            <div class="glass-card rounded-2xl p-6 slide-in">
                <h3 class="text-xl font-bold text-white mb-6 flex items-center">
                    <i class="fas fa-file-invoice text-purple-400 ml-3"></i>
                    ملخص الدخل الجديد
                </h3>
                
                <div id="summaryContent" class="space-y-6">
                    <!-- Summary will be generated here -->
                </div>
                
                <div class="flex space-x-4 space-x-reverse mt-8">
                    <button id="backToPayment" class="flex-1 glass-effect text-purple-200 py-3 rounded-lg font-medium hover:text-white transition-colors">
                        <i class="fas fa-arrow-right ml-2"></i>
                        السابق
                    </button>
                    <button id="saveIncome" class="flex-1 add-button py-3 rounded-lg font-medium transition-all duration-300 pulse-glow">
                        <i class="fas fa-save ml-2"></i>
                        حفظ الدخل
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Success Modal -->
    <div id="successModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
        <div class="glass-effect rounded-2xl p-8 max-w-md w-full mx-4 text-center">
            <div class="text-6xl mb-4 celebration">
                🎉
            </div>
            <h3 class="text-2xl font-bold text-white mb-2">عمل عظيم!</h3>
            <p class="text-purple-200 mb-6">تم حفظ الدخل بنجاح</p>
            <div class="flex space-x-4 space-x-reverse">
                <button id="addAnother" class="flex-1 glass-effect text-purple-200 py-3 rounded-lg font-medium hover:text-white transition-colors">
                    إضافة آخر
                </button>
                <button id="goToDashboard" class="flex-1 bg-gradient-to-r from-purple-600 to-purple-800 text-white py-3 rounded-lg font-medium hover:from-purple-700 hover:to-purple-900 transition-all duration-300">
                    لوحة التحكم
                </button>
            </div>
        </div>
    </div>
    
    <!-- Notification -->
    <div id="notification" class="fixed top-4 right-4 z-50 transition-all duration-300 hidden">
        <div class="glass-effect rounded-lg p-4 border border-purple-400">
            <p id="notification-text" class="text-white"></p>
        </div>
    </div>
    
    <!-- Confetti Container -->
    <div id="confetti-container" class="fixed inset-0 pointer-events-none z-40"></div>
    
    <script src="../js/add-new-income.js"></script>
</body>
</html>