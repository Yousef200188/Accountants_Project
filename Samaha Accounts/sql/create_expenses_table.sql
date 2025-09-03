-- إنشاء جدول المصروفات المتعلقة بالخدمات
CREATE TABLE IF NOT EXISTS service_expenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    income_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (income_id) REFERENCES income(id) ON DELETE CASCADE,
    INDEX idx_income_id (income_id),
    INDEX idx_date (date)
);

-- إنشاء جدول المصروفات العامة
CREATE TABLE IF NOT EXISTS general_expenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reason VARCHAR(255) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_date (date),
    INDEX idx_reason (reason)
);

-- إدراج بيانات تجريبية للمصروفات العامة
INSERT INTO general_expenses (reason, amount, date) VALUES
('أدوات مكتبية', 150.00, '2024-01-15 10:30:00'),
('فواتير كهرباء', 450.00, '2024-01-20 14:15:00'),
('صيانة أجهزة', 300.00, '2024-01-25 09:45:00'),
('مواد تنظيف', 80.00, '2024-02-01 11:20:00'),
('اشتراك إنترنت', 200.00, '2024-02-05 16:30:00'),
('وقود سيارات', 350.00, '2024-02-10 08:15:00'),
('مستلزمات طبية', 120.00, '2024-02-15 13:45:00'),
('رسوم حكومية', 500.00, '2024-02-20 10:00:00'),
('تدريب موظفين', 800.00, '2024-02-25 15:30:00'),
('إعلانات وتسويق', 600.00, '2024-03-01 12:00:00');

-- إدراج بيانات تجريبية لمصروفات الخدمات
INSERT INTO service_expenses (income_id, amount, notes) 
SELECT 
    i.id,
    ROUND(i.amount * (0.1 + RAND() * 0.3), 2) as expense_amount,
    CONCAT('مصروفات خدمة ', i.service_name) as notes
FROM income i 
WHERE RAND() < 0.6  -- 60% من الخدمات لها مصروفات
LIMIT 15;

-- إنشاء view لعرض المصروفات الإجمالية
CREATE OR REPLACE VIEW expenses_summary AS
SELECT 
    DATE(date) as expense_date,
    YEAR(date) as year,
    MONTH(date) as month,
    WEEK(date, 1) as week,
    'service' as expense_type,
    SUM(amount) as total_amount,
    COUNT(*) as expense_count
FROM service_expenses
GROUP BY DATE(date), expense_type

UNION ALL

SELECT 
    DATE(date) as expense_date,
    YEAR(date) as year,
    MONTH(date) as month,
    WEEK(date, 1) as week,
    'general' as expense_type,
    SUM(amount) as total_amount,
    COUNT(*) as expense_count
FROM general_expenses
GROUP BY DATE(date), expense_type;

-- إنشاء view للمصروفات الأسبوعية (للربط مع صفحة العرض المالي)
CREATE OR REPLACE VIEW weekly_expenses AS
SELECT 
    YEAR(date) as year,
    MONTH(date) as month,
    WEEK(date, 1) as week,
    SUM(CASE WHEN expense_type = 'service' THEN total_amount ELSE 0 END) as service_expenses,
    SUM(CASE WHEN expense_type = 'general' THEN total_amount ELSE 0 END) as general_expenses,
    SUM(total_amount) as total_expenses
FROM expenses_summary
GROUP BY YEAR(date), MONTH(date), WEEK(date, 1)
ORDER BY year DESC, month DESC, week DESC;

-- إنشاء trigger لتحديث إحصائيات المصروفات
DELIMITER //

CREATE TRIGGER update_expense_stats_after_service_insert
AFTER INSERT ON service_expenses
FOR EACH ROW
BEGIN
    -- يمكن إضافة منطق لتحديث إحصائيات إضافية هنا
    UPDATE income 
    SET notes = CONCAT(COALESCE(notes, ''), ' - تم إدخال مصروف بقيمة ', NEW.amount)
    WHERE id = NEW.income_id;
END//

CREATE TRIGGER update_expense_stats_after_general_insert
AFTER INSERT ON general_expenses
FOR EACH ROW
BEGIN
    -- يمكن إضافة منطق لتحديث إحصائيات إضافية هنا
    INSERT INTO activity_log (action, description, created_at) 
    VALUES ('expense_added', CONCAT('تم إضافة مصروف عام: ', NEW.reason, ' بقيمة ', NEW.amount), NOW())
    ON DUPLICATE KEY UPDATE created_at = NOW();
END//

DELIMITER ;

-- إنشاء جدول سجل الأنشطة (إذا لم يكن موجوداً)
CREATE TABLE IF NOT EXISTS activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_action (action),
    INDEX idx_created_at (created_at)
);

-- إنشاء stored procedure لحساب إجمالي المصروفات لفترة معينة
DELIMITER //

CREATE PROCEDURE GetExpensesByPeriod(
    IN p_year INT,
    IN p_month INT,
    IN p_week INT
)
BEGIN
    DECLARE total_service_expenses DECIMAL(10,2) DEFAULT 0;
    DECLARE total_general_expenses DECIMAL(10,2) DEFAULT 0;
    DECLARE total_expenses DECIMAL(10,2) DEFAULT 0;
    
    -- حساب مصروفات الخدمات
    SELECT COALESCE(SUM(amount), 0) INTO total_service_expenses
    FROM service_expenses
    WHERE YEAR(date) = p_year 
    AND (p_month IS NULL OR MONTH(date) = p_month)
    AND (p_week IS NULL OR WEEK(date, 1) = p_week);
    
    -- حساب المصروفات العامة
    SELECT COALESCE(SUM(amount), 0) INTO total_general_expenses
    FROM general_expenses
    WHERE YEAR(date) = p_year 
    AND (p_month IS NULL OR MONTH(date) = p_month)
    AND (p_week IS NULL OR WEEK(date, 1) = p_week);
    
    SET total_expenses = total_service_expenses + total_general_expenses;
    
    SELECT 
        total_service_expenses as service_expenses,
        total_general_expenses as general_expenses,
        total_expenses as total_expenses;
END//

-- إنشاء stored procedure لإضافة مصروف خدمة
CREATE PROCEDURE AddServiceExpense(
    IN p_income_id INT,
    IN p_amount DECIMAL(10,2),
    IN p_notes TEXT
)
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;
    
    START TRANSACTION;
    
    -- التحقق من وجود الدخل
    IF NOT EXISTS (SELECT 1 FROM income WHERE id = p_income_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'معرف الدخل غير موجود';
    END IF;
    
    -- التحقق من عدم وجود مصروف مسبق لنفس الدخل
    IF EXISTS (SELECT 1 FROM service_expenses WHERE income_id = p_income_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'تم إدخال مصروف لهذه الخدمة مسبقاً';
    END IF;
    
    -- إدراج المصروف
    INSERT INTO service_expenses (income_id, amount, notes)
    VALUES (p_income_id, p_amount, p_notes);
    
    COMMIT;
    
    SELECT 'تم إضافة مصروف الخدمة بنجاح' as message;
END//

DELIMITER ;

-- إنشاء function لحساب نسبة المصروفات من الدخل
DELIMITER //

CREATE FUNCTION CalculateExpenseRatio(
    p_year INT,
    p_month INT
) RETURNS DECIMAL(5,2)
READS SQL DATA
DETERMINISTIC
BEGIN
    DECLARE total_income DECIMAL(10,2) DEFAULT 0;
    DECLARE total_expenses DECIMAL(10,2) DEFAULT 0;
    DECLARE expense_ratio DECIMAL(5,2) DEFAULT 0;
    
    -- حساب إجمالي الدخل
    SELECT COALESCE(SUM(amount), 0) INTO total_income
    FROM income
    WHERE YEAR(date) = p_year AND MONTH(date) = p_month;
    
    -- حساب إجمالي المصروفات
    SELECT COALESCE(SUM(amount), 0) INTO total_expenses
    FROM (
        SELECT amount FROM service_expenses 
        WHERE YEAR(date) = p_year AND MONTH(date) = p_month
        UNION ALL
        SELECT amount FROM general_expenses 
        WHERE YEAR(date) = p_year AND MONTH(date) = p_month
    ) as all_expenses;
    
    -- حساب النسبة
    IF total_income > 0 THEN
        SET expense_ratio = (total_expenses / total_income) * 100;
    END IF;
    
    RETURN expense_ratio;
END//

DELIMITER ;

-- إنشاء indexes إضافية لتحسين الأداء
CREATE INDEX idx_service_expenses_date_amount ON service_expenses(date, amount);
CREATE INDEX idx_general_expenses_date_amount ON general_expenses(date, amount);
CREATE INDEX idx_service_expenses_year_month ON service_expenses(YEAR(date), MONTH(date));
CREATE INDEX idx_general_expenses_year_month ON general_expenses(YEAR(date), MONTH(date));

-- عرض ملخص الجداول المنشأة
SELECT 'تم إنشاء جداول المصروفات بنجاح' as status;
SELECT 'service_expenses' as table_name, COUNT(*) as record_count FROM service_expenses
UNION ALL
SELECT 'general_expenses' as table_name, COUNT(*) as record_count FROM general_expenses;