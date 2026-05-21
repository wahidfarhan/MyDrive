<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_check.php';

header('Content-Type: application/json');

$current_user_id = require_login();

// Verify Admin Status
$stmt = $pdo->prepare("SELECT is_admin FROM users WHERE id = ?");
$stmt->execute([$current_user_id]);
$admin = $stmt->fetch();

if (!$admin || $admin['is_admin'] != 1) {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['error' => 'Admin access required']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$target_user_id = $input['user_id'] ?? null;

if (!$target_user_id) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'Missing user ID']);
    exit;
}

if ($target_user_id == $current_user_id) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'You cannot delete yourself']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    $user_storage_dir = __DIR__ . '/../storage/' . $target_user_id . '/';
    
    // Helper function to delete folder recursively
    function deleteDir($dirPath) {
        if (!is_dir($dirPath)) return;
        if (substr($dirPath, strlen($dirPath) - 1, 1) != '/') {
            $dirPath .= '/';
        }
        $files = glob($dirPath . '*', GLOB_MARK);
        foreach ($files as $file) {
            if (is_dir($file)) {
                deleteDir($file);
            } else {
                unlink($file);
            }
        }
        rmdir($dirPath);
    }

    if (is_dir($user_storage_dir)) {
        deleteDir($user_storage_dir);
    }

    // Fallback for old files in root storage (not in user-specific folder)
    $stmt = $pdo->prepare("SELECT file_path FROM files WHERE user_id = ?");
    $stmt->execute([$target_user_id]);
    $files = $stmt->fetchAll();
    $root_storage = __DIR__ . '/../storage/';
    foreach ($files as $file) {
        $path = $root_storage . $file['file_path'];
        if (file_exists($path) && !is_dir($path)) {
            @unlink($path);
        }
    }
    
    // 2. Manually delete related data to avoid FK constraint issues in existing DB
    // Delete share items linked to user's files
    $pdo->prepare("DELETE FROM share_items WHERE file_id IN (SELECT id FROM files WHERE user_id = ?)")->execute([$target_user_id]);
    
    // Delete shares created by user
    $pdo->prepare("DELETE FROM shares WHERE user_id = ?")->execute([$target_user_id]);
    
    // Delete files
    $pdo->prepare("DELETE FROM files WHERE user_id = ?")->execute([$target_user_id]);
    
    // Delete folders
    $pdo->prepare("DELETE FROM folders WHERE user_id = ?")->execute([$target_user_id]);
    
    // Delete activity log
    $pdo->prepare("DELETE FROM activity_log WHERE user_id = ?")->execute([$target_user_id]);
    
    // 3. Finally delete the user
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$target_user_id]);
    
    $pdo->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $pdo->rollBack();
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['error' => $e->getMessage()]);
}
