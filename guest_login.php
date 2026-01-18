<?php
header('Content-Type: application/json');
include("db.php");

// Generate a temporary guest ID
$guest_id = 'guest_' . time();

// Optional: store guest in DB for tracking
$stmt = $conn->prepare("INSERT INTO guests (guest_id, created_at) VALUES (?, NOW())");
$stmt->bind_param("s", $guest_id);
$stmt->execute();
$stmt->close();

echo json_encode([
    'status' => 'success',
    'guest_id' => $guest_id,
    'message' => 'Continuing as guest'
]);

$conn->close();
?>
