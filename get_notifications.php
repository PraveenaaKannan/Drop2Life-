<?php
header('Content-Type: application/json');
include("db.php");

$email = $_POST['email'] ?? '';

if (empty($email)) {
    echo json_encode(['status' => 'error', 'message' => 'Missing email']);
    exit;
}

$sql = "
SELECT 
    n.id AS notif_id,
    n.message,
    n.ticket_id,
    CASE 
        WHEN c.ticket_id IS NOT NULL THEN 'complaints'
        WHEN o.ticket_id IS NOT NULL THEN 'op_complaints'
        ELSE NULL
    END AS source,
    COALESCE(c.ticket_id, o.ticket_id) AS ticket_ref,
    COALESCE(c.status, o.status) AS status
FROM notifications n
LEFT JOIN complaints c ON n.ticket_id = c.ticket_id
LEFT JOIN op_complaints o ON n.ticket_id = o.ticket_id
WHERE n.recipient_email = ?
ORDER BY n.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

$notifications = [];
while ($row = $result->fetch_assoc()) {
    $notifications[] = $row;
}

echo json_encode(['status' => 'success', 'notifications' => $notifications]);
?>
