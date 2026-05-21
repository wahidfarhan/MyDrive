<?php
require_once 'api/db.php';
$stmt = $pdo->prepare("SELECT is_trash, COUNT(*) as count, SUM(size) as total_size FROM files GROUP BY is_trash");
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($results, JSON_PRETTY_PRINT);
?>
