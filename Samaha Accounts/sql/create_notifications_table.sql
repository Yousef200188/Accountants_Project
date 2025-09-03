-- Create Notifications Table for Samaha Accounting System
-- جدول الإشعارات لنظام سماحة المحاسبي

-- Drop table if exists (for development purposes)
-- DROP TABLE IF EXISTS notifications;

-- Create notifications table
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type VARCHAR(50) NOT NULL COMMENT 'نوع الإشعار (income, client, crm, reference, expense, employee)',
    title VARCHAR(255) NOT NULL COMMENT 'عنوان الإشعار',
    message TEXT NOT NULL COMMENT 'محتوى الإشعار',
    action_url VARCHAR(500) NULL COMMENT 'رابط الإجراء (اختياري)',
    target_user_id INT NULL COMMENT 'معرف المستخدم المستهدف (NULL للجميع)',
    created_by INT NOT NULL COMMENT 'معرف منشئ الإشعار',
    is_read BOOLEAN DEFAULT FALSE COMMENT 'هل تم قراءة الإشعار',
    is_seen BOOLEAN DEFAULT FALSE COMMENT 'هل تم مشاهدة الإشعار',
    is_deleted BOOLEAN DEFAULT FALSE COMMENT 'هل تم حذف الإشعار',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'تاريخ الإنشاء',
    read_at TIMESTAMP NULL COMMENT 'تاريخ القراءة',
    seen_at TIMESTAMP NULL COMMENT 'تاريخ المشاهدة',
    deleted_at TIMESTAMP NULL COMMENT 'تاريخ الحذف',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'تاريخ التحديث',
    
    -- Foreign key constraints (assuming users table exists)
    FOREIGN KEY (target_user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    
    -- Indexes for better performance
    INDEX idx_target_user (target_user_id),
    INDEX idx_created_by (created_by),
    INDEX idx_type (type),
    INDEX idx_is_read (is_read),
    INDEX idx_is_seen (is_seen),
    INDEX idx_is_deleted (is_deleted),
    INDEX idx_created_at (created_at),
    INDEX idx_unread_notifications (target_user_id, is_read, is_deleted),
    INDEX idx_user_notifications (target_user_id, is_deleted, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='جدول الإشعارات';

-- Insert sample notifications for testing
INSERT INTO notifications (type, title, message, target_user_id, created_by) VALUES
('income', 'دخل جديد', 'تم إضافة دخل جديد بقيمة 5000 جنيه مصري من العميل أحمد محمد', NULL, 1),
('client', 'عميل جديد', 'تم إضافة عميل جديد: شركة التقنية المتقدمة', NULL, 1),
('crm', 'تحديث CRM', 'تم نقل العميل سارة أحمد إلى مرحلة تقديم العرض', NULL, 1),
('reference', 'مرجع جديد', 'تم إضافة حساب بنكي جديد: البنك الأهلي السعودي', NULL, 1),
('expense', 'مصروف جديد', 'تم إضافة مصروف جديد: فاتورة كهرباء بقيمة 800 جنيه مصري', NULL, 1),
('employee', 'موظف جديد', 'تم إضافة موظف جديد: محمد علي - محاسب', NULL, 1);

-- Create view for notifications with user details
CREATE VIEW v_notifications_with_details AS
SELECT 
    n.*,
    creator.name as created_by_name,
    creator.email as created_by_email,
    target.name as target_user_name,
    target.email as target_user_email,
    CASE 
        WHEN n.created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR) THEN 'منذ دقائق'
        WHEN n.created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY) THEN 'منذ ساعات'
        WHEN n.created_at >= DATE_SUB(NOW(), INTERVAL 1 WEEK) THEN 'منذ أيام'
        ELSE 'منذ أسبوع أو أكثر'
    END as time_category,
    CASE n.type
        WHEN 'income' THEN 'الدخل'
        WHEN 'client' THEN 'العملاء'
        WHEN 'crm' THEN 'إدارة العلاقات'
        WHEN 'reference' THEN 'المراجع'
        WHEN 'expense' THEN 'المصروفات'
        WHEN 'employee' THEN 'الموظفين'
        ELSE 'عام'
    END as type_arabic
FROM notifications n
LEFT JOIN users creator ON n.created_by = creator.id
LEFT JOIN users target ON n.target_user_id = target.id
WHERE n.is_deleted = 0;

-- Stored procedure to add notification
DELIMITER //
CREATE PROCEDURE AddNotification(
    IN p_type VARCHAR(50),
    IN p_title VARCHAR(255),
    IN p_message TEXT,
    IN p_action_url VARCHAR(500),
    IN p_target_user_id INT,
    IN p_created_by INT
)
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;
    
    START TRANSACTION;
    
    INSERT INTO notifications (
        type, title, message, action_url, target_user_id, created_by, created_at
    ) VALUES (
        p_type, p_title, p_message, p_action_url, p_target_user_id, p_created_by, NOW()
    );
    
    COMMIT;
    
    SELECT LAST_INSERT_ID() as notification_id;
END //
DELIMITER ;

-- Stored procedure to get user notifications
DELIMITER //
CREATE PROCEDURE GetUserNotifications(
    IN p_user_id INT,
    IN p_user_role VARCHAR(20),
    IN p_limit INT
)
BEGIN
    IF p_user_role = 'admin' THEN
        SELECT * FROM v_notifications_with_details
        ORDER BY created_at DESC
        LIMIT p_limit;
    ELSE
        SELECT * FROM v_notifications_with_details
        WHERE (target_user_id = p_user_id OR target_user_id IS NULL)
        ORDER BY created_at DESC
        LIMIT p_limit;
    END IF;
END //
DELIMITER ;

-- Stored procedure to get unread count
DELIMITER //
CREATE PROCEDURE GetUnreadCount(
    IN p_user_id INT,
    IN p_user_role VARCHAR(20)
)
BEGIN
    IF p_user_role = 'admin' THEN
        SELECT COUNT(*) as unread_count
        FROM notifications
        WHERE is_read = 0 AND is_deleted = 0;
    ELSE
        SELECT COUNT(*) as unread_count
        FROM notifications
        WHERE (target_user_id = p_user_id OR target_user_id IS NULL)
        AND is_read = 0 AND is_deleted = 0;
    END IF;
END //
DELIMITER ;

-- Stored procedure to mark notifications as read
DELIMITER //
CREATE PROCEDURE MarkNotificationsAsRead(
    IN p_user_id INT,
    IN p_notification_ids TEXT
)
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;
    
    START TRANSACTION;
    
    IF p_notification_ids = 'ALL' THEN
        UPDATE notifications 
        SET is_read = 1, read_at = NOW()
        WHERE (target_user_id = p_user_id OR target_user_id IS NULL)
        AND is_read = 0 AND is_deleted = 0;
    ELSE
        SET @sql = CONCAT(
            'UPDATE notifications SET is_read = 1, read_at = NOW() ',
            'WHERE id IN (', p_notification_ids, ') ',
            'AND (target_user_id = ', p_user_id, ' OR target_user_id IS NULL)'
        );
        PREPARE stmt FROM @sql;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
    
    COMMIT;
END //
DELIMITER ;

-- Function to clean old notifications (optional)
DELIMITER //
CREATE PROCEDURE CleanOldNotifications(
    IN p_days_old INT
)
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;
    
    START TRANSACTION;
    
    -- Soft delete old notifications
    UPDATE notifications 
    SET is_deleted = 1, deleted_at = NOW()
    WHERE created_at < DATE_SUB(NOW(), INTERVAL p_days_old DAY)
    AND is_deleted = 0;
    
    -- Hard delete very old notifications (optional)
    DELETE FROM notifications 
    WHERE created_at < DATE_SUB(NOW(), INTERVAL (p_days_old * 2) DAY)
    AND is_deleted = 1;
    
    COMMIT;
    
    SELECT ROW_COUNT() as affected_rows;
END //
DELIMITER ;

-- Trigger to automatically clean old notifications (optional)
-- This trigger runs daily to clean notifications older than 30 days
/*
DELIMITER //
CREATE EVENT CleanOldNotificationsEvent
ON SCHEDULE EVERY 1 DAY
STARTS CURRENT_TIMESTAMP
DO
BEGIN
    CALL CleanOldNotifications(30);
END //
DELIMITER ;
*/

-- Create notification statistics view
CREATE VIEW v_notification_statistics AS
SELECT 
    type,
    type_arabic,
    COUNT(*) as total_count,
    SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) as unread_count,
    SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY) THEN 1 ELSE 0 END) as today_count,
    SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 1 WEEK) THEN 1 ELSE 0 END) as week_count
FROM v_notifications_with_details
GROUP BY type, type_arabic
ORDER BY total_count DESC;

-- Comments for documentation
/*
جدول الإشعارات (notifications):
- يحتوي على جميع الإشعارات في النظام
- يدعم الإشعارات العامة (target_user_id = NULL) والخاصة
- يتضمن نظام الحذف الناعم (soft delete)
- يحتوي على فهارس محسنة للأداء

أنواع الإشعارات المدعومة:
- income: إشعارات الدخل
- client: إشعارات العملاء
- crm: إشعارات إدارة العلاقات
- reference: إشعارات المراجع
- expense: إشعارات المصروفات
- employee: إشعارات الموظفين

الإجراءات المخزنة:
- AddNotification: إضافة إشعار جديد
- GetUserNotifications: جلب إشعارات المستخدم
- GetUnreadCount: عدد الإشعارات غير المقروءة
- MarkNotificationsAsRead: تحديد الإشعارات كمقروءة
- CleanOldNotifications: تنظيف الإشعارات القديمة

العروض (Views):
- v_notifications_with_details: إشعارات مع تفاصيل المستخدمين
- v_notification_statistics: إحصائيات الإشعارات
*/