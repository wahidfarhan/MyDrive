<?php
/**
 * MyDrive Maintenance Script
 * Run this via Cron (e.g., every 24 hours) to keep the database clean.
 * Command: php api/maintenance.php
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/config.php';

echo "--- MyDrive Maintenance Started [" . date('Y-m-d H:i:s') . "] ---\n";

try {
    // 1. Delete expired OTPs (older than 24 hours just to be safe)
    $stmt = $pdo->prepare("UPDATE users SET otp_code = NULL, otp_expiry = NULL WHERE otp_expiry < datetime('now', '-1 day')");
    $stmt->execute();
    echo "CLEANUP: Expired OTPs removed (" . $stmt->rowCount() . " rows)\n";

    // 2. Revoke expired Share Links
    // Note: We don't delete the share row necessarily, we just ensure they are expired
    $stmt = $pdo->prepare("DELETE FROM shares WHERE expires_at < CURRENT_TIMESTAMP");
    $stmt->execute();
    echo "CLEANUP: Expired Share Links removed (" . $stmt->rowCount() . " rows)\n";

    // 3. Clear old activity logs (older than 30 days)
    $stmt = $pdo->prepare("DELETE FROM activity_log WHERE created_at < datetime('now', '-30 days')");
    $stmt->execute();
    echo "CLEANUP: Activity logs older than 30 days removed (" . $stmt->rowCount() . " rows)\n";

    // 4. Optimize Database (SQLite VACUUM)
    $pdo->exec("VACUUM");
    echo "DATABASE: Vacuuming complete (Optimization)\n";

    echo "--- Maintenance Finished Successfully ---\n";

} catch (Exception $e) {
    echo "ERROR: Maintenance failed - " . $e->getMessage() . "\n";
    error_log("Maintenance Error: " . $e->getMessage());
}
?>
