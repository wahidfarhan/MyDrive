<?php
$db_file = __DIR__ . '/database.db';
try {
    $pdo = new PDO("sqlite:" . $db_file);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("ALTER TABLE users ADD COLUMN is_admin INTEGER DEFAULT 0");
    echo "Column added successfully\n";
    
    // Set the first user as admin for testing
    $pdo->exec("UPDATE users SET is_admin = 1 WHERE id = 1");
    echo "User ID 1 set as admin\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
