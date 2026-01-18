<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');
include("db.php");

$ticket_id = $_POST['ticket_id'] ?? '';

if (empty($ticket_id)) {
    echo json_encode(['status' => 'error', 'message' => 'Missing ticket ID']);
    exit;
}

$sql = "
SELECT 
  'complaints' AS source,
  ticket_id,
  complaint_type AS issue_type,
  description,
  throughfare,
  sub_locality,
  district,
  media_file AS before_photo,
  status
FROM complaints WHERE ticket_id = ?
UNION
SELECT 
  'op_complaints' AS source,
  ticket_id,
  issue_type,
  description,
  street AS throughfare,
  sub_locality,
  district,
  media_path AS before_photo,
  status
FROM op_complaints WHERE ticket_id = ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $ticket_id, $ticket_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows > 0) {
    $data = $res->fetch_assoc();
    echo json_encode(['status' => 'success', 'complaint' => $data]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Complaint not found']);
}
?>
