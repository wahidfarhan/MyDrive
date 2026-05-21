<?php
require_once __DIR__ . '/api/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_secure' => isset($_SERVER['HTTPS']),
        'cookie_samesite' => 'Lax'
    ]);
}

$token = $_GET['token'] ?? null;
$slug = $_GET['slug'] ?? null;
$file = null;
$folder = null;
$collection = null;
$error = null;
$is_locked = false;

if ($token || $slug) {
    try {
        // 1. Try to find a single file share
        if ($slug) {
            $stmt = $pdo->prepare("SELECT * FROM files WHERE share_custom_slug = ? AND is_trash = 0");
            $stmt->execute([$slug]);
        } else {
            $stmt = $pdo->prepare("SELECT * FROM files WHERE share_token = ? AND is_trash = 0");
            $stmt->execute([$token]);
        }
        $file = $stmt->fetch();

        if (!$file) {
            // 2. Try to find a bulk share
            if ($slug) {
                $stmt = $pdo->prepare("SELECT * FROM shares WHERE custom_slug = ?");
                $stmt->execute([$slug]);
            } else {
                $stmt = $pdo->prepare("SELECT * FROM shares WHERE token = ?");
                $stmt->execute([$token]);
            }
            $collection = $stmt->fetch();

            if (!$collection) {
                // 3. Try to find a folder share
                if ($slug) {
                    $stmt = $pdo->prepare("SELECT * FROM folders WHERE share_custom_slug = ? AND is_trash = 0");
                    $stmt->execute([$slug]);
                } else {
                    $stmt = $pdo->prepare("SELECT * FROM folders WHERE share_token = ? AND is_trash = 0");
                    $stmt->execute([$token]);
                }
                $folder = $stmt->fetch();
            }

            if ($collection) {
                // Check Collection Expiry
                if ($collection['expiry'] && strtotime($collection['expiry']) < time()) {
                    $error = "This link has expired.";
                    $collection = null;
                } else if ($collection['delete_after_views'] !== null && $collection['view_count'] >= $collection['delete_after_views']) {
                    $error = "This collection has reached its view limit.";
                    $collection = null;
                } else if ($collection['delete_at'] && strtotime($collection['delete_at']) < time()) {
                    $error = "This link has self-destructed.";
                    $collection = null;
                } else {
                    // Check Password
                    if ($collection['password']) {
                        if (isset($_POST['password'])) {
                            if (password_verify($_POST['password'], $collection['password'])) {
                                $_SESSION['bulk_share_access_' . $collection['id']] = true;
                            } else {
                                $password_error = "Incorrect password.";
                                $is_locked = true;
                            }
                        }
                        if (!isset($_SESSION['bulk_share_access_' . $collection['id']])) {
                            $is_locked = true;
                        }
                    }

                    if (!$is_locked) {
                        // Load items
                        $stmt = $pdo->prepare("SELECT f.*, 'file' as type FROM files f JOIN share_items si ON f.id = si.file_id WHERE si.share_id = ?");
                        $stmt->execute([$collection['id']]);
                        $collection['items'] = $stmt->fetchAll();
                        
                        if (empty($collection['items'])) {
                            $error = "This collection is empty.";
                        } else {
                            // Update view count
                        $has_limit = ($collection['delete_after_views'] !== null);
                        if ($has_limit || !isset($_SESSION['viewed_share_' . $collection['id']])) {
                            $pdo->prepare("UPDATE shares SET view_count = view_count + 1 WHERE id = ?")->execute([$collection['id']]);
                            $_SESSION['viewed_share_' . $collection['id']] = true;
                        }
                        }
                    }
                }
            } else if ($folder) {
                // Folder Logic
                if ($folder['share_expiry'] && strtotime($folder['share_expiry']) < time()) {
                    $error = "This link has expired.";
                    $folder = null;
                } else if ($folder['delete_after_views'] !== null && $folder['view_count'] >= $folder['delete_after_views']) {
                    $error = "This folder has reached its view limit.";
                    $folder = null;
                } else if ($folder['delete_at'] && strtotime($folder['delete_at']) < time()) {
                    $error = "This link has self-destructed.";
                    $folder = null;
                } else {
                    if ($folder['share_password']) {
                        if (isset($_POST['password'])) {
                            if (password_verify($_POST['password'], $folder['share_password'])) {
                                $_SESSION['folder_access_' . $folder['id']] = true;
                            } else {
                                $password_error = "Incorrect password.";
                                $is_locked = true;
                            }
                        }
                        if (!isset($_SESSION['folder_access_' . $folder['id']])) {
                            $is_locked = true;
                        }
                    }

                    if (!$is_locked && $folder) {
                        $root_folder = $folder;
                        $current_view_id = $_GET['folder_id'] ?? $root_folder['id'];
                        
                        // Security check: Is requested folder_id the root or a descendant?
                        if ($current_view_id != $root_folder['id']) {
                            if (!isDescendant($root_folder['id'], $current_view_id, $pdo, $root_folder['user_id'])) {
                                $current_view_id = $root_folder['id']; // Reset to root if unauthorized
                            }
                        }

                        // Load breadcrumbs
                        $breadcrumbs = [];
                        $temp_id = $current_view_id;
                        while ($temp_id) {
                            $stmt = $pdo->prepare("SELECT id, name, parent_id FROM folders WHERE id = ?");
                            $stmt->execute([$temp_id]);
                            $b = $stmt->fetch();
                            if (!$b) break;
                            array_unshift($breadcrumbs, $b);
                            if ($temp_id == $root_folder['id']) break; // Stop at shared root
                            $temp_id = $b['parent_id'];
                        }

                        // Load items (files and subfolders)
                        $stmt = $pdo->prepare("SELECT id, name, size, mime_type, created_at, 'file' as type FROM files WHERE folder_id = ? AND is_trash = 0");
                        $stmt->execute([$current_view_id]);
                        $folder_files = $stmt->fetchAll();
                        
                        $stmt = $pdo->prepare("SELECT id, name, created_at, 'folder' as type FROM folders WHERE parent_id = ? AND is_trash = 0");
                        $stmt->execute([$current_view_id]);
                        $folder_subs = $stmt->fetchAll();
                        
                        $folder['items'] = array_merge($folder_subs, $folder_files);
                        $folder['breadcrumbs'] = $breadcrumbs;
                        $folder['current_id'] = $current_view_id;
                        
                        $has_limit = ($folder['delete_after_views'] !== null);
                        if ($has_limit || !isset($_SESSION['viewed_folder_' . $folder['id']])) {
                            $pdo->prepare("UPDATE folders SET view_count = view_count + 1 WHERE id = ?")->execute([$folder['id']]);
                            $_SESSION['viewed_folder_' . $folder['id']] = true;
                        }
                    }
                }
            } 
else {
                $error = "This link does not exist or has expired.";
            }
        } else {
            // Single File Logic (Existing)
            if ($file['share_expiry'] && strtotime($file['share_expiry']) < time()) {
                $error = "This link has expired.";
                $file = null;
            } else if ($file['delete_after_views'] !== null && $file['view_count'] >= $file['delete_after_views']) {
                $error = "This link has reached its view limit and is no longer available.";
                $file = null;
            } else if ($file['delete_at'] && strtotime($file['delete_at']) < time()) {
                $error = "This link has self-destructed.";
                $file = null;
            } else {
                if ($file['share_password']) {
                    if (isset($_POST['password'])) {
                        if (password_verify($_POST['password'], $file['share_password'])) {
                            $_SESSION['share_access_' . $file['id']] = true;
                        } else {
                            $password_error = "Incorrect password.";
                            $is_locked = true;
                        }
                    }
                    if (!isset($_SESSION['share_access_' . $file['id']])) {
                        $is_locked = true;
                    }
                }

                if (!$is_locked && $file) {
                    $has_limit = ($file['delete_after_views'] !== null);
                    if ($has_limit || !isset($_SESSION['viewed_file_' . $file['id']])) {
                        $pdo->prepare("UPDATE files SET view_count = view_count + 1 WHERE id = ?")->execute([$file['id']]);
                        $_SESSION['viewed_file_' . $file['id']] = true;
                    }
                }
            }
        }
    } catch (Exception $e) {
        $error = "A database error occurred.";
    }
} else {
    $error = "Invalid link.";
}

function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}

$host = $_SERVER['HTTP_HOST'];
$share_url = (isset($_SERVER['HTTPS']) ? "https" : "http") . "://$host$_SERVER[REQUEST_URI]";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $file ? htmlspecialchars($file['name']) : ($folder ? htmlspecialchars($folder['name']) : ($collection ? 'Shared Files' : 'Shared Content')) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <?php $base = str_replace(['share.php', 'index.php'], '', $_SERVER['PHP_SELF']); ?>
    <link rel="icon" href="<?= $base ?>assets/favicon.svg" type="image/svg+xml">
    <link rel="shortcut icon" href="<?= $base ?>assets/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="<?= $base ?>assets/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .gallery-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 1.5rem; margin-top: 2rem; }
        .gallery-item { background: #1a1a1a; border-radius: 12px; overflow: hidden; border: 1px solid #333; transition: transform 0.2s; }
        .gallery-item:hover { transform: translateY(-5px); border-color: var(--accent-color); }
        .gallery-thumb { height: 140px; display: flex; align-items: center; justify-content: center; background: #111; overflow: hidden; }
        .gallery-thumb img { width: 100%; height: 100%; object-fit: cover; }
        
        @media (max-width: 768px) {
            .gallery-grid { grid-template-columns: repeat(2, 1fr); gap: 1rem; }
            .bulk-header { flex-direction: column; align-items: flex-start; gap: 1rem; }
            .bulk-header .btn { width: 100%; justify-content: center; }
            .share-card { padding: 1.5rem !important; }
            .file-title { font-size: 1.25rem; }
            .preview-container { margin-top: 1rem; }
        }
        @media (max-width: 480px) {
            .gallery-grid { grid-template-columns: 1fr; }
            .share-container { padding: 1rem; }
        }
        .gallery-thumb i { font-size: 3rem; color: #444; }
        .gallery-info { padding: 12px; font-size: 0.9rem; }
        .gallery-name { display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-weight: 500; }
        .gallery-meta { font-size: 0.8rem; opacity: 0.6; }
        .preview-container { margin-top: 2rem; border-radius: 12px; overflow: hidden; background: #1a1a1a; border: 1px solid #333; }
        .preview-body img { max-width: 100%; height: auto; display: block; margin: 0 auto; }
        .bulk-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; }
        .share-breadcrumbs { display: flex; align-items: center; gap: 0.5rem; margin: 1rem 0 2rem; background: rgba(255,255,255,0.05); padding: 0.75rem 1.25rem; border-radius: 10px; font-size: 0.9rem; }
        .bc-item { color: var(--text-secondary); text-decoration: none; transition: color 0.2s; }
        .bc-item:hover { color: var(--accent-color); }
        .bc-item.active { color: var(--text-primary); font-weight: 600; }
        .bc-separator { color: #444; font-size: 0.75rem; }
    </style>
</head>
<body class="public-share-bg">
    <div class="share-container">
        <div class="share-card" style="max-width: <?= ($collection || $folder) ? '1000px' : '800px' ?>;">
            <div class="brand center">
                <div class="logo"><i class="fa-solid fa-cloud"></i></div>
                <h2>MyDrive</h2>
            </div>

            <?php if ($error): ?>
                <div class="error-state">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <h3>Access Denied</h3>
                    <p><?= htmlspecialchars($error) ?></p>
                    <a href="<?= $base ?>index.php" class="btn btn-primary mt-4">Go to Dashboard</a>
                </div>
            <?php elseif ($is_locked): ?>
                <div class="file-details">
                    <div class="file-icon-large"><i class="fa-solid fa-lock"></i></div>
                    <h3>Password Protected</h3>
                    <p>This content is protected by a password.</p>
                    <form method="POST" class="password-form">
                        <input type="password" name="password" placeholder="Enter password..." required autofocus style="width: 100%; padding: 12px; background: #252525; border: 1px solid #333; color: white; border-radius: 8px; margin: 1rem 0;">
                        <button type="submit" class="btn btn-primary btn-block">Unlock Content</button>
                    </form>
                </div>
            <?php elseif ($collection || $folder): ?>
                <?php 
                $items = $collection ? $collection['items'] : $folder['items'];
                $title = $collection ? 'Shared Collection' : htmlspecialchars($folder['name']);
                $meta = count($items) . " items shared";
                ?>
                <div class="bulk-header">
                    <div>
                        <h3><?= $title ?></h3>
                        <p class="file-meta">
                            <?= $meta ?> &bull; 
                            <i class="fa-solid fa-eye"></i> <?= number_format($collection ? $collection['view_count'] : $folder['view_count']) ?> views &bull; 
                            <i class="fa-solid fa-download"></i> <?= number_format($collection ? $collection['download_count'] : $folder['download_count']) ?> downloads
                        </p>
                    </div>
                    <?php if ($collection || $folder): ?>
                    <a href="<?= $base ?>api/bulk_download.php?token=<?= htmlspecialchars($token ?: ($collection ? $collection['token'] : $folder['share_token'])) ?><?= ($folder && $folder['current_id'] != $folder['id']) ? '&folder_id='.$folder['current_id'] : '' ?>" class="btn btn-primary">
                        <i class="fa-solid fa-file-zipper"></i> Download Current Folder (ZIP)
                    </a>
                    <?php endif; ?>
                </div>

                <?php if ($folder && isset($folder['breadcrumbs']) && count($folder['breadcrumbs']) > 1): ?>
                <nav class="share-breadcrumbs">
                    <?php foreach ($folder['breadcrumbs'] as $index => $bc): ?>
                        <?php 
                        $is_last = ($index === count($folder['breadcrumbs']) - 1);
                        $bc_url = ($slug) ? "{$base}f/{$slug}" : "{$base}s/{$token}";
                        if ($bc['id'] != $folder['id']) $bc_url .= "?folder_id=" . $bc['id'];
                        ?>
                        <?php if ($is_last): ?>
                            <span class="bc-item active"><?= htmlspecialchars($bc['name']) ?></span>
                        <?php else: ?>
                            <a href="<?= $bc_url ?>" class="bc-item"><?= htmlspecialchars($bc['name']) ?></a>
                            <span class="bc-separator"><i class="fa-solid fa-chevron-right"></i></span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </nav>
                <?php endif; ?>

                <div class="gallery-grid">
                    <?php foreach ($items as $item): ?>
                        <div class="gallery-item">
                            <div class="gallery-thumb">
                                <?php if ($item['type'] === 'folder'): ?>
                                    <?php 
                                    $folder_url = ($slug) ? "{$base}f/{$slug}?folder_id={$item['id']}" : "{$base}s/{$token}?folder_id={$item['id']}";
                                    ?>
                                    <a href="<?= $folder_url ?>" style="color: inherit; text-decoration: none; width: 100%; height: 100%; display: flex; align-items: center; justify-content: center;">
                                        <i class="fa-solid fa-folder"></i>
                                    </a>
                                <?php elseif (strpos($item['mime_type'], 'image') !== false): ?>
                                    <img src="<?= $base ?>api/download.php?id=<?= $item['id'] ?>&preview=1" alt="Preview">
                                <?php else: ?>
                                    <i class="fa-solid fa-file"></i>
                                <?php endif; ?>
                            </div>
                            <div class="gallery-info">
                                <span class="gallery-name" title="<?= htmlspecialchars($item['name']) ?>"><?= htmlspecialchars($item['name']) ?></span>
                                <span class="gallery-meta"><?= $item['type'] === 'folder' ? 'Folder' : formatBytes($item['size']) ?></span>
                                <?php if ($item['type'] === 'file'): ?>
                                <a href="<?= $base ?>api/download.php?id=<?= $item['id'] ?>" class="btn btn-icon" style="float: right;" title="Download">
                                    <i class="fa-solid fa-download"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php elseif ($file): ?>
                <div class="file-details">
                    <div class="file-icon-large">
                        <?php 
                        $icon = 'fa-file';
                        if (strpos($file['mime_type'], 'image') !== false) $icon = 'fa-file-image';
                        elseif (strpos($file['mime_type'], 'video') !== false) $icon = 'fa-file-video';
                        elseif (strpos($file['mime_type'], 'pdf') !== false) $icon = 'fa-file-pdf';
                        ?>
                        <i class="fa-solid <?= $icon ?>"></i>
                    </div>
                    <h3 class="file-title"><?= htmlspecialchars($file['name']) ?></h3>
                    <p class="file-meta">
                        <?= formatBytes($file['size']) ?> &bull; 
                        <i class="fa-solid fa-eye"></i> <?= number_format($file['view_count']) ?> views &bull; 
                        <i class="fa-solid fa-download"></i> <?= number_format($file['download_count']) ?> downloads
                    </p>
                    
                    <div class="preview-container">
                        <div class="preview-body">
                            <?php if (strpos($file['mime_type'], 'image') !== false): ?>
                                <img src="<?= $base ?>api/download.php?token=<?= htmlspecialchars($token ?: $file['share_token']) ?>&preview=1" alt="Preview">
                            <?php elseif (strpos($file['mime_type'], 'video') !== false): ?>
                                <video src="<?= $base ?>api/download.php?token=<?= htmlspecialchars($token ?: $file['share_token']) ?>&preview=1" controls autoplay style="max-width: 100%;"></video>
                            <?php else: ?>
                                <div class="center" style="padding: 40px;"><p>No preview available.</p></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <a href="<?= $base ?>api/download.php?token=<?= htmlspecialchars($token ?: $file['share_token']) ?>" class="btn btn-primary btn-large btn-block mt-4">
                        <i class="fa-solid fa-download"></i> Download Now
                    </a>
                </div>
            <?php endif; ?>
            <div class="share-footer" style="margin-top: 3rem; text-align: center; padding-top: 1.5rem; border-top: 1px solid var(--border-color);">
                <p style="font-size: 0.85rem; color: var(--text-secondary);">Developed by <a href="https://www.facebook.com/share/18WnJDkZdP/" target="_blank" style="color: var(--accent-color); text-decoration: none; font-weight: 600;">CodingVerse</a></p>
            </div>
        </div>
    </div>
</body>
</html>
