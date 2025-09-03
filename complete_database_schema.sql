-- ===================================================
-- نظام سماحة المحاسبي - قاعدة البيانات الشاملة والنهائية
-- Complete Database Schema - All Required Tables Only
-- تم إنشاؤه بناءً على الاستخدام الفعلي في جميع الصفحات
-- ===================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";

-- ===================================================
-- 1. جدول المستخدمين (Users)
-- مستخدم في: index.php, employee-dashboard.php, admin-dashboard.php
-- ===================================================
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `username` varchar(100) NOT NULL UNIQUE,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','employee') NOT NULL DEFAULT 'employee',
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `profile_photo` varchar(255) DEFAULT NULL,
  `business_name` varchar(255) DEFAULT NULL,
  `display_name` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_username` (`username`),
  INDEX `idx_role` (`role`),
  INDEX `idx_email` (`email`),
  INDEX `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- 2. جدول الموظفين (Employees)
-- مستخدم في: employee-management.php, employee-accounts.php, salaries-management.php
-- ===================================================
CREATE TABLE IF NOT EXISTS `employees` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `username` varchar(100) NOT NULL UNIQUE,
  `password` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `role` varchar(100) DEFAULT 'employee',
  `salary` decimal(10,2) NOT NULL DEFAULT 0.00,
  `monthly_salary` decimal(10,2) DEFAULT 0.00,
  `weekly_salary` decimal(10,2) DEFAULT 0.00,
  `commission` decimal(5,2) NOT NULL DEFAULT 0.00,
  `commission_type` enum('percentage','fixed_amount','none') DEFAULT 'percentage',
  `commission_value` decimal(10,2) DEFAULT 0.00,
  `position` varchar(100) DEFAULT 'موظف',
  `profile_photo` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `is_account_manager` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `bonus_threshold` decimal(10,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_username` (`username`),
  INDEX `idx_email` (`email`),
  INDEX `idx_role` (`role`),
  INDEX `idx_name` (`name`),
  INDEX `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- 3. جدول الخدمات (Services)
-- مستخدم في: services-management.php, add-new-income.php, income-log.php
-- ===================================================
CREATE TABLE IF NOT EXISTS `services` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) DEFAULT 0.00,
  `icon_path` varchar(255) DEFAULT NULL,
  `color` varchar(7) DEFAULT '#8B5CF6',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_name` (`name`),
  INDEX `idx_price` (`price`),
  INDEX `idx_active` (`is_active`),
  INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- 4. جدول العملاء (Clients)
-- مستخدم في: clients-management.php, add-new-income.php
-- ===================================================
CREATE TABLE IF NOT EXISTS `clients` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `business_name` varchar(255) DEFAULT NULL,
  `service_id` int(11) DEFAULT NULL,
  `total_amount` decimal(10,2) DEFAULT 0.00,
  `total_paid` decimal(10,2) DEFAULT 0.00,
  `service_start_date` date DEFAULT NULL,
  `service_end_date` date DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_service_id` (`service_id`),
  INDEX `idx_status` (`status`),
  INDEX `idx_name` (`name`),
  INDEX `idx_phone` (`phone`),
  INDEX `idx_email` (`email`),
  FOREIGN KEY (`service_id`) REFERENCES `services`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- 5. جدول الدخل (Income)
-- مستخدم في: add-new-income.php, income-log.php, admin-dashboard.php, employee-dashboard.php
-- ===================================================
CREATE TABLE IF NOT EXISTS `income` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `service_id` int(11) DEFAULT NULL,
  `client_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `total_amount` decimal(10,2) DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `date` date DEFAULT NULL,
  `income_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_employee_id` (`employee_id`),
  INDEX `idx_service_id` (`service_id`),
  INDEX `idx_client_id` (`client_id`),
  INDEX `idx_income_date` (`income_date`),
  INDEX `idx_date` (`date`),
  INDEX `idx_amount` (`amount`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`employee_id`) REFERENCES `employees`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`service_id`) REFERENCES `services`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`client_id`) REFERENCES `clients`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- 6. جدول المصروفات العامة (General Expenses)
-- مستخدم في: expenses-management.php, admin-dashboard.php
-- ===================================================
CREATE TABLE IF NOT EXISTS `general_expenses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `reason` varchar(255) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `notes` text DEFAULT NULL,
  `date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_date` (`date`),
  INDEX `idx_reason` (`reason`),
  INDEX `idx_amount` (`amount`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- 7. جدول مصروفات الخدمات (Service Expenses)
-- مستخدم في: expenses-management.php
-- ===================================================
CREATE TABLE IF NOT EXISTS `service_expenses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `income_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_income_id` (`income_id`),
  INDEX `idx_date` (`date`),
  INDEX `idx_amount` (`amount`),
  FOREIGN KEY (`income_id`) REFERENCES `income`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- 8. جدول المصروفات الموحد (Expenses) - للتوافق
-- مستخدم في: admin-dashboard.php, weekly-financial-overview.php
-- ===================================================
CREATE TABLE IF NOT EXISTS `expenses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `description` varchar(255) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `category` varchar(100) DEFAULT 'عام',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_date` (`date`),
  INDEX `idx_category` (`category`),
  INDEX `idx_amount` (`amount`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- 9. جدول الخصومات (Deductions)
-- مستخدم في: deductions-management.php, employee-accounts.php
-- ===================================================
CREATE TABLE IF NOT EXISTS `deductions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `reason` varchar(255) NOT NULL,
  `date` date NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_employee_id` (`employee_id`),
  INDEX `idx_date` (`date`),
  INDEX `idx_amount` (`amount`),
  FOREIGN KEY (`employee_id`) REFERENCES `employees`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- 10. جدول قواعد المكافآت (Bonus Rules)
-- مستخدم في: salaries-management.php, employee-accounts.php
-- ===================================================
CREATE TABLE IF NOT EXISTS `bonus_rules` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) NOT NULL,
  `rule_name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `rule_type` enum('percentage','fixed_amount','target_based') NOT NULL DEFAULT 'percentage',
  `rule_value` decimal(10,2) NOT NULL,
  `condition_type` enum('sales_target','performance','attendance','none') DEFAULT 'none',
  `condition_value` decimal(10,2) DEFAULT 0.00,
  `bonus_percentage` decimal(5,2) DEFAULT 0.00,
  `max_bonus_amount` decimal(10,2) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_employee_id` (`employee_id`),
  INDEX `idx_active` (`is_active`),
  INDEX `idx_rule_type` (`rule_type`),
  FOREIGN KEY (`employee_id`) REFERENCES `employees`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- 11. جدول الرسائل الجاهزة (Ready Messages)
-- مستخدم في: ready-messages.php
-- ===================================================
CREATE TABLE IF NOT EXISTS `ready_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `stage` enum('data_collection','needs_understanding','proposal','negotiation','closing','follow_up') NOT NULL,
  `message_title` varchar(255) NOT NULL,
  `message_content` text NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `category` varchar(100) DEFAULT 'عام',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_stage` (`stage`),
  INDEX `idx_category` (`category`),
  INDEX `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- 12. جدول المراجع المهمة (Important References)
-- مستخدم في: important-references.php
-- ===================================================
CREATE TABLE IF NOT EXISTS `references` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` enum('bank_account','website','service_link','document','important_link','portfolio_link','contact') NOT NULL,
  `reference_type` enum('bank_account','important_link','portfolio_link','document','contact') DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `content` text DEFAULT NULL,
  `value` text NOT NULL,
  `description` text DEFAULT NULL,
  `url` varchar(500) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_type` (`type`),
  INDEX `idx_reference_type` (`reference_type`),
  INDEX `idx_active` (`is_active`),
  INDEX `idx_created_by` (`created_by`),
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- 13. جدول العملاء المحتملين CRM (CRM Leads)
-- مستخدم في: crm-kanban.php
-- ===================================================
CREATE TABLE IF NOT EXISTS `crm_leads` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `client_name` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `industry` varchar(100) DEFAULT NULL,
  `stage` enum('data_collection','needs_understanding','proposal','negotiation','closing','client_acquired') NOT NULL DEFAULT 'data_collection',
  `employee_id` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_stage` (`stage`),
  INDEX `idx_employee_id` (`employee_id`),
  INDEX `idx_phone` (`phone`),
  INDEX `idx_email` (`email`),
  INDEX `idx_client_name` (`client_name`),
  FOREIGN KEY (`employee_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- 14. جدول الإشعارات (Notifications)
-- مستخدم في: notifications-handler.php
-- ===================================================
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(50) NOT NULL DEFAULT 'info',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_read` (`is_read`),
  INDEX `idx_type` (`type`),
  INDEX `idx_created_at` (`created_at`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- إدراج البيانات الأساسية
-- ===================================================

-- إدراج المستخدمين الافتراضيين
INSERT IGNORE INTO `users` (`id`, `name`, `username`, `password`, `role`, `email`, `phone`, `profile_photo`, `business_name`, `display_name`) VALUES
(1, 'المدير العام', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'admin@samaha.com', '+966501234567', 'uploads/profiles/admin_avatar.svg', 'شركة سماحة المحاسبي', 'المدير العام'),
(2, 'أحمد محمد علي', 'ahmed_employee', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', 'ahmed.employee@samaha.com', '+966512345678', 'uploads/profiles/default-avatar.png', 'شركة سماحة المحاسبي', 'أحمد - موظف مبيعات'),
(3, 'فاطمة أحمد حسن', 'fatma_employee', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', 'fatma.employee@samaha.com', '+966523456789', 'uploads/profiles/default-avatar.png', 'شركة سماحة المحاسبي', 'فاطمة - موظفة مبيعات');

-- إدراج الموظفين في جدول الموظفين
INSERT IGNORE INTO `employees` (`id`, `name`, `username`, `password`, `email`, `role`, `position`, `profile_photo`, `description`, `is_account_manager`, `salary`, `monthly_salary`, `weekly_salary`, `commission`, `commission_type`, `commission_value`) VALUES
(1, 'المدير العام', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@samaha.com', 'admin', 'مدير عام', 'uploads/profiles/admin_avatar.svg', 'مدير عام مسؤول عن الإشراف على جميع العمليات', 1, 0.00, 0.00, 0.00, 0.00, 'none', 0.00),
(2, 'أحمد محمد علي', 'ahmed_employee', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ahmed.employee@samaha.com', 'employee', 'موظف مبيعات', 'uploads/profiles/default-avatar.png', 'موظف مبيعات مسؤول عن تطوير الأعمال', 1, 8000.00, 8000.00, 2000.00, 5.00, 'percentage', 5.00),
(3, 'فاطمة أحمد حسن', 'fatma_employee', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'fatma.employee@samaha.com', 'employee', 'موظفة مبيعات', 'uploads/profiles/default-avatar.png', 'موظفة مبيعات متخصصة في خدمات المحاسبة والضرائب', 0, 5000.00, 5000.00, 1250.00, 3.00, 'percentage', 3.00);


ALTER TABLE deductions
DROP COLUMN date;

ALTER TABLE deductions
CHANGE COLUMN notes deduction_type ENUM('absence', 'general') NULL;

ALTER TABLE crm_leads
MODIFY COLUMN stage ENUM('initial_contact', 'understanding_needs', 'proposal', 'followup', 'client_acquired');

ALTER TABLE income
ADD COLUMN payment_details JSON;

ALTER TABLE income
ADD COLUMN status varchar(100);

-- ===================================================
-- تحديثات وإصلاحات
-- ===================================================

-- تحديث المبالغ الإجمالية في جدول الدخل
UPDATE `income` SET `total_amount` = `amount` WHERE `total_amount` = 0 OR `total_amount` IS NULL;

-- ===================================================
-- تفعيل القيود الخارجية
-- ===================================================
SET FOREIGN_KEY_CHECKS = 1;
COMMIT;

-- ===================================================
-- ملاحظات مهمة:
-- ===================================================
-- 1. هذا الملف يحتوي على جميع الجداول المستخدمة فعلياً في النظام
-- 2. تم حذف الجداول غير المستخدمة مثل: customers, products, invoices
-- 3. تم دمج الجداول المتشابهة وتوحيد البنية
-- 4. كلمة مرور المدير الافتراضية: password
-- 5. تأكد من إنشاء المجلدات: uploads/profiles/, uploads/services/
-- 6. جميع الجداول محسنة للأداء مع الفهارس المناسبة
-- 7. يدعم اللغة العربية بالكامل مع UTF8MB4
-- ===================================================

-- الجداول المتضمنة:
-- users, employees, services, clients, income
-- general_expenses, expenses, deductions, bonus_rules
-- ready_messages, references, crm_leads, notifications
-- ===================================================


ALTER TABLE services ADD COLUMN expense_id INT NULL;

DROP TABLE `service_expenses`;

ALTER TABLE services
DROP COLUMN expense_id;

ALTER TABLE expenses
ADD COLUMN service_id BIGINT UNSIGNED NULL AFTER id;

ALTER TABLE expenses 
CHANGE service_id income_id BIGINT UNSIGNED NULL;
