<?php
require_once __DIR__ . '/db.php';
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$username = trim($input['username'] ?? '');
$otp = trim($input['otp'] ?? '');

if (!$username || !$otp) {
    echo json_encode(['error' => 'Username and OTP are required']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, otp_code, otp_expiry FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !$user['otp_code'] || !password_verify($otp, $user['otp_code'])) {
        echo json_encode(['error' => 'Invalid OTP code']);
        exit;
    }

    if (strtotime($user['otp_expiry']) < time()) {
        echo json_encode(['error' => 'OTP has expired']);
        exit;
    }

    // Success - we don't clear the OTP yet, because recover_action.php will use it to actually change the password
    // Or we could store a "verified" flag in session.
    $_SESSION['otp_verified_user'] = $username;
    
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    echo json_encode(['error' => 'Verification failed: ' . $e->getMessage()]);
}
?>
