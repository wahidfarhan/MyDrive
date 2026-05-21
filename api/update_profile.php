<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_check.php';

header('Content-Type: application/json');

$user_id = require_login();
validate_csrf();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

try {
    if ($action === 'update_email') {
        $email = trim($input['email'] ?? '');
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['error' => 'Invalid email address']);
            exit;
        }

        // Check if email taken
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user_id]);
        if ($stmt->fetch()) {
            echo json_encode(['error' => 'Email address is already in use by another account']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE users SET email = ? WHERE id = ?");
        $stmt->execute([$email, $user_id]);
        
        log_activity($user_id, 'profile_update', "Updated email address");
        echo json_encode(['success' => true]);
    } 
    elseif ($action === 'change_password') {
        $current = $input['current_password'] ?? '';
        $new = $input['new_password'] ?? '';

        if (strlen($new) < 6) {
            echo json_encode(['error' => 'New password must be at least 6 characters']);
            exit;
        }

        // Rate Limit: Max 2 password changes per 24 hours
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM activity_log WHERE user_id = ? AND action = 'profile_update' AND details LIKE '%password%' AND created_at > datetime('now', '-1 day')");
        $stmt->execute([$user_id]);
        $change_count = $stmt->fetchColumn();

        if ($change_count >= 2) {
            echo json_encode(['error' => 'Rate limit exceeded: You can only change your password 2 times per day.']);
            exit;
        }

        // Verify current password
        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $hash = $stmt->fetchColumn();

        if (!password_verify($current, $hash)) {
            echo json_encode(['error' => 'Current password is incorrect']);
            exit;
        }

        $new_hash = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $stmt->execute([$new_hash, $user_id]);

        log_activity($user_id, 'profile_update', "Changed account password");
        echo json_encode(['success' => true]);
    } 
    else {
        echo json_encode(['error' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
