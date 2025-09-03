<?php
session_start();
require_once 'config/database.php';
$pdo = getConnection();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'غير مصرح بالوصول']);
    exit();
}

header('Content-Type: application/json');

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'] ?? 'employee';
$action = $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'get_notifications':
            getNotifications($pdo, $user_id, $user_role);
            break;
            
        case 'add_notification':
            addNotification($pdo, $_POST);
            break;
            
        case 'mark_as_read':
            markAsRead($pdo, $_POST['notification_id'] ?? '', $user_id);
            break;
            
        case 'mark_all_as_read':
            markAllAsRead($pdo, $user_id);
            break;
            
        case 'mark_as_seen':
            markAsSeen($pdo, $user_id);
            break;
            
        case 'clear_all_notifications':
            clearAllNotifications($pdo, $user_id);
            break;
            
        default:
            throw new Exception('إجراء غير صحيح');
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function getNotifications($pdo, $user_id, $user_role) {
    try {
        // Get notifications for the user (admin sees all, employees see only theirs)
        if ($user_role === 'admin') {
            $stmt = $pdo->prepare("
                SELECT n.*, u.name as created_by_name 
                FROM notifications n 
                LEFT JOIN users u ON n.created_by = u.id 
                WHERE n.is_deleted = 0 
                ORDER BY n.created_at DESC 
                LIMIT 50
            ");
            $stmt->execute();
        } else {
            $stmt = $pdo->prepare("
                SELECT n.*, u.name as created_by_name 
                FROM notifications n 
                LEFT JOIN users u ON n.created_by = u.id 
                WHERE (n.target_user_id = ? OR n.target_user_id IS NULL) 
                AND n.is_deleted = 0 
                ORDER BY n.created_at DESC 
                LIMIT 50
            ");
            $stmt->execute([$user_id]);
        }
        
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true, 
            'notifications' => $notifications
        ]);
    } catch (Exception $e) {
        throw new Exception('خطأ في جلب الإشعارات: ' . $e->getMessage());
    }
}

function addNotification($pdo, $data) {
    try {
        $type = $data['type'] ?? '';
        $title = $data['title'] ?? '';
        $message = $data['message'] ?? '';
        $action_url = $data['action_url'] ?? null;
        $target_user_id = $data['target_user_id'] ?? null;
        $created_by = $_SESSION['user_id'];
        
        if (empty($type) || empty($title) || empty($message)) {
            throw new Exception('النوع والعنوان والرسالة مطلوبة');
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO notifications (type, title, message, action_url, target_user_id, created_by, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([$type, $title, $message, $action_url, $target_user_id, $created_by]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'تم إضافة الإشعار بنجاح',
            'notification_id' => $pdo->lastInsertId()
        ]);
    } catch (Exception $e) {
        throw new Exception('خطأ في إضافة الإشعار: ' . $e->getMessage());
    }
}

function markAsRead($pdo, $notification_id, $user_id) {
    try {
        if (empty($notification_id)) {
            throw new Exception('معرف الإشعار مطلوب');
        }
        
        // Check if user has access to this notification
        $stmt = $pdo->prepare("
            SELECT id FROM notifications 
            WHERE id = ? AND (target_user_id = ? OR target_user_id IS NULL OR ? IN (SELECT id FROM users WHERE role = 'admin'))
        ");
        $stmt->execute([$notification_id, $user_id, $user_id]);
        
        if (!$stmt->fetch()) {
            throw new Exception('غير مصرح بالوصول لهذا الإشعار');
        }
        
        $stmt = $pdo->prepare("
            UPDATE notifications 
            SET is_read = 1, read_at = NOW() 
            WHERE id = ?
        ");
        
        $stmt->execute([$notification_id]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'تم تحديد الإشعار كمقروء'
        ]);
    } catch (Exception $e) {
        throw new Exception('خطأ في تحديث الإشعار: ' . $e->getMessage());
    }
}

function markAllAsRead($pdo, $user_id) {
    try {
        $user_role = $_SESSION['role'] ?? 'employee';
        
        if ($user_role === 'admin') {
            $stmt = $pdo->prepare("
                UPDATE notifications 
                SET is_read = 1, read_at = NOW() 
                WHERE is_read = 0 AND is_deleted = 0
            ");
            $stmt->execute();
        } else {
            $stmt = $pdo->prepare("
                UPDATE notifications 
                SET is_read = 1, read_at = NOW() 
                WHERE (target_user_id = ? OR target_user_id IS NULL) 
                AND is_read = 0 AND is_deleted = 0
            ");
            $stmt->execute([$user_id]);
        }
        
        echo json_encode([
            'success' => true, 
            'message' => 'تم تحديد جميع الإشعارات كمقروءة'
        ]);
    } catch (Exception $e) {
        throw new Exception('خطأ في تحديث الإشعارات: ' . $e->getMessage());
    }
}

function markAsSeen($pdo, $user_id) {
    try {
        $user_role = $_SESSION['role'] ?? 'employee';
        
        if ($user_role === 'admin') {
            $stmt = $pdo->prepare("
                UPDATE notifications 
                SET is_seen = 1, seen_at = NOW() 
                WHERE is_seen = 0 AND is_deleted = 0
            ");
            $stmt->execute();
        } else {
            $stmt = $pdo->prepare("
                UPDATE notifications 
                SET is_seen = 1, seen_at = NOW() 
                WHERE (target_user_id = ? OR target_user_id IS NULL) 
                AND is_seen = 0 AND is_deleted = 0
            ");
            $stmt->execute([$user_id]);
        }
        
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        throw new Exception('خطأ في تحديث حالة المشاهدة: ' . $e->getMessage());
    }
}

function clearAllNotifications($pdo, $user_id) {
    try {
        $user_role = $_SESSION['role'] ?? 'employee';
        
        if ($user_role === 'admin') {
            $stmt = $pdo->prepare("
                UPDATE notifications 
                SET is_deleted = 1, deleted_at = NOW() 
                WHERE is_deleted = 0
            ");
            $stmt->execute();
        } else {
            $stmt = $pdo->prepare("
                UPDATE notifications 
                SET is_deleted = 1, deleted_at = NOW() 
                WHERE (target_user_id = ? OR target_user_id IS NULL) 
                AND is_deleted = 0
            ");
            $stmt->execute([$user_id]);
        }
        
        echo json_encode([
            'success' => true, 
            'message' => 'تم حذف جميع الإشعارات'
        ]);
    } catch (Exception $e) {
        throw new Exception('خطأ في حذف الإشعارات: ' . $e->getMessage());
    }
}

// Helper function to create notification (can be called from other pages)
function createNotification($pdo, $type, $title, $message, $action_url = null, $target_user_id = null, $created_by = null) {
    try {
        if (!$created_by && isset($_SESSION['user_id'])) {
            $created_by = $_SESSION['user_id'];
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO notifications (type, title, message, action_url, target_user_id, created_by, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        
        return $stmt->execute([$type, $title, $message, $action_url, $target_user_id, $created_by]);
    } catch (Exception $e) {
        error_log('Error creating notification: ' . $e->getMessage());
        return false;
    }
}

// Helper function to get unread count
function getUnreadNotificationCount($pdo, $user_id, $user_role = 'employee') {
    try {
        if ($user_role === 'admin') {
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as count 
                FROM notifications 
                WHERE is_read = 0 AND is_deleted = 0
            ");
            $stmt->execute();
        } else {
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as count 
                FROM notifications 
                WHERE (target_user_id = ? OR target_user_id IS NULL) 
                AND is_read = 0 AND is_deleted = 0
            ");
            $stmt->execute([$user_id]);
        }
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] ?? 0;
    } catch (Exception $e) {
        error_log('Error getting unread count: ' . $e->getMessage());
        return 0;
    }
}
?>