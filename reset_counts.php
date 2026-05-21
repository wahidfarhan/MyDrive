<?php
require_once __DIR__ . '/api/db.php';
try {
    $pdo->exec("UPDATE files SET download_count = 0, view_count = 0");
    $pdo->exec("UPDATE shares SET download_count = 0, view_count = 0");
    $pdo->exec("UPDATE folders SET download_count = 0, view_count = 0");
    echo "Counts reset successfully!";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
unlink(__FILE__); // Self-delete
?>
