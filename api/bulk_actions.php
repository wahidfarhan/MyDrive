<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_check.php';

header('Content-Type: application/json');

$user_id = require_login();
validate_csrf();

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? ''; // 'trash', 'delete', 'restore'
$items = $input['items'] ?? [];

try {
    foreach ($items as $item) {
        $type = $item['type'];
        $id = $item['id'];
        $table = ($type === 'folder') ? 'folders' : 'files';

        if ($action === 'trash') {
            $stmt = $pdo->prepare("UPDATE $table SET is_trash = 1 WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $user_id]);
            if ($type === 'folder') {
                trashFolderRecursive($id, $user_id, $pdo, 1);
            }
        } 
        elseif ($action === 'restore') {
            $stmt = $pdo->prepare("UPDATE $table SET is_trash = 0 WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $user_id]);
            if ($type === 'folder') {
                trashFolderRecursive($id, $user_id, $pdo, 0);
            }
        }
        elseif ($action === 'delete') {
            if ($type === 'file') {
                $stmt = $pdo->prepare("SELECT file_path, name FROM files WHERE id = ? AND user_id = ?");
                $stmt->execute([$id, $user_id]);
                $file = $stmt->fetch();
                if ($file) {
                    $path = __DIR__ . '/../storage/' . $file['file_path'];
                    if (file_exists($path)) @unlink($path);
                    
                    $stmt = $pdo->prepare("DELETE FROM files WHERE id = ? AND user_id = ?");
                    $stmt->execute([$id, $user_id]);
                    log_activity($user_id, 'delete', "Bulk deleted file: " . $file['name']);
                }
            } else {
                deleteFolderRecursive($id, $user_id, $pdo);
                log_activity($user_id, 'delete', "Bulk deleted folder ID: $id");
            }
        }
    }
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['error' => $e->getMessage()]);
}
