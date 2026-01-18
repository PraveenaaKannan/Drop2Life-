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
$stmt = $conn->prepare("SELECT po.id AS officer_id, po.name AS officer_name, p.id AS panchayat_id, p.name AS panchayat_name, b.name AS block_name, po.district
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

// Handle Add Sublocality
if(isset($_POST['add_sublocality'])){
    $name = trim($_POST['sublocality_name']);
    if(!empty($name)){
        $ins = $conn->prepare("INSERT INTO sublocalities (name, panchayat_id) VALUES (?, ?)");
        $ins->bind_param("si", $name, $panchayat_id);
        if($ins->execute()){
            $msg = "Sublocality added successfully!";
        } else {
            $msg = "Error adding sublocality!";
        }
    }
}

// Handle Edit Sublocality
if(isset($_POST['edit_sublocality'])){
    $id = $_POST['sublocality_id'];
    $new_name = trim($_POST['sublocality_name']);
    if(!empty($new_name)){
        $upd = $conn->prepare("UPDATE sublocalities SET name=? WHERE id=? AND panchayat_id=?");
        $upd->bind_param("sii", $new_name, $id, $panchayat_id);
        if($upd->execute()){
            $msg = "Sublocality updated successfully!";
        } else {
            $msg = "Error updating sublocality!";
        }
    }
}

// Handle Delete Sublocality
if(isset($_GET['delete'])){
    $delete_id = intval($_GET['delete']);
    $del_stmt = $conn->prepare("DELETE FROM sublocalities WHERE id=? AND panchayat_id=?");
    $del_stmt->bind_param("ii", $delete_id, $panchayat_id);
    $del_stmt->execute();
    header("Location: view_sublocalities.php");
    exit();
}

// Fetch all sublocalities for this Panchayat
$stmt2 = $conn->prepare("SELECT * FROM sublocalities WHERE panchayat_id=? ORDER BY name ASC");
$stmt2->bind_param("i", $panchayat_id);
$stmt2->execute();
$sublocalities = $stmt2->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Sublocalities - <?php echo htmlspecialchars($officer['panchayat_name']); ?></title>
<style>
body { font-family:'Segoe UI', sans-serif; background: linear-gradient(135deg,#f0f6ff,#e6f0ff); margin:0; }
header { background:#007BFF; color:#fff; padding:15px 30px; display:flex; justify-content:space-between; align-items:center; }
header h1 { margin:0; font-size:24px; }
header a { color:#fff; text-decoration:none; background:#0056b3; padding:8px 16px; border-radius:8px; font-weight:bold; }
header a:hover { background:#004494; }

.container { max-width:900px; margin:40px auto; background:#fff; padding:25px; border-radius:15px; box-shadow:0 8px 25px rgba(0,0,0,0.15);}
h2 { text-align:center; color:#007BFF; margin-bottom:20px; }

form { text-align:center; margin-bottom:20px; }
input { padding:10px; width:60%; border:1px solid #ccc; border-radius:6px; margin-right:10px; }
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
    <h1><?php echo htmlspecialchars($officer['panchayat_name']); ?> - Sublocalities</h1>
    <a href="panchayat_dashboard.php">← Dashboard</a>
</header>

<div class="container">
    <h2>Sublocalities in <?php echo htmlspecialchars($officer['panchayat_name']); ?></h2>

    <?php if(isset($msg)) echo "<p class='message'>$msg</p>"; ?>

    <!-- Add Sublocality Form -->
    <form method="post">
        <input type="text" name="sublocality_name" placeholder="Enter new sublocality name" required>
        <button type="submit" name="add_sublocality">+ Add Sublocality</button>
    </form>

    <!-- Sublocalities Table -->
    <table>
        <tr>
            <th>#</th>
            <th>Sublocality Name</th>
            <th>Actions</th>
        </tr>
        <?php $i=1; while($row = $sublocalities->fetch_assoc()): ?>
        <tr>
            <td><?php echo $i++; ?></td>
            <td>
                <?php if(isset($_GET['edit_id']) && $_GET['edit_id'] == $row['id']) { ?>
                    <form method="post" style="display:flex; gap:10px;">
                        <input type="hidden" name="sublocality_id" value="<?php echo $row['id']; ?>">
                        <input type="text" name="sublocality_name" value="<?php echo htmlspecialchars($row['name']); ?>" required>
                        <button type="submit" name="edit_sublocality">Save</button>
                    </form>
                <?php } else { ?>
                    <?php echo htmlspecialchars($row['name']); ?>
                <?php } ?>
            </td>
            <td>
                <?php if(!isset($_GET['edit_id']) || $_GET['edit_id'] != $row['id']) { ?>
                    <a href="view_sublocalities.php?edit_id=<?php echo $row['id']; ?>" class="edit-btn">Edit</a>
                    <a href="view_sublocalities.php?delete=<?php echo $row['id']; ?>" onclick="return confirm('Are you sure?');">
                        <button class="delete-btn">Delete</button>
                    </a>
                <?php } ?>
            </td>
        </tr>
        <?php endwhile; ?>
        <?php if($sublocalities->num_rows == 0): ?>
            <tr><td colspan="3" style="text-align:center; color:#555;">No sublocalities found.</td></tr>
        <?php endif; ?>
    </table>
</div>

</body>
</html>
