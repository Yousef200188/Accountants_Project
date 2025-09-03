<?php
/**
 * ملف إصلاح شامل لنظام سماحة المحاسبي
 * يعالج مشاكل الصور، قاعدة البيانات، والاتصالات
 */

session_start();
require_once 'config/database.php';

// التحقق من الصلاحيات
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die('غير مسموح بالوصول');
}

echo "<h1>إصلاح مشاكل النظام</h1>";
echo "<style>body{font-family:Arial;direction:rtl;}</style>";

// 1. إصلاح مجلدات الصور
echo "<h2>1. فحص وإصلاح مجلدات الصور</h2>";

$upload_dirs = [
    'uploads/services/',
    'uploads/profiles/',
    'uploads/icons/'
];

foreach ($upload_dirs as $dir) {
    if (!file_exists($dir)) {
        if (mkdir($dir, 0777, true)) {
            echo "✅ تم إنشاء مجلد: $dir<br>";
        } else {
            echo "❌ فشل في إنشاء مجلد: $dir<br>";
        }
    } else {
        echo "✅ المجلد موجود: $dir<br>";
    }
    
    // إنشاء ملف .htaccess لحماية المجلد
    $htaccess_content = "Options -Indexes\nAddType image/jpeg .jpg .jpeg\nAddType image/png .png\nAddType image/gif .gif\nAddType image/svg+xml .svg";
    file_put_contents($dir . '.htaccess', $htaccess_content);
}

// 2. فحص وإصلاح جداول قاعدة البيانات
echo "<h2>2. فحص وإصلاح جداول قاعدة البيانات</h2>";

try {
    $pdo = getConnection();
    
    // إضافة عمود profile_photo لجدول users إذا لم يكن موجوداً
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN profile_photo VARCHAR(255) DEFAULT NULL");
        echo "✅ تم إضافة عمود profile_photo لجدول users<br>";
    } catch (Exception $e) {
        echo "ℹ️ عمود profile_photo موجود بالفعل في جدول users<br>";
    }
    
    // إضافة عمود weekly_salary لجدول users إذا لم يكن موجوداً
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN weekly_salary DECIMAL(10,2) DEFAULT 0.00");
        echo "✅ تم إضافة عمود weekly_salary لجدول users<br>";
    } catch (Exception $e) {
        echo "ℹ️ عمود weekly_salary موجود بالفعل في جدول users<br>";
    }
    
    // إضافة عمود commission_percentage لجدول users إذا لم يكن موجوداً
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN commission_percentage DECIMAL(5,2) DEFAULT 0.00");
        echo "✅ تم إضافة عمود commission_percentage لجدول users<br>";
    } catch (Exception $e) {
        echo "ℹ️ عمود commission_percentage موجود بالفعل في جدول users<br>";
    }
    
    // إضافة عمود commission_amount لجدول users إذا لم يكن موجوداً
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN commission_amount DECIMAL(10,2) DEFAULT 0.00");
        echo "✅ تم إضافة عمود commission_amount لجدول users<br>";
    } catch (Exception $e) {
        echo "ℹ️ عمود commission_amount موجود بالفعل في جدول users<br>";
    }
    
    // إنشاء جدول crm_leads إذا لم يكن موجوداً
    $crm_leads_table = "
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
    ";
    
    $pdo->exec($crm_leads_table);
    echo "✅ تم فحص/إنشاء جدول crm_leads<br>";
    
    // إضافة عمود is_active لجدول ready_messages إذا لم يكن موجوداً
    try {
        $pdo->exec("ALTER TABLE ready_messages ADD COLUMN is_active BOOLEAN DEFAULT TRUE");
        echo "✅ تم إضافة عمود is_active لجدول ready_messages<br>";
    } catch (Exception $e) {
        echo "ℹ️ عمود is_active موجود بالفعل في جدول ready_messages<br>";
    }
    
    // إنشاء جدول deductions إذا لم يكن موجوداً
    $deductions_table = "
        CREATE TABLE IF NOT EXISTS deductions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            type ENUM('absence', 'general') NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            deduction_date DATE NOT NULL,
            reason TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ";
    
    $pdo->exec($deductions_table);
    echo "✅ تم فحص/إنشاء جدول deductions<br>";
    
} catch (Exception $e) {
    echo "❌ خطأ في قاعدة البيانات: " . $e->getMessage() . "<br>";
}

// 3. إصلاح مشاكل الصور في صفحة إدارة الموظفين
echo "<h2>3. إصلاح عرض صور الموظفين</h2>";

// إنشاء صور افتراضية للموظفين
$default_avatars = [
    'admin' => 'uploads/profiles/admin_avatar.svg',
    'employee' => 'uploads/profiles/employee_avatar.svg'
];

foreach ($default_avatars as $role => $path) {
    if (!file_exists($path)) {
        $svg_content = '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100">
            <circle cx="50" cy="50" r="50" fill="#8B5CF6"/>
            <circle cx="50" cy="35" r="15" fill="white"/>
            <path d="M25 75 Q25 60 50 60 Q75 60 75 75 L75 100 L25 100 Z" fill="white"/>
        </svg>';
        file_put_contents($path, $svg_content);
        echo "✅ تم إنشاء صورة افتراضية: $path<br>";
    }
}

// 4. فحص صحة ملفات النظام الأساسية
echo "<h2>4. فحص ملفات النظام الأساسية</h2>";

$essential_files = [
    'config/database.php',
    'includes/sidebar.php',
    'pages/employee-dashboard.php',
    'pages/crm-kanban.php',
    'pages/services-management.php',
    'pages/employee-management.php',
    'js/employee-dashboard.js',
    'js/sidebar.js'
];

foreach ($essential_files as $file) {
    if (file_exists($file)) {
        echo "✅ الملف موجود: $file<br>";
    } else {
        echo "❌ الملف مفقود: $file<br>";
    }
}

// 5. تنظيف وإصلاح بيانات الصور في قاعدة البيانات
echo "<h2>5. تنظيف بيانات الصور في قاعدة البيانات</h2>";

try {
    // تحديث مسارات الصور المكسورة في جدول services
    $stmt = $pdo->query("SELECT id, icon_path FROM services WHERE icon_path IS NOT NULL");
    $services = $stmt->fetchAll();
    
    foreach ($services as $service) {
        $icon_path = $service['icon_path'];
        if ($icon_path && !file_exists($icon_path)) {
            // إذا كانت الصورة غير موجودة، قم بإزالة المسار
            $update_stmt = $pdo->prepare("UPDATE services SET icon_path = NULL WHERE id = ?");
            $update_stmt->execute([$service['id']]);
            echo "🔧 تم تنظيف مسار صورة مكسور للخدمة ID: {$service['id']}<br>";
        }
    }
    
    // تحديث مسارات الصور المكسورة في جدول users
    $stmt = $pdo->query("SELECT id, profile_photo FROM users WHERE profile_photo IS NOT NULL");
    $users = $stmt->fetchAll();
    
    foreach ($users as $user) {
        $photo_path = $user['profile_photo'];
        if ($photo_path && !file_exists($photo_path)) {
            // إذا كانت الصورة غير موجودة، قم بإزالة المسار
            $update_stmt = $pdo->prepare("UPDATE users SET profile_photo = NULL WHERE id = ?");
            $update_stmt->execute([$user['id']]);
            echo "🔧 تم تنظيف مسار صورة مكسور للمستخدم ID: {$user['id']}<br>";
        }
    }
    
} catch (Exception $e) {
    echo "❌ خطأ في تنظيف بيانات الصور: " . $e->getMessage() . "<br>";
}

// 6. إنشاء ملف اختبار الاتصال
echo "<h2>6. إنشاء ملف اختبار الاتصال</h2>";

$test_connection_content = '<?php
require_once "config/database.php";

try {
    $pdo = getConnection();
    echo "✅ الاتصال بقاعدة البيانات ناجح";
    
    // اختبار الجداول الأساسية
    $tables = ["users", "services", "income", "employees", "crm_leads"];
    foreach ($tables as $table) {
        $stmt = $pdo->query("SELECT COUNT(*) FROM $table");
        $count = $stmt->fetchColumn();
        echo "<br>📊 جدول $table: $count سجل";
    }
    
} catch (Exception $e) {
    echo "❌ خطأ في الاتصال: " . $e->getMessage();
}
?>';

file_put_contents('test_connection.php', $test_connection_content);
echo "✅ تم إنشاء ملف اختبار الاتصال: test_connection.php<br>";

echo "<h2>✅ تم الانتهاء من عملية الإصلاح</h2>";
echo "<p><a href='test_connection.php' target='_blank'>اختبار الاتصال بقاعدة البيانات</a></p>";
echo "<p><a href='pages/employee-dashboard.php'>لوحة تحكم الموظف</a></p>";
echo "<p><a href='pages/crm-kanban.php'>CRM Kanban</a></p>";
echo "<p><a href='pages/services-management.php'>إدارة الخدمات</a></p>";
echo "<p><a href='pages/employee-management.php'>إدارة الموظفين</a></p>";
?>