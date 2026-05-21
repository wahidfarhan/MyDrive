<?php
require_once 'api/db.php';
$stmt = $pdo->query("SELECT id, name, download_count, delete_after_downloads FROM files ORDER BY id DESC LIMIT 5");
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC), JSON_PRETTY_PRINT);
