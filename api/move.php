<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_check.php';

header('Content-Type: application/json');

$user_id = require_login();
validate_csrf();

$input = json_decode(file_get_contents('php://input'), true);
$type = $input['type'] ?? 'file';
$id = $input['id'] ?? null;
$target_folder_id = $input['target_folder_id'] ?? null;

if (!$id) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'Missing item ID']);
    exit;
}

try {
    $table = ($type === 'folder') ? 'folders' : 'files';
    $parent_col = ($type === 'folder') ? 'parent_id' : 'folder_id';

    // Check if target is same as current or child of itself
    if ($type === 'folder') {
        if ($id == $target_folder_id) {
            throw new Exception('Cannot move folder into itself');
        }
        if (isDescendant($id, $target_folder_id, $pdo, $user_id)) {
            throw new Exception('Cannot move folder into its own subdirectory');
        }
    }

    $stmt = $pdo->prepare("UPDATE $table SET $parent_col = ? WHERE id = ? AND user_id = ?");
    $stmt->execute([$target_folder_id, $id, $user_id]);
    
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['error' => $e->getMessage()]);
}
