<?php
require_once __DIR__ . '/api/db.php';
require_once __DIR__ . '/api/auth_check.php';

$user_id = require_login();

// Fetch current user data
$stmt = $pdo->prepare("SELECT username, email, created_at FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    header("Location: logout.php");
    exit;
}

$csrf_token = $_SESSION['csrf_token'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - MyDrive</title>
    <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css?v=<?= filemtime('assets/style.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta name="csrf-token" content="<?= $csrf_token ?>">
    <style>
        .settings-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 2rem;
        }
        @media (max-width: 768px) {
            .settings-container {
                padding: 1rem;
            }
            .settings-section {
                padding: 1.5rem;
                border-radius: 12px;
            }
            .profile-header {
                flex-direction: column;
                text-align: center;
                gap: 1rem;
            }
        }
        .settings-section {
            background: var(--surface-color);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .settings-section h2 {
            font-size: 1.25rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .settings-section h2 i {
            color: var(--accent-color);
        }
        .form-row {
            margin-bottom: 1.5rem;
        }
        .form-row label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-secondary);
            font-size: 0.9rem;
        }
        .form-row input {
            width: 100%;
            padding: 0.75rem 1rem;
            background: rgba(0, 0, 0, 0.2);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            color: white;
            font-family: inherit;
        }
        .form-row input:focus {
            outline: none;
            border-color: var(--accent-color);
        }
        .profile-header {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .profile-avatar {
            width: 80px;
            height: 80px;
            background: var(--accent-color);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            font-weight: 700;
        }
        .profile-info h1 {
            font-size: 1.5rem;
            margin-bottom: 0.25rem;
        }
        .profile-info p {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }
    </style>
</head>
<body class="dark-mode">
    <div class="app-container">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="brand">
                    <i class="fa-solid fa-cloud-bolt"></i>
                    <span>MyDrive</span>
                </div>
                <button class="mobile-close-sidebar" id="mobile-close-sidebar"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <nav class="sidebar-nav">
                <a href="index.php" class="nav-item">
                    <i class="fa-solid fa-house"></i>
                    <span>Dashboard</span>
                </a>
                <a href="settings.php" class="nav-item active">
                    <i class="fa-solid fa-gear"></i>
                    <span>Settings</span>
                </a>
                <a href="#" onclick="window.logout(); return false;" class="nav-item text-danger">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    <span>Logout</span>
                </a>
            </nav>
        </aside>
        <div class="sidebar-overlay" id="sidebar-overlay"></div>

        <main class="main-content">
            <header class="topbar">
                <div class="topbar-left">
                    <button class="menu-toggle" id="menu-toggle">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <h1 class="page-title">Settings</h1>
                </div>
                <div class="user-actions">
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fa-solid fa-arrow-left"></i> <span class="hide-mobile">Back to Drive</span>
                    </a>
                </div>
            </header>

            <div class="settings-container">
                <div class="profile-header">
                    <div class="profile-avatar"><?= strtoupper(substr($user['username'], 0, 1)) ?></div>
                    <div class="profile-info">
                        <h1><?= htmlspecialchars($user['username']) ?></h1>
                        <p>Member since <?= date('F Y', strtotime($user['created_at'])) ?></p>
                    </div>
                </div>

                <div class="settings-section">
                    <h2><i class="fa-solid fa-envelope"></i> Email Settings</h2>
                    <form id="email-form">
                        <div class="form-row">
                            <label>Current Email</label>
                            <input type="email" id="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Update Email</button>
                    </form>
                </div>

                <div class="settings-section">
                    <h2><i class="fa-solid fa-key"></i> Change Password</h2>
                    <form id="password-form">
                        <div class="form-row">
                            <label>Current Password <a href="#" id="forgot-current-link" style="float: right; color: var(--accent-color); text-decoration: none; font-size: 0.8rem;">Forgot?</a></label>
                            <input type="password" id="current_password" required>
                        </div>
                        <div id="settings-recovery-group" style="display: none; margin-bottom: 1.5rem; padding: 1.25rem; background: rgba(59, 130, 246, 0.08); border-radius: 12px; border: 1px solid var(--accent-color);">
                            <label style="font-size: 0.85rem; color: var(--text-primary); font-weight: 600;">Account Recovery</label>
                            <div style="display: flex; gap: 0.5rem; margin-top: 0.75rem;">
                                <input type="text" id="settings_otp" placeholder="Enter 6-digit code" style="flex: 1; letter-spacing: 2px; text-align: center; font-weight: bold;">
                                <button type="button" class="btn btn-secondary btn-sm" id="send-settings-otp">Send OTP</button>
                            </div>
                            <button type="button" class="btn btn-primary btn-block btn-sm" id="verify-settings-otp" style="display: none; margin-top: 0.75rem;">Verify OTP</button>
                            <small id="otp-hint" style="display: block; margin-top: 0.75rem; font-size: 0.75rem; color: var(--text-secondary);">Verify your identity to enable new password fields.</small>
                        </div>
                        <div class="form-row">
                            <label>New Password</label>
                            <input type="password" id="new_password" required minlength="6" disabled>
                        </div>
                        <div class="form-row">
                            <label>Confirm New Password</label>
                            <input type="password" id="confirm_password" required minlength="6" disabled>
                        </div>
                        <div class="settings-section danger-zone" style="border: 1px solid #ef4444; background: rgba(239, 68, 68, 0.05);">
                    <h2 style="color: #ef4444;"><i class="fa-solid fa-triangle-exclamation"></i> Danger Zone</h2>
                    <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 1.5rem;">Once you delete your account, there is no going back. Please be certain.</p>
                    <button type="button" class="btn btn-danger" id="delete-account-btn">Delete My Account</button>
                </div>
            </div>
        </main>
    </div>

    <!-- Confirm Modal (Reuse from index.php) -->
    <div class="modal" id="confirm-modal">
        <div class="modal-content" style="max-width: 400px;">
            <div class="modal-header">
                <h2 id="confirm-title">Confirm Action</h2>
            </div>
            <div class="modal-body">
                <p id="confirm-message" style="margin-bottom: 1.5rem; color: var(--text-secondary); line-height: 1.5;"></p>
                <div class="modal-actions" style="display: flex; gap: 0.75rem;">
                    <button class="btn btn-secondary" id="confirm-cancel" style="flex: 1;">Cancel</button>
                    <button class="btn btn-primary" id="confirm-ok" style="flex: 1;">Confirm</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Reusing shared components logic -->
    <div id="toast-container" class="toast-container"></div>
    
    <script>
        const CSRF_TOKEN = '<?= $csrf_token ?>';

        function showToast(message, type = 'info') {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            toast.innerHTML = `
                <i class="fa-solid ${type === 'success' ? 'fa-circle-check' : (type === 'error' ? 'fa-circle-xmark' : 'fa-circle-info')}"></i>
                <span>${message}</span>
            `;
            
            container.appendChild(toast);
            
            setTimeout(() => {
                toast.classList.add('fade-out');
                setTimeout(() => toast.remove(), 400);
            }, 3000);
        }

        // Confirm Modal Helper
        function showConfirmModal(title, message, confirmText = 'Confirm', type = 'primary') {
            return new Promise((resolve) => {
                const modal = document.getElementById('confirm-modal');
                const titleEl = document.getElementById('confirm-title');
                const msgEl = document.getElementById('confirm-message');
                const oldOkBtn = document.getElementById('confirm-ok');
                const oldCancelBtn = document.getElementById('confirm-cancel');

                const okBtn = oldOkBtn.cloneNode(true);
                const cancelBtn = oldCancelBtn.cloneNode(true);
                oldOkBtn.parentNode.replaceChild(okBtn, oldOkBtn);
                oldCancelBtn.parentNode.replaceChild(cancelBtn, oldCancelBtn);

                titleEl.innerText = title;
                msgEl.innerText = message;
                okBtn.innerText = confirmText;
                okBtn.className = `btn btn-${type}`;
                
                modal.classList.add('active');

                okBtn.addEventListener('click', () => {
                    modal.classList.remove('active');
                    resolve(true);
                });

                cancelBtn.addEventListener('click', () => {
                    modal.classList.remove('active');
                    resolve(false);
                });
            });
        }

        const CSRF_TOKEN = '<?= $csrf_token ?>';
        
        // Account Deletion
        document.getElementById('delete-account-btn').addEventListener('click', async () => {
            const confirmed = await showConfirmModal(
                'Delete Account', 
                'WARNING: This will permanently delete your account and ALL your files. This action cannot be undone.', 
                'Delete Permanently', 
                'danger'
            );

            if (confirmed) {
                try {
                    const res = await fetch('api/delete_account.php', {
                        method: 'POST',
                        headers: { 'X-CSRF-Token': CSRF_TOKEN }
                    });
                    const data = await res.json();
                    if (data.success) {
                        window.location.href = 'login.php?deleted=1';
                    } else {
                        showToast(data.error || 'Failed to delete account', 'error');
                    }
                } catch (err) {
                    showToast('Connection error', 'error');
                }
            }
        });

        document.getElementById('email-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const email = document.getElementById('email').value;
            const btn = e.target.querySelector('button');
            
            btn.disabled = true;
            try {
                const res = await fetch('api/update_profile.php', {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': CSRF_TOKEN
                    },
                    body: JSON.stringify({ action: 'update_email', email })
                });
                const data = await res.json();
                if (data.success) showToast('Email updated successfully', 'success');
                else showToast(data.error || 'Failed to update email', 'error');
            } catch (err) {
                showToast('Connection error', 'error');
            } finally {
                btn.disabled = false;
            }
        });

        const USERNAME = '<?= $user['username'] ?>';
        let useRecoveryMode = false;
        let otpCooldown = 0;
        let isOtpVerified = false;

        document.getElementById('forgot-current-link').addEventListener('click', (e) => {
            e.preventDefault();
            useRecoveryMode = !useRecoveryMode;
            document.getElementById('settings-recovery-group').style.display = useRecoveryMode ? 'block' : 'none';
            document.getElementById('current_password').required = !useRecoveryMode;
            document.getElementById('current_password').parentElement.style.opacity = useRecoveryMode ? '0.5' : '1';
            document.getElementById('current_password').disabled = useRecoveryMode;
            
            // Toggle password fields based on verification state
            const passFields = [document.getElementById('new_password'), document.getElementById('confirm_password')];
            passFields.forEach(f => f.disabled = useRecoveryMode && !isOtpVerified);
            
            e.target.innerText = useRecoveryMode ? 'Use Password' : 'Forgot?';
        });

        function startOtpTimer() {
            otpCooldown = 60;
            const btn = document.getElementById('send-settings-otp');
            btn.disabled = true;
            const timer = setInterval(() => {
                otpCooldown--;
                btn.innerText = `Resend (${otpCooldown}s)`;
                if (otpCooldown <= 0) {
                    clearInterval(timer);
                    btn.disabled = false;
                    btn.innerText = 'Send OTP';
                }
            }, 1000);
        }

        document.getElementById('send-settings-otp').addEventListener('click', async (e) => {
            const btn = e.target;
            btn.disabled = true;
            btn.innerText = 'Sending...';
            try {
                const res = await fetch('api/send_otp.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ username: USERNAME })
                });
                const data = await res.json();
                if (data.success) {
                    showToast('OTP sent to your email', 'success');
                    startOtpTimer();
                    document.getElementById('verify-settings-otp').style.display = 'block';
                    document.getElementById('otp-hint').innerText = 'Check your email for the 6-digit code.';
                } else {
                    showToast(data.error || 'Failed to send OTP', 'error');
                    btn.disabled = false;
                    btn.innerText = 'Send OTP';
                }
            } catch (err) {
                showToast('Connection error', 'error');
                btn.disabled = false;
                btn.innerText = 'Send OTP';
            }
        });

        document.getElementById('verify-settings-otp').addEventListener('click', async (e) => {
            const otp = document.getElementById('settings_otp').value;
            if (otp.length < 6) return showToast('Enter 6-digit OTP', 'error');
            
            const btn = e.target;
            btn.disabled = true;
            btn.innerText = 'Verifying...';
            
            try {
                const res = await fetch('api/verify_otp.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ username: USERNAME, otp })
                });
                const data = await res.json();
                if (data.success) {
                    showToast('OTP Verified! You can now set a new password.', 'success');
                    isOtpVerified = true;
                    document.getElementById('new_password').disabled = false;
                    document.getElementById('confirm_password').disabled = false;
                    document.getElementById('settings-recovery-group').style.borderColor = '#10b981';
                    document.getElementById('settings-recovery-group').style.background = 'rgba(16, 185, 129, 0.05)';
                    btn.innerText = 'Verified ✓';
                    btn.classList.replace('btn-primary', 'btn-success');
                    document.getElementById('settings_otp').disabled = true;
                } else {
                    showToast(data.error || 'Invalid OTP', 'error');
                    btn.disabled = false;
                    btn.innerText = 'Verify OTP';
                }
            } catch (err) {
                showToast('Connection error', 'error');
                btn.disabled = false;
                btn.innerText = 'Verify OTP';
            }
        });

        document.getElementById('password-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const current_password = document.getElementById('current_password').value;
            const new_password = document.getElementById('new_password').value;
            const confirm_password = document.getElementById('confirm_password').value;
            const otp_code = document.getElementById('settings_otp').value;
            const btn = e.target.querySelector('button');

            if (new_password !== confirm_password) {
                showToast('Passwords do not match', 'error');
                return;
            }

            btn.disabled = true;
            try {
                let res;
                if (useRecoveryMode) {
                    // Use recover_action API
                    res = await fetch('api/recover_action.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ username: USERNAME, recovery_code: otp_code, new_password })
                    });
                } else {
                    // Use standard profile update API
                    res = await fetch('api/update_profile.php', {
                        method: 'POST',
                        headers: { 
                            'Content-Type': 'application/json',
                            'X-CSRF-Token': CSRF_TOKEN
                        },
                        body: JSON.stringify({ action: 'change_password', current_password, new_password })
                    });
                }
                const data = await res.json();
                if (data.success) {
                    showToast('Password changed successfully', 'success');
                    e.target.reset();
                } else {
                    showToast(data.error || 'Failed to change password', 'error');
                }
            } catch (err) {
                showToast('Connection error', 'error');
            } finally {
                btn.disabled = false;
            }
        });

        window.logout = async () => {
            if (!confirm('Are you sure you want to log out?')) return;
            try {
                const res = await fetch('api/logout.php', { 
                    method: 'POST',
                    headers: { 'X-CSRF-Token': CSRF_TOKEN }
                });
                const data = await res.json();
                if (data.success) window.location.href = 'login.php';
            } catch (err) {
                console.error('Logout failed');
            }
        };

        // Mobile Sidebar Logic
        const menuToggle = document.getElementById('menu-toggle');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        const closeBtn = document.getElementById('mobile-close-sidebar');

        if (menuToggle) {
            menuToggle.addEventListener('click', () => {
                sidebar.classList.add('active');
                overlay.classList.add('active');
            });
        }

        if (overlay) {
            overlay.addEventListener('click', () => {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
            });
        }

        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
            });
        }
    </script>
</body>
</html>
