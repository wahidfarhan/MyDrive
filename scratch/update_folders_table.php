<?php
require_once __DIR__ . '/../api/db.php';

try {
    $pdo->exec("ALTER TABLE folders ADD COLUMN share_token TEXT");
    $pdo->exec("ALTER TABLE folders ADD COLUMN share_password TEXT");
    $pdo->exec("ALTER TABLE folders ADD COLUMN share_expiry DATETIME");
    $pdo->exec("ALTER TABLE folders ADD COLUMN share_one_time INTEGER DEFAULT 0");
    $pdo->exec("ALTER TABLE folders ADD COLUMN share_custom_slug TEXT");
    $pdo->exec("ALTER TABLE folders ADD COLUMN view_count INTEGER DEFAULT 0");
    $pdo->exec("ALTER TABLE folders ADD COLUMN download_count INTEGER DEFAULT 0");
    $pdo->exec("ALTER TABLE folders ADD COLUMN delete_after_views INTEGER");
    $pdo->exec("ALTER TABLE folders ADD COLUMN delete_after_downloads INTEGER");
    $pdo->exec("ALTER TABLE folders ADD COLUMN delete_at DATETIME");
    
    echo "Folders table updated successfully.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
