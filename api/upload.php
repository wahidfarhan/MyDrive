<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_check.php';

header('Content-Type: application/json');

$user_id = require_login();
validate_csrf();

$folder_id = $_POST['folder_id'] ?? null;
if ($folder_id === '' || $folder_id === 'null') $folder_id = null;

$path_string = $_POST['path'] ?? ''; // e.g. "Documents/Invoices/file.pdf"

if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'No file uploaded or upload error.']);
    exit;
}

$file = $_FILES['file'];
$size = $file['size'];

// Handle Path Recursion (Feature 7)
if (!empty($path_string)) {
    $parts = explode('/', $path_string);
    array_pop($parts); // Remove the filename from the path
    
    $current_parent = $folder_id;
    foreach ($parts as $folder_name) {
        $stmt = $pdo->prepare("SELECT id FROM folders WHERE user_id = ? AND name = ? AND parent_id " . ($current_parent ? "= ?" : "IS NULL"));
        $current_parent ? $stmt->execute([$user_id, $folder_name, $current_parent]) : $stmt->execute([$user_id, $folder_name]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            $current_parent = $existing['id'];
        } else {
            $stmt = $pdo->prepare("INSERT INTO folders (user_id, parent_id, name) VALUES (?, ?, ?)");
            $stmt->execute([$user_id, $current_parent, $folder_name]);
            $current_parent = $pdo->lastInsertId();
        }
    }
    $folder_id = $current_parent;
}

// Security Check: File Extension
$filename = basename($file['name']);
$ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
$blocked_extensions = ['php', 'php3', 'php4', 'php5', 'phtml', 'exe', 'msi', 'bat', 'sh', 'js', 'py'];

if (in_array($ext, $blocked_extensions)) {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['error' => 'File type not allowed for security reasons.']);
    exit;
}

// Quota Check
require_once __DIR__ . '/config.php';
$max_size = MAX_STORAGE_BYTES;
$stmt = $pdo->prepare("SELECT SUM(size) as total FROM files WHERE user_id = ?");
$stmt->execute([$user_id]);
$total = (int)$stmt->fetch()['total'] ?: 0;

if ($total + $size > $max_size) {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['error' => 'Storage quota exceeded (500MB limit).']);
    exit;
}

// Check for Name Collision
$final_filename = $filename;
$counter = 1;
while (true) {
    $stmt = $pdo->prepare("SELECT id FROM files WHERE user_id = ? AND name = ? AND folder_id " . ($folder_id ? "= ?" : "IS NULL") . " AND is_trash = 0");
    $folder_id ? $stmt->execute([$user_id, $final_filename, $folder_id]) : $stmt->execute([$user_id, $final_filename]);
    if (!$stmt->fetch()) break;

    $info = pathinfo($filename);
    $final_filename = $info['filename'] . " ($counter)" . (isset($info['extension']) ? "." . $info['extension'] : "");
    $counter++;
}
$filename = $final_filename;

// Duplicate Detection
$file_hash = md5_file($file['tmp_name']);
$force = isset($_POST['force']) && $_POST['force'] === 'true';

if (!$force) {
    $stmt = $pdo->prepare("SELECT name FROM files WHERE user_id = ? AND file_hash = ? AND is_trash = 0 LIMIT 1");
    $stmt->execute([$user_id, $file_hash]);
    $duplicate = $stmt->fetch();
    
    if ($duplicate) {
        echo json_encode([
            'warning' => 'duplicate',
            'message' => "A similar file named '{$duplicate['name']}' already exists. Do you want to upload it anyway?",
            'hash' => $file_hash
        ]);
        exit;
    }
}

$new_filename = uniqid() . '_' . preg_replace("/[^a-zA-Z0-9.]/", "_", $filename);
$upload_dir = __DIR__ . '/../storage/' . $user_id . '/';

if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

if (move_uploaded_file($file['tmp_name'], $upload_dir . $new_filename)) {
    $stmt = $pdo->prepare("INSERT INTO files (user_id, folder_id, name, size, mime_type, file_path, file_hash) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$user_id, $folder_id, $filename, $size, $file['type'], $new_filename, $file_hash]);
    
    log_activity($user_id, 'upload', "Uploaded file: $filename");
    
    echo json_encode(['success' => true]);
} else {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['error' => 'Failed to save file']);
}
