<?php
header('Content-Type: application/json');
include("db.php");

// Get POST data
$name = $_POST['name'];
$email = $_POST['email'];
$street = $_POST['street'];
$sub_locality = $_POST['sub_locality'];
$district = $_POST['district'];
$panchayat = $_POST['panchayat'];
$password = password_hash($_POST['password'], PASSWORD_DEFAULT);

// Optional profile image
$profile_image = '';
if(isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0){
    $upload_dir = "uploads/";
    if(!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
    $file_name = time().'_'.$_FILES['profile_image']['name'];
    move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_dir.$file_name);
    $profile_image = $file_name;
}

// Check email already exists
$stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();
if($stmt->num_rows > 0){
    echo json_encode(["status"=>"error", "message"=>"Email already registered"]);
    exit;
}

// Insert user
$stmt = $conn->prepare("INSERT INTO users (name,email,street,sub_locality,district,panchayat,password,profile_image) VALUES (?,?,?,?,?,?,?,?)");
$stmt->bind_param("ssssssss",$name,$email,$street,$sub_locality,$district,$panchayat,$password,$profile_image);

if($stmt->execute()){
    echo json_encode(["status"=>"success","message"=>"Registration successful"]);
}else{
    echo json_encode(["status"=>"error","message"=>"Registration failed"]);
}
?>
