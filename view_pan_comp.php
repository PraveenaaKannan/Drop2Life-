<?php
session_start();
include("db.php");

if(!isset($_SESSION['block_logged_in'])){
    echo "<script>alert('Access Denied!'); window.location='login.php';</script>";
    exit();
}

$block_email = $_SESSION['block_email'];

// Fetch Block Officer details
$stmt = $conn->prepare("SELECT bo.id AS officer_id, bo.name AS officer_name, bo.district, b.id AS block_id
                        FROM block_officers bo
                        JOIN blocks b ON bo.block_id = b.id
                        WHERE bo.email=?");
$stmt->bind_param("s", $block_email);
$stmt->execute();
$officer = $stmt->get_result()->fetch_assoc();
$block_id = $officer['block_id'];
$district = $officer['district'];

// ===== AUTO-ESCALATION: 7 HOURS =====
$conn->query("
UPDATE complaints c
JOIN sublocalities s ON c.sub_locality = s.name
JOIN panchayats p ON s.panchayat_id = p.id
SET c.status='District-Officer-Pending'
WHERE p.block_id=$block_id AND c.status='Officer-Pending' AND TIMESTAMPDIFF(HOUR, c.created_at, NOW()) > 7
");

$conn->query("
UPDATE op_complaints oc
JOIN sublocalities s ON oc.sub_locality = s.name
JOIN panchayats p ON s.panchayat_id = p.id
SET oc.status='District-Officer-Pending'
WHERE p.block_id=$block_id AND oc.status='Officer-Pending' AND TIMESTAMPDIFF(HOUR, oc.created_at, NOW()) > 7
");

// ===== ESCALATE BUTTON =====
if(isset($_GET['escalate_id'])){
    $id = $_GET['escalate_id'];
    $table = $_GET['table'];

    if($table == 'complaints'){
        $conn->query("UPDATE complaints SET status='District-Officer-Pen' WHERE id=$id");
    } else {
        $conn->query("UPDATE op_complaints SET status='District-Officer-Pen' WHERE id=$id");
    }

    $dso = $conn->prepare("SELECT email, name FROM officers WHERE district=? LIMIT 1");
    $dso->bind_param("s", $district);
    $dso->execute();
    $dsoInfo = $dso->get_result()->fetch_assoc();

    if($dsoInfo){
        $msg = "Complaint escalated to your review by Block Officer {$officer['officer_name']}.";
        $notify = $conn->prepare("INSERT INTO notifications (recipient_email, message) VALUES (?, ?)");
        $notify->bind_param("ss", $dsoInfo['email'], $msg);
        $notify->execute();
    }

    echo "<script>alert('Complaint escalated to District Officer successfully.'); window.location='view_pan_comp.php';</script>";
    exit();
}

// ===== ASSIGN TECHNICIAN =====
if(isset($_GET['assign_id'])){
    $id = $_GET['assign_id'];
    $table = $_GET['table'];
    $subLocality = trim($_GET['sub_locality']);

    $subQuery = $conn->prepare("SELECT id FROM sublocalities WHERE name=?");
    $subQuery->bind_param("s", $subLocality);
    $subQuery->execute();
    $subData = $subQuery->get_result()->fetch_assoc();
    $sub_id = $subData ? $subData['id'] : 0;

    if($sub_id == 0){
        echo "<script>alert('Invalid sublocality.'); window.location='view_pan_comp.php';</script>";
        exit();
    }

    $techList = $conn->prepare("SELECT id, name, email FROM technicians WHERE sublocality_id=?");
    $techList->bind_param("i", $sub_id);
    $techList->execute();
    $techs = $techList->get_result()->fetch_all(MYSQLI_ASSOC);

    if(count($techs) == 0){
        echo "<script>alert('No technicians available in this sublocality.'); window.location='view_pan_comp.php';</script>";
        exit();
    }

    $rotCheck = $conn->prepare("SELECT last_assigned_tech_id FROM technician_rotation WHERE sublocality_id=?");
    $rotCheck->bind_param("i", $sub_id);
    $rotCheck->execute();
    $rotRow = $rotCheck->get_result()->fetch_assoc();

    $nextTech = null;
    if($rotRow){
        $lastId = $rotRow['last_assigned_tech_id'];
        $ids = array_column($techs, 'id');
        $index = array_search($lastId, $ids);
        $nextIndex = ($index === false || $index == count($techs) - 1) ? 0 : $index + 1;
        $nextTech = $techs[$nextIndex];

        $updateRot = $conn->prepare("UPDATE technician_rotation SET last_assigned_tech_id=?, updated_at=NOW() WHERE sublocality_id=?");
        $updateRot->bind_param("ii", $nextTech['id'], $sub_id);
        $updateRot->execute();
    } else {
        $nextTech = $techs[0];
        $insertRot = $conn->prepare("INSERT INTO technician_rotation (sublocality_id, last_assigned_tech_id) VALUES (?, ?)");
        $insertRot->bind_param("ii", $sub_id, $nextTech['id']);
        $insertRot->execute();
    }

    if($table == 'complaints'){
        $update = $conn->prepare("UPDATE complaints SET status='Assigned-Officer' WHERE id=?");
    } else {
        $update = $conn->prepare("UPDATE op_complaints SET status='Assigned-Officer' WHERE id=?");
    }
    $update->bind_param("i", $id);
    $update->execute();

    $msg = "New complaint assigned in your area ($subLocality). Please review and take action.";
    $notify = $conn->prepare("INSERT INTO notifications (recipient_email, message) VALUES (?, ?)");
    $notify->bind_param("ss", $nextTech['email'], $msg);
    $notify->execute();

    echo "<script>alert('Technician {$nextTech['name']} assigned successfully.'); window.location='view_pan_comp.php';</script>";
    exit();
}

$query = "
SELECT c.id, c.complaint_type AS type, c.sub_locality, c.description, c.status, c.media_file AS media, c.created_at, 'complaints' AS source
FROM complaints c
JOIN sublocalities s ON c.sub_locality = s.name
JOIN panchayats p ON s.panchayat_id = p.id
WHERE p.block_id=$block_id AND c.status IN ('Officer-Pending','Assigned-Officer','District-Officer-Pen')

UNION ALL

SELECT oc.id, oc.issue_type AS type, oc.sub_locality, oc.description, COALESCE(oc.status,'Pending') AS status, oc.media_path AS media, oc.created_at, 'op_complaints' AS source
FROM op_complaints oc
JOIN sublocalities s ON oc.sub_locality = s.name
JOIN panchayats p ON s.panchayat_id = p.id
WHERE p.block_id=$block_id AND oc.status IN ('Officer-Pending','Assigned-Officer','District-Officer-Pen')

ORDER BY created_at DESC
";

$complaints = $conn->query($query);
if(!$complaints){
    die("SQL Error: ".$conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Complaints Dashboard</title>
<style>
body {
    font-family: 'Segoe UI', Tahoma, sans-serif;
    background: #f2f7ff;
    margin: 0;
}

/* Header / Navbar */
header {
    background: linear-gradient(90deg, #0056b3, #00bcd4);
    color: white;
    padding: 15px 30px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    position: relative;
}

header img {
    height: 100px;
}

header h2 {
    flex-grow: 1;
    text-align: center;
    font-size: 26px;
    margin: 0;
}

.back-btn {
    position: absolute;
    right: 25px;
    top: 50%;
    transform: translateY(-50%);
    color: white;
    font-size: 20px;
    text-decoration: none;
    font-weight: bold;
}
.back-btn:hover {
    color: #ffeb3b;
}

/* Table */
table {
    width: 95%;
    margin: 40px auto;
    border-collapse: collapse;
    background: white;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 0 15px rgba(0,0,0,0.1);
}

th, td {
    padding: 14px;
    border-bottom: 1px solid #ddd;
    text-align: left;
}

th {
    background: linear-gradient(90deg, #0056b3, #00bcd4);
    color: white;
}

tr:hover {
    background-color: #f1f6ff;
}

/* Buttons */
.btn {
    padding: 8px 14px;
    border-radius: 6px;
    color: #fff;
    text-decoration: none;
    font-size: 13px;
}
.assign { background: #28a745; }
.assign:hover { background: #218838; }
.escalate { background: #dc3545; }
.escalate:hover { background: #c82333; }

/* Status */
.status-badge {
    padding: 6px 12px;
    border-radius: 6px;
    color: #fff;
    font-weight: bold;
}
.Officer-Pending { background: #ffc107; color: #333; }
.Assigned-Officer { background: #28a745; }
.District-Officer-Pen { background:#28a745; }
</style>
</head>
<body>

<header>
    <img src="images/logo.png" alt="Drop2Life Logo">
    <h2>Complaints - Block: <?php echo htmlspecialchars($officer['officer_name']); ?></h2>
    <a href="javascript:history.back()" class="back-btn">&#8592; Back</a>
</header>

<table>
<tr>
    <th>S.NO</th>
    <th>Type</th>
    <th>Sub-locality</th>
    <th>Description</th>
    <th>Media</th>
    <th>Status</th>
    <th>Created At</th>
    <th>Action</th>
</tr>

<?php while($row = $complaints->fetch_assoc()): ?>
<tr>
    <td><?php echo $row['id']; ?></td>
    <td><?php echo htmlspecialchars($row['type']); ?></td>
    <td><?php echo htmlspecialchars($row['sub_locality']); ?></td>
    <td><?php echo htmlspecialchars($row['description']); ?></td>
    <td>
        <?php if($row['media']): ?>
            <a href="<?php echo htmlspecialchars($row['media']); ?>" target="_blank">View</a>
        <?php else: ?>
            N/A
        <?php endif; ?>
    </td>
    <td><span class="status-badge <?php echo str_replace(' ', '-', $row['status']); ?>"><?php echo $row['status']; ?></span></td>
    <td><?php echo $row['created_at']; ?></td>
    <td>
        <?php if($row['status'] == 'Officer-Pending'): ?>
            <a href="view_pan_comp.php?assign_id=<?php echo $row['id']; ?>&table=<?php echo $row['source']; ?>&sub_locality=<?php echo urlencode($row['sub_locality']); ?>" class="btn assign">Assign Technician</a>
            <a href="view_pan_comp.php?escalate_id=<?php echo $row['id']; ?>&table=<?php echo $row['source']; ?>" class="btn escalate">Escalate</a>
        <?php elseif($row['status'] == 'Assigned-Officer'): ?>
            <span class="btn assign">Assigned</span>
        <?php elseif($row['status'] == 'District-Officer-Pen'): ?>
            <span class="btn escalate">Escalated</span>
        <?php endif; ?>
    </td>
</tr>
<?php endwhile; ?>
</table>

</body>
</html>
