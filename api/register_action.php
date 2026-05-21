<?php
require_once __DIR__ . '/db.php';
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('HTTP/1.1 405 Method Not Allowed');
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$username = trim($input['username'] ?? '');
$password = $input['password'] ?? '';
$email = trim($input['email'] ?? '');

if (!$username || !$password || !$email) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'Username, password, and email are required']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'Invalid email address']);
    exit;
}

if (strlen($password) < 6) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'Password must be at least 6 characters']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        header('HTTP/1.1 409 Conflict');
        echo json_encode(['error' => 'Username already exists']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        header('HTTP/1.1 409 Conflict');
        echo json_encode(['error' => 'Email address is already registered']);
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, email) VALUES (?, ?, ?)");
    $stmt->execute([$username, $hash, $email]);
    
    $new_user_id = $pdo->lastInsertId();
    $_SESSION['user_id'] = $new_user_id;

    // Create user storage folder
    $user_dir = __DIR__ . '/../storage/' . $new_user_id;
    if (!is_dir($user_dir)) {
        mkdir($user_dir, 0755, true);
    }
    
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['error' => 'Registration failed: ' . $e->getMessage()]);
}
?>
