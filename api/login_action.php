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

if (!$username || !$password) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'Username and password are required']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, username, password_hash, email, failed_logins, last_failed_login FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user) {
        header('HTTP/1.1 401 Unauthorized');
        echo json_encode(['error' => 'Invalid username or password']);
        exit;
    }

    // Brute-force check (5 attempts, 15 min lock)
    if ($user['failed_logins'] >= 5) {
        $last_failed = strtotime($user['last_failed_login']);
        $lockout_time = 15 * 60; // 15 minutes
        if (time() - $last_failed < $lockout_time) {
            $remaining = ceil(($lockout_time - (time() - $last_failed)) / 60);
            header('HTTP/1.1 429 Too Many Requests');
            echo json_encode(['error' => "Account locked due to multiple failed attempts. Try again in $remaining minutes."]);
            exit;
        }
    }

    if (password_verify($password, $user['password_hash'])) {
        // Success: Reset failures
        $stmt = $pdo->prepare("UPDATE users SET failed_logins = 0, last_failed_login = NULL WHERE id = ?");
        $stmt->execute([$user['id']]);

        $_SESSION['user_id'] = $user['id'];
        
        // Send login notification
        require_once __DIR__ . '/mailer.php';
        sendLoginNotification($user['email'], $user['username']);

        echo json_encode(['success' => true]);
    } else {
        // Failure: Increment counter
        $stmt = $pdo->prepare("UPDATE users SET failed_logins = failed_logins + 1, last_failed_login = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$user['id']]);

        log_activity($user['id'], 'Failed Login', 'Incorrect password attempt from ' . $_SERVER['REMOTE_ADDR']);

        header('HTTP/1.1 401 Unauthorized');
        echo json_encode(['error' => 'Invalid username or password']);
    }
} catch (Exception $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['error' => 'Login failed: ' . $e->getMessage()]);
}
?>
