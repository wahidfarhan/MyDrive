<?php
$db_file = __DIR__ . '/../database.db';

try {
    $pdo = new PDO("sqlite:" . $db_file);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("PRAGMA foreign_keys = ON;");

    // Initialize database table if it doesn't exist
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE NOT NULL,
            password_hash TEXT NOT NULL,
            is_admin INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS folders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            parent_id INTEGER DEFAULT NULL,
            name TEXT NOT NULL,
            color TEXT DEFAULT NULL,
            tags TEXT DEFAULT NULL,
            is_favorite INTEGER DEFAULT 0,
            is_trash INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY(parent_id) REFERENCES folders(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS files (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            folder_id INTEGER DEFAULT NULL,
            name TEXT NOT NULL,
            size INTEGER NOT NULL,
            mime_type TEXT NOT NULL,
            file_path TEXT NOT NULL,
            color TEXT DEFAULT NULL,
            tags TEXT DEFAULT NULL,
            share_token TEXT UNIQUE,
            share_password TEXT DEFAULT NULL,
            share_expiry DATETIME DEFAULT NULL,
            share_one_time INTEGER DEFAULT 0,
            share_custom_slug TEXT UNIQUE DEFAULT NULL,
            download_count INTEGER DEFAULT 0,
            view_count INTEGER DEFAULT 0,
            delete_after_views INTEGER DEFAULT NULL,
            delete_after_downloads INTEGER DEFAULT NULL,
            delete_at DATETIME DEFAULT NULL,
            file_hash TEXT DEFAULT NULL,
            is_favorite INTEGER DEFAULT 0,
            is_trash INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY(folder_id) REFERENCES folders(id) ON DELETE CASCADE
        );
        CREATE TABLE IF NOT EXISTS shares (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            token TEXT UNIQUE NOT NULL,
            password TEXT DEFAULT NULL,
            expiry DATETIME DEFAULT NULL,
            one_time INTEGER DEFAULT 0,
            custom_slug TEXT UNIQUE DEFAULT NULL,
            view_count INTEGER DEFAULT 0,
            download_count INTEGER DEFAULT 0,
            delete_after_views INTEGER DEFAULT NULL,
            delete_after_downloads INTEGER DEFAULT NULL,
            delete_at DATETIME DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY(user_id) REFERENCES users(id)
        );

        CREATE TABLE IF NOT EXISTS share_items (
            share_id INTEGER NOT NULL,
            file_id INTEGER NOT NULL,
            FOREIGN KEY(share_id) REFERENCES shares(id) ON DELETE CASCADE,
            FOREIGN KEY(file_id) REFERENCES files(id) ON DELETE CASCADE
        );
    ");
    
    // Activity Log Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS activity_log (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER,
        action TEXT,
        details TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )");

    // Database Indices for Performance
    $pdo->exec("
        CREATE INDEX IF NOT EXISTS idx_files_user ON files(user_id);
        CREATE INDEX IF NOT EXISTS idx_files_folder ON files(folder_id);
        CREATE INDEX IF NOT EXISTS idx_files_trash ON files(is_trash);
        CREATE INDEX IF NOT EXISTS idx_files_token ON files(share_token);
        CREATE INDEX IF NOT EXISTS idx_files_slug ON files(share_custom_slug);
        
        CREATE INDEX IF NOT EXISTS idx_folders_user ON folders(user_id);
        CREATE INDEX IF NOT EXISTS idx_folders_parent ON folders(parent_id);
        CREATE INDEX IF NOT EXISTS idx_folders_trash ON folders(is_trash);
        CREATE INDEX IF NOT EXISTS idx_folders_token ON folders(share_token);
        CREATE INDEX IF NOT EXISTS idx_folders_slug ON folders(share_custom_slug);
        
        CREATE INDEX IF NOT EXISTS idx_shares_token ON shares(token);
        CREATE INDEX IF NOT EXISTS idx_share_items_share ON share_items(share_id);
        CREATE UNIQUE INDEX IF NOT EXISTS idx_users_email ON users(email);
    ");

    // Migrations
    $stmt = $pdo->query("PRAGMA table_info(files)");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN, 1);
    foreach (['folder_id', 'is_favorite', 'is_trash', 'color', 'tags', 'share_password', 'share_expiry', 'share_one_time', 'share_custom_slug', 'download_count', 'view_count', 'delete_after_views', 'delete_after_downloads', 'delete_at', 'file_hash'] as $col) {
        if (!in_array($col, $columns)) {
            $type = "TEXT DEFAULT NULL";
            if (in_array($col, ['folder_id', 'is_favorite', 'is_trash', 'share_one_time', 'download_count', 'view_count', 'delete_after_views', 'delete_after_downloads'])) {
                $type = "INTEGER DEFAULT 0";
                if ($col === 'folder_id' || $col === 'delete_after_views' || $col === 'delete_after_downloads') $type = "INTEGER DEFAULT NULL";
            }
            $pdo->exec("ALTER TABLE files ADD COLUMN $col $type");
        }
    }

    $stmt = $pdo->query("PRAGMA table_info(folders)");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN, 1);
    foreach (['is_trash', 'color', 'tags', 'share_token', 'share_password', 'share_expiry', 'share_one_time', 'share_custom_slug', 'view_count', 'download_count', 'delete_after_views', 'delete_after_downloads', 'delete_at'] as $col) {
        if (!in_array($col, $columns)) {
            $type = "TEXT DEFAULT NULL";
            if (in_array($col, ['is_trash', 'share_one_time', 'view_count', 'download_count', 'delete_after_views', 'delete_after_downloads'])) {
                $type = "INTEGER DEFAULT 0";
                if ($col === 'delete_after_views' || $col === 'delete_after_downloads') $type = "INTEGER DEFAULT NULL";
            }
            $pdo->exec("ALTER TABLE folders ADD COLUMN $col $type");
        }
    }

    $stmt = $pdo->query("PRAGMA table_info(shares)");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN, 1);
    foreach (['password', 'expiry', 'one_time', 'custom_slug', 'view_count', 'download_count', 'delete_after_views', 'delete_after_downloads', 'delete_at'] as $col) {
        if (!in_array($col, $columns)) {
            $type = "TEXT DEFAULT NULL";
            if (in_array($col, ['one_time', 'view_count', 'download_count', 'delete_after_views', 'delete_after_downloads'])) {
                $type = "INTEGER DEFAULT 0";
                if ($col === 'delete_after_views' || $col === 'delete_after_downloads') $type = "INTEGER DEFAULT NULL";
            }
            $pdo->exec("ALTER TABLE shares ADD COLUMN $col $type");
        }
    }

    // Migration for users table (recovery_code)
    $stmt = $pdo->query("PRAGMA table_info(users)");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('recovery_code', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN recovery_code TEXT DEFAULT NULL");
    }

    if (!in_array('email', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN email TEXT DEFAULT NULL");
    }

    if (!in_array('otp_code', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN otp_code TEXT DEFAULT NULL");
    }

    if (!in_array('otp_expiry', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN otp_expiry DATETIME DEFAULT NULL");
    }

    if (!in_array('failed_logins', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN failed_logins INTEGER DEFAULT 0");
    }

    if (!in_array('last_failed_login', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN last_failed_login DATETIME DEFAULT NULL");
    }

    if (!in_array('is_admin', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN is_admin INTEGER DEFAULT 0");
    }

} catch (PDOException $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}
function log_activity($user_id, $action, $details) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, details) VALUES (?, ?, ?)");
    $stmt->execute([$user_id, $action, $details]);
}

function deleteFolderRecursive($folder_id, $user_id, $pdo) {
    // Delete files in this folder
    $stmt = $pdo->prepare("SELECT id, file_path FROM files WHERE folder_id = ? AND user_id = ?");
    $stmt->execute([$folder_id, $user_id]);
    $files = $stmt->fetchAll();
    foreach ($files as $f) {
        $user_folder = $user_id . '/';
        $path = __DIR__ . '/../storage/' . $user_folder . $f['file_path'];
        
        if (!file_exists($path)) {
            $path = __DIR__ . '/../storage/' . $f['file_path'];
        }

        if (file_exists($path) && !is_dir($path)) @unlink($path);
        $pdo->prepare("DELETE FROM files WHERE id = ?")->execute([$f['id']]);
    }

    // Delete subfolders
    $stmt = $pdo->prepare("SELECT id FROM folders WHERE parent_id = ? AND user_id = ?");
    $stmt->execute([$folder_id, $user_id]);
    $subs = $stmt->fetchAll();
    foreach ($subs as $sub) {
        deleteFolderRecursive($sub['id'], $user_id, $pdo);
    }

    // Finally delete the folder itself
    $pdo->prepare("DELETE FROM folders WHERE id = ? AND user_id = ?")->execute([$folder_id, $user_id]);
}

function trashFolderRecursive($folder_id, $user_id, $pdo, $is_trash = 1) {
    // Trash/Restore files in this folder
    $stmt = $pdo->prepare("UPDATE files SET is_trash = ? WHERE folder_id = ? AND user_id = ?");
    $stmt->execute([$is_trash, $folder_id, $user_id]);

    // Trash/Restore subfolders
    $stmt = $pdo->prepare("SELECT id FROM folders WHERE parent_id = ? AND user_id = ?");
    $stmt->execute([$folder_id, $user_id]);
    $subs = $stmt->fetchAll();
    foreach ($subs as $sub) {
        // Mark subfolder
        $pdo->prepare("UPDATE folders SET is_trash = ? WHERE id = ? AND user_id = ?")->execute([$is_trash, $sub['id'], $user_id]);
        // Recurse
        trashFolderRecursive($sub['id'], $user_id, $pdo, $is_trash);
    }
}

function isDescendant($parent_id, $child_id, $pdo, $user_id) {
    if (!$parent_id || !$child_id) return false;
    $curr = $child_id;
    while ($curr) {
        $stmt = $pdo->prepare("SELECT parent_id FROM folders WHERE id = ? AND user_id = ?");
        $stmt->execute([$curr, $user_id]);
        $folder = $stmt->fetch();
        if (!$folder) return false;
        if ($folder['parent_id'] == $parent_id) return true;
        $curr = $folder['parent_id'];
    }
    return false;
}
?>
