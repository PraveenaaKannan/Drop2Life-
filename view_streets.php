<?php
session_start();
include("db.php");

// Check if Panchayat Secretary is logged in
if(!isset($_SESSION['panchayat_logged_in'])){
    echo "<script>alert('Access Denied! Please login.'); window.location='login.php';</script>";
    exit();
}

$email = $_SESSION['panchayat_email'];

// Fetch Panchayat Secretary details and assigned Panchayat
$stmt = $conn->prepare("SELECT po.id AS officer_id, po.name AS officer_name, p.id AS panchayat_id, p.name AS panchayat_name, b.name AS block_name
                        FROM panchayat_officers po
                        JOIN panchayats p ON po.panchayat_id = p.id
                        JOIN blocks b ON p.block_id = b.id
                        WHERE po.email=?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows == 0){
    echo "<script>alert('No Panchayat assigned!'); window.location='login.php';</script>";
    exit();
}

$officer = $result->fetch_assoc();
$panchayat_id = $officer['panchayat_id'];

// Handle Add Street
if(isset($_POST['add_street'])){
    $sub_id = $_POST['sub_id'];
    $street_name = trim($_POST['street_name']);
    if(!empty($street_name)){
        $ins = $conn->prepare("INSERT INTO streets (name, sublocality_id) 
                               SELECT ?, id FROM sublocalities WHERE id=? AND panchayat_id=?");
        $ins->bind_param("sii", $street_name, $sub_id, $panchayat_id);
        if($ins->execute()){
            $msg = "Street added successfully!";
        } else {
            $msg = "Error adding street!";
        }
    }
}

// Handle Edit Street
if(isset($_POST['edit_street'])){
    $street_id = $_POST['street_id'];
    $new_name = trim($_POST['street_name']);
    $new_sub_id = $_POST['sub_id'];
    if(!empty($new_name) && !empty($new_sub_id)){
        $upd = $conn->prepare("UPDATE streets s
                               JOIN sublocalities sub ON s.sublocality_id = sub.id
                               SET s.name=?, s.sublocality_id=?
                               WHERE s.id=? AND sub.panchayat_id=?");
        $upd->bind_param("siii", $new_name, $new_sub_id, $street_id, $panchayat_id);
        $upd->execute();
        header("Location: view_streets.php"); // redirect back after edit
        exit();
    }
}

// Handle Delete Street
if(isset($_GET['delete'])){
    $street_id = intval($_GET['delete']);
    $del = $conn->prepare("DELETE s FROM streets s
                           JOIN sublocalities sub ON s.sublocality_id = sub.id
                           WHERE s.id=? AND sub.panchayat_id=?");
    $del->bind_param("ii", $street_id, $panchayat_id);
    $del->execute();
    header("Location: view_streets.php");
    exit();
}

// Fetch all sublocalities of this Panchayat
$sub_stmt = $conn->prepare("SELECT * FROM sublocalities WHERE panchayat_id=? ORDER BY name ASC");
$sub_stmt->bind_param("i", $panchayat_id);
$sub_stmt->execute();
$sublocalities = $sub_stmt->get_result();

// Fetch all streets for this Panchayat
$street_stmt = $conn->prepare("SELECT s.id, s.name AS street_name, s.sublocality_id, sub.name AS sublocality_name
                               FROM streets s
                               JOIN sublocalities sub ON s.sublocality_id = sub.id
                               WHERE sub.panchayat_id=?
                               ORDER BY sub.name ASC, s.name ASC");
$street_stmt->bind_param("i", $panchayat_id);
$street_stmt->execute();
$streets = $street_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Streets - <?php echo htmlspecialchars($officer['panchayat_name']); ?></title>
<style>
body { font-family:'Segoe UI', sans-serif; background: linear-gradient(135deg,#f0f6ff,#e6f0ff); margin:0; }
header { background:#007BFF; color:#fff; padding:15px 30px; display:flex; justify-content:space-between; align-items:center; }
header h1 { margin:0; font-size:24px; }
header a { color:#fff; text-decoration:none; background:#0056b3; padding:8px 16px; border-radius:8px; font-weight:bold; }
header a:hover { background:#004494; }

.container { max-width:1000px; margin:40px auto; background:#fff; padding:25px; border-radius:15px; box-shadow:0 8px 25px rgba(0,0,0,0.15);}
h2 { text-align:center; color:#007BFF; margin-bottom:20px; }

form { text-align:center; margin-bottom:20px; }
input, select { padding:10px; width:40%; border:1px solid #ccc; border-radius:6px; margin-right:10px; }
button { padding:10px 15px; border:none; border-radius:6px; background:#007BFF; color:#fff; cursor:pointer; }
button:hover { background:#0056b3; }

table { width:100%; border-collapse:collapse; }
table th, table td { border:1px solid #ccc; padding:12px; text-align:left; }
table th { background:#007BFF; color:#fff; }
table tr:nth-child(even) { background:#f7f9fc; }

.delete-btn { padding:6px 12px; border:none; border-radius:6px; cursor:pointer; background:#dc3545; color:#fff; }
.delete-btn:hover { background:#c82333; }

.edit-btn { padding:6px 12px; border:none; border-radius:6px; cursor:pointer; background:#28a745; color:#fff; }
.edit-btn:hover { background:#218838; }

.message { text-align:center; color:green; margin-bottom:15px; font-weight:bold; }
</style>
</head>
<body>

<header>
    <h1><?php echo htmlspecialchars($officer['panchayat_name']); ?> - Streets</h1>
    <a href="panchayat_dashboard.php">← Dashboard</a>
</header>

<div class="container">
    <h2>Manage Streets</h2>

    <?php if(isset($msg)) echo "<p class='message'>$msg</p>"; ?>

    <!-- Add Street Form -->
    <form method="post">
        <select name="sub_id" required>
            <option value="">Select Sublocality</option>
            <?php 
            $sublocalities->data_seek(0); // reset pointer
            while($sub = $sublocalities->fetch_assoc()): ?>
                <option value="<?php echo $sub['id']; ?>"><?php echo htmlspecialchars($sub['name']); ?></option>
            <?php endwhile; ?>
        </select>
        <input type="text" name="street_name" placeholder="Enter street name" required>
        <button type="submit" name="add_street">+ Add Street</button>
    </form>

    <!-- Streets Table -->
    <table>
        <tr>
            <th>#</th>
            <th>Street Name</th>
            <th>Sublocality</th>
            <th>Actions</th>
        </tr>
        <?php $i=1; $streets->data_seek(0); while($row = $streets->fetch_assoc()): ?>
        <tr>
            <td><?php echo $i++; ?></td>
            <td>
                <?php if(isset($_GET['edit_id']) && $_GET['edit_id']==$row['id']) { ?>
                    <form method="post" style="display:flex; gap:10px;">
                        <input type="hidden" name="street_id" value="<?php echo $row['id']; ?>">
                        <input type="text" name="street_name" value="<?php echo htmlspecialchars($row['street_name']); ?>" required>
                        <select name="sub_id" required>
                            <?php 
                            $sublocalities->data_seek(0);
                            while($sub = $sublocalities->fetch_assoc()): ?>
                                <option value="<?php echo $sub['id']; ?>" <?php if($sub['id']==$row['sublocality_id']) echo 'selected'; ?>>
                                    <?php echo htmlspecialchars($sub['name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <button type="submit" name="edit_street">Save</button>
                    </form>
                <?php } else { echo htmlspecialchars($row['street_name']); } ?>
            </td>
            <td><?php echo htmlspecialchars($row['sublocality_name']); ?></td>
            <td>
                <?php if(!isset($_GET['edit_id']) || $_GET['edit_id'] != $row['id']) { ?>
                    <a href="view_streets.php?edit_id=<?php echo $row['id']; ?>" class="edit-btn">Edit</a>
                    <a href="view_streets.php?delete=<?php echo $row['id']; ?>" onclick="return confirm('Are you sure?');">
                        <button class="delete-btn">Delete</button>
                    </a>
                <?php } ?>
            </td>
        </tr>
        <?php endwhile; ?>
        <?php if($streets->num_rows == 0): ?>
            <tr><td colspan="4" style="text-align:center; color:#555;">No streets found.</td></tr>
        <?php endif; ?>
    </table>
</div>

</body>
</html>
