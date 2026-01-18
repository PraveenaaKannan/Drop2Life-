<?php
session_start();
include("db.php");

if(!isset($_SESSION['panchayat_logged_in'])){
    echo "<script>alert('Access Denied! Please login.'); window.location='login.php';</script>";
    exit();
}

$email = $_SESSION['panchayat_email'];

// Fetch Panchayat Secretary details
$stmt = $conn->prepare("SELECT po.id AS officer_id, po.name AS officer_name, p.id AS panchayat_id, p.name AS panchayat_name
                        FROM panchayat_officers po
                        JOIN panchayats p ON po.panchayat_id = p.id
                        WHERE po.email=?");
$stmt->bind_param("s", $email);
$stmt->execute();
$officer = $stmt->get_result()->fetch_assoc();
$panchayat_id = $officer['panchayat_id'];

// Fetch streets with schedule for today
$today = date('Y-m-d');

$sched_stmt = $conn->prepare("
    SELECT ws.id, s.name AS street_name, sub.name AS sublocality_name,
           ws.start_time, ws.end_time, ws.rotation_days,
           DATEDIFF(?, ws.last_updated) AS days_passed
    FROM water_schedule ws
    JOIN streets s ON ws.street_id = s.id
    JOIN sublocalities sub ON ws.sublocality_id = sub.id
    WHERE sub.panchayat_id=?
    ORDER BY sub.name, ws.start_time
");
$sched_stmt->bind_param("si", $today, $panchayat_id);
$sched_stmt->execute();
$schedules = $sched_stmt->get_result();

$active_streets = [];
while($row = $schedules->fetch_assoc()){
    $days_passed = $row['days_passed'];
    // If days_passed modulo rotation_days == 0 → active today
    if($days_passed % $row['rotation_days'] == 0){
        $active_streets[] = $row;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Today's Water Supply - <?php echo $officer['panchayat_name']; ?></title>
    <style>
        body { font-family:'Segoe UI',sans-serif; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border:1px solid #ccc; padding:8px; text-align:left; }
        th { background:#007BFF; color:#fff; }
    </style>
</head>
<body>
<h2>Water Supply Today - <?php echo htmlspecialchars($officer['panchayat_name']); ?></h2>

<?php if(count($active_streets) == 0): ?>
    <p>No streets are scheduled for water supply today.</p>
<?php else: ?>
    <table>
        <tr>
            <th>#</th>
            <th>Sublocality</th>
            <th>Street</th>
            <th>Start Time</th>
            <th>End Time</th>
        </tr>
        <?php $i=1; foreach($active_streets as $row): ?>
        <tr>
            <td><?php echo $i++; ?></td>
            <td><?php echo htmlspecialchars($row['sublocality_name']); ?></td>
            <td><?php echo htmlspecialchars($row['street_name']); ?></td>
            <td><?php echo $row['start_time']; ?></td>
            <td><?php echo $row['end_time']; ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

</body>
</html>
