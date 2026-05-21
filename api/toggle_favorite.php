<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_check.php';

header('Content-Type: application/json');

$user_id = require_login();
validate_csrf();

$input = json_decode(file_get_contents('php://input'), true);
$type = $input['type'] ?? 'file';
$id = $input['id'] ?? null;

if (!$id) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'Missing ID']);
    exit;
}

try {
    $table = ($type === 'folder') ? 'folders' : 'files';
    
    // Get current state
    $stmt = $pdo->prepare("SELECT is_favorite FROM $table WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
    $item = $stmt->fetch();
    
    if (!$item) {
        throw new Exception('Item not found');
    }
    
    $new_state = $item['is_favorite'] ? 0 : 1;
    
    $stmt = $pdo->prepare("UPDATE $table SET is_favorite = ? WHERE id = ? AND user_id = ?");
    $stmt->execute([$new_state, $id, $user_id]);
    
    echo json_encode(['success' => true, 'is_favorite' => $new_state]);

} catch (Exception $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['error' => $e->getMessage()]);
}
