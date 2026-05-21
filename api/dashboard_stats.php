<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_check.php';

header('Content-Type: application/json');

$user_id = require_login();

try {
    // Get stats by MIME type category
    $stmt = $pdo->prepare("
        SELECT 
            CASE 
                WHEN mime_type LIKE 'image/%' THEN 'Images'
                WHEN mime_type LIKE 'video/%' THEN 'Videos'
                WHEN mime_type LIKE 'audio/%' THEN 'Audio'
                WHEN mime_type LIKE '%pdf%' THEN 'Documents'
                WHEN mime_type LIKE '%zip%' OR mime_type LIKE '%rar%' THEN 'Archives'
                ELSE 'Others'
            END as category,
            COUNT(*) as count,
            SUM(size) as total_size
        FROM files 
        WHERE user_id = ? AND is_trash = 0
        GROUP BY category
    ");
    $stmt->execute([$user_id]);
    $stats = $stmt->fetchAll();

    // Get total used (including trash)
    $stmt = $pdo->prepare("SELECT SUM(size) as used FROM files WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $used = (int)$stmt->fetch()['used'] ?: 0;

    echo json_encode([
        'success' => true,
        'stats' => $stats,
        'total_used' => $used,
        'quota' => 500 * 1024 * 1024
    ]);

} catch (Exception $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['error' => $e->getMessage()]);
}
