<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_check.php';

header('Content-Type: application/json');

$user_id = require_login();
validate_csrf();

try {
    $pdo->beginTransaction();

    // 1. Delete all files from storage
    $stmt = $pdo->prepare("SELECT file_path FROM files WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $files = $stmt->fetchAll();
    
    foreach ($files as $f) {
        $path = __DIR__ . '/../storage/' . $user_id . '/' . $f['file_path'];
        if (file_exists($path)) @unlink($path);
        // Fallback for root storage files
        $path_root = __DIR__ . '/../storage/' . $f['file_path'];
        if (file_exists($path_root)) @unlink($path_root);
    }

    // 2. Delete user folder if empty
    $user_dir = __DIR__ . '/../storage/' . $user_id . '/';
    if (is_dir($user_dir)) {
        // Simple recursive delete for subfolders
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($user_dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($files as $fileinfo) {
            $todo = ($fileinfo->isDir() ? 'rmdir' : 'unlink');
            @$todo($fileinfo->getRealPath());
        }
        @rmdir($user_dir);
    }

    // 3. Delete from database (foreign keys will handle files/folders if configured, but let's be explicit)
    // The schema in db.php uses ON DELETE CASCADE for folders and files referencing users(id).
    $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$user_id]);

    $pdo->commit();

    // 4. Logout
    session_destroy();
    setcookie(session_name(), '', time() - 3600, '/');

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['error' => 'Account deletion failed: ' . $e->getMessage()]);
}
?>
