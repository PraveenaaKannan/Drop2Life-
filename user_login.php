<?php
header('Content-Type: application/json');
$host = "localhost";
$user = "root";
$pass = "";
$db   = "drop2life";

// Connect to database
$conn = new mysqli($host, $user, $pass, $db);
if($conn->connect_error){
    echo json_encode(['status'=>'error','message'=>'Database connection failed']);
    exit();
}

// Get POST data
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

if(empty($email) || empty($password)){
    echo json_encode(['status'=>'error','message'=>'All fields are required']);
    exit();
}

// Check user
$stmt = $conn->prepare("SELECT * FROM users WHERE email=? LIMIT 1");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows > 0){
    $user = $result->fetch_assoc();
    if(password_verify($password, $user['password'])) {
        echo json_encode([
            'status'=>'success',
            'message'=>'Login successful',
            'data'=>[
                'name'=>$user['name'],
                'email'=>$user['email']
            ]
        ]);
    } else {
        echo json_encode(['status'=>'error','message'=>'Invalid email or password']);
    }
} else {
    echo json_encode(['status'=>'error','message'=>'Invalid email or password']);
}
