<?php
require_once __DIR__ . '/auth_check.php';
validate_csrf();

session_unset();
session_destroy();
header('Content-Type: application/json');
echo json_encode(['success' => true]);
?>
