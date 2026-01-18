<?php
ob_start(); // Clear any previous output
header('Content-Type: application/json');

// Database credentials
$host = "localhost";
$user = "root";
$pass = "";
$db   = "drop2life";

// Create connection
$conn = new mysqli($host, $user, $pass, $db);

// Check connection
if($conn->connect_error){
    echo json_encode(['status'=>'error','message'=>'Database connection failed']);
    exit;
}

// Get POST values
$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

if(empty($username) || empty($password)){
    echo json_encode(['status'=>'error','message'=>'Username and password required']);
    exit;
}

// Prepare SQL statement
$stmt = $conn->prepare("SELECT id,name,email,phone,password,sublocality_id FROM pump_operator WHERE name=?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

// Check if user exists
if($result->num_rows == 0){
    echo json_encode(['status'=>'error','message'=>'Invalid username or password']);
    exit;
}

$user = $result->fetch_assoc();

// Verify password
if(password_verify($password, $user['password'])){
    echo json_encode([
        'status' => 'success',
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'phone' => $user['phone'],
        'sublocality_id' => $user['sublocality_id']
    ]);
} else {
    echo json_encode(['status'=>'error','message'=>'Invalid username or password']);
}

// Close connections
$stmt->close();
$conn->close();
ob_end_flush();
exit;
