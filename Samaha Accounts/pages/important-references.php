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
$user_name = $_SESSION['name'];

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'get_references') {
            $sql = "SELECT * FROM `references` ORDER BY type, created_at DESC";
            $stmt = $pdo->query($sql);
            $references = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Group references by type
            $grouped_references = [
                'bank_account' => [],
                'important_link' => [],
                'portfolio_link' => [],
                'document' => []
            ];
            
            foreach ($references as $reference) {
                // Map database types to display types
                $display_type = $reference['type'];
                if ($reference['type'] === 'website') {
                    $display_type = 'important_link';
                } elseif ($reference['type'] === 'service_link') {
                    $display_type = 'portfolio_link';
                }
                
                if (!isset($grouped_references[$display_type])) {
                    $grouped_references[$display_type] = [];
                }
                $grouped_references[$display_type][] = $reference;
            }
            
            echo json_encode(['success' => true, 'data' => $grouped_references]);
            exit;
        }
        
        if ($action === 'add_reference') {
            // Only admin can add references
            if ($user_role !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'غير مصرح لك بإضافة المراجع']);
                exit;
            }
            
            $reference_type = $_POST['reference_type'] ?? '';
            $title = $_POST['title'] ?? '';
            $content = $_POST['value'] ?? '';
            $url = $_POST['url'] ?? null;
            
            // Map display types to database types
            if ($reference_type === 'important_link') {
                $reference_type = 'website';
            } elseif ($reference_type === 'portfolio_link') {
                $reference_type = 'service_link';
            }
            
            if (empty($reference_type) || empty($title) || empty($content)) {
                echo json_encode(['success' => false, 'message' => 'جميع الحقول مطلوبة']);
                exit;
            }
            
            $sql = "INSERT INTO `references` (type, title, content, url, created_at) 
                    VALUES (?, ?, ?, ?, NOW())";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$reference_type, $title, $content, $url]);
            
            echo json_encode(['success' => true, 'message' => 'تم إضافة المرجع بنجاح']);
            exit;
        }
        
        if ($action === 'delete_reference') {
            // Only admin can delete references
            if ($user_role !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'غير مصرح لك بحذف المراجع']);
                exit;
            }
            
            $reference_id = $_POST['reference_id'] ?? '';
            
            if (empty($reference_id)) {
                echo json_encode(['success' => false, 'message' => 'معرف المرجع مطلوب']);
                exit;
            }
            
            $sql = "DELETE FROM `references` WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$reference_id]);
            
            echo json_encode(['success' => true, 'message' => 'تم حذف المرجع بنجاح']);
            exit;
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'حدث خطأ: ' . $e->getMessage()]);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المراجع المهمة - سماحة المحاسبي</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@200;300;400;500;700;800;900&display=swap" rel="stylesheet">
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
        
        .add-button {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            border: none;
            transition: all 0.3s ease;
        }
        
        .add-button:hover {
            background: linear-gradient(135deg, #059669, #047857);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(16, 185, 129, 0.4);
        }
        
        .glass-effect {
            background: rgba(139, 69, 219, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(139, 69, 219, 0.2);
        }
        
        .glass-card {
            background: rgba(30, 30, 30, 0.8);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(139, 69, 219, 0.3);
        }
        
        .reference-item {
            transition: all 0.3s ease;
        }
        
        .reference-item:hover {
            background: rgba(139, 69, 219, 0.15);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(139, 69, 219, 0.3);
        }
        
        .copy-btn {
            transition: all 0.3s ease;
        }
        
        .copy-btn:hover {
            background: rgba(16, 185, 129, 0.2);
            transform: scale(1.05);
        }
        
        .section-bank {
            border-left: 4px solid #10b981;
        }
        
        .section-links {
            border-left: 4px solid #3b82f6;
        }
        
        .section-portfolio {
            border-left: 4px solid #f59e0b;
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
            background: rgba(139, 69, 219, 0.6);
            border-radius: 50%;
            animation: float 6s infinite ease-in-out;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); opacity: 0.7; }
            50% { transform: translateY(-20px) rotate(180deg); opacity: 1; }
        }
        
        .typing-animation {
            overflow: hidden;
            border-right: 3px solid #8b45db;
            white-space: nowrap;
            animation: typing 3s steps(20, end), blink-caret 0.75s step-end infinite;
        }
        
        @keyframes typing {
            from { width: 0; }
            to { width: 100%; }
        }
        
        @keyframes blink-caret {
            from, to { border-color: transparent; }
            50% { border-color: #8b45db; }
        }
        
        .fade-in {
            animation: fadeIn 0.8s ease-in;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .modal {
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(10px);
        }
        
        .modal-content {
            background: rgba(30, 30, 30, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(139, 69, 219, 0.3);
        }
        
        .copy-success {
            animation: copySuccess 0.6s ease-in-out;
        }
        
        @keyframes copySuccess {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); background: rgba(16, 185, 129, 0.3); }
            100% { transform: scale(1); }
        }
    </style>
</head>
<body class="min-h-screen text-white">
    <!-- Floating Particles -->
    <div class="floating-particles" id="particles"></div>
    
    <div class="container mx-auto px-4 py-8 relative z-10">
        <!-- Header -->
        <div class="text-center mb-8">
            <h1 class="text-4xl font-bold mb-2 typing-animation" id="pageTitle">المراجع المهمة</h1>
            <p class="text-purple-300">الحسابات البنكية والروابط المهمة وأعمالنا السابقة</p>
        </div>
        
        <!-- Add Reference Button (Admin Only) -->
        <?php if ($user_role === 'admin'): ?>
        <div class="text-center mb-8">
            <button id="addReferenceBtn" class="add-button rounded-lg px-6 py-3 text-white font-medium hover:bg-purple-600 transition-all duration-300">
                <i class="fas fa-plus mr-2"></i>
                إضافة مرجع جديد
            </button>
        </div>
        <?php endif; ?>
        
        <!-- Loading Spinner -->
        <div id="loadingSpinner" class="text-center py-8">
            <i class="fas fa-spinner fa-spin text-3xl text-purple-400"></i>
            <p class="mt-2 text-purple-300">جاري التحميل...</p>
        </div>
        
        <!-- References Sections -->
        <div id="referencesContainer" class="hidden space-y-8">
            <!-- Bank Accounts Section -->
            <div class="glass-card rounded-2xl p-6 fade-in section-bank">
                <h2 class="text-xl font-bold mb-4 text-green-400">
                    <i class="fas fa-university mr-2"></i>
                    الحسابات البنكية ومحافظ الاستلام
                </h2>
                <div id="bankAccounts" class="space-y-3">
                    <!-- Bank accounts will be loaded here -->
                </div>
            </div>
            
            <!-- Important Links Section -->
            <div class="glass-card rounded-2xl p-6 fade-in section-links">
                <h2 class="text-xl font-bold mb-4 text-blue-400">
                    <i class="fas fa-link mr-2"></i>
                    الروابط المهمة
                </h2>
                <div id="importantLinks" class="space-y-3">
                    <!-- Important links will be loaded here -->
                </div>
            </div>
            
            <!-- Portfolio Links Section -->
            <div class="glass-card rounded-2xl p-6 fade-in section-portfolio">
                <h2 class="text-xl font-bold mb-4 text-yellow-400">
                    <i class="fas fa-briefcase mr-2"></i>
                    أعمالنا السابقة
                </h2>
                <div id="portfolioLinks" class="space-y-3">
                    <!-- Portfolio links will be loaded here -->
                </div>
            </div>
        </div>
        
        <!-- No References Message -->
        <div id="noReferences" class="hidden text-center py-8">
            <div class="glass-card rounded-2xl p-8">
                <i class="fas fa-folder-open text-4xl text-purple-400 mb-4"></i>
                <p class="text-purple-300">لا توجد مراجع مضافة حتى الآن</p>
            </div>
        </div>
        
        <!-- Back Button -->
        <div class="text-center mt-8">
            <a href="<?php echo $user_role === 'admin' ? '../pages/admin-dashboard.php' : '../pages/employee-dashboard.php'; ?>" 
               class="inline-flex items-center glass-effect rounded-lg px-6 py-3 text-white font-medium hover:bg-purple-600 transition-all duration-300">
                <i class="fas fa-arrow-right mr-2"></i>
                العودة للوحة الرئيسية
            </a>
        </div>
    </div>
    
    <!-- Add Reference Modal (Admin Only) -->
    <?php if ($user_role === 'admin'): ?>
    <div id="addReferenceModal" class="fixed inset-0 modal hidden items-center justify-center z-50">
        <div class="modal-content rounded-2xl p-6 w-full max-w-md mx-4">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-purple-300">إضافة مرجع جديد</h3>
                <button id="closeModal" class="text-gray-400 hover:text-white">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form id="addReferenceForm">
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-2 text-purple-300">نوع المرجع</label>
                    <select id="referenceType" class="w-full glass-effect rounded-lg px-4 py-2 text-white focus:outline-none focus:ring-2 focus:ring-purple-500">
                        <option value="">اختر نوع المرجع</option>
                        <option value="bank_account">حساب بنكي أو محفظة</option>
                        <option value="important_link">رابط مهم</option>
                        <option value="portfolio_link">عمل سابق</option>
                        <option value="document">مستند</option>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-2 text-purple-300">العنوان</label>
                    <input type="text" id="referenceTitle" class="w-full glass-effect rounded-lg px-4 py-2 text-white focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="مثال: البنك الأهلي">
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-2 text-purple-300" id="valueLabel">القيمة</label>
                    <input type="text" id="referenceValue" class="w-full glass-effect rounded-lg px-4 py-2 text-white focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="رقم الحساب أو الرابط">
                </div>
                
                <div class="mb-6">
                    <label class="block text-sm font-medium mb-2 text-purple-300">وصف إضافي (اختياري)</label>
                    <textarea id="referenceDescription" class="w-full glass-effect rounded-lg px-4 py-2 text-white focus:outline-none focus:ring-2 focus:ring-purple-500" rows="3" placeholder="معلومات إضافية"></textarea>
                </div>
                
                <div class="flex space-x-3 space-x-reverse">
                    <button type="submit" class="flex-1 add-button rounded-lg px-4 py-2 font-medium transition-all duration-300">
                        <i class="fas fa-save mr-2"></i>
                        حفظ
                    </button>
                    <button type="button" id="cancelModal" class="flex-1 glass-effect rounded-lg px-4 py-2 text-white font-medium hover:bg-gray-600 transition-all duration-300">
                        <i class="fas fa-times mr-2"></i>
                        إلغاء
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Notification -->
    <div id="notification" class="fixed top-4 left-4 glass-effect rounded-lg p-4 text-white transform -translate-x-full transition-transform duration-300 z-50">
        <div class="flex items-center">
            <i id="notificationIcon" class="fas fa-info-circle mr-2"></i>
            <span id="notificationMessage"></span>
        </div>
    </div>
    
    <script src="../js/important-references.js"></script>
</body>
</html>