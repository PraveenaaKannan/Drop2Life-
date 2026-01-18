<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');
include("db.php");

$ticket_id = $_POST['ticket_id'] ?? '';
$source = $_POST['source'] ?? '';

if (empty($ticket_id) || empty($source)) {
    echo json_encode(['status'=>'error','message'=>'Missing parameters']);
    exit;
}

if ($source == 'complaints') {
    $target_dir = "uploads/after_photos/";
    if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);

    if (isset($_FILES['after_photo'])) {
        $file_name = time() . "_" . basename($_FILES["after_photo"]["name"]);
        $target_file = $target_dir . $file_name;
        move_uploaded_file($_FILES["after_photo"]["tmp_name"], $target_file);

        $stmt = $conn->prepare("UPDATE complaints SET status='Resolved', after_photo=? WHERE ticket_id=?");
        $stmt->bind_param("ss", $target_file, $ticket_id);
        $stmt->execute();
    }
} else if ($source == 'op_complaints') {
    $stmt = $conn->prepare("UPDATE op_complaints SET status='Resolved' WHERE ticket_id=?");
    $stmt->bind_param("s", $ticket_id);
    $stmt->execute();
}

echo json_encode(['status'=>'success','message'=>'Complaint marked as resolved']);
?>
