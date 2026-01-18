<?php
session_start();
include("db.php");

if(!isset($_SESSION['panchayat_logged_in'])){
    echo "<script>alert('Access Denied! Please login.'); window.location='login.php';</script>";
    exit();
}

$email = $_SESSION['panchayat_email'];

// Get Panchayat Officer info along with block_id
$stmt = $conn->prepare("SELECT po.id AS officer_id, po.name, po.district, p.id AS panchayat_id, p.block_id
                        FROM panchayat_officers po
                        JOIN panchayats p ON po.panchayat_id = p.id
                        WHERE po.email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$officer = $stmt->get_result()->fetch_assoc();

$panchayat_id = $officer['panchayat_id'];
$district = $officer['district'];
$block_id = $officer['block_id'];

// Fetch block name
$blockStmt = $conn->prepare("SELECT name FROM blocks WHERE id=?");
$blockStmt->bind_param("i", $block_id);
$blockStmt->execute();
$blockResult = $blockStmt->get_result()->fetch_assoc();
$block_name = $blockResult ? $blockResult['name'] : "Manage Complaints";

// Auto-escalate complaints older than 5 hours
$conn->query("UPDATE complaints 
              SET status='Officer-Pending' 
              WHERE status='Pending' 
              AND TIMESTAMPDIFF(HOUR, created_at, NOW()) > 5");

$conn->query("UPDATE op_complaints 
              SET status='Officer-Pending' 
              WHERE (status IS NULL OR status='Pending') 
              AND TIMESTAMPDIFF(HOUR, created_at, NOW()) > 5");

// Handle Assign Technician
if(isset($_GET['assign_id'])){
    $id = $_GET['assign_id'];
    $table = $_GET['table'];
    $subLocality = trim($_GET['sub_locality']);

    $subQuery = $conn->prepare("SELECT id FROM sublocalities WHERE name = ?");
    $subQuery->bind_param("s", $subLocality);
    $subQuery->execute();
    $subData = $subQuery->get_result()->fetch_assoc();
    $sub_id = $subData ? $subData['id'] : 0;

    if($sub_id == 0){
        echo "<script>alert('Invalid sublocality.'); window.location='manage_complaints.php';</script>";
        exit();
    }

    $techList = $conn->prepare("SELECT id, name, email FROM technicians WHERE sublocality_id = ?");
    $techList->bind_param("i", $sub_id);
    $techList->execute();
    $techs = $techList->get_result()->fetch_all(MYSQLI_ASSOC);

    if(count($techs) == 0){
        echo "<script>alert('No technicians available in this sublocality.'); window.location='manage_complaints.php';</script>";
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
        $update = $conn->prepare("UPDATE complaints SET status='Assigned' WHERE id=?");
    } else {
        $update = $conn->prepare("UPDATE op_complaints SET status='Assigned' WHERE id=?");
    }
    $update->bind_param("i", $id);
    $update->execute();

    $msg = "New complaint assigned in your area ($subLocality). Please review and take action.";
    $notify = $conn->prepare("INSERT INTO notifications (recipient_email, message) VALUES (?, ?)");
    $notify->bind_param("ss", $nextTech['email'], $msg);
    $notify->execute();

    echo "<script>alert('Technician {$nextTech['name']} assigned successfully in rotation.'); window.location='manage_complaints.php';</script>";
    exit();
}

// Handle Escalation button
if(isset($_GET['escalate_id'])){
    $id = $_GET['escalate_id'];
    $table = $_GET['table'];

    if($table == 'complaints'){
        $conn->query("UPDATE complaints SET status='Officer-Pending' WHERE id=$id");
    } else {
        $conn->query("UPDATE op_complaints SET status='Officer-Pending' WHERE id=$id");
    }

    $bo = $conn->prepare("SELECT email, name FROM block_officers WHERE district=? LIMIT 1");
    $bo->bind_param("s", $district);
    $bo->execute();
    $boInfo = $bo->get_result()->fetch_assoc();

    if($boInfo){
        $msg = "Complaint from Panchayat Officer {$officer['name']} has been escalated for your review.";
        $notify = $conn->prepare("INSERT INTO notifications (recipient_email, message) VALUES (?, ?)");
        $notify->bind_param("ss", $boInfo['email'], $msg);
        $notify->execute();
    }

    echo "<script>alert('Complaint escalated to Block Officer successfully.'); window.location='manage_complaints.php';</script>";
    exit();
}

// Get sublocalities
$subRes = $conn->prepare("SELECT name FROM sublocalities WHERE panchayat_id = ?");
$subRes->bind_param("i", $panchayat_id);
$subRes->execute();
$subs = $subRes->get_result()->fetch_all(MYSQLI_ASSOC);

if(count($subs) == 0){
    die("<p style='text-align:center;color:red;font-weight:bold;'>No sublocalities found for your Panchayat.</p>");
}

$subNames = array_map(function($row){ return "'" . $GLOBALS['conn']->real_escape_string($row['name']) . "'"; }, $subs);
$subList = implode(",", $subNames);

$query = "
    SELECT id, complaint_type AS type, sub_locality, description, status, created_at, 'complaints' AS source
    FROM complaints 
    WHERE TRIM(sub_locality) IN ($subList)
    UNION ALL
    SELECT id, issue_type AS type, sub_locality, description, 
           COALESCE(status, 'Pending') AS status, created_at, 'op_complaints' AS source
    FROM op_complaints 
    WHERE TRIM(sub_locality) IN ($subList)
    ORDER BY created_at DESC
";

$complaints = $conn->query($query);
if(!$complaints){
    die('SQL Error: ' . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?php echo htmlspecialchars($block_name); ?> - Manage Complaints</title>
<style>
body {
    font-family: 'Segoe UI', Tahoma, sans-serif;
    background: #f2f7ff;
    margin: 0;
}

/* Navbar / Header */
header {
    background: linear-gradient(90deg, #0056b3, #00bcd4);
    color: #fff;
    padding: 15px 30px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    position: relative;
}

/* Logo */
header img {
    height: 100px;
}

/* Title */
header h2 {
    margin: 0;
    font-size: 28px;
    flex-grow: 1;
    text-align: center;
}

/* Back arrow button */
.back-btn {
    position: absolute;
    right: 20px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 24px;
    color: #fff;
    text-decoration: none;
    font-weight: bold;
}
.back-btn:hover { color: #ffeb3b; }

/* Table */
table {
    width: 95%;
    margin: 30px auto;
    border-collapse: collapse;
    background: #fff;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 0 10px rgba(0,0,0,0.1);
}
th, td {
    padding: 12px;
    border-bottom: 1px solid #ddd;
    text-align: left;
}
th {
    background: linear-gradient(90deg, #0056b3, #00bcd4);
    color: white;
}
tr:hover { background: #f1f6ff; }

/* Buttons */
.btn {
    padding: 6px 12px;
    border-radius: 6px;
    color: #fff;
    text-decoration: none;
}
.assign { background: #28a745; }
.assign:hover { background: #218838; }
.escalate { background: #dc3545; }
.escalate:hover { background: #c82333; }

/* Status badges */
.status-badge {
    padding: 5px 10px;
    border-radius: 5px;
    color: white;
    font-weight: bold;
}
.Pending { background: #dc3545; }
.Assigned { background: #28a745; }
.Officer-Pending { background: #ffc107; color: #333; }
</style>
</head>
<body>

<header>
    <img src="images/logo.png" alt="Drop2Life Logo">
    <h2><?php echo htmlspecialchars($block_name); ?> - Manage Complaints</h2>
    <a href="javascript:history.back()" class="back-btn">&#8592; Back</a>
</header>

<table>
<tr>
    <th>S.NO</th>
    <th>Type</th>
    <th>Sub-locality</th>
    <th>Description</th>
    <th>Status</th>
    <th>Created At</th>
    <th>Action</th>
</tr>

<?php 
$sn = 1; // Serial number
while($row = $complaints->fetch_assoc()): ?>
<tr>
    <td><?php echo $sn++; ?></td>
    <td><?php echo htmlspecialchars($row['type']); ?></td>
    <td><?php echo htmlspecialchars($row['sub_locality']); ?></td>
    <td><?php echo htmlspecialchars($row['description']); ?></td>
    <td><span class="status-badge <?php echo $row['status']; ?>"><?php echo $row['status']; ?></span></td>
    <td><?php echo $row['created_at']; ?></td>
    <td>
        <?php if($row['status'] == 'Pending' || !$row['status']): ?>
            <a href="manage_complaints.php?assign_id=<?php echo $row['id']; ?>&table=<?php echo $row['source']; ?>&sub_locality=<?php echo urlencode($row['sub_locality']); ?>" class="btn assign">Assign Technician</a>
        <?php endif; ?>
        <a href="manage_complaints.php?escalate_id=<?php echo $row['id']; ?>&table=<?php echo $row['source']; ?>" class="btn escalate">Escalate</a>
    </td>
</tr>
<?php endwhile; ?>
</table>

</body>
</html>
