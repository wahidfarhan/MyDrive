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
$ids = $input['ids'] ?? null; // Array of IDs for bulk share
$folder_id = $input['folder_id'] ?? null; // For folder sharing
$action = $input['action'] ?? 'generate'; // 'generate', 'revoke', 'update'

if (!$id && !$ids && !$folder_id) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'Missing item IDs']);
    exit;
}

// Determine type
$type = $folder_id ? 'folder' : 'file';
$target_id = $folder_id ?: $id;
$table = ($type === 'folder') ? 'folders' : 'files';

try {
    if ($ids && is_array($ids)) {
        // Bulk Share Logic (Using 'shares' table)
        if ($action === 'revoke') {
            // Revoke bulk share - we need the token or a way to identify it.
            // In our current JS, currentShareId becomes the array of IDs.
            // This is slightly tricky. Maybe we should store the bulk token in JS.
            // For now, let's assume if action is revoke and ids is provided, we revoke all shares containing these exact files? 
            // Better: JS should probably pass the token if it exists.
            // But let's simplify: if ids are provided and action is revoke, we'll find shares for this user that match these items.
            // Actually, let's just use the 'id' field in the input to store the share_id if it's an update/revoke.
            // I'll update script.js to handle this better if needed, but let's try to be smart here.
        }

        // For now, let's implement 'generate' for bulk
        if ($action === 'generate' || $action === 'update') {
            $token = bin2hex(random_bytes(16));
            $pdo->beginTransaction();
            
            // If it's an update, we might have a share_id. But for bulk, we'll just create a new one for now or update by token.
            // Let's create a new share for every bulk request to keep it simple, or check if one exists.
            
            $password = !empty($input['password']) ? password_hash($input['password'], PASSWORD_DEFAULT) : null;
            $expiry_hours = (isset($input['expiry']) && $input['expiry'] !== '') ? (int)$input['expiry'] : null;
            $one_time = isset($input['one_time']) ? (int)$input['one_time'] : 0;
            $custom_slug = !empty($input['custom_slug']) ? trim($input['custom_slug']) : null;
            $del_views = (isset($input['delete_after_views']) && $input['delete_after_views'] !== '') ? (int)$input['delete_after_views'] : null;
            $del_downloads = (isset($input['delete_after_downloads']) && $input['delete_after_downloads'] !== '') ? (int)$input['delete_after_downloads'] : null;
            $del_after_hours = (isset($input['delete_after_hours']) && $input['delete_after_hours'] !== '') ? (int)$input['delete_after_hours'] : null;

            $share_expiry = $expiry_hours ? date('Y-m-d H:i:s', strtotime("+$expiry_hours hours")) : null;
            $delete_at = $del_after_hours ? date('Y-m-d H:i:s', strtotime("+$del_after_hours hours")) : null;

            // Validate custom slug
            if ($custom_slug) {
                $check = $pdo->prepare("SELECT id FROM shares WHERE custom_slug = ?");
                $check->execute([$custom_slug]);
                if ($check->fetch()) {
                    $pdo->rollBack();
                    header('HTTP/1.1 400 Bad Request');
                    echo json_encode(['error' => 'Custom slug already in use']);
                    exit;
                }
            }

            $stmt = $pdo->prepare("INSERT INTO shares (user_id, token, password, expiry, one_time, custom_slug, delete_after_views, delete_after_downloads, delete_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $token, $password, $share_expiry, $one_time, $custom_slug, $del_views, $del_downloads, $delete_at]);
            $share_id = $pdo->lastInsertId();

                $stmt_item = $pdo->prepare("INSERT INTO share_items (share_id, file_id) VALUES (?, ?)");
                foreach ($ids as $file_id) {
                    $stmt_item->execute([$share_id, $file_id]);
                }
                
                $pdo->commit();
                
                // Get the token for response
                $stmt = $pdo->prepare("SELECT token, custom_slug FROM shares WHERE id = ?");
                $stmt->execute([$share_id]);
                $share_data = $stmt->fetch();
                
                log_activity($user_id, 'share', "Created bulk share for " . count($ids) . " files. Token: " . $share_data['token']);
                echo json_encode(['success' => true, 'shared' => true, 'token' => $share_data['token'], 'slug' => $share_data['custom_slug']]);
                exit;
        }
    } else {
        // Single File or Folder Share Logic
        $stmt = $pdo->prepare("SELECT share_token, view_count, download_count, name FROM $table WHERE id = ? AND user_id = ?");
        $stmt->execute([$target_id, $user_id]);
        $item = $stmt->fetch();

        if ($item) {
            if ($action === 'revoke') {
                $stmt = $pdo->prepare("UPDATE $table SET 
                    share_token = NULL, 
                    share_password = NULL, 
                    share_expiry = NULL, 
                    share_one_time = 0, 
                    share_custom_slug = NULL,
                    delete_after_views = NULL,
                    delete_after_downloads = NULL,
                    delete_at = NULL
                    WHERE id = ? AND user_id = ?");
                $stmt->execute([$target_id, $user_id]);
                echo json_encode(['success' => true, 'shared' => false]);
                exit;
            } else {
                $password = $input['password'] ?? null;
                $expiry_hours = (isset($input['expiry']) && $input['expiry'] !== '') ? (int)$input['expiry'] : null;
                $one_time = isset($input['one_time']) ? (int)$input['one_time'] : 0;
                $custom_slug = !empty($input['custom_slug']) ? trim($input['custom_slug']) : null;
                
                $del_views = (isset($input['delete_after_views']) && $input['delete_after_views'] !== '') ? (int)$input['delete_after_views'] + $item['view_count'] : null;
                $del_downloads = (isset($input['delete_after_downloads']) && $input['delete_after_downloads'] !== '') ? (int)$input['delete_after_downloads'] + $item['download_count'] : null;
                $del_after_hours = (isset($input['delete_after_hours']) && $input['delete_after_hours'] !== '') ? (int)$input['delete_after_hours'] : null;

                $share_expiry = $expiry_hours ? date('Y-m-d H:i:s', strtotime("+$expiry_hours hours")) : null;
                $delete_at = $del_after_hours ? date('Y-m-d H:i:s', strtotime("+$del_after_hours hours")) : null;

                if ($custom_slug) {
                    $check = $pdo->prepare("SELECT id FROM $table WHERE share_custom_slug = ? AND id != ?");
                    $check->execute([$custom_slug, $target_id]);
                    if ($check->fetch()) {
                        header('HTTP/1.1 400 Bad Request');
                        echo json_encode(['error' => 'Custom slug already in use']);
                        exit;
                    }
                }

                $token = $item['share_token'] ?? bin2hex(random_bytes(16));
                $set_pass_sql = "";
                $params = [$token, $share_expiry, $one_time, $custom_slug, $del_views, $del_downloads, $delete_at];
                
                if (isset($input['password'])) {
                    $set_pass_sql = "share_password = ?, ";
                    $pass_to_set = !empty($input['password']) ? password_hash($input['password'], PASSWORD_DEFAULT) : null;
                    array_unshift($params, $pass_to_set);
                }

                $sql = "UPDATE $table SET $set_pass_sql
                    share_token = ?, 
                    share_expiry = ?, 
                    share_one_time = ?, 
                    share_custom_slug = ?,
                    delete_after_views = ?,
                    delete_after_downloads = ?,
                    delete_at = ?
                    WHERE id = ? AND user_id = ?";
                
                $params[] = $target_id;
                $params[] = $user_id;

                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);

                log_activity($user_id, 'share', "Updated share settings for $type: " . $item['name']);
                echo json_encode(['success' => true, 'shared' => true, 'token' => $token, 'slug' => $custom_slug]);
                exit;
            }
        } else {
            header('HTTP/1.1 404 Not Found');
            echo json_encode(['error' => ucfirst($type) . ' not found']);
        }
    }
} catch (Exception $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['error' => $e->getMessage()]);
}
