<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/api/db.php';
$stmt = $pdo->prepare("SELECT is_admin, username FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user || $user['is_admin'] != 1) {
    header("Location: index.php");
    exit;
}

$username = htmlspecialchars($user['username']);
$csrf_token = $_SESSION['csrf_token'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - MyDrive</title>
    <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css?v=<?= filemtime('assets/style.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta name="csrf-token" content="<?= $csrf_token ?>">
    <style>
        .admin-container {
            padding: 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        .user-card-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        .user-card {
            background: var(--surface-color);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 1.5rem;
            transition: transform 0.3s ease, border-color 0.3s ease;
        }
        .user-card:hover {
            transform: translateY(-5px);
            border-color: var(--accent-color);
        }
        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.25rem;
        }
        .user-avatar {
            width: 48px;
            height: 48px;
            background: var(--accent-color);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            font-weight: 600;
        }
        .user-details h3 {
            font-size: 1.1rem;
            margin-bottom: 0.25rem;
        }
        .user-details span {
            font-size: 0.8rem;
            color: var(--text-secondary);
        }
        .storage-usage {
            margin-top: 1rem;
        }
        .usage-bar {
            height: 6px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 3px;
            margin: 0.5rem 0;
            overflow: hidden;
        }
        .usage-fill {
            height: 100%;
            background: var(--accent-color);
            border-radius: 3px;
        }
        .usage-text {
            font-size: 0.8rem;
            color: var(--text-secondary);
            display: flex;
            justify-content: space-between;
        }
        .badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .badge-admin { background: rgba(59, 130, 246, 0.2); color: #3b82f6; }
        .badge-user { background: rgba(148, 163, 184, 0.15); color: #94a3b8; }

        .user-actions {
            margin-top: 1.5rem;
            display: flex;
            justify-content: flex-end;
            gap: 0.75rem;
        }
        .btn-delete-user {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
            border: 1px solid rgba(239, 68, 68, 0.2);
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .btn-delete-user:hover {
            background: var(--danger-color);
            color: white;
            transform: scale(1.02);
        }

        @media (max-width: 768px) {
            .admin-container { padding: 1rem; }
            .admin-header { flex-direction: column; align-items: flex-start; gap: 1rem; }
        }
    </style>
</head>
<body class="dark-mode">
    <div class="app-container">
        <!-- Reusing sidebar for consistency -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="brand">
                    <i class="fa-solid fa-cloud-bolt"></i>
                    <span>MyDrive</span>
                </div>
            </div>
            <nav class="sidebar-nav">
                <a href="index.php" class="nav-item">
                    <i class="fa-solid fa-house"></i>
                    <span>Back to Drive</span>
                </a>
            </nav>
        </aside>

        <main class="main-content">
            <div class="admin-container">
                <div class="admin-header">
                    <h1 class="page-title">Admin Panel - Users</h1>
                    <div class="user-profile">
                        <div class="user-avatar"><?= substr($username, 0, 1) ?></div>
                        <span><?= $username ?></span>
                    </div>
                </div>

                <div id="users-list" class="user-card-list">
                    <!-- Users will be loaded here -->
                    <div class="loading">Loading users...</div>
                </div>
            </div>
        </main>
    </div>

    <script>
        const CSRF_TOKEN = '<?= $csrf_token ?>';

        function formatBytes(bytes, decimals = 2) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const dm = decimals < 0 ? 0 : decimals;
            const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
        }

        async function loadUsers() {
            try {
                const res = await fetch('api/admin_users.php', {
                    headers: { 'X-CSRF-Token': CSRF_TOKEN }
                });
                const data = await res.json();
                
                if (data.success) {
                    renderUsers(data.users);
                } else {
                    document.getElementById('users-list').innerHTML = `<div class="error-state"><h3>${data.error}</h3></div>`;
                }
            } catch (err) {
                document.getElementById('users-list').innerHTML = `<div class="error-state"><h3>Failed to load users</h3></div>`;
            }
        }

        function renderUsers(users) {
            const list = document.getElementById('users-list');
            <?php require_once __DIR__ . '/api/config.php'; ?>
            const maxStorage = <?= MAX_STORAGE_BYTES ?>;

            list.innerHTML = users.map(user => {
                const used = parseInt(user.used_storage) || 0;
                const percentage = Math.min(100, (used / maxStorage) * 100);
                
                return `
                    <div class="user-card">
                        <div class="user-info">
                            <div class="user-avatar">${user.username.charAt(0).toUpperCase()}</div>
                            <div class="user-details">
                                <h3>${user.username}</h3>
                                <span>Joined ${new Date(user.created_at).toLocaleDateString()}</span>
                                <div style="margin-top: 5px;">
                                    <span class="badge ${user.is_admin == 1 ? 'badge-admin' : 'badge-user'}">
                                        ${user.is_admin == 1 ? 'Admin' : 'User'}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="storage-usage">
                            <div class="usage-text">
                                <span>Storage Used</span>
                                <span>${percentage.toFixed(1)}%</span>
                            </div>
                            <div class="usage-bar">
                                <div class="usage-fill" style="width: ${percentage}%"></div>
                            </div>
                            <div class="usage-text">
                                <span>${formatBytes(used)}</span>
                                <span>of 500MB</span>
                            </div>
                        </div>
                        <div class="user-actions">
                            ${user.id != <?php echo $_SESSION['user_id']; ?> ? `
                                <button class="btn-delete-user" onclick="deleteUser(${user.id}, '${user.username}')">
                                    <i class="fa-solid fa-user-xmark"></i> Delete User
                                </button>
                            ` : '<span style="font-size: 0.75rem; color: var(--text-secondary);">You (Current Admin)</span>'}
                        </div>
                    </div>
                `;
            }).join('');
        }

        async function deleteUser(userId, username) {
            if (!confirm(`Are you sure you want to delete user "${username}"? This will permanently remove all their files and folders. This action cannot be undone.`)) return;

            try {
                const res = await fetch('api/admin_delete_user.php', {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': CSRF_TOKEN 
                    },
                    body: JSON.stringify({ user_id: userId })
                });
                const data = await res.json();
                
                if (data.success) {
                    alert('User and all their data deleted successfully');
                    loadUsers(); // Refresh list
                } else {
                    alert(data.error || 'Failed to delete user');
                }
            } catch (err) {
                alert('An error occurred during user deletion');
            }
        }

        loadUsers();
    </script>
</body>
</html>
