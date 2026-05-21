<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyDrive - Login</title>
    <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
    <link rel="shortcut icon" href="assets/favicon.svg" type="image/svg+xml">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css?v=<?= filemtime('assets/style.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .auth-container {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
            padding: 2rem;
        }
        .auth-card {
            background: var(--surface-color);
            backdrop-filter: blur(12px);
            border: 1px solid var(--border-color);
            border-radius: 24px;
            padding: 3rem;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }
        .auth-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .auth-header .logo {
            margin: 0 auto 1rem;
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-secondary);
            font-size: 0.875rem;
        }
        .form-group input {
            width: 100%;
            background: rgba(0, 0, 0, 0.2);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            padding: 0.75rem 1rem;
            border-radius: 8px;
            font-family: inherit;
            transition: var(--transition);
        }
        .form-group input:focus {
            outline: none;
            border-color: var(--accent-color);
        }
        .auth-tabs {
            display: flex;
            margin-bottom: 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }
        .auth-tab {
            flex: 1;
            text-align: center;
            padding: 0.75rem;
            cursor: pointer;
            color: var(--text-secondary);
            border-bottom: 2px solid transparent;
            transition: var(--transition);
        }
        .auth-tab.active {
            color: var(--accent-color);
            border-bottom-color: var(--accent-color);
        }
        .error-msg {
            color: var(--danger-color);
            font-size: 0.875rem;
            margin-bottom: 1rem;
            text-align: center;
            display: none;
        }

        @media (max-width: 480px) {
            .auth-card {
                padding: 2rem 1.5rem;
                border-radius: 16px;
            }
            .auth-header h2 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header brand center">
                <div class="logo">
                    <i class="fa-solid fa-cloud"></i>
                </div>
                <h2>Personal Drive</h2>
            </div>

            <div class="auth-tabs">
                <div class="auth-tab active" id="tab-login" onclick="switchTab('login')">Login</div>
                <div class="auth-tab" id="tab-register" onclick="switchTab('register')">Register</div>
                <div class="auth-tab" id="tab-recover" style="display: none;">Recover</div>
            </div>

            <div class="error-msg" id="auth-error"></div>

            <form id="auth-form">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" required>
                </div>
                <div class="form-group" id="email-group" style="display: none;">
                    <label for="email">Email Address</label>
                    <input type="email" id="email">
                </div>
                <div class="form-group" id="pass-group">
                    <label for="password" id="pass-label">Password</label>
                    <div style="position: relative;">
                        <input type="password" id="password" required style="padding-right: 45px;">
                        <i class="fa-solid fa-eye-slash" id="toggle-pass" style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); cursor: pointer; color: var(--text-secondary); font-size: 1.1rem; transition: color 0.3s;"></i>
                    </div>
                    <div id="strength-container" style="display: none; margin-top: 0.75rem;">
                        <div style="height: 4px; background: rgba(255,255,255,0.1); border-radius: 2px; overflow: hidden;">
                            <div id="strength-bar" style="height: 100%; width: 0%; transition: all 0.3s ease;"></div>
                        </div>
                        <small id="strength-text" style="font-size: 0.7rem; color: var(--text-secondary); margin-top: 0.25rem; display: block;">Password strength</small>
                    </div>
                </div>
                <div class="form-group" id="recovery-group" style="display: none;">
                    <label for="recovery_code" id="recovery-label">Enter OTP Code</label>
                    <div style="display: flex; gap: 0.5rem;">
                        <input type="text" id="recovery_code" placeholder="6-digit code" style="flex: 1; letter-spacing: 2px; text-align: center; font-weight: bold;">
                        <button type="button" class="btn btn-secondary" id="send-otp-btn" style="display: none; white-space: nowrap;">Send OTP</button>
                    </div>
                    <small id="recovery-hint" style="color: var(--text-secondary); font-size: 0.75rem; display: block; margin-top: 0.5rem;">We will send a 6-digit code to your registered email.</small>
                </div>
                <button type="submit" class="btn btn-primary btn-block btn-large" id="submit-btn">Login</button>
                <div id="forgot-pass-link" style="text-align: center; margin-top: 1rem;">
                    <a href="#" onclick="switchTab('recover')" style="color: var(--accent-color); text-decoration: none; font-size: 0.85rem;">Forgot Password?</a>
                </div>
            </form>
            <div class="auth-footer" style="margin-top: 2rem; text-align: center;">
                <p style="font-size: 0.85rem; color: var(--text-secondary);">Developed by <a href="https://www.facebook.com/share/18WnJDkZdP/" target="_blank" style="color: var(--accent-color); text-decoration: none; font-weight: 600;">CodingVerse</a></p>
            </div>
        </div>
    </div>

    <script>
        let currentMode = 'login';
        
        function switchTab(mode) {
            currentMode = mode;
            document.getElementById('tab-login').classList.toggle('active', mode === 'login');
            document.getElementById('tab-register').classList.toggle('active', mode === 'register');
            document.getElementById('tab-recover').style.display = mode === 'recover' ? 'block' : 'none';
            document.getElementById('tab-recover').classList.toggle('active', mode === 'recover');
            
            document.getElementById('submit-btn').innerText = 
                mode === 'login' ? 'Login' : 
                (mode === 'register' ? 'Register' : 'Reset Password');
            
            document.getElementById('recovery-group').style.display = mode === 'recover' ? 'block' : 'none';
            document.getElementById('email-group').style.display = mode === 'register' ? 'block' : 'none';
            document.getElementById('send-otp-btn').style.display = mode === 'recover' ? 'block' : 'none';
            document.getElementById('recovery-label').innerText = mode === 'recover' ? 'Email OTP Code' : '';
            document.getElementById('recovery-hint').style.display = 'none';
            
            document.getElementById('pass-label').innerText = mode === 'recover' ? 'New Password' : 'Password';
            document.getElementById('forgot-pass-link').style.display = mode === 'login' ? 'block' : 'none';
            document.getElementById('auth-error').style.display = 'none';

            // Required attributes
            document.getElementById('recovery_code').required = mode === 'recover';
            document.getElementById('email').required = mode === 'register';
            document.getElementById('strength-container').style.display = (mode === 'register' || mode === 'recover') ? 'block' : 'none';
        }

        document.getElementById('auth-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const username = document.getElementById('username').value;
            const password = document.getElementById('password').value;
            const errorEl = document.getElementById('auth-error');
            const btn = document.getElementById('submit-btn');

            btn.disabled = true;
            btn.innerText = 'Please wait...';

            let url = 'api/login_action.php';
            let payload = { username, password };

            if (currentMode === 'register') {
                url = 'api/register_action.php';
                payload.email = document.getElementById('email').value;
            } else if (currentMode === 'recover') {
                payload.recovery_code = document.getElementById('recovery_code').value;
                payload.new_password = password;
                url = 'api/recover_action.php';
            }

            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                
                if (data.success) {
                    if (currentMode === 'recover') {
                        showToast('Password reset successfully! You can now login.', 'success');
                        switchTab('login');
                    } else if (currentMode === 'register') {
                        showToast('Registration successful! Please login.', 'success');
                        switchTab('login');
                    } else {
                        window.location.href = 'index.php';
                    }
                } else {
                    errorEl.innerText = data.error || 'Authentication failed';
                    errorEl.style.display = 'block';
                    showToast(data.error || 'Action failed', 'error');
                }
            } catch (err) {
                errorEl.innerText = 'Connection error';
                errorEl.style.display = 'block';
                showToast('Server connection error', 'error');
            } finally {
                btn.disabled = false;
                btn.innerText = currentMode === 'login' ? 'Login' : (currentMode === 'register' ? 'Register' : 'Reset Password');
            }
        });

        // Toggle Password Visibility
        const passwordInput = document.getElementById('password');
        const toggleBtn = document.getElementById('toggle-pass');

        toggleBtn.addEventListener('click', () => {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            toggleBtn.classList.toggle('fa-eye');
            toggleBtn.classList.toggle('fa-eye-slash');
            toggleBtn.style.color = type === 'text' ? 'var(--accent-color)' : 'var(--text-secondary)';
        });

        passwordInput.addEventListener('input', () => {
            if (currentMode === 'login') return;
            const val = passwordInput.value;
            let strength = 0;
            if (val.length >= 8) strength += 25;
            if (val.match(/[A-Z]/)) strength += 25;
            if (val.match(/[0-9]/)) strength += 25;
            if (val.match(/[^A-Za-z0-9]/)) strength += 25;

            const bar = document.getElementById('strength-bar');
            const text = document.getElementById('strength-text');
            bar.style.width = strength + '%';
            
            if (strength <= 25) { bar.style.background = '#ef4444'; text.innerText = 'Weak (Add numbers & caps)'; }
            else if (strength <= 50) { bar.style.background = '#f59e0b'; text.innerText = 'Fair (Add symbols)'; }
            else if (strength <= 75) { bar.style.background = '#3b82f6'; text.innerText = 'Good'; }
            else { bar.style.background = '#10b981'; text.innerText = 'Strong'; }
        });

        document.getElementById('send-otp-btn').addEventListener('click', async () => {
            const username = document.getElementById('username').value;
            const errorEl = document.getElementById('auth-error');
            const btn = document.getElementById('send-otp-btn');
            
            if (!username) {
                errorEl.innerText = 'Please enter your username first';
                errorEl.style.display = 'block';
                return;
            }

            btn.disabled = true;
            btn.innerText = 'Sending...';
            
            try {
                const res = await fetch('api/send_otp.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ username })
                });
                const data = await res.json();
                if (data.success) {
                    showToast('A 6-digit code has been sent to your registered email.');
                } else {
                    errorEl.innerText = data.error || 'Failed to send OTP';
                    errorEl.style.display = 'block';
                }
            } catch (err) {
                errorEl.innerText = 'Connection error';
                errorEl.style.display = 'block';
            } finally {
                btn.disabled = false;
                btn.innerText = 'Send Code';
            }
        });
        
        // Check for account deletion
        if (window.location.search.includes('deleted=1')) {
            showToast('Account successfully deleted. All your data has been wiped.', 'success');
        }

        function showToast(message, type = 'success') {
            const container = document.getElementById('toast-container');
            if (!container) return;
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
    </script>
    <style>
        @keyframes toast-in { from { bottom: 0; opacity: 0; } to { bottom: 2rem; opacity: 1; } }
        @keyframes toast-out { to { bottom: 0; opacity: 0; } }
    </style>
    <div id="toast-container" class="toast-container"></div>
</body>
</html>
