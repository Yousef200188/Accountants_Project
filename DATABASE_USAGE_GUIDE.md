# دليل استخدام قاعدة البيانات الشاملة
## Complete Database Usage Guide

## 📋 الملف الرئيسي
**استخدم فقط:** `complete_database_schema.sql`

هذا هو الملف الوحيد الذي تحتاجه لإنشاء قاعدة البيانات كاملة.

## 🗂️ الجداول المتضمنة (14 جدول)

### الجداول الأساسية:
1. **`users`** - المستخدمين (مدراء وموظفين)
2. **`employees`** - بيانات الموظفين التفصيلية
3. **`services`** - الخدمات المقدمة
4. **`clients`** - العملاء
5. **`income`** - الدخل والإيرادات

### جداول المصروفات:
6. **`general_expenses`** - المصروفات العامة
7. **`service_expenses`** - مصروفات الخدمات
8. **`expenses`** - المصروفات الموحدة
9. **`deductions`** - خصومات الموظفين

### جداول الإدارة:
10. **`bonus_rules`** - قواعد المكافآت
11. **`ready_messages`** - الرسائل الجاهزة لـ CRM
12. **`references`** - المراجع المهمة
13. **`crm_leads`** - العملاء المحتملين
14. **`notifications`** - الإشعارات

## 🚀 خطوات التطبيق

### 1. حذف قاعدة البيانات الحالية
```sql
DROP DATABASE IF EXISTS business_management;
```

### 2. إنشاء قاعدة بيانات جديدة
```sql
CREATE DATABASE business_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE business_management;
```

### 3. تشغيل الملف الشامل
- افتح `complete_database_schema.sql` في phpMyAdmin
- أو شغل الأمر: `mysql -u username -p business_management < complete_database_schema.sql`
- أو ادخل على: `http://localhost:8000/complete_database_schema.php` (إذا نسخت المحتوى في ملف PHP)

## 🔐 بيانات الدخول الافتراضية
- **اسم المستخدم:** `admin`
- **كلمة المرور:** `password`

## 📁 المجلدات المطلوبة
تأكد من وجود هذه المجلدات:
```
uploads/
├── profiles/
├── services/
└── icons/
```

## ❌ الملفات التي يمكن حذفها

### ملفات SQL قديمة (غير مطلوبة):
- `final_database_schema.sql`
- `database_fixes.sql`
- `add_sample_users.sql`
- `sql/create_crm_tables.sql`
- `sql/create_expenses_table.sql`
- `sql/create_notifications_table.sql`
- `sql/create_references_table.sql`

### ملفات التوثيق القديمة:
- `DATABASE_INTEGRATION_GUIDE.md`
- `README_DATABASE_FIXES.md`
- `README_DEPLOYMENT.md` (الأجزاء المتعلقة بقاعدة البيانات)

## ✅ الصفحات المتصلة بقاعدة البيانات

جميع هذه الصفحات تعمل مع قاعدة البيانات الجديدة:

### صفحات المستخدمين:
- `index.php` - صفحة تسجيل الدخول
- `admin-dashboard.php` - لوحة تحكم المدير
- `employee-dashboard.php` - لوحة تحكم الموظف

### إدارة البيانات:
- `employee-management.php` - إدارة الموظفين
- `services-management.php` - إدارة الخدمات
- `clients-management.php` - إدارة العملاء

### المالية:
- `add-new-income.php` - إضافة دخل جديد
- `income-log.php` - سجل الدخل
- `expenses-management.php` - إدارة المصروفات
- `salaries-management.php` - إدارة الرواتب
- `deductions-management.php` - إدارة الخصومات
- `employee-accounts.php` - حسابات الموظفين
- `weekly-financial-overview.php` - النظرة المالية الأسبوعية

### CRM والتواصل:
- `crm-kanban.php` - نظام CRM
- `ready-messages.php` - الرسائل الجاهزة
- `important-references.php` - المراجع المهمة

## 🔧 الميزات المحسنة

### الأداء:
- فهارس محسنة لجميع الجداول
- استخدام InnoDB لضمان سلامة البيانات
- دعم UTF8MB4 للغة العربية

### الأمان:
- قيود المفاتيح الخارجية
- تشفير كلمات المرور
- التحقق من صحة البيانات

### التوافق:
- يعمل مع جميع الصفحات الموجودة
- لا يتطلب تعديل أي كود PHP
- متوافق مع إصدارات MySQL/MariaDB الحديثة

## 🚨 تحذيرات مهمة

1. **احفظ نسخة احتياطية** من بياناتك قبل التطبيق
2. **لا تستخدم** الملفات القديمة مع الملف الجديد
3. **تأكد** من صلاحيات الكتابة على مجلد uploads
4. **اختبر** جميع الصفحات بعد التطبيق

## 📞 الدعم
إذا واجهت أي مشاكل، تأكد من:
- إعدادات الاتصال في `config/database.php`
- صلاحيات قاعدة البيانات
- إصدار MySQL/MariaDB

---
**ملاحظة:** هذا الملف يحل محل جميع ملفات قاعدة البيانات السابقة ويضمن عمل النظام بكفاءة عالية.