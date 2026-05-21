<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_check.php';

header('Content-Type: application/json');

$user_id = require_login();
validate_csrf();

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

try {
    if ($action === 'create') {
        $name = trim($input['name'] ?? 'New Folder');
        $parent_id = $input['parent_id'] ?? null;
        if ($parent_id === '') $parent_id = null;

        $stmt = $pdo->prepare("INSERT INTO folders (user_id, parent_id, name) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $parent_id, $name]);
        echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
    } 
    elseif ($action === 'delete') {
        $id = $input['id'] ?? null;
        if (!$id) throw new Exception('Missing folder ID');

        $stmt = $pdo->prepare("SELECT name FROM folders WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $user_id]);
        $folder = $stmt->fetch();
        
        if ($folder) {
            deleteFolderRecursive($id, $user_id, $pdo);
            log_activity($user_id, 'delete', "Deleted folder and its contents: " . $folder['name']);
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
