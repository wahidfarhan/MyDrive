<?php
$db_file = __DIR__ . '/database.db';
try {
    $pdo = new PDO("sqlite:" . $db_file);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("UPDATE users SET is_admin = 1 WHERE username = 'farhan11'");
    echo "farhan11 set as admin successfully\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
