<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_check.php';

header('Content-Type: application/json');

$user_id = require_login();
$query = trim($_GET['q'] ?? '');

if (strlen($query) < 2) {
    echo json_encode(['items' => []]);
    exit;
}

try {
    $searchTerm = "%$query%";
    
    // Search Folders
    $stmt = $pdo->prepare("SELECT id, name, color, tags, is_favorite, created_at, 'folder' as type FROM folders WHERE user_id = ? AND is_trash = 0 AND (name LIKE ? OR tags LIKE ?) ORDER BY name ASC");
    $stmt->execute([$user_id, $searchTerm, $searchTerm]);
    $folders = $stmt->fetchAll();

    // Search Files
    $stmt = $pdo->prepare("SELECT id, name, size, mime_type, color, tags, is_favorite, created_at, 'file' as type FROM files WHERE user_id = ? AND is_trash = 0 AND (name LIKE ? OR tags LIKE ?) ORDER BY created_at DESC");
    $stmt->execute([$user_id, $searchTerm, $searchTerm]);
    $files = $stmt->fetchAll();

    $items = array_merge($folders, $files);

    echo json_encode(['items' => $items]);
} catch (Exception $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['error' => $e->getMessage()]);
}
?>
