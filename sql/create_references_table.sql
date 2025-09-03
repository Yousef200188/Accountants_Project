-- Create Important References Table
-- This table stores bank accounts, important links, and portfolio links

CREATE TABLE IF NOT EXISTS important_references (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reference_type ENUM('bank_account', 'important_link', 'portfolio_link') NOT NULL,
    title VARCHAR(255) NOT NULL,
    value TEXT NOT NULL,
    description TEXT,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_reference_type (reference_type),
    INDEX idx_created_by (created_by),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (created_by) REFERENCES employees(id) ON DELETE CASCADE
);

-- Insert sample data for demonstration
INSERT INTO important_references (reference_type, title, value, description, created_by) VALUES
('bank_account', 'البنك الأهلي السعودي', '1234567890123456', 'الحساب الرئيسي للشركة', 1),
('bank_account', 'فودافون كاش', '01012345678', 'محفظة إلكترونية للمدفوعات السريعة', 1),
('bank_account', 'PayPal', 'company@samaha.com', 'حساب PayPal للمدفوعات الدولية', 1),
('important_link', 'موقع الشركة الرسمي', 'https://samaha-accounting.com', 'الموقع الرسمي لشركة سماحة المحاسبي', 1),
('important_link', 'خدمة تصميم المواقع', 'https://samaha-webdesign.com', 'خدمة تصميم وتطوير المواقع الإلكترونية', 1),
('important_link', 'نظام إدارة العملاء', 'https://crm.samaha.com', 'نظام إدارة علاقات العملاء', 1),
('portfolio_link', 'موقع شركة التقنية المتقدمة', 'https://advanced-tech.com', 'موقع إلكتروني متكامل لشركة تقنية', 1),
('portfolio_link', 'متجر الأزياء الإلكتروني', 'https://fashion-store.com', 'متجر إلكتروني للأزياء والموضة', 1),
('portfolio_link', 'موقع العيادة الطبية', 'https://medical-clinic.com', 'موقع حجز مواعيد وإدارة عيادة طبية', 1),
('portfolio_link', 'نظام إدارة المدارس', 'https://school-management.com', 'نظام شامل لإدارة المدارس والطلاب', 1);

-- Create view for easy reference retrieval
CREATE OR REPLACE VIEW v_references_with_creator AS
SELECT 
    r.*,
    e.name as creator_name,
    e.role as creator_role
FROM important_references r
LEFT JOIN employees e ON r.created_by = e.id
ORDER BY r.reference_type, r.created_at DESC;

-- Create stored procedure for adding new reference
DELIMITER //
CREATE PROCEDURE AddImportantReference(
    IN p_reference_type VARCHAR(50),
    IN p_title VARCHAR(255),
    IN p_value TEXT,
    IN p_description TEXT,
    IN p_created_by INT
)
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;
    
    START TRANSACTION;
    
    -- Validate reference type
    IF p_reference_type NOT IN ('bank_account', 'important_link', 'portfolio_link') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid reference type';
    END IF;
    
    -- Validate required fields
    IF p_title IS NULL OR p_title = '' OR p_value IS NULL OR p_value = '' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Title and value are required';
    END IF;
    
    -- Insert the reference
    INSERT INTO important_references (reference_type, title, value, description, created_by)
    VALUES (p_reference_type, p_title, p_value, p_description, p_created_by);
    
    COMMIT;
    
    SELECT LAST_INSERT_ID() as reference_id;
END //
DELIMITER ;

-- Create stored procedure for getting references by type
DELIMITER //
CREATE PROCEDURE GetReferencesByType(
    IN p_reference_type VARCHAR(50)
)
BEGIN
    IF p_reference_type IS NULL OR p_reference_type = '' THEN
        SELECT * FROM v_references_with_creator;
    ELSE
        SELECT * FROM v_references_with_creator 
        WHERE reference_type = p_reference_type;
    END IF;
END //
DELIMITER ;

-- Create stored procedure for deleting reference
DELIMITER //
CREATE PROCEDURE DeleteImportantReference(
    IN p_reference_id INT,
    IN p_user_id INT,
    IN p_user_role VARCHAR(50)
)
BEGIN
    DECLARE v_count INT DEFAULT 0;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;
    
    START TRANSACTION;
    
    -- Check if user has permission (only admin can delete)
    IF p_user_role != 'admin' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Only administrators can delete references';
    END IF;
    
    -- Check if reference exists
    SELECT COUNT(*) INTO v_count FROM important_references WHERE id = p_reference_id;
    
    IF v_count = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Reference not found';
    END IF;
    
    -- Delete the reference
    DELETE FROM important_references WHERE id = p_reference_id;
    
    COMMIT;
    
    SELECT ROW_COUNT() as affected_rows;
END //
DELIMITER ;

-- Create indexes for better performance
CREATE INDEX idx_references_type_created ON important_references(reference_type, created_at DESC);
CREATE INDEX idx_references_title ON important_references(title);

-- Grant necessary permissions
-- GRANT SELECT, INSERT, UPDATE, DELETE ON important_references TO 'samaha_user'@'localhost';
-- GRANT EXECUTE ON PROCEDURE AddImportantReference TO 'samaha_user'@'localhost';
-- GRANT EXECUTE ON PROCEDURE GetReferencesByType TO 'samaha_user'@'localhost';
-- GRANT EXECUTE ON PROCEDURE DeleteImportantReference TO 'samaha_user'@'localhost';

-- Add comments for documentation
ALTER TABLE important_references COMMENT = 'Stores important references including bank accounts, links, and portfolio items';
ALTER TABLE important_references MODIFY COLUMN reference_type ENUM('bank_account', 'important_link', 'portfolio_link') NOT NULL COMMENT 'Type of reference: bank_account, important_link, or portfolio_link';
ALTER TABLE important_references MODIFY COLUMN title VARCHAR(255) NOT NULL COMMENT 'Display title for the reference';
ALTER TABLE important_references MODIFY COLUMN value TEXT NOT NULL COMMENT 'The actual value (account number, URL, etc.)';
ALTER TABLE important_references MODIFY COLUMN description TEXT COMMENT 'Optional description or additional information';
ALTER TABLE important_references MODIFY COLUMN created_by INT NOT NULL COMMENT 'ID of the employee who created this reference';

-- Create trigger to log reference changes (optional)
DELIMITER //
CREATE TRIGGER tr_references_audit
AFTER INSERT ON important_references
FOR EACH ROW
BEGIN
    -- Log the creation of new reference
    INSERT INTO activity_log (user_id, action, table_name, record_id, details, created_at)
    VALUES (NEW.created_by, 'CREATE', 'important_references', NEW.id, 
            CONCAT('Added new ', NEW.reference_type, ': ', NEW.title), NOW());
END //
DELIMITER ;

-- Note: Make sure the activity_log table exists or remove the trigger if not needed