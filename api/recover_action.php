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
$recovery_code = trim($input['recovery_code'] ?? '');
$new_password = $input['new_password'] ?? '';

if (!$username || !$recovery_code || !$new_password) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'Username, recovery code, and new password are required']);
    exit;
}

if (strlen($new_password) < 6) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'New password must be at least 6 characters']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, otp_code, otp_expiry FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !$user['otp_code'] || !password_verify($recovery_code, $user['otp_code'])) {
        header('HTTP/1.1 401 Unauthorized');
        echo json_encode(['error' => 'Invalid username or recovery code']);
        exit;
    }

    if (strtotime($user['otp_expiry']) < time()) {
        header('HTTP/1.1 401 Unauthorized');
        echo json_encode(['error' => 'Recovery code has expired. Please request a new one.']);
        exit;
    }

    // Rate Limit Check
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM activity_log WHERE user_id = ? AND action = 'profile_update' AND details LIKE '%password%' AND created_at > datetime('now', '-1 day')");
    $stmt->execute([$user['id']]);
    $change_count = $stmt->fetchColumn();

    if ($change_count >= 2) {
        echo json_encode(['error' => 'Rate limit exceeded: You can only change your password 2 times per day.']);
        exit;
    }

    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, otp_code = NULL, otp_expiry = NULL WHERE id = ?");
    $stmt->execute([$new_hash, $user['id']]);

    // Log the activity so it counts towards the limit
    log_activity($user['id'], 'profile_update', "Changed account password (Recovery)");

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['error' => 'Recovery failed: ' . $e->getMessage()]);
}
?>
