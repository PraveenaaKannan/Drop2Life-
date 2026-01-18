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

// Handle Add/Update Schedule for multiple streets
if(isset($_POST['schedule'])){
    $sub_id = $_POST['sub_id'];
    $street_ids = $_POST['street_ids']; // Array of selected streets
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $rotation_days = intval($_POST['rotation_days']);

    foreach($street_ids as $street_id){
        // Check if schedule already exists
        $chk = $conn->prepare("SELECT id FROM water_schedule WHERE street_id=? AND sublocality_id=?");
        $chk->bind_param("ii", $street_id, $sub_id);
        $chk->execute();
        $res = $chk->get_result();

        if($res->num_rows > 0){
            $row = $res->fetch_assoc();
            $upd = $conn->prepare("UPDATE water_schedule SET start_time=?, end_time=?, rotation_days=?, last_updated=NOW() WHERE id=?");
            $upd->bind_param("ssii", $start_time, $end_time, $rotation_days, $row['id']);
            $upd->execute();
        } else {
            $ins = $conn->prepare("INSERT INTO water_schedule (street_id, sublocality_id, start_time, end_time, rotation_days, last_updated)
                                   VALUES (?, ?, ?, ?, ?, NOW())");
            $ins->bind_param("iissi", $street_id, $sub_id, $start_time, $end_time, $rotation_days);
            $ins->execute();
        }
    }
    $msg = "Schedule applied to selected streets successfully!";
}

// Fetch all sublocalities of this Panchayat
$sub_stmt = $conn->prepare("SELECT * FROM sublocalities WHERE panchayat_id=? ORDER BY name ASC");
$sub_stmt->bind_param("i", $panchayat_id);
$sub_stmt->execute();
$sublocalities = $sub_stmt->get_result();

// Fetch all streets for this Panchayat
$street_stmt = $conn->prepare("
    SELECT s.id, s.name AS street_name, s.sublocality_id, sub.name AS sublocality_name
    FROM streets s
    JOIN sublocalities sub ON s.sublocality_id = sub.id
    WHERE sub.panchayat_id=?
    ORDER BY sub.name, s.name
");
$street_stmt->bind_param("i", $panchayat_id);
$street_stmt->execute();
$streets = $street_stmt->get_result();

// Prepare array of streets grouped by sublocality for JS
$streets_by_sub = [];
$streets->data_seek(0);
while($st = $streets->fetch_assoc()){
    $streets_by_sub[$st['sublocality_id']][] = $st;
}

// Fetch existing schedules
$sched_stmt = $conn->prepare("
    SELECT ws.id, ws.street_id, ws.sublocality_id, ws.start_time, ws.end_time, ws.rotation_days,
           s.name AS street_name, sub.name AS sublocality_name
    FROM water_schedule ws
    JOIN streets s ON ws.street_id = s.id
    JOIN sublocalities sub ON ws.sublocality_id = sub.id
    WHERE sub.panchayat_id=?
    ORDER BY sub.name, s.name
");
$sched_stmt->bind_param("i", $panchayat_id);
$sched_stmt->execute();
$schedules = $sched_stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Water Schedule - <?php echo htmlspecialchars($officer['panchayat_name']); ?></title>
<style>
body { font-family:'Segoe UI', sans-serif; margin:0; padding:0; background:#f0f6ff; }
header { background:#007BFF; color:#fff; padding:15px 30px; display:flex; justify-content:space-between; align-items:center; }
header h1 { margin:0; font-size:24px; }
header a { color:#fff; text-decoration:none; background:#0056b3; padding:8px 16px; border-radius:8px; font-weight:bold; }
header a:hover { background:#004494; }

.container { max-width:1000px; margin:40px auto; background:#fff; padding:25px; border-radius:15px; box-shadow:0 8px 25px rgba(0,0,0,0.15);}
h2 { text-align:center; color:#007BFF; margin-bottom:20px; }

form { text-align:center; margin-bottom:20px; }
select, input, button { padding:8px; margin-right:10px; border-radius:6px; border:1px solid #ccc; }
select[multiple] { height:150px; }
button { background:#007BFF; color:#fff; cursor:pointer; border:none; }
button:hover { background:#0056b3; }

table { width:100%; border-collapse:collapse; }
table th, table td { border:1px solid #ccc; padding:10px; text-align:left; }
table th { background:#007BFF; color:#fff; }
table tr:nth-child(even) { background:#f7f9fc; }
.message { text-align:center; color:green; font-weight:bold; margin-bottom:15px; }
</style>
</head>
<body>

<header>
    <h1><?php echo htmlspecialchars($officer['panchayat_name']); ?> - Water Schedule</h1>
    <a href="panchayat_dashboard.php">← Dashboard</a>
</header>

<div class="container">
    <h2>Assign Water Supply to Multiple Streets</h2>
    <?php if(isset($msg)) echo "<p class='message'>$msg</p>"; ?>

    <form method="post">
        <select id="sub_id" name="sub_id" required>
            <option value="">Select Sublocality</option>
            <?php while($sub = $sublocalities->fetch_assoc()): ?>
                <option value="<?php echo $sub['id']; ?>"><?php echo htmlspecialchars($sub['name']); ?></option>
            <?php endwhile; ?>
        </select>

        <select id="street_ids" name="street_ids[]" multiple required>
            <option value="">Select Sublocality First</option>
        </select>

        <input type="time" name="start_time" required>
        <input type="time" name="end_time" required>
        <select name="rotation_days" required>
            <option value="">Rotation</option>
            <option value="2">Every 2 days</option>
            <option value="3">Every 3 days</option>
        </select>
        <button type="submit" name="schedule">Save Schedule</button>
    </form>

    <h2>Existing Schedule</h2>
    <table>
        <tr>
            <th>#</th>
            <th>Sublocality</th>
            <th>Street</th>
            <th>Start Time</th>
            <th>End Time</th>
            <th>Rotation (days)</th>
        </tr>
        <?php $i=1; while($row = $schedules->fetch_assoc()): ?>
        <tr>
            <td><?php echo $i++; ?></td>
            <td><?php echo htmlspecialchars($row['sublocality_name']); ?></td>
            <td><?php echo htmlspecialchars($row['street_name']); ?></td>
            <td><?php echo $row['start_time']; ?></td>
            <td><?php echo $row['end_time']; ?></td>
            <td><?php echo $row['rotation_days']; ?></td>
        </tr>
        <?php endwhile; ?>
        <?php if($schedules->num_rows == 0): ?>
            <tr><td colspan="6" style="text-align:center; color:#555;">No schedule set.</td></tr>
        <?php endif; ?>
    </table>
</div>

<script>
// JS for dynamic streets dropdown
const streetsBySub = <?php echo json_encode($streets_by_sub); ?>;
const subSelect = document.getElementById('sub_id');
const streetSelect = document.getElementById('street_ids');

subSelect.addEventListener('change', function() {
    const subId = this.value;
    streetSelect.innerHTML = ''; // clear previous options

    if(subId && streetsBySub[subId]){
        streetsBySub[subId].forEach(st => {
            const opt = document.createElement('option');
            opt.value = st.id;
            opt.text = st.street_name;
            streetSelect.add(opt);
        });
    } else {
        const opt = document.createElement('option');
        opt.text = 'No streets available';
        streetSelect.add(opt);
    }
});
</script>

</body>
</html>
