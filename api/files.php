<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_check.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');

$user_id = require_login();
$folder_id = $_GET['folder_id'] ?? null;
if ($folder_id === 'null' || $folder_id === '') $folder_id = null;
$view = $_GET['view'] ?? 'all';
$is_trash = ($view === 'trash') ? 1 : 0;

try {
    // 1. Time-based Self-Destruct: Delete files permanently
    $stmt = $pdo->prepare("SELECT id, user_id, file_path FROM files WHERE (delete_at IS NOT NULL AND delete_at < CURRENT_TIMESTAMP)");
    $stmt->execute();
    $expired_files = $stmt->fetchAll();
    foreach ($expired_files as $ex) {
        $user_folder = $ex['user_id'] . '/';
        $path = __DIR__ . '/../storage/' . $user_folder . $ex['file_path'];
        
        if (!file_exists($path)) {
            $path = __DIR__ . '/../storage/' . $ex['file_path'];
        }

        if (file_exists($path) && !is_dir($path)) @unlink($path);
        $pdo->prepare("DELETE FROM files WHERE id = ?")->execute([$ex['id']]);
    }

    // 2. View/Download Limit: Only REVOKE share, don't delete file
    $stmt = $pdo->prepare("UPDATE files SET 
        share_token = NULL, 
        share_password = NULL, 
        share_expiry = NULL, 
        share_one_time = 0, 
        share_custom_slug = NULL,
        delete_after_views = NULL,
        delete_after_downloads = NULL
        WHERE (delete_after_views IS NOT NULL AND view_count >= delete_after_views) OR
              (delete_after_downloads IS NOT NULL AND download_count >= delete_after_downloads)");
    $stmt->execute();

    // Clean up expired bulk shares
    $pdo->exec("DELETE FROM shares WHERE expiry IS NOT NULL AND expiry < CURRENT_TIMESTAMP");

    // Get total size
    $stmt = $pdo->prepare("SELECT SUM(size) as total_size FROM files WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    $total_size = $result['total_size'] ? (int)$result['total_size'] : 0;
    
    require_once __DIR__ . '/config.php';
    $max_size = MAX_STORAGE_BYTES;
    
    // Get Folders
    $folder_where = "user_id = ? AND is_trash = ?";
    if ($view === 'favorites') {
        $folder_where .= " AND is_favorite = 1";
    } elseif ($view !== 'trash') {
        $folder_where .= " AND parent_id " . ($folder_id ? "= ?" : "IS NULL");
    }
    
    $folder_query = "SELECT id, name, color, tags, share_token, share_expiry, share_one_time, share_custom_slug, download_count, view_count, delete_after_views, delete_after_downloads, delete_at, is_favorite, created_at, 'folder' as type FROM folders WHERE $folder_where ORDER BY name ASC";
    $stmt = $pdo->prepare($folder_query);
    ($view === 'all' && $folder_id) ? $stmt->execute([$user_id, $is_trash, $folder_id]) : $stmt->execute([$user_id, $is_trash]);
    $folders = $stmt->fetchAll();

    // Get Files
    $file_where = "user_id = ? AND is_trash = ?";
    if ($view === 'favorites') {
        $file_where .= " AND is_favorite = 1";
    } elseif ($view !== 'trash') {
        $file_where .= " AND folder_id " . ($folder_id ? "= ?" : "IS NULL");
    }
    
    $file_query = "SELECT id, name, size, mime_type, color, tags, share_token, share_expiry, share_one_time, share_custom_slug, download_count, view_count, delete_after_views, delete_after_downloads, delete_at, is_favorite, created_at, 'file' as type FROM files WHERE $file_where ORDER BY created_at DESC";
    $stmt = $pdo->prepare($file_query);
    ($view === 'all' && $folder_id) ? $stmt->execute([$user_id, $is_trash, $folder_id]) : $stmt->execute([$user_id, $is_trash]);
    $files = $stmt->fetchAll();

    // Merge folders and files (folders first)
    $items = array_merge($folders, $files);

    // Breadcrumbs (optional but helpful for API response)
    $breadcrumbs = [];
    $curr = $folder_id;
    while ($curr) {
        $stmt = $pdo->prepare("SELECT id, name, parent_id FROM folders WHERE id = ? AND user_id = ?");
        $stmt->execute([$curr, $user_id]);
        $f = $stmt->fetch();
        if ($f) {
            array_unshift($breadcrumbs, ['id' => $f['id'], 'name' => $f['name']]);
            $curr = $f['parent_id'];
        } else {
            $curr = null;
        }
    }

    echo json_encode([
        'items' => $items,
        'breadcrumbs' => $breadcrumbs,
        'storage' => [
            'used' => $total_size,
            'max' => $max_size,
            'percentage' => min(100, ($total_size / $max_size) * 100)
        ]
    ]);
} catch (Exception $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['error' => 'Internal Server Error: ' . $e->getMessage()]);
}
?>
