<?php

session_start();

// التحقق من تسجيل الدخول والصلاحيات
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

require_once '../config/database.php';

// معالجة إضافة خدمة جديدة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $pdo = getConnection();
    
    if ($_POST['action'] === 'add_service') {
        $service_name = $_POST['service_name'];
        $service_icon = $_POST['service_icon'];

        $stmt = $pdo->prepare("INSERT INTO services (name, icon_path) VALUES (?, ?)");
        $stmt->execute([$service_name, $service_icon]);
        echo json_encode(['success' => true, 'message' => 'تم إضافة الخدمة بنجاح']);
        
        exit();
    }
    
    if ($_POST['action'] === 'delete_service') {
        $service_id = $_POST['service_id'];
        
        // حذف الأيقونة من الخادم
        $stmt = $pdo->prepare("SELECT icon_path FROM services WHERE id = ?");
        $stmt->execute([$service_id]);
        $service = $stmt->fetch();
        
        if ($service && $service['icon_path'] && file_exists('../' . $service['icon_path'])) {
            unlink('../' . $service['icon_path']);
        }
        
        $stmt = $pdo->prepare("DELETE FROM services WHERE id = ?");
        $stmt->execute([$service_id]);
        
        echo json_encode(['success' => true, 'message' => 'تم حذف الخدمة بنجاح']);
        exit();
    }
}

// جلب جميع الخدمات
$pdo = getConnection();
$stmt = $pdo->query("SELECT * FROM services ORDER BY created_at DESC");
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الخدمات - نظام سماحة المحاسبي</title>
    <link rel="icon" type="image/x-icon" href="../assets/favicon.ico">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@200;300;400;500;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <link href="../css/performance.css" rel="stylesheet">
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
</head>
<body class="font-arabic bg-cover bg-center bg-fixed min-h-screen" style="background-image: url('../assets/bg.png');">
    <!-- خلفية مظلمة شفافة -->
    <div class="fixed inset-0 bg-black bg-opacity-40 backdrop-blur-sm"></div>
    
    <!-- Sidebar Overlay for Mobile -->
    <div id="sidebarOverlay" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-40 hidden md:hidden"></div>
    
    <!-- الشريط الجانبي -->
    <?php include '../includes/sidebar.php'; ?>
    
    <!-- المحتوى الرئيسي -->
    <div class="mr-0 md:mr-64 p-8 relative z-10">
        <!-- Header -->
        <header class="mb-8">
            <div class="flex justify-between items-center">
                <div class="flex items-center">
                    <!-- Mobile Sidebar Toggle -->
                    <button id="sidebarToggle" class="md:hidden ml-4 p-2 rounded-lg glass-card border border-white/20 text-white hover:bg-white/10 transition-all duration-300">
                        <div class="sidebar-toggle-icon">
                            <span class="block w-6 h-0.5 bg-white mb-1 transition-all duration-300"></span>
                            <span class="block w-6 h-0.5 bg-white mb-1 transition-all duration-300"></span>
                            <span class="block w-6 h-0.5 bg-white transition-all duration-300"></span>
                        </div>
                    </button>
                    
                    <div>
                        <h1 class="text-4xl font-bold text-white mb-2">إدارة الخدمات</h1>
                        <p class="text-purple-200">إضافة وإدارة خدمات الشركة</p>
                    </div>
                </div>
            </div>
        </header>
        
        <!-- قسم إضافة خدمة جديدة -->
        <div class="glass-card glass-optimized p-8 rounded-xl border border-white/20 mb-8">
            <h2 class="text-2xl font-bold text-white mb-6 flex items-center">
                <i class="fas fa-plus-circle ml-3 text-purple-400"></i>
                إضافة خدمة جديدة
            </h2>
            
            <form id="serviceForm" class="grid grid-cols-1 md:grid-cols-2 gap-6" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add_service">
                
                <!-- اسم الخدمة -->
                <div class="space-y-2">
                    <label class="block text-white font-semibold">اسم الخدمة</label>
                    <input type="text" name="service_name" id="serviceName" required 
                           class="glass-input input-optimized w-full p-4 rounded-lg text-white placeholder-gray-400 border border-white/20 focus:border-purple-400 transition-all duration-300"
                           placeholder="أدخل اسم الخدمة">
                </div>
                <div class="space-y-2">
                    <label class="block text-white font-semibold">اسم الأيقونة</label>
                    <input type="text" name="service_icon" id="serviceIcon" required 
                           class="glass-input input-optimized w-full p-4 rounded-lg text-white placeholder-gray-400 border border-white/20 focus:border-purple-400 transition-all duration-300"
                           placeholder="أدخل اسم الأيقونة">
                </div>
                
                <!-- رفع الأيقونة -->
                <!-- <div class="space-y-2">
                    <label class="block text-white font-semibold">أيقونة الخدمة</label>
                    <div class="relative">
                        <input type="file" name="service_icon" id="serviceIcon" accept=".png,.jpg,.jpeg,.svg" 
                               class="hidden input-optimized" onchange="previewIcon(this)">
                        <label for="serviceIcon" 
                               class="glass-input w-full p-4 rounded-lg text-white border border-white/20 hover:border-purple-400 transition-all duration-300 cursor-pointer flex items-center justify-center">
                            <i class="fas fa-cloud-upload-alt ml-2 text-purple-400"></i>
                            <span id="iconLabel">اختر أيقونة الخدمة (PNG, JPG, SVG)</span>
                        </label>
                        <div id="iconPreview" class="hidden mt-4 flex justify-center">
                            <img id="previewImage" src="" alt="معاينة الأيقونة" class="w-16 h-16 rounded-lg border border-white/20">
                        </div>
                    </div>
                </div> -->
                
                <!-- زر الحفظ -->
                <div class="md:col-span-2 flex justify-center">
                    <button type="submit" 
                            class="add-button px-8 py-4 rounded-lg text-white font-semibold hover:scale-105 transition-all duration-300 flex items-center">
                        <i class="fas fa-save ml-2"></i>
                        حفظ الخدمة
                    </button>
                </div>
            </form>
        </div>
        
        <!-- قسم الخدمات الحالية -->
        <div class="glass-card p-8 rounded-xl border border-white/20">
            <h2 class="text-2xl font-bold text-white mb-6 flex items-center">
                <i class="fas fa-list ml-3 text-blue-400"></i>
                الخدمات الحالية
            </h2>
            
            <?php if (empty($services)): ?>
            <div class="text-center py-12">
                <i class="fas fa-inbox text-6xl text-gray-400 mb-4"></i>
                <p class="text-gray-400 text-lg">لا توجد خدمات مضافة حتى الآن</p>
                <p class="text-gray-500">ابدأ بإضافة خدمة جديدة من الأعلى</p>
            </div>
            <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <?php foreach ($services as $service): ?>
                <div class="service-card glass-card p-6 rounded-xl border border-white/20 hover:scale-105 transition-all duration-300 group">
                    <!-- أيقونة الخدمة -->
                    <div class="flex justify-center mb-4">
                        
                        <div class="w-16 h-16 rounded-lg bg-gradient-to-r from-purple-500 to-pink-500 flex items-center justify-center">
                            <?php $icon = $service['icon_path'] ? $service['icon_path']:'fas fa-cogs' ?>
                            <i class=" <?php echo $icon ?> text-white text-2xl"></i>
                        </div>
                    </div>
                    
                    <!-- اسم الخدمة -->
                    <h3 class="text-xl font-bold text-white text-center mb-4"><?php echo htmlspecialchars($service['name']); ?></h3>
                    
                    <!-- تاريخ الإضافة -->
                    <p class="text-gray-400 text-sm text-center mb-4">
                        <i class="fas fa-calendar ml-1"></i>
                        <?php echo date('Y-m-d', strtotime($service['created_at'])); ?>
                    </p>
                    
                    <!-- زر الحذف -->
                    <div class="flex justify-center opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                        <button onclick="deleteService(<?php echo $service['id']; ?>)" 
                                class="bg-red-600/70 hover:bg-red-600/90 p-2 rounded-lg text-white transition-all duration-300">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- رسائل التنبيه -->
    <div id="notification" class="fixed top-4 left-4 right-4 z-60 hidden">
        <div class="glass-card p-4 rounded-lg text-white text-center border">
            <span id="notificationText"></span>
        </div>
    </div>
    
    <script src="../js/services-management.js"></script>
    <!-- <script src="../js/sidebar.js"></script> -->
</body>
</html>