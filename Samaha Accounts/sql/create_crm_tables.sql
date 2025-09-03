-- إنشاء جداول CRM Kanban
-- Create CRM Kanban Tables

-- جدول العملاء المحتملين (CRM Leads)
CREATE TABLE IF NOT EXISTS `crm_leads` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `client_name` varchar(255) NOT NULL COMMENT 'اسم العميل',
    `phone` varchar(20) NOT NULL COMMENT 'رقم الهاتف',
    `industry` varchar(255) DEFAULT NULL COMMENT 'مجال العمل',
    `stage` enum('initial_contact','understanding_needs','proposal','followup','client_acquired') NOT NULL DEFAULT 'initial_contact' COMMENT 'المرحلة الحالية',
    `employee_id` int(11) NOT NULL COMMENT 'معرف الموظف المسؤول',
    `notes` text DEFAULT NULL COMMENT 'ملاحظات إضافية',
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'تاريخ الإنشاء',
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'تاريخ التحديث',
    PRIMARY KEY (`id`),
    KEY `idx_employee_id` (`employee_id`),
    KEY `idx_stage` (`stage`),
    KEY `idx_created_at` (`created_at`),
    CONSTRAINT `fk_crm_leads_employee` FOREIGN KEY (`employee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='جدول العملاء المحتملين';

-- جدول قوالب الرسائل (Message Templates)
CREATE TABLE IF NOT EXISTS `message_templates` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `stage` enum('initial_contact','understanding_needs','proposal','followup','client_acquired') NOT NULL COMMENT 'المرحلة المرتبطة',
    `template_name` varchar(255) NOT NULL COMMENT 'اسم القالب',
    `message_content` text NOT NULL COMMENT 'محتوى الرسالة',
    `is_active` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'حالة التفعيل',
    `created_by` int(11) NOT NULL COMMENT 'منشئ القالب',
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'تاريخ الإنشاء',
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'تاريخ التحديث',
    PRIMARY KEY (`id`),
    KEY `idx_stage` (`stage`),
    KEY `idx_is_active` (`is_active`),
    KEY `idx_created_by` (`created_by`),
    CONSTRAINT `fk_message_templates_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='جدول قوالب الرسائل';

-- إدراج بيانات تجريبية للعملاء المحتملين
-- Sample CRM Leads Data
INSERT INTO `crm_leads` (`client_name`, `phone`, `industry`, `stage`, `employee_id`, `notes`) VALUES
('شركة النور للتجارة', '0501234567', 'تجارة عامة', 'initial_contact', 1, 'عميل محتمل مهتم بخدمات المحاسبة'),
('مؤسسة الفجر للمقاولات', '0509876543', 'مقاولات', 'understanding_needs', 1, 'يحتاج إلى نظام محاسبي متكامل'),
('شركة الأمل للاستثمار', '0512345678', 'استثمار', 'proposal', 1, 'تم تقديم عرض أولي'),
('مجموعة السلام التجارية', '0556789012', 'تجارة', 'followup', 1, 'في مرحلة المتابعة'),
('شركة النجاح للخدمات', '0598765432', 'خدمات', 'client_acquired', 1, 'تم اكتساب العميل بنجاح');

-- إدراج قوالب الرسائل الجاهزة
-- Sample Message Templates
INSERT INTO `message_templates` (`stage`, `template_name`, `message_content`, `created_by`) VALUES
('initial_contact', 'رسالة الترحيب الأولى', 'مرحباً بك في سماحة المحاسبي\n\nنحن سعداء بتواصلك معنا ونتطلع لخدمتك في مجال المحاسبة والخدمات المالية.\n\nسنقوم بالتواصل معك قريباً لمناقشة احتياجاتك وتقديم أفضل الحلول المناسبة لك.\n\nشكراً لثقتك بنا.', 1),

('understanding_needs', 'فهم الاحتياجات', 'مرحباً مرة أخرى\n\nنود أن نفهم احتياجاتك بشكل أفضل لنقدم لك الخدمة المثلى.\n\nهل يمكننا ترتيب مكالمة أو لقاء لمناقشة متطلباتك المحاسبية بالتفصيل؟\n\nنحن هنا لمساعدتك في تحقيق أهدافك المالية.', 1),

('proposal', 'تقديم العرض', 'عزيزي العميل\n\nبناءً على مناقشتنا السابقة، يسعدنا أن نقدم لك عرضنا المتميز للخدمات المحاسبية.\n\nالعرض يشمل جميع الخدمات التي تحتاجها بأسعار تنافسية وجودة عالية.\n\nنتطلع لموافقتك للبدء في خدمتك.', 1),

('followup', 'متابعة العميل', 'مرحباً\n\nنود متابعة عرضنا المقدم لك ومعرفة رأيك فيه.\n\nهل لديك أي استفسارات أو تحتاج إلى توضيحات إضافية؟\n\nنحن مستعدون لتعديل العرض حسب احتياجاتك.', 1),

('client_acquired', 'ترحيب بالعميل الجديد', 'مرحباً بك في عائلة سماحة المحاسبي\n\nنحن سعداء جداً بانضمامك إلينا ونتطلع لتقديم أفضل الخدمات المحاسبية لك.\n\nسيتم التواصل معك قريباً لبدء العمل وتنسيق جميع التفاصيل.\n\nمرحباً بك مرة أخرى!');

-- إنشاء فيو لعرض العملاء مع تفاصيل الموظفين
-- Create view for leads with employee details
CREATE OR REPLACE VIEW `v_crm_leads_with_employee` AS
SELECT 
    l.id,
    l.client_name,
    l.phone,
    l.industry,
    l.stage,
    l.notes,
    l.created_at,
    l.updated_at,
    u.name as employee_name,
    u.email as employee_email,
    CASE l.stage
        WHEN 'initial_contact' THEN 'جمع البيانات'
        WHEN 'understanding_needs' THEN 'فهم الاحتياجات'
        WHEN 'proposal' THEN 'تقديم عرض'
        WHEN 'followup' THEN 'متابعة العميل'
        WHEN 'client_acquired' THEN 'اكتساب العميل'
        ELSE l.stage
    END as stage_arabic
FROM crm_leads l
LEFT JOIN users u ON l.employee_id = u.id;

-- إنشاء فيو لعرض قوالب الرسائل مع تفاصيل المنشئ
-- Create view for message templates with creator details
CREATE OR REPLACE VIEW `v_message_templates_with_creator` AS
SELECT 
    mt.id,
    mt.stage,
    mt.template_name,
    mt.message_content,
    mt.is_active,
    mt.created_at,
    mt.updated_at,
    u.name as creator_name,
    CASE mt.stage
        WHEN 'initial_contact' THEN 'جمع البيانات'
        WHEN 'understanding_needs' THEN 'فهم الاحتياجات'
        WHEN 'proposal' THEN 'تقديم عرض'
        WHEN 'followup' THEN 'متابعة العميل'
        WHEN 'client_acquired' THEN 'اكتساب العميل'
        ELSE mt.stage
    END as stage_arabic
FROM message_templates mt
LEFT JOIN users u ON mt.created_by = u.id;

-- إجراءات مخزنة للعمليات الشائعة
-- Stored Procedures for Common Operations

DELIMITER //

-- إجراء لإضافة عميل محتمل جديد
CREATE PROCEDURE `AddCRMLead`(
    IN p_client_name VARCHAR(255),
    IN p_phone VARCHAR(20),
    IN p_industry VARCHAR(255),
    IN p_stage ENUM('initial_contact','understanding_needs','proposal','followup','client_acquired'),
    IN p_employee_id INT,
    IN p_notes TEXT
)
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;
    
    START TRANSACTION;
    
    INSERT INTO crm_leads (client_name, phone, industry, stage, employee_id, notes)
    VALUES (p_client_name, p_phone, p_industry, p_stage, p_employee_id, p_notes);
    
    COMMIT;
    
    SELECT LAST_INSERT_ID() as lead_id;
END //

-- إجراء لتحديث مرحلة العميل
CREATE PROCEDURE `UpdateLeadStage`(
    IN p_lead_id INT,
    IN p_new_stage ENUM('initial_contact','understanding_needs','proposal','followup','client_acquired'),
    IN p_employee_id INT
)
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;
    
    START TRANSACTION;
    
    -- التحقق من أن العميل ينتمي للموظف
    IF NOT EXISTS (SELECT 1 FROM crm_leads WHERE id = p_lead_id AND employee_id = p_employee_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'غير مسموح بتعديل هذا العميل';
    END IF;
    
    UPDATE crm_leads 
    SET stage = p_new_stage, updated_at = CURRENT_TIMESTAMP 
    WHERE id = p_lead_id;
    
    COMMIT;
    
    SELECT 'تم تحديث المرحلة بنجاح' as message;
END //

-- إجراء لجلب العملاء حسب الموظف
CREATE PROCEDURE `GetLeadsByEmployee`(
    IN p_employee_id INT
)
BEGIN
    SELECT * FROM v_crm_leads_with_employee 
    WHERE employee_id = p_employee_id 
    ORDER BY created_at DESC;
END //

-- إجراء لجلب قالب رسالة حسب المرحلة
CREATE PROCEDURE `GetMessageTemplate`(
    IN p_stage ENUM('initial_contact','understanding_needs','proposal','followup','client_acquired')
)
BEGIN
    SELECT message_content 
    FROM message_templates 
    WHERE stage = p_stage AND is_active = 1 
    ORDER BY created_at DESC 
    LIMIT 1;
END //

DELIMITER ;

-- إنشاء مؤشرات إضافية لتحسين الأداء
-- Additional indexes for performance optimization
CREATE INDEX idx_crm_leads_employee_stage ON crm_leads(employee_id, stage);
CREATE INDEX idx_crm_leads_phone ON crm_leads(phone);
CREATE INDEX idx_message_templates_stage_active ON message_templates(stage, is_active);

-- إنشاء مشغل لتسجيل تغييرات المراحل (اختياري)
-- Trigger to log stage changes (optional)
CREATE TABLE IF NOT EXISTS `crm_stage_history` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `lead_id` int(11) NOT NULL,
    `old_stage` enum('initial_contact','understanding_needs','proposal','followup','client_acquired') DEFAULT NULL,
    `new_stage` enum('initial_contact','understanding_needs','proposal','followup','client_acquired') NOT NULL,
    `changed_by` int(11) NOT NULL,
    `changed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_lead_id` (`lead_id`),
    KEY `idx_changed_at` (`changed_at`),
    CONSTRAINT `fk_stage_history_lead` FOREIGN KEY (`lead_id`) REFERENCES `crm_leads` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_stage_history_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='تاريخ تغييرات مراحل العملاء';

DELIMITER //

CREATE TRIGGER `tr_crm_stage_change` 
AFTER UPDATE ON `crm_leads`
FOR EACH ROW
BEGIN
    IF OLD.stage != NEW.stage THEN
        INSERT INTO crm_stage_history (lead_id, old_stage, new_stage, changed_by)
        VALUES (NEW.id, OLD.stage, NEW.stage, NEW.employee_id);
    END IF;
END //

DELIMITER ;

-- تعليقات ختامية
/*
هذا الملف يحتوي على:
1. جدول crm_leads لتخزين بيانات العملاء المحتملين
2. جدول message_templates لتخزين قوالب الرسائل الجاهزة
3. جدول crm_stage_history لتتبع تغييرات المراحل
4. فيوز لعرض البيانات مع التفاصيل
5. إجراءات مخزنة للعمليات الشائعة
6. مؤشرات لتحسين الأداء
7. مشغل لتسجيل تغييرات المراحل

لاستخدام هذا الملف:
1. تأكد من وجود جدول users
2. قم بتشغيل هذا الملف في قاعدة البيانات
3. تحقق من إنشاء الجداول والبيانات التجريبية
*/