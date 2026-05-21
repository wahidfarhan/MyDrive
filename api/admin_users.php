<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_check.php';

header('Content-Type: application/json');

$user_id = require_login();

// Verify Admin Status
$stmt = $pdo->prepare("SELECT is_admin FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user || $user['is_admin'] != 1) {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['error' => 'Admin access required']);
    exit;
}

try {
    // Fetch users with their storage usage
    $stmt = $pdo->query("
        SELECT 
            u.id, 
            u.username, 
            u.is_admin, 
            u.created_at,
            (SELECT SUM(size) FROM files WHERE user_id = u.id) as used_storage
        FROM users u
        ORDER BY u.created_at DESC
    ");
    $users = $stmt->fetchAll();
    
    echo json_encode(['success' => true, 'users' => $users]);
} catch (Exception $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['error' => $e->getMessage()]);
}
