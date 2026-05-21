<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/mailer.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$username = trim($input['username'] ?? '');

if (!$username) {
    echo json_encode(['error' => 'Username is required']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, email FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !$user['email']) {
        echo json_encode(['error' => 'User or registered email not found']);
        exit;
    }

    $otp = rand(100000, 999999);
    $otp_hash = password_hash($otp, PASSWORD_DEFAULT);
    $expiry = date('Y-m-d H:i:s', strtotime('+15 minutes'));

    $stmt = $pdo->prepare("UPDATE users SET otp_code = ?, otp_expiry = ? WHERE id = ?");
    $stmt->execute([$otp_hash, $expiry, $user['id']]);

    if (sendRecoveryEmail($user['email'], $otp)) {
        echo json_encode(['success' => true, 'message' => 'OTP sent to your email']);
    } else {
        echo json_encode(['error' => 'Failed to send email. Please check server configuration.']);
    }

} catch (Exception $e) {
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
}
?>
