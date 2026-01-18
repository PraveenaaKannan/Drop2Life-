<?php
header('Content-Type: application/json');
include("db.php"); // Database connection

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = isset($_POST['email']) ? $_POST['email'] : '';

    if(empty($email)) {
        echo json_encode(['status'=>'error','message'=>'Email is required']);
        exit;
    }

    $stmt = $conn->prepare("SELECT id, complaint_type, throughfare, sub_locality, district, description, media_file, status FROM complaints WHERE email = ? ORDER BY id ASC");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    $complaints = [];

    while($row = $result->fetch_assoc()) {
        // Full media URL if file exists
        $media_url = '';
        if(!empty($row['media_file']) && file_exists(__DIR__ . "/uploads/" . $row['media_file'])) {
            $media_url = "http://10.103.107.64/drop2life/uploads/" . $row['media_file'];
        }

        $complaints[] = [
            'id' => $row['id'],
            'complaint_type' => $row['complaint_type'],
            'throughfare' => $row['throughfare'],
            'sub_locality' => $row['sub_locality'],
            'district' => $row['district'],
            'description' => $row['description'],
            'media_file' => $media_url,
            'status' => $row['status']
        ];
    }

    echo json_encode(['status'=>'success','complaints'=>$complaints]);
    exit;

} else {
    echo json_encode(['status'=>'error','message'=>'Invalid request method']);
}
?>
