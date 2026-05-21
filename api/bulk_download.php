<?php
require_once __DIR__ . '/db.php';

$token = $_GET['token'] ?? null;
$user_id = null;
$items = [];
$is_public = false;

if ($token) {
    // Public bulk download logic
    $stmt = $pdo->prepare("SELECT * FROM shares WHERE token = ?");
    $stmt->execute([$token]);
    $share = $stmt->fetch();
    
    if (!$share) {
        // Try folder share
        $stmt = $pdo->prepare("SELECT * FROM folders WHERE share_token = ? AND is_trash = 0");
        $stmt->execute([$token]);
        $folder = $stmt->fetch();
        
        if ($folder) {
            // Check folder expiry
            if ($folder['share_expiry'] && strtotime($folder['share_expiry']) < time()) {
                die("Share link expired");
            }
            // Check Limits
            if ($folder['delete_after_views'] !== null && $folder['view_count'] >= $folder['delete_after_views']) {
                die("View limit reached");
            }
            if ($folder['delete_after_downloads'] !== null && $folder['download_count'] >= $folder['delete_after_downloads']) {
                die("Download limit reached");
            }
            if ($folder['delete_at'] && strtotime($folder['delete_at']) < time()) {
                die("Link has self-destructed");
            }
            // Check password
            if ($folder['share_password']) {
                session_start();
                if (!isset($_SESSION['folder_access_' . $folder['id']])) {
                    die("Password required");
                }
            }
            // Items are just the folder itself (the ZIP logic handles recursion)
            $items = [['id' => $folder['id'], 'type' => 'folder', 'name' => $folder['name']]];
            $user_id = $folder['user_id'];
            $is_public = true;
            
            // Update download count
            $pdo->prepare("UPDATE folders SET download_count = download_count + 1 WHERE id = ?")->execute([$folder['id']]);
        } else {
            die("Invalid share token");
        }
    } else {
    
    // Check expiry
    if ($share['expiry'] && strtotime($share['expiry']) < time()) {
        die("Share link expired");
    }
    
    // Check Limits
    if ($share['delete_after_views'] !== null && $share['view_count'] >= $share['delete_after_views']) {
        die("View limit reached");
    }
    if ($share['delete_after_downloads'] !== null && $share['download_count'] >= $share['delete_after_downloads']) {
        die("Download limit reached");
    }
    if ($share['delete_at'] && strtotime($share['delete_at']) < time()) {
        die("Link has self-destructed");
    }
    
    // Check password if session doesn't have it
    if ($share['password']) {
        session_start();
        if (!isset($_SESSION['bulk_share_access_' . $share['id']])) {
            die("Password required");
        }
    }
    
    // Get items
    $stmt = $pdo->prepare("SELECT f.id, f.name, f.file_path, 'file' as type FROM files f JOIN share_items si ON f.id = si.file_id WHERE si.share_id = ?");
    $stmt->execute([$share['id']]);
    $items = $stmt->fetchAll();
    $user_id = $share['user_id'];
    $is_public = true;
    
        // Update download count
        $pdo->prepare("UPDATE shares SET download_count = download_count + 1 WHERE id = ?")->execute([$share['id']]);
    }
} else {
    require_once __DIR__ . '/auth_check.php';
    $user_id = require_login();
    $items_json = $_GET['items'] ?? '[]';
    $items = json_decode($items_json, true);
}

if (empty($items)) {
    die("No items selected");
}

// Check if ZipArchive is available
if (class_exists('ZipArchive')) {
    // Use ZIP method
    $zip = new ZipArchive();
    $zip_name = "MyDrive_Selection_" . time() . ".zip";
    $zip_path = sys_get_temp_dir() . '/' . $zip_name;

    if ($zip->open($zip_path, ZipArchive::CREATE) !== TRUE) {
        die("Could not create ZIP file");
    }

    function addFolderToZip($pdo, $user_id, $folder_id, $zip, $parent_path = '') {
        $stmt = $pdo->prepare("SELECT name, file_path FROM files WHERE user_id = ? AND folder_id = ? AND is_trash = 0");
        $stmt->execute([$user_id, $folder_id]);
        $files = $stmt->fetchAll();
        foreach ($files as $file) {
            $user_folder = $user_id . '/';
            $real_path = __DIR__ . '/../storage/' . $user_folder . $file['file_path'];
            
            if (!file_exists($real_path)) {
                $real_path = __DIR__ . '/../storage/' . $file['file_path'];
            }

            if (file_exists($real_path)) {
                $zip->addFile($real_path, $parent_path . $file['name']);
            }
        }

        $stmt = $pdo->prepare("SELECT id, name FROM folders WHERE user_id = ? AND parent_id = ? AND is_trash = 0");
        $stmt->execute([$user_id, $folder_id]);
        $subfolders = $stmt->fetchAll();
        foreach ($subfolders as $sub) {
            $zip->addEmptyDir($parent_path . $sub['name']);
            addFolderToZip($pdo, $user_id, $sub['id'], $zip, $parent_path . $sub['name'] . '/');
        }
    }

    foreach ($items as $item) {
        $type = $item['type'] ?? 'file';
        $id = $item['id'];

        if ($type === 'file') {
            if ($is_public) {
                $user_folder = $user_id . '/';
                $real_path = __DIR__ . '/../storage/' . $user_folder . $item['file_path'];
                
                if (!file_exists($real_path)) {
                    $real_path = __DIR__ . '/../storage/' . $item['file_path'];
                }

                if (file_exists($real_path)) {
                    $zip->addFile($real_path, $item['name']);
                }
            } else {
                $stmt = $pdo->prepare("SELECT name, file_path FROM files WHERE id = ? AND user_id = ? AND is_trash = 0");
                $stmt->execute([$id, $user_id]);
                $file = $stmt->fetch();
                if ($file) {
                    $user_folder = $user_id . '/';
                    $real_path = __DIR__ . '/../storage/' . $user_folder . $file['file_path'];

                    if (!file_exists($real_path)) {
                        $real_path = __DIR__ . '/../storage/' . $file['file_path'];
                    }

                    if (file_exists($real_path)) {
                        $zip->addFile($real_path, $file['name']);
                    }
                }
            }
        } else {
            $stmt = $pdo->prepare("SELECT id, name FROM folders WHERE id = ? AND user_id = ? AND is_trash = 0");
            $stmt->execute([$id, $user_id]);
            $folder = $stmt->fetch();
            if ($folder) {
                $zip->addEmptyDir($folder['name']);
                addFolderToZip($pdo, $user_id, $folder['id'], $zip, $folder['name'] . '/');
            }
        }
    }

    $zip->close();

    if (!file_exists($zip_path)) {
        die("ZIP creation failed");
    }

    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $zip_name . '"');
    header('Content-Length: ' . filesize($zip_path));
    readfile($zip_path);
    unlink($zip_path);
    exit;
} else {
    // ZIP not available - show download links page
    $base_url = (isset($_SERVER['HTTPS']) ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']);
    if ($base_url[strlen($base_url)-1] !== '/') $base_url .= '/';
    
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Download Files - MyDrive</title>
        <style>
            body { font-family: Arial, sans-serif; background: #0f172a; color: white; padding: 2rem; }
            .container { max-width: 600px; margin: 0 auto; background: rgba(30, 41, 59, 0.7); padding: 2rem; border-radius: 16px; border: 1px solid rgba(255,255,255,0.1); }
            h2 { margin-top: 0; }
            .file-list { list-style: none; padding: 0; }
            .file-item { padding: 0.75rem; margin: 0.5rem 0; background: rgba(255,255,255,0.05); border-radius: 8px; display: flex; justify-content: space-between; align-items: center; }
            .file-item a { color: #3b82f6; text-decoration: none; }
            .file-item a:hover { text-decoration: underline; }
            .info { background: rgba(59, 130, 246, 0.1); padding: 1rem; border-radius: 8px; margin-bottom: 1rem; border: 1px solid rgba(59, 130, 246, 0.3); }
        </style>
    </head>
    <body>
        <div class="container">
            <h2>Download Files</h2>
            <div class="info">
                <strong>Note:</strong> ZIP extension is not enabled. Files are listed individually for download.
            </div>
            <ul class="file-list">
                <?php foreach ($items as $item): ?>
                    <?php if (($item['type'] ?? 'file') === 'file'): ?>
                        <li class="file-item">
                            <span><?= htmlspecialchars($item['name']) ?></span>
                            <a href="<?= $base_url ?>download.php?id=<?= $item['id'] ?>" target="_blank">Download</a>
                        </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
            <p style="opacity: 0.7; font-size: 0.9rem;">Click each "Download" link to download files individually.</p>
        </div>
    </body>
    </html>
    <?php
    exit;
}
