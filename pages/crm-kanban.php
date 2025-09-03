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

// die($user_id);

// Create CRM tables if they don't exist
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS crm_leads (
            id INT AUTO_INCREMENT PRIMARY KEY,
            client_name VARCHAR(255) NOT NULL COMMENT 'اسم العميل',
            phone VARCHAR(20) NOT NULL COMMENT 'رقم الهاتف',
            industry VARCHAR(255) DEFAULT NULL COMMENT 'مجال العمل',
            stage ENUM('initial_contact','understanding_needs','proposal','followup','client_acquired') NOT NULL DEFAULT 'initial_contact' COMMENT 'المرحلة الحالية',
            employee_id INT NOT NULL COMMENT 'معرف الموظف المسؤول',
            notes TEXT DEFAULT NULL COMMENT 'ملاحظات إضافية',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'تاريخ الإنشاء',
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'تاريخ التحديث',
            KEY idx_employee_id (employee_id),
            KEY idx_stage (stage),
            KEY idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='جدول العملاء المحتملين'
    ");
} catch (PDOException $e) {
    // Table creation failed, but continue
    error_log('CRM table creation failed: ' . $e->getMessage());
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    $action = $_POST['action'] ?? '';
    
    try {
        switch ($action) {
            case 'get_leads':
                // Get all leads if admin, or only current employee's leads if employee
                if ($user_role === 'admin') {
                    $stmt = $pdo->prepare("
                        SELECT l.*, u.name as employee_name 
                        FROM crm_leads l 
                        LEFT JOIN users u ON l.employee_id = u.id 
                        ORDER BY l.created_at DESC
                    ");
                    $stmt->execute();
                } else {
                    $stmt = $pdo->prepare("
                        SELECT l.*, u.name as employee_name 
                        FROM crm_leads l 
                        LEFT JOIN users u ON l.employee_id = u.id 
                        WHERE l.employee_id = ? 
                        ORDER BY l.created_at DESC
                    ");
                    $stmt->execute([$user_id]);
                }
                $leads = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode(['success' => true, 'leads' => $leads]);
                break;
                
            case 'add_lead':
                $client_name = $_POST['client_name'] ?? '';
                $phone = $_POST['phone'] ?? '';
                $industry = $_POST['industry'] ?? '';
                $stage = $_POST['stage'] ?? 'initial_contact';
                if (empty($client_name) || empty($phone)) {
                    throw new Exception('اسم العميل ورقم الهاتف مطلوبان');
                }
                
                $stmt = $pdo->prepare("
                    INSERT INTO crm_leads (client_name, phone, industry, stage, employee_id, created_at, updated_at) 
                    VALUES (?, ?, ?, ?, ?, NOW(), NOW())
                ");
                $stmt->execute([$client_name, $phone, $industry, $stage, $user_id]);
                
                $lead_id = $pdo->lastInsertId();
                
                // Get the newly created lead
                $stmt = $pdo->prepare("SELECT * FROM crm_leads WHERE id = ?");
                $stmt->execute([$lead_id]);
                $new_lead = $stmt->fetch(PDO::FETCH_ASSOC);
                // var_dump($new_lead);
                echo json_encode(['success' => true, 'lead' => $new_lead, 'message' => 'تم إضافة العميل بنجاح']);
                break;
                
            case 'update_stage':
                $lead_id = $_POST['lead_id'] ?? 0;
                $new_stage = $_POST['new_stage'] ?? '';
                
                // Verify lead belongs to current employee
                $stmt = $pdo->prepare("SELECT id FROM crm_leads WHERE id = ? AND employee_id = ?");
                $stmt->execute([$lead_id, $user_id]);
                
                if (!$stmt->fetch()) {
                    throw new Exception('غير مسموح بتعديل هذا العميل');
                }
                
                $stmt = $pdo->prepare("UPDATE crm_leads SET stage = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$new_stage, $lead_id]);
                
                echo json_encode(['success' => true, 'message' => 'تم تحديث مرحلة العميل بنجاح']);
                break;
                
            case 'get_template_message':
                $stage = $_POST['stage'] ?? '';
                
                $stmt = $pdo->prepare("
                    SELECT message_content 
                    FROM ready_messages 
                    WHERE stage = ? AND is_active = 1 
                    ORDER BY created_at DESC 
                    LIMIT 1
                ");
                $stmt->execute([$stage]);
                $template = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($template) {
                    echo json_encode(['success' => true, 'message' => $template['message_content']]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'لا توجد رسالة جاهزة لهذه المرحلة']);
                }
                break;
                
            default:
                throw new Exception('إجراء غير صحيح');
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة العملاء - CRM Kanban</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../css/performance.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap');
        
        * {
            font-family: 'Cairo', sans-serif;
        }
        
        body {
            background: url('../assets/bg.png') center/cover fixed;
            min-height: 100vh;
        }
        
        .glass-effect {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .glass-dark {
            background: rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .kanban-column {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            min-height: 700px;
            transition: background-color 0.2s ease, border-color 0.2s ease;
            will-change: background-color, border-color;
        }
        
        .floating-back-btn {
            position: fixed;
            bottom: 20px;
            left: 20px;
            z-index: 1000;
            background: linear-gradient(135deg, #8B5CF6, #7C3AED);
            color: white;
            border: none;
            border-radius: 50%;
            width: 60px;
            height: 60px;
            font-size: 20px;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(139, 92, 246, 0.4);
            transition: all 0.3s ease;
        }
        
        .floating-back-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(139, 92, 246, 0.6);
        }
        
        .kanban-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            cursor: grab;
            will-change: transform;
            transform: translateZ(0);
        }
        
        .kanban-card:active {
            cursor: grabbing;
        }
        
        .kanban-card:hover {
            transform: translateY(-3px) translateZ(0);
            box-shadow: 0 8px 25px rgba(147, 51, 234, 0.25);
        }
        
        .drag-over {
            background: rgba(147, 51, 234, 0.2);
            border: 2px dashed rgba(147, 51, 234, 0.5);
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
            background: rgba(147, 51, 234, 0.6);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }
        
        .typing-animation {
            overflow: hidden;
            border-right: 3px solid rgba(147, 51, 234, 0.8);
            white-space: nowrap;
            animation: typing 3s steps(40, end), blink-caret 0.75s step-end infinite;
        }
        
        @keyframes typing {
            from { width: 0; }
            to { width: 100%; }
        }
        
        @keyframes blink-caret {
            from, to { border-color: transparent; }
            50% { border-color: rgba(147, 51, 234, 0.8); }
        }
        
        .stage-initial { border-right: 4px solid #3B82F6; }
        .stage-understanding { border-right: 4px solid #10B981; }
        .stage-proposal { border-right: 4px solid #F59E0B; }
        .stage-followup { border-right: 4px solid #EF4444; }
        .stage-acquired { border-right: 4px solid #8B5CF6; }
        
        .notification {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1000;
            padding: 12px 24px;
            border-radius: 8px;
            color: white;
            font-weight: 600;
            opacity: 0;
            transition: all 0.3s ease;
        }
        
        .add-button-effects {
            position: relative;
            overflow: hidden;
        }
        
        .add-button-effects::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.5s;
        }
        
        .add-button-effects:hover::before {
            left: 100%;
        }
        
        .notification.show {
            opacity: 1;
            transform: translateX(-50%) translateY(10px);
        }
        
        .notification.success {
            background: linear-gradient(135deg, #10B981, #059669);
        }
        
        .notification.error {
            background: linear-gradient(135deg, #EF4444, #DC2626);
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 1000;
        }
        
        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .confetti {
            position: fixed;
            width: 10px;
            height: 10px;
            background: #f0f;
            animation: confetti-fall 3s linear forwards;
        }
        
        @keyframes confetti-fall {
            to {
                transform: translateY(100vh) rotate(360deg);
            }
        }
    </style>
</head>
<body>
    <!-- Floating Particles -->
    <div class="floating-particles"></div>
    
    <!-- Notification -->
    <div id="notification" class="notification"></div>
    
    <!-- Floating Back Button -->
    <button class="floating-back-btn" onclick="goToDashboard()" title="العودة إلى لوحة التحكم">
        <i class="fas fa-arrow-left"></i>
    </button>
    
    <!-- Main Container -->
    <div class="min-h-screen p-6">
        <!-- Header -->
        <div class="glass-dark rounded-2xl p-6 mb-6">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-3xl font-bold text-white typing-animation">إدارة العملاء - CRM Kanban</h1>
                    <p class="text-purple-200 mt-2">تتبع وإدارة العملاء المحتملين بسهولة</p>
                </div>
                <button id="addLeadBtn" class="add-button-effects bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white px-6 py-3 rounded-xl font-semibold transition-all duration-300 transform hover:scale-105 shadow-lg hover:shadow-xl active:scale-95 border-2 border-green-400 hover:border-green-300">
                    <i class="fas fa-plus ml-2 animate-pulse"></i>
                    إضافة عميل جديد
                </button>
            </div>
        </div>
        
        <!-- Kanban Board -->
        <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">
            <!-- Stage 1: Initial Contact -->
            <div class="kanban-column glass-dark rounded-2xl p-4" data-stage="initial_contact">
                <div class="flex items-center mb-4">
                    <div class="w-4 h-4 bg-blue-500 rounded-full ml-3"></div>
                    <h3 class="text-lg font-semibold text-white">جمع البيانات</h3>
                    <i class="fas fa-phone text-blue-400 mr-2"></i>
                </div>
                <div class="leads-container space-y-3" id="stage-initial_contact">
                    <!-- Lead cards will be inserted here -->
                </div>
            </div>
            
            <!-- Stage 2: Understanding Needs -->
            <div class="kanban-column glass-dark rounded-2xl p-4" data-stage="understanding_needs">
                <div class="flex items-center mb-4">
                    <div class="w-4 h-4 bg-green-500 rounded-full ml-3"></div>
                    <h3 class="text-lg font-semibold text-white">فهم الاحتياجات</h3>
                    <i class="fas fa-search text-green-400 mr-2"></i>
                </div>
                <div class="leads-container space-y-3" id="stage-understanding_needs">
                    <!-- Lead cards will be inserted here -->
                </div>
            </div>
            
            <!-- Stage 3: Proposal -->
            <div class="kanban-column glass-dark rounded-2xl p-4" data-stage="proposal">
                <div class="flex items-center mb-4">
                    <div class="w-4 h-4 bg-yellow-500 rounded-full ml-3"></div>
                    <h3 class="text-lg font-semibold text-white">تقديم عرض</h3>
                    <i class="fas fa-file-contract text-yellow-400 mr-2"></i>
                </div>
                <div class="leads-container space-y-3" id="stage-proposal">
                    <!-- Lead cards will be inserted here -->
                </div>
            </div>
            
            <!-- Stage 4: Follow-up -->
            <div class="kanban-column glass-dark rounded-2xl p-4" data-stage="followup">
                <div class="flex items-center mb-4">
                    <div class="w-4 h-4 bg-red-500 rounded-full ml-3"></div>
                    <h3 class="text-lg font-semibold text-white">متابعة العميل</h3>
                    <i class="fas fa-clock text-red-400 mr-2"></i>
                </div>
                <div class="leads-container space-y-3" id="stage-followup">
                    <!-- Lead cards will be inserted here -->
                </div>
            </div>
            
            <!-- Stage 5: Client Acquired -->
            <div class="kanban-column glass-dark rounded-2xl p-4" data-stage="client_acquired">
                <div class="flex items-center mb-4">
                    <div class="w-4 h-4 bg-purple-500 rounded-full ml-3"></div>
                    <h3 class="text-lg font-semibold text-white">اكتساب العميل</h3>
                    <i class="fas fa-trophy text-purple-400 mr-2"></i>
                </div>
                <div class="leads-container space-y-3" id="stage-client_acquired">
                    <!-- Lead cards will be inserted here -->
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Lead Modal -->
    <div id="addLeadModal" class="modal">
        <div class="glass-dark rounded-2xl p-8 max-w-md w-full mx-4">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold text-white">إضافة عميل جديد</h2>
                <button id="closeModal" class="text-gray-400 hover:text-white transition-colors">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <form id="addLeadForm" class="space-y-4">
                <div>
                    <label class="block text-purple-200 text-sm font-semibold mb-2">اسم العميل *</label>
                    <input type="text" id="clientName" name="client_name" required class="w-full px-4 py-3 glass-effect rounded-xl text-white placeholder-gray-300 focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="أدخل اسم العميل">
                </div>
                
                <div>
                    <label class="block text-purple-200 text-sm font-semibold mb-2">رقم الهاتف *</label>
                    <input type="tel" id="phone" name="phone" required class="w-full px-4 py-3 glass-effect rounded-xl text-white placeholder-gray-300 focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="أدخل رقم الهاتف">
                </div>
                
                <div>
                    <label class="block text-purple-200 text-sm font-semibold mb-2">المجال</label>
                    <input type="text" id="industry" name="industry" class="w-full px-4 py-3 glass-effect rounded-xl text-white placeholder-gray-300 focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="أدخل مجال العمل">
                </div>
                
                <div>
                    <label class="block text-purple-200 text-sm font-semibold mb-2">المرحلة</label>
                    <select id="stage" name="stage" class="w-full px-4 py-3 glass-effect rounded-xl text-white focus:outline-none focus:ring-2 focus:ring-purple-500">
                        <option value="initial_contact">جمع البيانات</option>
                        <option value="understanding_needs">فهم الاحتياجات</option>
                        <option value="proposal">تقديم عرض</option>
                        <option value="followup">متابعة العميل</option>
                        <option value="client_acquired">اكتساب العميل</option>
                    </select>
                </div>
                
                <div class="flex gap-4 pt-4">
                    <button type="submit" class="flex-1 add-button-effects bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white py-3 rounded-xl font-semibold transition-all duration-300 transform hover:scale-105 shadow-lg hover:shadow-xl">
                        <i class="fas fa-save ml-2"></i>
                        حفظ
                    </button>
                    <button type="button" id="cancelModal" class="flex-1 bg-gray-600 hover:bg-gray-700 text-white py-3 rounded-xl font-semibold transition-all duration-300 transform hover:scale-105">
                        إلغاء
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Message Template Modal -->
    <div id="messageModal" class="modal">
        <div class="glass-dark rounded-2xl p-8 max-w-lg w-full mx-4">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold text-white">الرسالة الجاهزة</h2>
                <button id="closeMessageModal" class="text-gray-400 hover:text-white transition-colors">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <div class="mb-6">
                <textarea id="templateMessage" readonly class="w-full h-40 px-4 py-3 glass-effect rounded-xl text-white resize-none focus:outline-none" placeholder="لا توجد رسالة جاهزة لهذه المرحلة"></textarea>
            </div>
            
            <div class="flex gap-4">
                <button id="copyMessage" class="flex-1 bg-gradient-to-r from-green-600 to-green-700 hover:from-green-700 hover:to-green-800 text-white py-3 rounded-xl font-semibold transition-all duration-300 transform hover:scale-105">
                    <i class="fas fa-copy ml-2"></i>
                    نسخ الرسالة
                </button>
                <button id="closeMessageModalBtn" class="flex-1 bg-gray-600 hover:bg-gray-700 text-white py-3 rounded-xl font-semibold transition-all duration-300">
                    إغلاق
                </button>
            </div>
        </div>
    </div>
    
    <script src="../js/crm-kanban.js"></script>
    <script>
        function goToDashboard() {
            <?php if ($user_role === 'admin'): ?>
                window.location.href = '../pages/admin-dashboard.php';
            <?php else: ?>
                window.location.href = 'employee-dashboard.php';
            <?php endif; ?>
        }
    </script>
</body>
</html>