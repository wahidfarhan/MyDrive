<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_check.php';

header('Content-Type: application/json');

$user_id = require_login();
validate_csrf();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('HTTP/1.1 405 Method Not Allowed');
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$id = $input['id'] ?? null;

if (!$id) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'Missing file ID']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT file_path FROM files WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
    $file = $stmt->fetch();

    if ($file) {
        $user_folder = $user_id . '/';
        $path = __DIR__ . '/../storage/' . $user_folder . $file['file_path'];
        
        if (!file_exists($path)) {
            $path = __DIR__ . '/../storage/' . $file['file_path'];
        }

        if (file_exists($path) && !is_dir($path)) {
            unlink($path);
        }
        
        $stmt = $pdo->prepare("DELETE FROM files WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $user_id]);
        
        log_activity($user_id, 'delete', "Permanently deleted file ID: $id");
        
        echo json_encode(['success' => true]);
    } else {
        header('HTTP/1.1 404 Not Found');
        echo json_encode(['error' => 'File not found']);
    }
} catch (Exception $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['error' => $e->getMessage()]);
}
?>
