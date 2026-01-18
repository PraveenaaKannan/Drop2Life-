<?php
header('Content-Type: application/json');
include("db.php"); // Make sure this connects to your MySQL database

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $email = isset($_POST['email']) ? $_POST['email'] : '';
    $complaint_type = isset($_POST['type']) ? $_POST['type'] : '';
    $throughfare = isset($_POST['throughfare']) ? $_POST['throughfare'] : '';
    $sub_locality = isset($_POST['sub_locality']) ? $_POST['sub_locality'] : '';
    $district = isset($_POST['district']) ? $_POST['district'] : '';
    $description = isset($_POST['description']) ? $_POST['description'] : '';
    $status = isset($_POST['status']) ? $_POST['status'] : 'Pending';

    if(empty($email) || empty($complaint_type)) {
        echo json_encode(['status'=>'error','message'=>'Email and Complaint type are required']);
        exit;
    }

    // Handle media upload
    $media_file = '';
    if(isset($_FILES['media_file']) && $_FILES['media_file']['error'] == 0) {
        $upload_dir = __DIR__ . "/uploads/";
        if(!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true); // create folder if not exists
        }
        $filename = time() . '_' . basename($_FILES['media_file']['name']);
        $target = $upload_dir . $filename;
        if(move_uploaded_file($_FILES['media_file']['tmp_name'], $target)) {
            $media_file = $filename;
        }
    }

    // Insert into database
    $stmt = $conn->prepare("INSERT INTO complaints (email, complaint_type, throughfare, sub_locality, district, description, media_file, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssss", $email, $complaint_type, $throughfare, $sub_locality, $district, $description, $media_file, $status);

    if($stmt->execute()) {
        echo json_encode(['status'=>'success','message'=>'Complaint submitted successfully']);
    } else {
        echo json_encode(['status'=>'error','message'=>'Failed to submit complaint']);
    }

} else {
    echo json_encode(['status'=>'error','message'=>'Invalid request method']);
}
?>
