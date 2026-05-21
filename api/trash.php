<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_check.php';

header('Content-Type: application/json');

$user_id = require_login();
validate_csrf();

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';
$id = $input['id'] ?? null;
$type = $input['type'] ?? 'file';

if (!$action || !$id) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'Missing action or ID']);
    exit;
}

try {
    $table = ($type === 'folder') ? 'folders' : 'files';

    if ($action === 'trash') {
        $stmt = $pdo->prepare("UPDATE $table SET is_trash = 1 WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $user_id]);
        if ($type === 'folder') {
            trashFolderRecursive($id, $user_id, $pdo, 1);
        }
        log_activity($user_id, 'trash', "Moved $type to trash (ID: $id)");
        echo json_encode(['success' => true]);
    } 
    elseif ($action === 'restore') {
        $stmt = $pdo->prepare("UPDATE $table SET is_trash = 0 WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $user_id]);
        if ($type === 'folder') {
            trashFolderRecursive($id, $user_id, $pdo, 0);
        }
        echo json_encode(['success' => true]);
    } 
    elseif ($action === 'delete') {
        if ($type === 'file') {
            $stmt = $pdo->prepare("SELECT name, file_path FROM files WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $user_id]);
            $file = $stmt->fetch();
            if ($file) {
                $path = __DIR__ . '/../storage/' . $file['file_path'];
                if (file_exists($path)) @unlink($path);
                
                $stmt = $pdo->prepare("DELETE FROM files WHERE id = ? AND user_id = ?");
                $stmt->execute([$id, $user_id]);
                log_activity($user_id, 'delete', "Permanently deleted file: " . ($file['name'] ?? 'ID '.$id));
            }
        } else {
            // Recursive delete for folder
            deleteFolderRecursive($id, $user_id, $pdo);
            log_activity($user_id, 'delete', "Permanently deleted folder ID: $id");
        }
        echo json_encode(['success' => true]);
    }
    else {
        throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['error' => $e->getMessage()]);
}
