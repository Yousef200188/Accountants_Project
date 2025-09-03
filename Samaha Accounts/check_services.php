<?php
require_once 'config/database.php';

try {
    $pdo = getConnection();
    
    // Check services table structure
    echo "Services table structure:\n";
    $stmt = $pdo->query('DESCRIBE services');
    while($row = $stmt->fetch()) {
        echo $row['Field'] . ' - ' . $row['Type'] . ' - ' . $row['Null'] . ' - ' . $row['Default'] . "\n";
    }
    
    echo "\n\nCurrent services:\n";
    $stmt = $pdo->query('SELECT * FROM services');
    while($row = $stmt->fetch()) {
        echo "ID: " . $row['id'] . ", Name: " . $row['name'] . ", Icon: " . $row['icon_path'] . "\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>