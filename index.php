<?php
// session_save_path(__DIR__ . '/sessions');
session_start();
// معالجة تسجيل الخروج
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    // إعادة تشغيل الجلسة لتجنب مشاكل الإعادة التوجيه
    session_start();
    header('Location: index.php');
    exit();
}

// مسح الجلسة في حالة وجود خطأ أو إعادة تعيين
if (isset($_GET['reset']) || isset($_GET['error'])) {
    session_unset();
    session_destroy();
    session_start();
}

// إعادة توجيه إذا كان المستخدم مسجل دخول بالفعل (مع التحقق من صحة الجلسة)
if (isset($_SESSION['user_id']) && !isset($_GET['reset']) && !isset($_GET['error'])) {
    // التحقق من صحة الجلسة بالاتصال بقاعدة البيانات
    try {
        require_once 'config/database.php';
        $pdo = getConnection();
        
        if ($_SESSION['role'] === 'admin') {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ? AND is_active = 1");
            $stmt->execute([$_SESSION['user_id']]);
            if ($stmt->fetch()) {
                header('Location: /pages/admin-dashboard.php');
                exit();
            }
        } else {
            $stmt = $pdo->prepare("SELECT id FROM employees WHERE id = ? AND is_active = 1");
            $stmt->execute([$_SESSION['user_id']]);
            if ($stmt->fetch()) {
                header('Location: /pages/employee-dashboard.php');
                exit();
            }
        }
        
        // إذا لم يتم العثور على المستخدم، مسح الجلسة
        session_unset();
        session_destroy();
        session_start();
    } catch (Exception $e) {
        // في حالة خطأ في قاعدة البيانات، مسح الجلسة
        session_unset();
        session_destroy();
        session_start();
    }
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'config/database.php';
    $pdo = getConnection();
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    
    if (!empty($username) && !empty($password)) {
        try {
            
            // البحث في جدول المستخدمين (المسؤولين)
            $stmt = $pdo->prepare("SELECT id, username, password, role, name FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                    
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['table'] = 'users';
                
                // إرجاع استجابة JSON للتحكم في التحميل
                if (isset($_POST['ajax'])) {
                    echo json_encode(['success' => true, 'role' => $user['role']]);
                    exit();
                }
                
                if ($user['role'] === 'admin') {
                    header('Location: /pages/admin-dashboard.php');
                } else {
                    header('Location: /pages/employee-dashboard.php');
                }

                exit();
            }
            
            // البحث في جدول الموظفين إذا لم يتم العثور على المستخدم في جدول users
            $stmt = $pdo->prepare("SELECT id, username, password, name FROM employees WHERE username = ? AND is_active = 1");
            $stmt->execute([$username]);
            $employee = $stmt->fetch();
            
            if ($employee && password_verify($password, $employee['password'])) {
                $_SESSION['user_id'] = $employee['id'];
                $_SESSION['username'] = $employee['username'];
                $_SESSION['role'] = 'employee';
                $_SESSION['name'] = $employee['name'];
                $_SESSION['table'] = 'employees';
                // die($_SESSION['user_id']);
                // إرجاع استجابة JSON للتحكم في التحميل
                if (isset($_POST['ajax'])) {
                    echo json_encode(['success' => true, 'role' => 'employee']);
                    exit();
                }
                
                header('Location: /pages/employee-dashboard.php');
                exit();
            }
            
            // إذا لم يتم العثور على المستخدم في أي من الجدولين
            $error_message = 'اسم المستخدم أو كلمة المرور غير صحيحة';
            if (isset($_POST['ajax'])) {
                echo json_encode(['success' => false, 'message' => $error_message]);
                exit();
            }
        } catch (PDOException $e) {
            $error_message = 'خطأ في الاتصال بقاعدة البيانات';
            if (isset($_POST['ajax'])) {
                echo json_encode(['success' => false, 'message' => $error_message]);
                exit();
            }
        }
    } else {
        $error_message = 'يرجى إدخال اسم المستخدم وكلمة المرور';
        if (isset($_POST['ajax'])) {
            echo json_encode(['success' => false, 'message' => $error_message]);
            exit();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نظام سماحة المحاسبي - تسجيل الدخول</title>
    <link rel="icon" type="image/x-icon" href="assets/favicon.ico">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        'cairo': ['Cairo', 'sans-serif'],
                    },
                    animation: {
                        'fade-in-up': 'fadeInUp 1s ease-out',
                        'glow': 'glow 2s ease-in-out infinite alternate',
                        'shimmer': 'shimmer 1.5s infinite',
                        'float': 'float 3s ease-in-out infinite',
                        'slide-in': 'slideIn 0.8s ease-out',
                        'shake': 'shake 0.5s ease-in-out'
                    }
                }
            }
        }
    </script>
</head>
<body class="font-cairo min-h-screen relative overflow-hidden">
    <!-- الخلفية -->
    <div class="fixed inset-0 z-0">
        <img src="assets/bg.png" alt="خلفية" class="w-full h-full object-cover brightness-75">
    </div>
    
    <!-- الحاوي الرئيسي -->
    <div class="relative z-10 min-h-screen flex flex-col items-center justify-center p-5">
        <!-- الشعار -->
        <div class="absolute top-8 z-20">
            <img src="assets/logo.png" alt="شعار سماحة" class="h-20 w-auto drop-shadow-lg">
        </div>
        
        <!-- كارت تسجيل الدخول -->
        <div class="glass-card w-full max-w-md p-10 rounded-3xl animate-slide-in">
            <!-- النص المتحرك -->
            <div class="text-center mb-8">
                <h1 id="animated-text" class="text-white text-2xl font-semibold animate-fade-in-up animate-glow">
                    مرحبًا بك في نظام سماحة
                </h1>
            </div>
            
            <!-- رسالة الخطأ -->
            <?php if ($error_message): ?>
            <div class="bg-red-500/20 border border-red-500/30 text-red-200 px-4 py-3 rounded-lg mb-6 text-center backdrop-blur-sm">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
            <?php endif; ?>
            
            <!-- نموذج تسجيل الدخول -->
            <form id="loginForm" method="POST" class="space-y-6">
                <input type="hidden" name="ajax" value="1">
                
                <!-- حقل اسم المستخدم -->
                <div class="relative">
                    <div class="absolute right-4 top-1/2 transform -translate-y-1/2 text-white/70 z-10">
                        <i class="fas fa-user text-lg"></i>
                    </div>
                    <input 
                        type="text" 
                        id="username" 
                        name="username"
                        placeholder="اسم المستخدم" 
                        required
                        class="glass-input w-full pr-12 pl-4 py-4 text-white placeholder-white/60 rounded-xl focus:outline-none focus:ring-2 focus:ring-white/40 transition-all duration-300"
                    >
                </div>
                
                <!-- حقل كلمة المرور -->
                <div class="relative">
                    <div class="absolute right-4 top-1/2 transform -translate-y-1/2 text-white/70 z-10">
                        <i class="fas fa-lock text-lg"></i>
                    </div>
                    <input 
                        type="password" 
                        id="password" 
                        name="password"
                        placeholder="كلمة المرور" 
                        required
                        class="glass-input w-full pr-12 pl-4 py-4 text-white placeholder-white/60 rounded-xl focus:outline-none focus:ring-2 focus:ring-white/40 transition-all duration-300"
                    >
                </div>
                
                <!-- زر تسجيل الدخول -->
                <button 
                    type="submit" 
                    id="loginBtn"
                    class="glow-button w-full py-4 bg-gradient-to-r from-blue-600 to-purple-600 text-white font-semibold rounded-xl transition-all duration-300 hover:shadow-2xl hover:shadow-blue-500/50 hover:-translate-y-1 active:translate-y-0"
                >
                    <span id="btnText">تسجيل الدخول</span>
                </button>
                
                <!-- شريط التحميل -->
                <div id="preloader" class="hidden mt-6">
                    <div class="w-full bg-white/20 rounded-full h-2 mb-4 overflow-hidden">
                        <div id="progressBar" class="h-full bg-gradient-to-r from-blue-500 to-purple-500 rounded-full transition-all duration-300 animate-shimmer" style="width: 0%"></div>
                    </div>
                    <div id="statusText" class="text-white/90 text-center text-sm font-medium">
                        جاري التحقق من بياناتك...
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <script src="js/script.js"></script>
</body>
</html>