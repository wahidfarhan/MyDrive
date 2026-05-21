<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_check.php';

header('Content-Type: application/json');

$user_id = require_login();
validate_csrf();

$input = json_decode(file_get_contents('php://input'), true);
$type = $input['type'] ?? 'file';
$id = $input['id'] ?? null;
$name = trim($input['name'] ?? '');
$color = $input['color'] ?? null;
$tags = $input['tags'] ?? null;

if (!$id) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'Missing ID']);
    exit;
}

try {
    $table = ($type === 'folder') ? 'folders' : 'files';
    
    // Check if item exists and belongs to user
    $stmt = $pdo->prepare("SELECT id FROM $table WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
    if (!$stmt->fetch()) {
        throw new Exception('Item not found or access denied');
    }

    $updates = [];
    $params = [];
    
    if ($name !== '') {
        if ($type === 'file') {
            $stmt = $pdo->prepare("SELECT name, folder_id FROM files WHERE id = ?");
            $stmt->execute([$id]);
            $file_info = $stmt->fetch();
            $old_name = $file_info['name'] ?? null;
            $parent_id = $file_info['folder_id'] ?? null;
            
            if ($old_name) {
                $old_ext = pathinfo($old_name, PATHINFO_EXTENSION);
                $new_ext = pathinfo($name, PATHINFO_EXTENSION);
                
                if ($old_ext !== $new_ext) {
                    $name = pathinfo($name, PATHINFO_FILENAME);
                    if ($old_ext) {
                        $name .= '.' . $old_ext;
                    }
                }
            }

            // Collision check
            $stmt = $pdo->prepare("SELECT id FROM files WHERE user_id = ? AND name = ? AND folder_id " . ($parent_id ? "= ?" : "IS NULL") . " AND id != ? AND is_trash = 0");
            $parent_id ? $stmt->execute([$user_id, $name, $parent_id, $id]) : $stmt->execute([$user_id, $name, $id]);
            if ($stmt->fetch()) {
                throw new Exception("A file named '$name' already exists in this folder.");
            }
        } else {
            // Folder collision check
            $stmt = $pdo->prepare("SELECT parent_id FROM folders WHERE id = ?");
            $stmt->execute([$id]);
            $parent_id = $stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT id FROM folders WHERE user_id = ? AND name = ? AND parent_id " . ($parent_id ? "= ?" : "IS NULL") . " AND id != ? AND is_trash = 0");
            $parent_id ? $stmt->execute([$user_id, $name, $parent_id, $id]) : $stmt->execute([$user_id, $name, $id]);
            if ($stmt->fetch()) {
                throw new Exception("A folder named '$name' already exists in this directory.");
            }
        }
        $updates[] = "name = ?";
        $params[] = $name;
    }
    
    $updates[] = "color = ?";
    $params[] = $color;
    
    $updates[] = "tags = ?";
    $params[] = $tags;

    if (empty($updates)) {
        echo json_encode(['success' => true]);
        exit;
    }

    $params[] = $id;
    $params[] = $user_id;
    $sql = "UPDATE $table SET " . implode(', ', $updates) . " WHERE id = ? AND user_id = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    log_activity($user_id, 'update', "Renamed/updated $type: $name (ID: $id)");
    
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['error' => $e->getMessage()]);
}
