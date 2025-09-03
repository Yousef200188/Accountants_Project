<?php

session_start();
require_once '../config/database.php';
$pdo = getConnection();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Create/update ready_messages table with proper structure
try {
    // Add is_active column if it doesn't exist
    $pdo->exec("ALTER TABLE ready_messages ADD COLUMN is_active BOOLEAN DEFAULT TRUE");
} catch (PDOException $e) {
    // Column might already exist, ignore error
}

// Update stage enum to match CRM stages
try {
    $pdo->exec("ALTER TABLE ready_messages MODIFY COLUMN stage ENUM('initial_contact','understanding_needs','proposal','followup','client_acquired') NOT NULL");
} catch (PDOException $e) {
    // Might fail if data exists, create new table structure
    error_log('Stage enum update failed: ' . $e->getMessage());
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    $action = $_POST['action'] ?? '';
    
    try {
        switch ($action) {
            case 'get_messages':
                // Get all message templates
                $stmt = $pdo->prepare("
                    SELECT stage, message_content, message_title, is_active, created_at, updated_at 
                    FROM ready_messages 
                    WHERE is_active = 1 
                    ORDER BY 
                        CASE stage 
                            WHEN 'initial_contact' THEN 1
                            WHEN 'understanding_needs' THEN 2
                            WHEN 'proposal' THEN 3
                            WHEN 'followup' THEN 4
                            WHEN 'client_acquired' THEN 5
                        END
                ");
                $stmt->execute();
                $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Organize messages by stage
                $organized_messages = [];
                foreach ($messages as $message) {
                    $organized_messages[$message['stage']] = $message;
                }
                
                echo json_encode(['success' => true, 'messages' => $organized_messages]);
                break;
                
            case 'save_message':
                $stage = $_POST['stage'] ?? '';
                $message_content = $_POST['message_content'] ?? '';
                $message_title = $_POST['template_name'] ?? '';
                
                if (empty($stage) || empty($message_content)) {
                    throw new Exception('المرحلة ومحتوى الرسالة مطلوبان');
                }
                
                // Check if template exists for this stage
                $stmt = $pdo->prepare("SELECT id FROM ready_messages WHERE stage = ? AND is_active = 1");
                $stmt->execute([$stage]);
                $existing = $stmt->fetch();
                
                if ($existing) {
                    // Update existing template
                    $stmt = $pdo->prepare("
                        UPDATE ready_messages 
                        SET message_content = ?, message_title = ?, updated_at = NOW() 
                        WHERE stage = ? AND is_active = 1
                    ");
                    $stmt->execute([$message_content, $message_title, $stage]);
                    
                } else {
                    // Create new template
                    $stmt = $pdo->prepare("
                        INSERT INTO ready_messages (stage, message_content, message_title, created_at, updated_at) 
                        VALUES (?, ?, ?, NOW(), NOW())
                    ");
                    $stmt->execute([$stage, $message_content, $message_title]);
                }
                
                echo json_encode(['success' => true, 'message' => 'تم حفظ الرسالة بنجاح']);
                break;
                
            case 'delete_message':
                $stage = $_POST['stage'] ?? '';
                
                if (empty($stage)) {
                    throw new Exception('المرحلة مطلوبة');
                }
                
                $stmt = $pdo->prepare("UPDATE ready_messages SET is_active = 0 WHERE stage = ?");
                $stmt->execute([$stage]);
                
                echo json_encode(['success' => true, 'message' => 'تم حذف الرسالة بنجاح']);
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
    <title>إدارة الرسائل الجاهزة - سماحة المحاسبي</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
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
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .glass-dark {
            background: rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.1);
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
        
        .stage-card {
            transition: all 0.3s ease;
            transform: translateY(20px);
            opacity: 0;
        }
        
        .stage-card.show {
            transform: translateY(0);
            opacity: 1;
        }
        
        .stage-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(147, 51, 234, 0.3);
        }
        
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
        
        .floating-action-btn {
            position: fixed;
            bottom: 30px;
            left: 30px;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #9333EA, #7C3AED);
            color: white;
            border: none;
            cursor: pointer;
            box-shadow: 0 8px 25px rgba(147, 51, 234, 0.4);
            transition: all 0.3s ease;
            z-index: 100;
        }
        
        .floating-action-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 12px 35px rgba(147, 51, 234, 0.6);
        }
        
        .stage-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
            margin-left: 15px;
        }
        
        .stage-initial { background: linear-gradient(135deg, #3B82F6, #1D4ED8); }
        .stage-understanding { background: linear-gradient(135deg, #10B981, #047857); }
        .stage-proposal { background: linear-gradient(135deg, #F59E0B, #D97706); }
        .stage-followup { background: linear-gradient(135deg, #EF4444, #DC2626); }
        .stage-acquired { background: linear-gradient(135deg, #8B5CF6, #7C3AED); }
        
        .save-btn {
            transition: all 0.3s ease;
        }
        
        .save-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(147, 51, 234, 0.4);
        }
        
        .save-btn.saving {
            background: linear-gradient(135deg, #10B981, #059669);
            transform: scale(0.95);
        }
        
        .character-count {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.6);
            text-align: left;
            margin-top: 5px;
        }
        
        /* Modal Styles */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(10px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            animation: fadeIn 0.3s ease;
        }
        
        .modal-content {
            background: rgba(30, 30, 30, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(147, 51, 234, 0.3);
            border-radius: 20px;
            padding: 30px;
            max-width: 500px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            animation: slideUp 0.3s ease;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid rgba(147, 51, 234, 0.2);
        }
        
        .modal-header h3 {
            color: white;
            font-size: 1.5rem;
            font-weight: bold;
            margin: 0;
        }
        
        .close-btn {
            background: none;
            border: none;
            color: rgba(255, 255, 255, 0.7);
            font-size: 24px;
            cursor: pointer;
            padding: 5px;
            border-radius: 50%;
            transition: all 0.3s ease;
        }
        
        .close-btn:hover {
            background: rgba(239, 68, 68, 0.2);
            color: #EF4444;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            color: rgba(255, 255, 255, 0.9);
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            color: white;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #9333EA;
            box-shadow: 0 0 0 3px rgba(147, 51, 234, 0.2);
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }
        
        .modal-footer {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid rgba(147, 51, 234, 0.2);
        }
        
        .btn-secondary {
            padding: 10px 20px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            color: white;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.2);
        }
        
        .btn-primary {
            padding: 10px 20px;
            background: linear-gradient(135deg, #9333EA, #7C3AED);
            border: none;
            border-radius: 8px;
            color: white;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(147, 51, 234, 0.4);
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Messages List Styles */
        .message-item {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(147, 51, 234, 0.2);
            border-radius: 15px;
            padding: 20px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .message-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(147, 51, 234, 0.3);
            border-color: rgba(147, 51, 234, 0.4);
        }
        
        .message-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(135deg, #9333EA, #7C3AED);
        }
        
        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .message-stage-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            color: white;
        }
        
        .message-actions {
            display: flex;
            gap: 8px;
        }
        
        .action-btn {
            padding: 8px 12px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        
        .action-btn:hover {
            transform: translateY(-1px);
        }
        
        .btn-view {
            background: linear-gradient(135deg, #3B82F6, #1D4ED8);
            color: white;
        }
        
        .btn-edit {
            background: linear-gradient(135deg, #10B981, #047857);
            color: white;
        }
        
        .btn-copy {
            background: linear-gradient(135deg, #F59E0B, #D97706);
            color: white;
        }
        
        .btn-delete {
            background: linear-gradient(135deg, #EF4444, #DC2626);
            color: white;
        }
        
        .message-content-preview {
            color: rgba(255, 255, 255, 0.8);
            font-size: 14px;
            line-height: 1.5;
            margin-top: 10px;
            max-height: 60px;
            overflow: hidden;
            position: relative;
        }
        
        .message-content-preview::after {
            content: '';
            position: absolute;
            bottom: 0;
            right: 0;
            width: 30px;
            height: 20px;
            background: linear-gradient(to right, transparent, rgba(30, 30, 30, 0.95));
        }
        
        .message-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid rgba(147, 51, 234, 0.2);
            font-size: 12px;
            color: rgba(255, 255, 255, 0.6);
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: rgba(255, 255, 255, 0.6);
        }
        
        .empty-state i {
            font-size: 48px;
            margin-bottom: 16px;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <!-- Floating Particles -->
    <div class="floating-particles"></div>
    
    <!-- Notification -->
    <div id="notification" class="notification"></div>
    
    <!-- Main Container -->
    <div class="min-h-screen p-6">
        <!-- Header -->
        <div class="glass-dark rounded-2xl p-6 mb-8">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-3xl font-bold text-white typing-animation">إدارة الرسائل الجاهزة</h1>
                    <p class="text-purple-200 mt-2">تخصيص الرسائل الجاهزة لكل مرحلة من مراحل CRM</p>
                </div>
                <div class="flex items-center space-x-4 space-x-reverse">
                    <div class="text-left">
                        <p class="text-white font-semibold">مرحباً، <?php echo htmlspecialchars($_SESSION['name']); ?></p>
                        <p class="text-purple-200 text-sm">مدير النظام</p>
                    </div>
                    <div class="w-12 h-12 bg-gradient-to-r from-purple-600 to-purple-700 rounded-full flex items-center justify-center">
                        <i class="fas fa-user-shield text-white"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Message Templates Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Stage 1: Initial Contact -->
            <div class="stage-card glass-dark rounded-2xl p-6" data-stage="initial_contact">
                <div class="flex items-center mb-6">
                    <div class="stage-icon stage-initial">
                        <i class="fas fa-phone"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-white">جمع البيانات</h3>
                        <p class="text-purple-200 text-sm">رسالة الاتصال الأولي</p>
                    </div>
                </div>
                
                <div class="space-y-4">
                    <div>
                        <label class="block text-purple-200 text-sm font-semibold mb-2">عنوان الرسالة</label>
                        <input type="text" class="template-name w-full px-4 py-3 glass-effect rounded-xl text-white placeholder-gray-300 focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="أدخل عنوان الرسالة" value="رسالة الترحيب الأولى">
                    </div>
                    
                    <div>
                        <label class="block text-purple-200 text-sm font-semibold mb-2">محتوى الرسالة</label>
                        <textarea class="message-content w-full h-32 px-4 py-3 glass-effect rounded-xl text-white placeholder-gray-300 resize-none focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="أدخل نص الرسالة الجاهزة..."></textarea>
                        <div class="character-count">0 / 500 حرف</div>
                    </div>
                    
                    <button class="save-btn add-button w-full py-3 rounded-xl font-semibold transition-all duration-300">
                        <i class="fas fa-save ml-2"></i>
                        حفظ الرسالة
                    </button>
                </div>
            </div>
            
            <!-- Stage 2: Understanding Needs -->
            <div class="stage-card glass-dark rounded-2xl p-6" data-stage="understanding_needs">
                <div class="flex items-center mb-6">
                    <div class="stage-icon stage-understanding">
                        <i class="fas fa-search"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-white">فهم الاحتياجات</h3>
                        <p class="text-purple-200 text-sm">رسالة استكشاف المتطلبات</p>
                    </div>
                </div>
                
                <div class="space-y-4">
                    <div>
                        <label class="block text-purple-200 text-sm font-semibold mb-2">عنوان الرسالة</label>
                        <input type="text" class="template-name w-full px-4 py-3 glass-effect rounded-xl text-white placeholder-gray-300 focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="أدخل عنوان الرسالة" value="فهم الاحتياجات">
                    </div>
                    
                    <div>
                        <label class="block text-purple-200 text-sm font-semibold mb-2">محتوى الرسالة</label>
                        <textarea class="message-content w-full h-32 px-4 py-3 glass-effect rounded-xl text-white placeholder-gray-300 resize-none focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="أدخل نص الرسالة الجاهزة..."></textarea>
                        <div class="character-count">0 / 500 حرف</div>
                    </div>
                    
                    <button class="save-btn add-button w-full py-3 rounded-xl font-semibold transition-all duration-300">
                        <i class="fas fa-save ml-2"></i>
                        حفظ الرسالة
                    </button>
                </div>
            </div>
            
            <!-- Stage 3: Proposal -->
            <div class="stage-card glass-dark rounded-2xl p-6" data-stage="proposal">
                <div class="flex items-center mb-6">
                    <div class="stage-icon stage-proposal">
                        <i class="fas fa-file-contract"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-white">تقديم عرض</h3>
                        <p class="text-purple-200 text-sm">رسالة العرض التجاري</p>
                    </div>
                </div>
                
                <div class="space-y-4">
                    <div>
                        <label class="block text-purple-200 text-sm font-semibold mb-2">عنوان الرسالة</label>
                        <input type="text" class="template-name w-full px-4 py-3 glass-effect rounded-xl text-white placeholder-gray-300 focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="أدخل عنوان الرسالة" value="تقديم العرض">
                    </div>
                    
                    <div>
                        <label class="block text-purple-200 text-sm font-semibold mb-2">محتوى الرسالة</label>
                        <textarea class="message-content w-full h-32 px-4 py-3 glass-effect rounded-xl text-white placeholder-gray-300 resize-none focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="أدخل نص الرسالة الجاهزة..."></textarea>
                        <div class="character-count">0 / 500 حرف</div>
                    </div>
                    
                    <button class="save-btn add-button w-full py-3 rounded-xl font-semibold transition-all duration-300">
                        <i class="fas fa-save ml-2"></i>
                        حفظ الرسالة
                    </button>
                </div>
            </div>
            
            <!-- Stage 4: Follow-up -->
            <div class="stage-card glass-dark rounded-2xl p-6" data-stage="followup">
                <div class="flex items-center mb-6">
                    <div class="stage-icon stage-followup">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-white">متابعة العميل</h3>
                        <p class="text-purple-200 text-sm">رسالة المتابعة والتذكير</p>
                    </div>
                </div>
                
                <div class="space-y-4">
                    <div>
                        <label class="block text-purple-200 text-sm font-semibold mb-2">عنوان الرسالة</label>
                        <input type="text" class="template-name w-full px-4 py-3 glass-effect rounded-xl text-white placeholder-gray-300 focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="أدخل عنوان الرسالة" value="متابعة العميل">
                    </div>
                    
                    <div>
                        <label class="block text-purple-200 text-sm font-semibold mb-2">محتوى الرسالة</label>
                        <textarea class="message-content w-full h-32 px-4 py-3 glass-effect rounded-xl text-white placeholder-gray-300 resize-none focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="أدخل نص الرسالة الجاهزة..."></textarea>
                        <div class="character-count">0 / 500 حرف</div>
                    </div>
                    
                    <button class="save-btn add-button w-full py-3 rounded-xl font-semibold transition-all duration-300">
                        <i class="fas fa-save ml-2"></i>
                        حفظ الرسالة
                    </button>
                </div>
            </div>
            
            <!-- Stage 5: Client Acquired -->
            <div class="stage-card rounded-2xl p-6" data-stage="client_acquired">
                <div class="flex items-center mb-6">
                    <div class="stage-icon stage-acquired">
                        <i class="fas fa-trophy"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-white">اكتساب العميل</h3>
                        <p class="text-purple-200 text-sm">رسالة الترحيب بالعميل الجديد</p>
                    </div>
                </div>
                
                <div class="space-y-4">
                    <div>
                        <label class="block text-purple-200 text-sm font-semibold mb-2">عنوان الرسالة</label>
                        <input type="text" class="template-name w-full px-4 py-3 glass-effect rounded-xl text-white placeholder-gray-300 focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="أدخل عنوان الرسالة" value="ترحيب بالعميل الجديد">
                    </div>
                    
                    <div>
                        <label class="block text-purple-200 text-sm font-semibold mb-2">محتوى الرسالة</label>
                        <textarea class="message-content w-full h-32 px-4 py-3 glass-effect rounded-xl text-white placeholder-gray-300 resize-none focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="أدخل نص الرسالة الجاهزة..."></textarea>
                        <div class="character-count">0 / 500 حرف</div>
                    </div>
                    
                    <button class="save-btn add-button w-full py-3 rounded-xl font-semibold transition-all duration-300">
                        <i class="fas fa-save ml-2"></i>
                        حفظ الرسالة
                    </button>
                </div>
            </div>
        </div>
        
        

        <!-- Statistics Card -->
        <div class="mt-8 glass-dark rounded-2xl p-6">
            <h3 class="text-xl font-bold text-white mb-4">
                <i class="fas fa-chart-bar ml-2"></i>
                إحصائيات الرسائل
            </h3>
            <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                <div class="text-center">
                    <div class="text-2xl font-bold text-blue-400" id="stat-initial">0</div>
                    <div class="text-sm text-purple-200">جمع البيانات</div>
                </div>
                <div class="text-center">
                    <div class="text-2xl font-bold text-green-400" id="stat-understanding">0</div>
                    <div class="text-sm text-purple-200">فهم الاحتياجات</div>
                </div>
                <div class="text-center">
                    <div class="text-2xl font-bold text-yellow-400" id="stat-proposal">0</div>
                    <div class="text-sm text-purple-200">تقديم عرض</div>
                </div>
                <div class="text-center">
                    <div class="text-2xl font-bold text-red-400" id="stat-followup">0</div>
                    <div class="text-sm text-purple-200">متابعة العميل</div>
                </div>
                <div class="text-center">
                    <div class="text-2xl font-bold text-purple-400" id="stat-acquired">0</div>
                    <div class="text-sm text-purple-200">اكتساب العميل</div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Floating Action Button -->
    <button class="floating-action-btn add-button" title="إضافة قالب جديد">
        <i class="fas fa-plus"></i>
    </button>
    
    <script src="../js/ready-messages.js"></script>
</body>
</html>