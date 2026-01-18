<?php
ob_start(); // Clear any previous output
header('Content-Type: application/json');

// Hardcoded test JSON
echo json_encode([
    'status' => 'success',
    'id' => 1,
    'name' => 'Test User'
]);

ob_end_flush();
exit;
