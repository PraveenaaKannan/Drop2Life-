<?php
// Database configuration
$host = "localhost";      // your database host
$user = "root";           // your database username
$pass = "";               // your database password
$db   = "drop2life";      // your database name

// Create connection
$conn = new mysqli($host, $user, $pass, $db);

// Check connection
if ($conn->connect_error) {
    die(json_encode(['status' => 'error', 'message' => 'Database connection failed: ' . $conn->connect_error]));
}

// Optional: set charset to UTF-8
$conn->set_charset("utf8");
?>
