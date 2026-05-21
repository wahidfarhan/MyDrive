<?php
require_once 'api/db.php';
$stmt = $pdo->query("SELECT * FROM files");
$files = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "Files in DB:\n";
print_r($files);

$stmt = $pdo->query("SELECT * FROM users");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "\nUsers in DB:\n";
print_r($users);
?>
