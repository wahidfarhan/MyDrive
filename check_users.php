<?php
$db_file = __DIR__ . '/database.db';
try {
    $pdo = new PDO("sqlite:" . $db_file);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $stmt = $pdo->query("SELECT id, username, is_admin FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Current Users:\n";
    print_r($users);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
