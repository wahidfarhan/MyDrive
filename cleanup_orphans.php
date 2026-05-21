<?php
require_once 'api/db.php';
try {
    // Find files whose folder_id no longer exists
    $stmt = $pdo->query("SELECT id, file_path FROM files WHERE folder_id IS NOT NULL AND folder_id NOT IN (SELECT id FROM folders)");
    $orphans = $stmt->fetchAll();
    
    echo "Found " . count($orphans) . " orphaned files. Cleaning up...\n";
    
    foreach ($orphans as $f) {
        $path = __DIR__ . '/storage/' . $f['file_path'];
        if (file_exists($path)) {
            echo "- Deleting " . $f['file_path'] . "\n";
            @unlink($path);
        }
        $pdo->prepare("DELETE FROM files WHERE id = ?")->execute([$f['id']]);
    }
    echo "Cleanup complete.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
