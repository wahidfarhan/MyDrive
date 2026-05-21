<?php
require_once __DIR__ . '/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$id = $_GET['id'] ?? null;
$token = $_GET['token'] ?? null;
$is_preview = isset($_GET['preview']) && $_GET['preview'] == '1';

if (!$id && !$token) {
    header('HTTP/1.1 400 Bad Request');
    echo 'Missing ID or Token';
    exit;
}

try {
    $file = null;
    if ($token) {
        $stmt = $pdo->prepare("SELECT * FROM files WHERE share_token = ?");
        $stmt->execute([$token]);
        $file = $stmt->fetch();
    } elseif ($id) {
        // Check if user is logged in
        require_once __DIR__ . '/auth_check.php';
        try {
            $user_id = require_login();
            $stmt = $pdo->prepare("SELECT * FROM files WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $user_id]);
            $file = $stmt->fetch();
        } catch (Exception $e) {
            // Not logged in, check if file is part of a shared collection in session
            $stmt = $pdo->prepare("SELECT f.*, si.share_id FROM files f JOIN share_items si ON f.id = si.file_id WHERE f.id = ?");
            $stmt->execute([$id]);
            $potential_file = $stmt->fetch();
            
            if ($potential_file) {
                $share_id = $potential_file['share_id'];
                if ($share_id && isset($_SESSION['bulk_share_access_' . $share_id])) {
                    // Check parent share limits
                    $stmt = $pdo->prepare("SELECT * FROM shares WHERE id = ?");
                    $stmt->execute([$share_id]);
                    $share = $stmt->fetch();
                    
                    if ($share) {
                        if ($share['expiry'] && strtotime($share['expiry']) < time()) die("Share link expired");
                        if ($share['delete_after_downloads'] !== null && $share['download_count'] >= $share['delete_after_downloads']) die("Download limit reached for this share");
                    }
                    
                    $file = $potential_file;
                } else {
                    // Check if any parent folder is shared in session
                    $curr_folder = $potential_file['folder_id'];
                    while ($curr_folder) {
                        if (isset($_SESSION['folder_access_' . $curr_folder])) {
                            // Check root share limits
                            $stmt = $pdo->prepare("SELECT * FROM folders WHERE id = ?");
                            $stmt->execute([$curr_folder]);
                            $f = $stmt->fetch();
                            if ($f) {
                                if ($f['share_expiry'] && strtotime($f['share_expiry']) < time()) die("Folder link expired");
                                if ($f['delete_after_downloads'] !== null && $f['download_count'] >= $f['delete_after_downloads']) die("Download limit reached for this folder share");
                            }
                            $file = $potential_file;
                            break;
                        }
                        $stmt = $pdo->prepare("SELECT parent_id FROM folders WHERE id = ?");
                        $stmt->execute([$curr_folder]);
                        $curr_folder = $stmt->fetchColumn();
                    }
                }

                if (!$file) {
                    header('HTTP/1.1 403 Forbidden');
                    echo 'Unauthorized access';
                    exit;
                }
            }
 else {
                header('HTTP/1.1 403 Forbidden');
                echo 'Unauthorized access';
                exit;
            }
        }
    }

    if ($file) {
        $is_owner = (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $file['user_id']);

        // Check Expiry & Limits
        if (isset($file['share_expiry']) && $file['share_expiry'] && strtotime($file['share_expiry']) < time()) {
            header('HTTP/1.1 403 Forbidden');
            echo 'Link has expired';
            exit;
        }

        // Only check limits for real downloads, not for UI previews/thumbnails
        if (!$is_preview) {
            if (isset($file['delete_after_views']) && $file['delete_after_views'] !== null && $file['view_count'] >= $file['delete_after_views']) {
                header('HTTP/1.1 403 Forbidden');
                echo 'View limit reached';
                exit;
            }
            if (isset($file['delete_after_downloads']) && $file['delete_after_downloads'] !== null && $file['download_count'] >= $file['delete_after_downloads']) {
                header('HTTP/1.1 403 Forbidden');
                echo 'Download limit reached';
                exit;
            }
            if (isset($file['share_one_time']) && $file['share_one_time'] == 1 && $file['download_count'] >= 1) {
                header('HTTP/1.1 403 Forbidden');
                echo 'This is a one-time download link and has already been used.';
                exit;
            }
            if (isset($file['delete_at']) && $file['delete_at'] && strtotime($file['delete_at']) < time()) {
                header('HTTP/1.1 403 Forbidden');
                echo 'Link has self-destructed';
                exit;
            }
        }

        $user_folder = $file['user_id'] . '/';
        $path = __DIR__ . '/../storage/' . $user_folder . $file['file_path'];
        
        // Fallback for old files in root storage
        if (!file_exists($path)) {
            $path = __DIR__ . '/../storage/' . $file['file_path'];
        }
        
        if (file_exists($path)) {
            // is_preview already defined at top
            if (!$is_preview) {
                $has_limit = (
                    (isset($file['delete_after_downloads']) && $file['delete_after_downloads'] !== null) || 
                    (isset($file['share_one_time']) && $file['share_one_time'] == 1)
                );
                
                if ($has_limit || !isset($_SESSION['downloaded_file_' . $file['id']])) {
                    $pdo->prepare("UPDATE files SET download_count = download_count + 1 WHERE id = ?")->execute([$file['id']]);
                    $_SESSION['downloaded_file_' . $file['id']] = true;
                }
                
                // Also increment parent share count if accessed via bulk share
                if (isset($share_id)) {
                    $pdo->prepare("UPDATE shares SET download_count = download_count + 1 WHERE id = ?")->execute([$share_id]);
                }
            }

            if ($is_preview && strpos($file['mime_type'], 'image/') === 0) {
                // Resize image for preview to save memory and bandwidth
                $maxWidth = 200;
                $maxHeight = 200;
                
                list($width, $height) = getimagesize($path);
                $ratio = $width / $height;
                
                if ($width > $maxWidth || $height > $maxHeight) {
                    if ($maxWidth / $maxHeight > $ratio) {
                        $newWidth = $maxHeight * $ratio;
                        $newHeight = $maxHeight;
                    } else {
                        $newHeight = $maxWidth / $ratio;
                        $newWidth = $maxWidth;
                    }
                    
                    $src = null;
                    $mime = strtolower($file['mime_type']);
                    if (function_exists('imagecreatefromjpeg')) {
                        if ($mime == 'image/jpeg' || $mime == 'image/jpg' || $mime == 'image/pjpeg') $src = imagecreatefromjpeg($path);
                        elseif ($mime == 'image/png' && function_exists('imagecreatefrompng')) $src = imagecreatefrompng($path);
                        elseif ($mime == 'image/gif' && function_exists('imagecreatefromgif')) $src = imagecreatefromgif($path);
                        elseif ($mime == 'image/webp' && function_exists('imagecreatefromwebp')) $src = imagecreatefromwebp($path);
                    }
                    
                    if ($src) {
                        $dst = imagecreatetruecolor($newWidth, $newHeight);
                        // Preserve transparency for PNG/WebP
                        if ($mime == 'image/png' || $mime == 'image/webp') {
                            imagealphablending($dst, false);
                            imagesavealpha($dst, true);
                        }
                        
                        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                        
                        header('Content-Type: image/jpeg');
                        imagejpeg($dst, null, 70);
                        imagedestroy($src);
                        imagedestroy($dst);
                        exit;
                    }
                }
            }

            // Clean output buffer to prevent corrupted images
            if (ob_get_length()) ob_clean();

            // FALLBACK: If resizing is skipped or fails, serve original
            header('Content-Description: File Transfer');
            header('Content-Type: ' . $file['mime_type']);
            header('Content-Disposition: ' . ($is_preview ? 'inline' : 'attachment') . '; filename="' . basename($file['name']) . '"');
            if (!$is_preview) {
                header('Content-Length: ' . $file['size']);
            }
            readfile($path);
            exit;
        } else {
            header('HTTP/1.1 404 Not Found');
            echo 'File not found on disk';
        }
    } else {
        header('HTTP/1.1 404 Not Found');
        echo 'File not found';
    }
} catch (Exception $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo $e->getMessage();
}
