# دليل تكامل قاعدة البيانات الموحدة
# Unified Database Integration Guide

## نظرة عامة | Overview

تم إنشاء ملف قاعدة البيانات الموحد `unified_database_schema.sql` الذي يجمع جميع الجداول والبنية من الملفات المختلفة في نظام سماحة المحاسبي.

## الملفات التي تم دمجها | Merged Files

1. **create_clients_table.sql** - جداول العملاء والمدفوعات
2. **update_employees_table.sql** - تحديثات جدول الموظفين الأساسية
3. **update_employees_table_new.sql** - التحديثات المتقدمة للموظفين
4. **database_setup.sql** - البنية الأساسية للنظام
5. **sql/create_crm_tables.sql** - جداول CRM وإدارة العلاقات
6. **sql/create_expenses_table.sql** - جداول المصروفات
7. **sql/create_notifications_table.sql** - جداول الإشعارات
8. **sql/create_references_table.sql** - جداول المراجع المهمة

## البنية الموحدة | Unified Structure

### الجداول الأساسية | Core Tables
- `users` - المستخدمين
- `employees` - الموظفين (محدث بجميع الأعمدة الجديدة)
- `services` - الخدمات
- `salary_history` - تاريخ الرواتب
- `salary_settings` - إعدادات الرواتب

### جداول العملاء | Client Tables
- `clients` - العملاء (موحد ومحسن)
- `client_payments` - مدفوعات العملاء
- `customers` - العملاء القديم (للتوافق)

### جداول CRM | CRM Tables
- `crm_leads` - العملاء المحتملين
- `message_templates` - قوالب الرسائل
- `crm_stage_history` - تاريخ تغييرات المراحل

### جداول المالية | Financial Tables
- `income` - الدخل
- `service_expenses` - مصروفات الخدمات
- `general_expenses` - المصروفات العامة
- `deductions` - الخصومات (محدث)
- `bonus_rules` - قواعد المكافآت (محدث)

### جداول المراجع والإشعارات | References & Notifications
- `important_references` - المراجع المهمة
- `notifications` - الإشعارات (موحد ومحسن)
- `activity_log` - سجل الأنشطة

### جداول إضافية | Additional Tables
- `products` - المنتجات
- `invoices` - الفواتير
- `invoice_items` - تفاصيل الفواتير

## التحسينات المطبقة | Applied Improvements

### 1. الفهارس المحسنة | Optimized Indexes
```sql
-- فهارس الأداء
INDEX `idx_user_notifications` (`target_user_id`, `is_read`, `is_deleted`)
INDEX `idx_unread_notifications` (`target_user_id`, `is_read`, `is_deleted`)
INDEX `idx_employee_salary` (`employee_id`, `effective_date`)
```

### 2. القيود الخارجية | Foreign Key Constraints
```sql
-- ضمان سلامة البيانات
CONSTRAINT `fk_clients_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`)
CONSTRAINT `fk_client_payments_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`)
CONSTRAINT `fk_crm_leads_employee` FOREIGN KEY (`employee_id`) REFERENCES `users` (`id`)
```

### 3. دعم اللغة العربية | Arabic Language Support
```sql
-- ترميز UTF8MB4 لدعم العربية
DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
```

## خطوات التطبيق | Implementation Steps

### 1. إعداد قاعدة البيانات | Database Setup
```bash
# إنشاء قاعدة بيانات جديدة
mysql -u root -p
CREATE DATABASE samaha_accounting CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE samaha_accounting;

# تشغيل الملف الموحد
source unified_database_schema.sql;
```

### 2. تحديث ملفات الاتصال | Update Connection Files
```php
// config/database.php
$host = 'localhost';
$dbname = 'samaha_accounting';
$username = 'your_username';
$password = 'your_password';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];
```

### 3. تحديث الاستعلامات | Update Queries

#### جدول العملاء الموحد | Unified Clients Table
```php
// استعلام العملاء الجديد
$sql = "SELECT c.*, s.name as service_name 
        FROM clients c 
        LEFT JOIN services s ON c.service_id = s.id 
        WHERE c.status = 'active'";

// إضافة عميل جديد
$sql = "INSERT INTO clients (name, phone, email, service_id, total_amount, service_start_date) 
        VALUES (?, ?, ?, ?, ?, ?)";
```

#### جدول الموظفين المحدث | Updated Employees Table
```php
// استعلام الموظفين مع الأعمدة الجديدة
$sql = "SELECT id, name, monthly_salary, weekly_salary, commission_type, 
               commission_value, position, profile_photo, description 
        FROM employees 
        WHERE is_active = 1";

// تحديث راتب موظف
$sql = "UPDATE employees 
        SET monthly_salary = ?, weekly_salary = ?, commission_value = ? 
        WHERE id = ?";
```

#### نظام CRM | CRM System
```php
// استعلام العملاء المحتملين
$sql = "SELECT l.*, u.name as employee_name 
        FROM crm_leads l 
        JOIN users u ON l.employee_id = u.id 
        WHERE l.stage = ?";

// إضافة عميل محتمل
$sql = "INSERT INTO crm_leads (client_name, phone, industry, stage, employee_id, notes) 
        VALUES (?, ?, ?, ?, ?, ?)";
```

#### نظام الإشعارات | Notifications System
```php
// استعلام الإشعارات غير المقروءة
$sql = "SELECT * FROM notifications 
        WHERE (target_user_id = ? OR target_user_id IS NULL) 
        AND is_read = 0 AND is_deleted = 0 
        ORDER BY created_at DESC";

// إضافة إشعار جديد
$sql = "INSERT INTO notifications (type, title, message, target_user_id, created_by) 
        VALUES (?, ?, ?, ?, ?)";
```

## التحقق من التكامل | Integration Verification

### 1. فحص الجداول | Table Verification
```sql
-- التحقق من إنشاء جميع الجداول
SHOW TABLES;

-- فحص بنية الجداول الرئيسية
DESCRIBE clients;
DESCRIBE employees;
DESCRIBE crm_leads;
DESCRIBE notifications;
```

### 2. فحص البيانات | Data Verification
```sql
-- التحقق من البيانات التجريبية
SELECT COUNT(*) FROM users;
SELECT COUNT(*) FROM employees;
SELECT COUNT(*) FROM clients;
SELECT COUNT(*) FROM services;
```

### 3. فحص القيود | Constraints Verification
```sql
-- فحص القيود الخارجية
SELECT 
    TABLE_NAME,
    COLUMN_NAME,
    CONSTRAINT_NAME,
    REFERENCED_TABLE_NAME,
    REFERENCED_COLUMN_NAME
FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
WHERE REFERENCED_TABLE_SCHEMA = 'samaha_accounting';
```

## تحديث صفحات النظام | System Pages Update

### 1. صفحة العملاء | Clients Page
```php
// تحديث استعلامات العملاء
// استخدام جدول clients الموحد بدلاً من customers
// إضافة حقول service_id, total_amount, total_paid
// دعم نظام المدفوعات الجديد
```

### 2. صفحة الموظفين | Employees Page
```php
// تحديث نموذج الموظفين
// إضافة حقول: monthly_salary, weekly_salary, commission_type
// إضافة حقول: commission_value, position, profile_photo, description
// دعم نظام تاريخ الرواتب
```

### 3. صفحة CRM | CRM Page
```php
// تطبيق نظام CRM الجديد
// استخدام جداول: crm_leads, message_templates, crm_stage_history
// دعم مراحل العملاء المختلفة
// نظام قوالب الرسائل
```

### 4. صفحة الإشعارات | Notifications Page
```php
// تطبيق نظام الإشعارات الموحد
// دعم أنواع الإشعارات المختلفة
// نظام القراءة والمشاهدة
// إشعارات مستهدفة ومجمعة
```

### 5. صفحة المصروفات | Expenses Page
```php
// دعم نوعين من المصروفات
// service_expenses - مرتبطة بالدخل
// general_expenses - مصروفات عامة
// تقارير مصروفات محسنة
```

## الأمان والأداء | Security & Performance

### 1. الأمان | Security
- استخدام Prepared Statements
- تشفير كلمات المرور
- التحقق من صحة البيانات
- حماية من SQL Injection

### 2. الأداء | Performance
- فهارس محسنة للاستعلامات الشائعة
- تحسين استعلامات JOIN
- استخدام LIMIT في الاستعلامات الكبيرة
- تخزين مؤقت للبيانات المتكررة

## الصيانة والتطوير | Maintenance & Development

### 1. النسخ الاحتياطي | Backup
```bash
# نسخ احتياطي يومي
mysqldump -u username -p samaha_accounting > backup_$(date +%Y%m%d).sql
```

### 2. المراقبة | Monitoring
```sql
-- مراقبة الأداء
SHOW PROCESSLIST;
SHOW STATUS LIKE 'Slow_queries';
SHOW STATUS LIKE 'Connections';
```

### 3. التحديثات المستقبلية | Future Updates
- إضافة جداول جديدة حسب الحاجة
- تحسين الفهارس بناءً على الاستخدام
- تطوير Views للاستعلامات المعقدة
- إضافة Stored Procedures للعمليات المتكررة

## الخلاصة | Summary

تم إنشاء قاعدة بيانات موحدة وشاملة تجمع جميع الجداول والبنية من الملفات المختلفة مع التحسينات التالية:

✅ **دمج شامل** لجميع الجداول من الملفات المختلفة
✅ **تحسين الأداء** بفهارس محسنة وقيود خارجية
✅ **دعم اللغة العربية** بترميز UTF8MB4
✅ **بيانات تجريبية** شاملة لاختبار النظام
✅ **توثيق كامل** لكيفية التطبيق والاستخدام
✅ **توافق مع النظام الحالي** مع دعم التطوير المستقبلي

يمكن الآن استخدام الملف `unified_database_schema.sql` كأساس موحد لجميع صفحات النظام مع ضمان التكامل والأداء الأمثل.