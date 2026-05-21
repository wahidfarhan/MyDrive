<?php
require_once __DIR__ . '/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('HTTP/1.1 403 Forbidden');
    exit;
}

$file_id = $_GET['id'] ?? '';
if (!$file_id) exit;

try {
    $stmt = $pdo->prepare("SELECT user_id, file_path, mime_type FROM files WHERE id = ?");
    $stmt->execute([$file_id]);
    $file = $stmt->fetch();

    if (!$file || strpos($file['mime_type'], 'image/') !== 0) {
        die("Not an image or file not found");
    }

    $user_folder = $file['user_id'] . '/';
    $source_path = __DIR__ . '/../storage/' . $user_folder . $file['file_path'];
    
    if (!file_exists($source_path)) {
        $source_path = __DIR__ . '/../storage/' . $file['file_path'];
    }

    if (!file_exists($source_path)) {
        die("Source file missing: " . $file['file_path']);
    }

    // Cache directory
    $cache_dir = __DIR__ . '/../storage/thumbnails';
    if (!file_exists($cache_dir)) mkdir($cache_dir, 0777, true);

    $thumb_path = $cache_dir . '/' . $file_id . '.jpg';

    // If cached version exists, serve it
    if (file_exists($thumb_path) && filemtime($thumb_path) > filemtime($source_path)) {
        header('Content-Type: image/jpeg');
        readfile($thumb_path);
        exit;
    }

    // Fallback if GD library is not installed
    if (!extension_loaded('gd')) {
        header('Content-Type: ' . (getimagesize($source_path)['mime'] ?? 'image/jpeg'));
        readfile($source_path);
        exit;
    }

    // Generate thumbnail
    $info = getimagesize($source_path);
    if (!$info) exit;
    $mime = $info['mime'];

    switch ($mime) {
        case 'image/jpeg': $src_img = @imagecreatefromjpeg($source_path); break;
        case 'image/png':  $src_img = @imagecreatefrompng($source_path); break;
        case 'image/gif':  $src_img = @imagecreatefromgif($source_path); break;
        case 'image/webp': $src_img = @imagecreatefromwebp($source_path); break;
        default: exit;
    }

    if (!$src_img) {
        header('Content-Type: ' . $mime);
        readfile($source_path);
        exit;
    }

    $width = $info[0];
    $height = $info[1];
    
    // Calculate square crop
    $min_dim = min($width, $height);
    $src_x = ($width > $min_dim) ? ($width - $min_dim) / 2 : 0;
    $src_y = ($height > $min_dim) ? ($height - $min_dim) / 2 : 0;

    $thumb_size = 200;
    $thumb_img = imagecreatetruecolor($thumb_size, $thumb_size);
    
    // Handle transparency for PNG/WebP
    imagealphablending($thumb_img, false);
    imagesavealpha($thumb_img, true);
    $transparent = imagecolorallocatealpha($thumb_img, 255, 255, 255, 127);
    imagefilledrectangle($thumb_img, 0, 0, $thumb_size, $thumb_size, $transparent);

    // Center crop and resize
    imagecopyresampled($thumb_img, $src_img, 0, 0, $src_x, $src_y, $thumb_size, $thumb_size, $min_dim, $min_dim);

    // Save to cache as JPEG for performance
    ob_clean();
    header('Content-Type: image/jpeg');
    imagejpeg($thumb_img, $thumb_path, 85);
    imagejpeg($thumb_img, null, 85);

    imagedestroy($src_img);
    imagedestroy($thumb_img);

} catch (Exception $e) {
    exit;
}
?>
