<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_check.php';

header('Content-Type: application/json');

$user_id = require_login();
validate_csrf();

try {
    // Get all trashed files
    $stmt = $pdo->prepare("SELECT id, file_path FROM files WHERE user_id = ? AND is_trash = 1");
    $stmt->execute([$user_id]);
    $files = $stmt->fetchAll();
    
    foreach ($files as $file) {
        $user_folder = $user_id . '/';
        $path = __DIR__ . '/../storage/' . $user_folder . $file['file_path'];
        
        if (!file_exists($path)) {
            $path = __DIR__ . '/../storage/' . $file['file_path'];
        }

        if (file_exists($path) && !is_dir($path)) @unlink($path);
        $pdo->prepare("DELETE FROM files WHERE id = ?")->execute([$file['id']]);
    }

    // Get all trashed folders
    $stmt = $pdo->prepare("SELECT id FROM folders WHERE user_id = ? AND is_trash = 1");
    $stmt->execute([$user_id]);
    $folders = $stmt->fetchAll();
    
    foreach ($folders as $folder) {
        deleteFolderRecursive($folder['id'], $user_id, $pdo);
    }

    log_activity($user_id, 'delete', "Emptied the Trash Bin.");

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['error' => $e->getMessage()]);
}
?>
