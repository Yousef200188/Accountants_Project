<?php

session_start();

// التحقق من تسجيل الدخول والصلاحيات
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

require_once '../config/database.php';
$pdo = getConnection();

// معالجة إضافة موظف جديد
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] === 'add_employee') {

        $name = $_POST['name'];
        $salary = $_POST['salary'];
        $commission = $_POST['commission'];
        $username = $_POST['username'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

        $profile_photo = null;
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime_type = finfo_file($finfo, $_FILES['profile_photo']['tmp_name']);
            finfo_close($finfo);

            if (!array_key_exists($mime_type, $allowed_types)) {
                echo json_encode(['success' => false, 'message' => 'نوع الصورة غير مدعوم']);
                exit();
            }

            $extension = $allowed_types[$mime_type];
            $upload_dir = '../uploads/profiles/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $file_name = 'emp_' . time() . '_' . rand(1000, 9999) . '.' . $extension;
            $full_path = $upload_dir . $file_name;

            if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $full_path)) {
                $profile_photo = 'uploads/profiles/' . $file_name;
            } else {
                echo json_encode(['success' => false, 'message' => 'فشل في رفع الصورة']);
                exit();
            }
        }
        $stmt = $pdo->prepare("INSERT INTO users (name, username, role, password, profile_photo) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $username, 'employee',$password, $profile_photo]);


        $stmt = $pdo->prepare("INSERT INTO employees (name, salary, commission, username, password, is_account_manager, profile_photo) VALUES (?, ?, ?, ?, ?, 0, ?)");
        $stmt->execute([$name, $salary, $commission, $username, $password, $profile_photo]);

        echo json_encode(['success' => true, 'message' => 'تم إضافة الموظف بنجاح']);
        exit();
    }

    if ($_POST['action'] === 'delete_employee') {
        $employee_id = $_POST['employee_id'];

        $stmt = $pdo->prepare("SELECT profile_photo FROM employees WHERE id = ?");
        $stmt->execute([$employee_id]);
        $profile_photo = $stmt->fetchColumn();

        if ($profile_photo && file_exists('../' . $profile_photo)) {
            unlink('../' . $profile_photo);
        }

        $stmt = $pdo->prepare("DELETE FROM employees WHERE id = ?");
        $stmt->execute([$employee_id]);

        echo json_encode(['success' => true, 'message' => 'تم حذف الموظف بنجاح']);
        exit();
    }


    if ($_POST['action'] === 'toggle_account_manager') {
        $employee_id = $_POST['employee_id'];
        $stmt = $pdo->prepare("UPDATE employees SET is_account_manager = NOT is_account_manager WHERE id = ?");
        $stmt->execute([$employee_id]);

        echo json_encode(['success' => true, 'message' => 'تم تحديث صلاحيات الموظف']);
        exit();
    }

    if ($_POST['action'] === 'update_employee') {
        $employee_id = $_POST['employee_id'];
        $name = $_POST['name'];
        $salary = $_POST['salary'];
        $commission = $_POST['commission'];
        $username = $_POST['username'];

        $profile_photo = null;

        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
            $stmt = $pdo->prepare("SELECT profile_photo FROM employees WHERE id = ?");
            $stmt->execute([$employee_id]);
            $old_photo = $stmt->fetchColumn();

            if ($old_photo && file_exists('../' . $old_photo)) {
                unlink('../' . $old_photo);
            }

            $upload_dir = '../uploads/profiles/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $file_extension = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
            $file_name = 'employee_' . $employee_id . '_' . time() . '.' . $file_extension;
            $full_path = $upload_dir . $file_name;

            if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $full_path)) {
                $profile_photo = 'uploads/profiles/' . $file_name;
            }
        }

        if (!empty($_POST['password'])) {
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

            if ($profile_photo) {
                $stmt = $pdo->prepare("UPDATE employees SET name = ?, salary = ?, commission = ?, username = ?, password = ?, profile_photo = ? WHERE id = ?");
                $stmt->execute([$name, $salary, $commission, $username, $password, $profile_photo, $employee_id]);
            } else {
                $stmt = $pdo->prepare("UPDATE employees SET name = ?, salary = ?, commission = ?, username = ?, password = ? WHERE id = ?");
                $stmt->execute([$name, $salary, $commission, $username, $password, $employee_id]);
            }
        } else {
            if ($profile_photo) {
                $stmt = $pdo->prepare("UPDATE employees SET name = ?, salary = ?, commission = ?, username = ?, profile_photo = ? WHERE id = ?");
                $stmt->execute([$name, $salary, $commission, $username, $profile_photo, $employee_id]);
            } else {
                $stmt = $pdo->prepare("UPDATE employees SET name = ?, salary = ?, commission = ?, username = ? WHERE id = ?");
                $stmt->execute([$name, $salary, $commission, $username, $employee_id]);
            }
        }

        echo json_encode(['success' => true, 'message' => 'تم تحديث بيانات الموظف']);
        exit();
    }

}

// جلب جميع الموظفين
$stmt = $pdo->query("SELECT * FROM employees ORDER BY created_at DESC");
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
// تحديد بداية ونهاية الأسبوع الحالي (من السبت إلى الخميس)
$today = new DateTime();
$dayOfWeek = (int)$today->format('w'); // 0: الأحد، 6: السبت
// بداية الأسبوع: السبت
if ($dayOfWeek == 6) {
    $startOfWeek = clone $today;
} else {
    $startOfWeek = clone $today;
    $startOfWeek->modify('-' . ($dayOfWeek + 1) . ' days');
}
$startOfWeek->setTime(0, 0, 0);
// نهاية الأسبوع: الخميس
$endOfWeek = clone $startOfWeek;
$endOfWeek->modify('+5 days');
$endOfWeek->setTime(23, 59, 59);

// تعديل الراتب ليكون صفر إذا كان تاريخ الموظف خارج الأسبوع الحالي
// فقط للعرض، لا يتم تعديل قيمة الراتب في قاعدة البيانات
foreach ($employees as &$employee) {
    $employee['original_salary'] = $employee['salary'];
    $dateField = isset($employee['updated_at']) ? $employee['updated_at'] : (isset($employee['created_at']) ? $employee['created_at'] : null);
    if ($dateField) {
        $updateDate = new DateTime($dateField);
        if ($updateDate < $startOfWeek || $updateDate > $endOfWeek) {
            // فقط للعرض، لا تحفظ في الداتا بيز
            $employee['salary'] = 0;
        } else {
            $employee['salary'] = $employee['original_salary'];
        }
    } else {
        $employee['salary'] = $employee['original_salary'];
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الموظفين - نظام سماحة المحاسبي</title>
    <link rel="icon" type="image/x-icon" href="../assets/favicon.ico">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@200;300;400;500;700;800;900&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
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
                    <button id="sidebarToggle"
                        class="md:hidden ml-4 p-2 rounded-lg glass-card border border-white/20 text-white hover:bg-white/10 transition-all duration-300">
                        <div class="sidebar-toggle-icon">
                            <span class="block w-6 h-0.5 bg-white mb-1 transition-all duration-300"></span>
                            <span class="block w-6 h-0.5 bg-white mb-1 transition-all duration-300"></span>
                            <span class="block w-6 h-0.5 bg-white transition-all duration-300"></span>
                        </div>
                    </button>

                    <div>
                        <h1 class="text-4xl font-bold text-white mb-2">إدارة الموظفين</h1>
                    </div>
                </div>
                <button id="addEmployeeBtn"
                    class="add-button px-6 py-3 rounded-lg text-white font-semibold hover:scale-105 transition-all duration-300">
                    <i class="fas fa-plus ml-2"></i>
                    إضافة موظف جديد
                </button>
            </div>
        </header>

        <!-- شبكة الموظفين -->
        <div id="employeesGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
            <?php foreach ($employees as $employee): ?>
                <div class="glass-card p-6 rounded-xl hover:scale-105 transition-all duration-300 employee-card"
                    data-employee-id="<?php echo $employee['id']; ?>">
                    <!-- صورة الموظف -->
                    <div class="flex justify-center mb-4">
                        <?php if (!empty($employee['profile_photo']) && file_exists('../' . $employee['profile_photo'])): ?>
                            <img src="../<?php echo htmlspecialchars($employee['profile_photo']); ?>"
                                alt="صورة <?php echo htmlspecialchars($employee['name']); ?>"
                                class="w-20 h-20 rounded-full object-cover border-2 border-purple-400">
                        <?php else: ?>
                            <div
                                class="w-20 h-20 rounded-full bg-gradient-to-r from-purple-500 to-pink-500 flex items-center justify-center text-white text-2xl font-bold">
                                <?php echo mb_substr($employee['name'], 0, 1, 'UTF-8'); ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- اسم الموظف -->
                    <h3 class="text-xl font-bold text-white text-center mb-2">
                        <?php echo htmlspecialchars($employee['name']); ?>
                    </h3>

                    <!-- معلومات الموظف -->
                    <div class="text-center text-gray-300 mb-4 space-y-1">
                        <p><i class="fas fa-money-bill-wave ml-1"></i> الراتب:
                            <?php echo number_format($employee['salary']); ?> ج.م
                        </p>
                        <p><i class="fas fa-percentage ml-1"></i> النسبة: <?php echo $employee['commission']; ?>%</p>
                        <p><i class="fas fa-user ml-1"></i> المستخدم: <?php echo htmlspecialchars($employee['username']); ?>
                        </p>
                        <?php if ($employee['is_account_manager']): ?>
                            <p class="text-green-400"><i class="fas fa-crown ml-1"></i> مدير حسابات</p>
                        <?php endif; ?>
                    </div>

                    <!-- الأزرار -->
                    <div class="flex justify-center space-x-2 space-x-reverse">
                        <button
                            class="edit-btn bg-blue-600/70 hover:bg-blue-600/90 p-2 rounded-lg text-white transition-all duration-300"
                            data-employee='<?php echo json_encode($employee); ?>'>
                            <i class="fas fa-edit"></i>
                        </button>
                        <button
                            class="delete-btn bg-red-600/70 hover:bg-red-600/90 p-2 rounded-lg text-white transition-all duration-300"
                            data-employee-id="<?php echo $employee['id']; ?>">
                            <i class="fas fa-trash"></i>
                        </button>
                        <button
                            class="account-manager-btn <?php echo $employee['is_account_manager'] ? 'bg-green-600/70 hover:bg-green-600/90' : 'bg-purple-600/70 hover:bg-purple-600/90'; ?> p-2 rounded-lg text-white transition-all duration-300"
                            data-employee-id="<?php echo $employee['id']; ?>">
                            <i class="fas fa-crown"></i>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- نافذة إضافة/تعديل موظف -->
    <div id="employeeModal"
        class="fixed inset-0 bg-black bg-opacity-50 backdrop-blur-sm hidden z-50 flex items-center justify-center">
        <div class="glass-card p-8 rounded-xl w-full max-w-md mx-4 transform scale-95 opacity-0 transition-all duration-300"
            id="modalContent">
            <div class="flex justify-between items-center mb-6">
                <h2 id="modalTitle" class="text-2xl font-bold text-white">إضافة موظف جديد</h2>
                <button id="closeModal" class="text-white hover:text-red-400 transition-colors duration-300">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>

            <form id="employeeForm" class="space-y-4" enctype="multipart/form-data">
                <input type="hidden" id="employeeId" name="employee_id">
                <input type="hidden" id="formAction" name="action" value="add_employee">

                <div>
                    <label class="block text-white mb-2">اسم الموظف</label>
                    <input type="text" id="employeeName" name="name" required
                        class="glass-input w-full p-3 rounded-lg text-white placeholder-gray-400">
                </div>

                <div>
                    <label class="block text-white mb-2">الراتب</label>
                    <input type="number" id="employeeSalary" name="salary" required
                        class="glass-input w-full p-3 rounded-lg text-white placeholder-gray-400">
                </div>

                <div>
                    <label class="block text-white mb-2">النسبة (%)</label>
                    <input type="number" id="employeeCommission" name="commission" step="0.01" required
                        class="glass-input w-full p-3 rounded-lg text-white placeholder-gray-400">
                </div>

                <div>
                    <label class="block text-white mb-2">اسم المستخدم</label>
                    <input type="text" id="employeeUsername" name="username" required
                        class="glass-input w-full p-3 rounded-lg text-white placeholder-gray-400">
                </div>

                <div>
                    <label class="block text-white mb-2">كلمة المرور</label>
                    <input type="password" id="employeePassword" name="password"
                        class="glass-input w-full p-3 rounded-lg text-white placeholder-gray-400">
                    <small id="passwordHint" class="text-gray-400 text-sm hidden">اتركه فارغاً إذا كنت لا تريد تغيير
                        كلمة المرور</small>
                </div>

                <div>
                    <label class="block text-white mb-2">الصورة الشخصية</label>
                    <input type="file" id="employeePhoto" name="profile_photo" accept="image/*"
                        class="glass-input w-full p-3 rounded-lg text-white placeholder-gray-400">
                    <small class="text-gray-400 text-sm">اختر صورة للموظف (اختياري)</small>
                </div>

                <div class="flex space-x-4 space-x-reverse pt-4">
                    <button type="submit"
                        class="glass-button flex-1 py-3 rounded-lg text-white font-semibold hover:scale-105 transition-all duration-300">
                        <i class="fas fa-save ml-2"></i>
                        <span id="submitText">حفظ</span>
                    </button>
                    <button type="button" id="cancelBtn"
                        class="bg-gray-600/70 hover:bg-gray-600/90 flex-1 py-3 rounded-lg text-white font-semibold transition-all duration-300">
                        <i class="fas fa-times ml-2"></i>
                        إلغاء
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- رسائل التنبيه -->
    <div id="notification" class="fixed top-4 left-4 right-4 z-60 hidden">
        <div class="glass-card p-4 rounded-lg text-white text-center">
            <span id="notificationText"></span>
        </div>
    </div>

    <script src="../js/employee-management.js"></script>
    <script src="../js/sidebar.js"></script>
</body>

</html>