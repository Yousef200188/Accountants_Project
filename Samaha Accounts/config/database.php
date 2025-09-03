<?php
// إعدادات قاعدة البيانات - Hostinger
$host = 'localhost';
$dbname = 'data';
$username = 'root';
$password = '';

try {
    // إنشاء اتصال PDO
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    
    // تعيين خصائص PDO
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    
} catch(PDOException $e) {
    // في حالة فشل الاتصال
    die("خطأ في الاتصال بقاعدة البيانات: " . $e->getMessage());
}

// دالة لإنشاء قاعدة البيانات والجداول المبسطة
function createDatabaseAndTables() {
    global $host, $username, $password, $dbname;
    
    try {
        // الاتصال بدون تحديد قاعدة بيانات لإنشائها
        $pdo_temp = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password);
        $pdo_temp->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // إنشاء قاعدة البيانات إذا لم تكن موجودة
        $pdo_temp->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        
        // الاتصال بقاعدة البيانات الجديدة
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // تعطيل فحص المفاتيح الخارجية مؤقتاً
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
        
        // إنشاء جدول المستخدمين
        $users_table = "
            CREATE TABLE IF NOT EXISTS users (
                id int(11) NOT NULL AUTO_INCREMENT,
                name varchar(255) NOT NULL,
                username varchar(100) NOT NULL UNIQUE,
                password varchar(255) NOT NULL,
                role enum('admin','employee') NOT NULL DEFAULT 'employee',
                profile_photo varchar(255) DEFAULT NULL,
                business_name varchar(255) DEFAULT NULL,
                display_name varchar(255) DEFAULT NULL,
                created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                INDEX idx_username (username),
                INDEX idx_role (role)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        $pdo->exec($users_table);
        
        // تم حذف جداول customers, products, invoices, invoice_items لأنها غير مستخدمة
        
        // إنشاء جدول الموظفين مع تحسينات الأداء
        $employees_table = "
            CREATE TABLE IF NOT EXISTS employees (
                id int(11) NOT NULL AUTO_INCREMENT,
                name varchar(255) NOT NULL,
                username varchar(100) NOT NULL UNIQUE,
                password varchar(255) NOT NULL,
                salary decimal(10,2) NOT NULL DEFAULT 0.00,
                monthly_salary decimal(10,2) DEFAULT 0.00,
                weekly_salary decimal(10,2) DEFAULT 0.00,
                commission decimal(5,2) NOT NULL DEFAULT 0.00,
                commission_type enum('percentage','fixed_amount') DEFAULT 'percentage',
                commission_value decimal(10,2) DEFAULT 0.00,
                position varchar(100) DEFAULT 'موظف',
                profile_photo varchar(255) DEFAULT NULL,
                description text DEFAULT NULL,
                is_account_manager tinyint(1) NOT NULL DEFAULT 0,
                is_active tinyint(1) NOT NULL DEFAULT 1,
                bonus_threshold decimal(10,2) DEFAULT 0.00,
                created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                INDEX idx_username (username),
                INDEX idx_active (is_active),
                INDEX idx_name (name),
                INDEX idx_position (position),
                INDEX idx_salary (salary)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        $pdo->exec($employees_table);
        
        // إنشاء جدول الخدمات مع تحسينات الأداء
        $services_table = "
            CREATE TABLE IF NOT EXISTS services (
                id int(11) NOT NULL AUTO_INCREMENT,
                name varchar(255) NOT NULL,
                description text DEFAULT NULL,
                price decimal(10,2) DEFAULT NULL,
                icon_path varchar(255) DEFAULT NULL,
                color varchar(7) DEFAULT '#8B5CF6',
                created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                INDEX idx_name (name),
                INDEX idx_price (price),
                INDEX idx_created_at (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        $pdo->exec($services_table);
        
        // إنشاء جدول الخصومات
        $deductions_table = "
            CREATE TABLE IF NOT EXISTS deductions (
                id int(11) NOT NULL AUTO_INCREMENT,
                employee_id int(11) NOT NULL,
                amount decimal(10,2) NOT NULL,
                reason varchar(255) NOT NULL,
                date date NOT NULL,
                notes text DEFAULT NULL,
                created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                INDEX idx_employee_id (employee_id),
                INDEX idx_date (date),
                FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        $pdo->exec($deductions_table);
        
        // إنشاء جدول الدخل
        $income_table = "
            CREATE TABLE IF NOT EXISTS income (
                id int(11) NOT NULL AUTO_INCREMENT,
                user_id int(11) DEFAULT NULL,
                employee_id int(11) DEFAULT NULL,
                service_id int(11) DEFAULT NULL,
                client_id int(11) DEFAULT NULL,
                amount decimal(10,2) NOT NULL,
                total_amount decimal(10,2) DEFAULT NULL,
                payment_method varchar(50) DEFAULT NULL,
                notes text DEFAULT NULL,
                date date DEFAULT NULL,
                income_date date NOT NULL,
                created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                INDEX idx_user_id (user_id),
                INDEX idx_employee_id (employee_id),
                INDEX idx_service_id (service_id),
                INDEX idx_client_id (client_id),
                INDEX idx_income_date (income_date),
                INDEX idx_date (date),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
                FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE SET NULL,
                FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        $pdo->exec($income_table);
        
        // إنشاء جدول العملاء (clients)
        $clients_table = "
            CREATE TABLE IF NOT EXISTS clients (
                id int(11) NOT NULL AUTO_INCREMENT,
                name varchar(255) NOT NULL,
                phone varchar(20) DEFAULT NULL,
                email varchar(255) DEFAULT NULL,
                business_name varchar(255) DEFAULT NULL,
                service_id int(11) DEFAULT NULL,
                total_amount decimal(10,2) DEFAULT 0.00,
                total_paid decimal(10,2) DEFAULT 0.00,
                service_start_date date DEFAULT NULL,
                service_end_date date DEFAULT NULL,
                status enum('active','inactive') DEFAULT 'active',
                notes text DEFAULT NULL,
                created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                INDEX idx_service_id (service_id),
                INDEX idx_status (status),
                INDEX idx_name (name),
                FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        $pdo->exec($clients_table);
        
        // إضافة المفتاح الخارجي لجدول الدخل مع العملاء
        try {
            $pdo->exec("ALTER TABLE income ADD FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL");
        } catch (Exception $e) {
            // المفتاح موجود بالفعل
        }
        
        // إنشاء جدول الرسائل الجاهزة
        $ready_messages_table = "
            CREATE TABLE IF NOT EXISTS ready_messages (
                id int(11) NOT NULL AUTO_INCREMENT,
                title varchar(255) NOT NULL,
                content text NOT NULL,
                category varchar(100) DEFAULT 'عام',
                is_active tinyint(1) NOT NULL DEFAULT 1,
                created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                INDEX idx_category (category),
                INDEX idx_active (is_active)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        $pdo->exec($ready_messages_table);
        
        // إنشاء جدول المراجع المهمة
        $references_table = "
            CREATE TABLE IF NOT EXISTS `references` (
                id int(11) NOT NULL AUTO_INCREMENT,
                reference_type enum('important_link','portfolio_link','document','contact') NOT NULL,
                title varchar(255) NOT NULL,
                value text NOT NULL,
                description text DEFAULT NULL,
                created_by int(11) DEFAULT NULL,
                is_active tinyint(1) NOT NULL DEFAULT 1,
                created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                INDEX idx_type (reference_type),
                INDEX idx_active (is_active),
                INDEX idx_created_by (created_by),
                FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        $pdo->exec($references_table);
        
        // إنشاء جدول المصروفات المتعلقة بالخدمات
        $service_expenses_table = "
            CREATE TABLE IF NOT EXISTS service_expenses (
                id INT AUTO_INCREMENT PRIMARY KEY,
                income_id INT NOT NULL,
                amount DECIMAL(10,2) NOT NULL,
                date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                notes TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_income_id (income_id),
                INDEX idx_date (date),
                INDEX idx_amount (amount),
                CONSTRAINT fk_service_expenses_income FOREIGN KEY (income_id) REFERENCES income(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        $pdo->exec($service_expenses_table);
        
        // إنشاء جدول المصروفات العامة
        $general_expenses_table = "
            CREATE TABLE IF NOT EXISTS general_expenses (
                id INT AUTO_INCREMENT PRIMARY KEY,
                reason VARCHAR(255) NOT NULL,
                amount DECIMAL(10,2) NOT NULL,
                date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                notes TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_date (date),
                INDEX idx_reason (reason),
                INDEX idx_amount (amount)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        $pdo->exec($general_expenses_table);
        
        // إنشاء جدول المصروفات القديم للتوافق
        $expenses_table = "
            CREATE TABLE IF NOT EXISTS expenses (
                id INT AUTO_INCREMENT PRIMARY KEY,
                amount DECIMAL(10,2) NOT NULL,
                reason VARCHAR(200) NOT NULL,
                service VARCHAR(100),
                description TEXT,
                expense_date DATE NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                user_id INT,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        $pdo->exec($expenses_table);
        
        // إنشاء جدول الإشعارات
        $notifications_table = "
            CREATE TABLE IF NOT EXISTS notifications (
                id int(11) NOT NULL AUTO_INCREMENT,
                user_id int(11) NOT NULL,
                title varchar(255) NOT NULL,
                message text NOT NULL,
                type varchar(50) NOT NULL DEFAULT 'info',
                is_read tinyint(1) NOT NULL DEFAULT 0,
                created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                INDEX idx_user_id (user_id),
                INDEX idx_read (is_read),
                INDEX idx_type (type),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        $pdo->exec($notifications_table);
        
        // إنشاء جدول قواعد المكافآت
        $bonus_rules_table = "
            CREATE TABLE IF NOT EXISTS bonus_rules (
                id int(11) NOT NULL AUTO_INCREMENT,
                employee_id int(11) NOT NULL,
                rule_name varchar(255) NOT NULL,
                rule_type enum('sales_target','performance','attendance','custom') NOT NULL DEFAULT 'sales_target',
                rule_value decimal(10,2) NOT NULL,
                condition_type enum('greater_than','less_than','equal_to','between') NOT NULL DEFAULT 'greater_than',
                condition_value decimal(10,2) NOT NULL,
                bonus_percentage decimal(5,2) NOT NULL,
                max_bonus_amount decimal(10,2) DEFAULT NULL,
                is_active tinyint(1) NOT NULL DEFAULT 1,
                effective_from date NOT NULL,
                effective_to date DEFAULT NULL,
                created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                INDEX idx_employee_id (employee_id),
                INDEX idx_rule_type (rule_type),
                INDEX idx_active (is_active),
                INDEX idx_effective_dates (effective_from, effective_to),
                FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        $pdo->exec($bonus_rules_table);
        
        // تفعيل فحص المفاتيح الخارجية
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        
        // إدراج بيانات المستخدمين الافتراضية
        $check_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        
        if ($check_users == 0) {
            $default_users = [
                [
                    'username' => 'admin',
                    'password' => password_hash('admin123', PASSWORD_DEFAULT),
                    'name' => 'المدير العام',
                    'role' => 'admin',
                    'email' => 'admin@samaha.com'
                ],
                [
                    'username' => 'employee',
                    'password' => password_hash('emp123', PASSWORD_DEFAULT),
                    'name' => 'موظف النظام',
                    'role' => 'employee',
                    'email' => 'employee@samaha.com'
                ],
                [
                    'username' => 'محمد',
                    'password' => password_hash('123456', PASSWORD_DEFAULT),
                    'name' => 'محمد أحمد',
                    'role' => 'admin',
                    'email' => 'mohamed@samaha.com'
                ],
                [
                    'username' => 'سارة',
                    'password' => password_hash('123456', PASSWORD_DEFAULT),
                    'name' => 'سارة محمود',
                    'role' => 'employee',
                    'email' => 'sara@samaha.com'
                ]
            ];
            
            $stmt = $pdo->prepare("INSERT INTO users (username, password, name, role, email) VALUES (?, ?, ?, ?, ?)");
            
            foreach ($default_users as $user) {
                $stmt->execute([
                    $user['username'],
                    $user['password'],
                    $user['name'],
                    $user['role'],
                    $user['email']
                ]);
            }
        }
        
        // إدراج بيانات الموظفين الافتراضية
        $check_employees = $pdo->query("SELECT COUNT(*) FROM employees")->fetchColumn();
        
        if ($check_employees == 0) {
            $default_employees = [
                [
                    'name' => 'أحمد محمد',
                    'salary' => 5000.00,
                    'monthly_salary' => 5000.00,
                    'weekly_salary' => 1250.00,
                    'commission' => 2.5,
                    'commission_type' => 'percentage',
                    'commission_value' => 2.5,
                    'position' => 'مدير حسابات',
                    'username' => 'ahmed_emp',
                    'password' => password_hash('123456', PASSWORD_DEFAULT),
                    'is_account_manager' => 1
                ],
                [
                    'name' => 'فاطمة علي',
                    'salary' => 4500.00,
                    'monthly_salary' => 4500.00,
                    'weekly_salary' => 1125.00,
                    'commission' => 3.0,
                    'commission_type' => 'percentage',
                    'commission_value' => 3.0,
                    'position' => 'موظفة مبيعات',
                    'username' => 'fatma_emp',
                    'password' => password_hash('123456', PASSWORD_DEFAULT),
                    'is_account_manager' => 0
                ],
                [
                    'name' => 'محمود حسن',
                    'salary' => 4000.00,
                    'monthly_salary' => 4000.00,
                    'weekly_salary' => 1000.00,
                    'commission' => 2.0,
                    'commission_type' => 'percentage',
                    'commission_value' => 2.0,
                    'position' => 'موظف دعم فني',
                    'username' => 'mahmoud_emp',
                    'password' => password_hash('123456', PASSWORD_DEFAULT),
                    'is_account_manager' => 0
                ],
                [
                    'name' => 'نورا سالم',
                    'salary' => 4800.00,
                    'monthly_salary' => 4800.00,
                    'weekly_salary' => 1200.00,
                    'commission' => 2.8,
                    'commission_type' => 'percentage',
                    'commission_value' => 2.8,
                    'position' => 'مديرة حسابات',
                    'username' => 'nora_emp',
                    'password' => password_hash('123456', PASSWORD_DEFAULT),
                    'is_account_manager' => 1
                ]
            ];
            
            $stmt_emp = $pdo->prepare("INSERT INTO employees (name, salary, monthly_salary, weekly_salary, commission, commission_type, commission_value, position, username, password, is_account_manager) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            foreach ($default_employees as $employee) {
                $stmt_emp->execute([
                    $employee['name'],
                    $employee['salary'],
                    $employee['monthly_salary'],
                    $employee['weekly_salary'],
                    $employee['commission'],
                    $employee['commission_type'],
                    $employee['commission_value'],
                    $employee['position'],
                    $employee['username'],
                    $employee['password'],
                    $employee['is_account_manager']
                ]);
            }
        }
        
        // إدراج بيانات الخدمات الافتراضية
        $check_services = $pdo->query("SELECT COUNT(*) FROM services")->fetchColumn();
        
        if ($check_services == 0) {
            $default_services = [
                ['name' => 'تصميم المواقع'],
                ['name' => 'تطوير التطبيقات'],
                ['name' => 'التسويق الرقمي'],
                ['name' => 'الاستشارات التقنية'],
                ['name' => 'إدارة المحتوى'],
                ['name' => 'خدمات الاستضافة']
            ];
            
            $stmt_services = $pdo->prepare("INSERT INTO services (name) VALUES (?)");
            
            foreach ($default_services as $service) {
                $stmt_services->execute([$service['name']]);
            }
        }
        
        // إدراج بيانات الرسائل الجاهزة الافتراضية
        $check_messages = $pdo->query("SELECT COUNT(*) FROM ready_messages")->fetchColumn();
        
        if ($check_messages == 0) {
            $default_messages = [
                [
                    'title' => 'ترحيب بالعميل الجديد',
                    'content' => 'مرحباً بك! نحن سعداء لتواصلك معنا. كيف يمكننا مساعدتك اليوم؟',
                    'category' => 'ترحيب'
                ],
                [
                    'title' => 'طلب معلومات المشروع',
                    'content' => 'لنتمكن من تقديم أفضل خدمة لك، نحتاج لمعرفة تفاصيل أكثر عن مشروعك ومتطلباتك.',
                    'category' => 'استفسار'
                ],
                [
                    'title' => 'عرض الخدمات',
                    'content' => 'بناءً على احتياجاتك، يمكننا تقديم الخدمات التالية لك بأفضل الأسعار والجودة.',
                    'category' => 'عروض'
                ],
                [
                    'title' => 'متابعة العميل',
                    'content' => 'نود التأكد من رضاك عن الخدمة المقدمة. هل لديك أي استفسارات أو تحتاج مساعدة إضافية؟',
                    'category' => 'متابعة'
                ],
                [
                    'title' => 'شكر العميل',
                    'content' => 'شكراً لك على ثقتك بنا. نتطلع للعمل معك مرة أخرى في المستقبل.',
                    'category' => 'شكر'
                ],
                [
                    'title' => 'تأكيد الموعد',
                    'content' => 'تم تأكيد موعدك معنا. سنتواصل معك قبل الموعد بـ 24 ساعة للتأكيد النهائي.',
                    'category' => 'مواعيد'
                ]
            ];
            
            $stmt_messages = $pdo->prepare("INSERT INTO ready_messages (title, content, category) VALUES (?, ?, ?)");
            
            foreach ($default_messages as $message) {
                $stmt_messages->execute([
                    $message['title'],
                    $message['content'],
                    $message['category']
                ]);
            }
        }
        
        // إدراج بيانات المراجع الافتراضية
        $check_references = $pdo->query("SELECT COUNT(*) FROM `references`")->fetchColumn();
        
        if ($check_references == 0) {
            $default_references = [
                [
                    'reference_type' => 'important_link',
                    'title' => 'موقع الشركة الرسمي',
                    'value' => 'https://samahaa.online',
                    'description' => 'موقعنا الرسمي يحتوي على جميع خدماتنا وأعمالنا السابقة'
                ],
                [
                    'reference_type' => 'portfolio_link',
                    'title' => 'نماذج أعمالنا',
                    'value' => 'https://portfolio.samahaa.online',
                    'description' => 'مجموعة من أفضل أعمالنا في مختلف المجالات'
                ],
                [
                    'reference_type' => 'contact',
                    'title' => 'حساب البنك الأهلي',
                    'value' => 'رقم الحساب: 123456789\nاسم الحساب: شركة سماحة\nرقم الآيبان: SA1234567890123456789',
                    'description' => 'تفاصيل الحساب البنكي للشركة'
                ],
                [
                    'reference_type' => 'document',
                    'title' => 'دليل الاستخدام',
                    'value' => 'user-guide.pdf',
                    'description' => 'دليل شامل لاستخدام النظام'
                ]
            ];
            
            $stmt_references = $pdo->prepare("INSERT INTO `references` (reference_type, title, value, description) VALUES (?, ?, ?, ?)");
            
            foreach ($default_references as $reference) {
                $stmt_references->execute([
                    $reference['reference_type'],
                    $reference['title'],
                    $reference['value'],
                    $reference['description']
                ]);
            }
        }
        
        return true;
        
    } catch(PDOException $e) {
        error_log("خطأ في إنشاء قاعدة البيانات: " . $e->getMessage());
        return false;
    }
}

// تشغيل دالة إنشاء قاعدة البيانات
if (!isset($pdo)) {
    createDatabaseAndTables();
    // إعادة إنشاء الاتصال
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
}

// دالة للحصول على اتصال قاعدة البيانات
function getConnection() {
    global $host, $dbname, $username, $password;
    
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        return $pdo;
    } catch(PDOException $e) {
        die("خطأ في الاتصال بقاعدة البيانات: " . $e->getMessage());
    }
}
?>