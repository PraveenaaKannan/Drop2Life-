<?php
session_start();
include("db.php");

// Check if Panchayat Secretary is logged in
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

// Handle Add Technician
if(isset($_POST['add_technician'])){
    $name = trim($_POST['name']);
    $email_t = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = trim($_POST['password']);
    $sub_id = $_POST['sub_id'];

    if(!empty($name) && !empty($email_t) && !empty($phone) && !empty($password) && !empty($sub_id)){
        $hashed_password = password_hash($password, PASSWORD_BCRYPT); // Hash password
        $ins = $conn->prepare("INSERT INTO technicians (name, email, phone, password, sublocality_id, created_at)
                               VALUES (?, ?, ?, ?, ?, NOW())");
        $ins->bind_param("ssssi", $name, $email_t, $phone, $hashed_password, $sub_id);
        if($ins->execute()){
            $msg = "Technician added successfully!";
        } else {
            $msg = "Error adding Technician!";
        }
    } else {
        $msg = "All fields are required!";
    }
}

// Handle Delete Technician
if(isset($_GET['delete'])){
    $del_id = intval($_GET['delete']);
    $del_stmt = $conn->prepare("DELETE FROM technicians WHERE id=?");
    $del_stmt->bind_param("i", $del_id);
    if($del_stmt->execute()){
        $msg = "Technician deleted successfully!";
    } else {
        $msg = "Error deleting Technician!";
    }
}

// Handle Update Technician
if(isset($_POST['update_technician'])){
    $id = intval($_POST['id']);
    $name = trim($_POST['name']);
    $email_t = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = trim($_POST['password']);
    $sub_id = $_POST['sub_id'];

    if(!empty($name) && !empty($email_t) && !empty($phone) && !empty($sub_id)){
        if(!empty($password)){
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            $upd = $conn->prepare("UPDATE technicians SET name=?, email=?, phone=?, password=?, sublocality_id=? WHERE id=?");
            $upd->bind_param("ssssii", $name, $email_t, $phone, $hashed_password, $sub_id, $id);
        } else {
            $upd = $conn->prepare("UPDATE technicians SET name=?, email=?, phone=?, sublocality_id=? WHERE id=?");
            $upd->bind_param("sssii", $name, $email_t, $phone, $sub_id, $id);
        }
        if($upd->execute()){
            $msg = "Technician updated successfully!";
        } else {
            $msg = "Error updating Technician!";
        }
    } else {
        $msg = "All fields except password are required!";
    }
}

// Fetch all sublocalities of this Panchayat
$sub_stmt = $conn->prepare("SELECT * FROM sublocalities WHERE panchayat_id=? ORDER BY name ASC");
$sub_stmt->bind_param("i", $panchayat_id);
$sub_stmt->execute();
$sublocalities = $sub_stmt->get_result();

// Fetch all Technicians
$tech_stmt = $conn->prepare("SELECT t.id, t.name, t.email, t.phone, sub.id AS sub_id, sub.name AS sublocality_name
                             FROM technicians t
                             JOIN sublocalities sub ON t.sublocality_id = sub.id
                             WHERE sub.panchayat_id=?
                             ORDER BY sub.name, t.name");
$tech_stmt->bind_param("i", $panchayat_id);
$tech_stmt->execute();
$technicians = $tech_stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Technicians - <?php echo htmlspecialchars($officer['panchayat_name']); ?></title>
<style>
body { font-family:'Segoe UI', sans-serif; margin:0; padding:0; background:#f0f6ff; }
header { background:#007BFF; color:#fff; padding:15px 30px; display:flex; justify-content:space-between; align-items:center; }
header h1 { margin:0; font-size:24px; }
header a { color:#fff; text-decoration:none; background:#0056b3; padding:8px 16px; border-radius:8px; font-weight:bold; }
header a:hover { background:#004494; }

.container { max-width:950px; margin:40px auto; background:#fff; padding:25px; border-radius:15px; box-shadow:0 8px 25px rgba(0,0,0,0.15);}
h2 { text-align:center; color:#007BFF; margin-bottom:20px; }

form { text-align:center; margin-bottom:20px; }
input, select, button { padding:10px; margin-right:10px; border-radius:6px; border:1px solid #ccc; }
button { background:#007BFF; color:#fff; cursor:pointer; border:none; }
button:hover { background:#0056b3; }

table { width:100%; border-collapse:collapse; margin-top:20px; }
table th, table td { border:1px solid #ccc; padding:10px; text-align:left; }
table th { background:#007BFF; color:#fff; }
table tr:nth-child(even) { background:#f7f9fc; }
.message { text-align:center; color:green; font-weight:bold; margin-bottom:15px; }
a.action { text-decoration:none; color:#fff; padding:5px 10px; border-radius:5px; margin-right:5px; }
a.edit { background:#28a745; }
a.delete { background:#dc3545; }
</style>
</head>
<body>

<header>
    <h1><?php echo htmlspecialchars($officer['panchayat_name']); ?> - Technicians</h1>
    <a href="panchayat_dashboard.php">← Dashboard</a>
</header>

<div class="container">
    <h2>Add Technician</h2>
    <?php if(isset($msg)) echo "<p class='message'>$msg</p>"; ?>

    <form method="post">
        <input type="text" name="name" placeholder="Technician Name" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="text" name="phone" placeholder="Phone Number" required>
        <input type="password" name="password" placeholder="Password">
        <select name="sub_id" required>
            <option value="">Select Sublocality</option>
            <?php
            $sublocalities->data_seek(0);
            while($sub = $sublocalities->fetch_assoc()): ?>
                <option value="<?php echo $sub['id']; ?>"><?php echo htmlspecialchars($sub['name']); ?></option>
            <?php endwhile; ?>
        </select>
        <button type="submit" name="add_technician">Add Technician</button>
    </form>

    <h2>Existing Technicians</h2>
    <table>
        <tr>
            <th>#</th>
            <th>Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Sublocality</th>
            <th>Actions</th>
        </tr>
        <?php $i=1; while($row = $technicians->fetch_assoc()): ?>
        <tr>
            <td><?php echo $i++; ?></td>
            <td><?php echo htmlspecialchars($row['name']); ?></td>
            <td><?php echo htmlspecialchars($row['email']); ?></td>
            <td><?php echo htmlspecialchars($row['phone']); ?></td>
            <td><?php echo htmlspecialchars($row['sublocality_name']); ?></td>
            <td>
                <a class="action edit" href="?edit=<?php echo $row['id']; ?>">Edit</a>
                <a class="action delete" href="?delete=<?php echo $row['id']; ?>" onclick="return confirm('Are you sure you want to delete this technician?');">Delete</a>
            </td>
        </tr>
        <?php endwhile; ?>
        <?php if($technicians->num_rows == 0): ?>
            <tr><td colspan="6" style="text-align:center; color:#555;">No Technicians found.</td></tr>
        <?php endif; ?>
    </table>

    <?php
    // Edit Form
    if(isset($_GET['edit'])){
        $edit_id = intval($_GET['edit']);
        $edit_stmt = $conn->prepare("SELECT * FROM technicians WHERE id=?");
        $edit_stmt->bind_param("i", $edit_id);
        $edit_stmt->execute();
        $edit_data = $edit_stmt->get_result()->fetch_assoc();
        ?>
        <h2>Edit Technician</h2>
        <form method="post">
            <input type="hidden" name="id" value="<?php echo $edit_data['id']; ?>">
            <input type="text" name="name" value="<?php echo htmlspecialchars($edit_data['name']); ?>" required>
            <input type="email" name="email" value="<?php echo htmlspecialchars($edit_data['email']); ?>" required>
            <input type="text" name="phone" value="<?php echo htmlspecialchars($edit_data['phone']); ?>" required>
            <input type="password" name="password" placeholder="Enter new password to change">
            <select name="sub_id" required>
                <option value="">Select Sublocality</option>
                <?php
                $sublocalities->data_seek(0);
                while($sub = $sublocalities->fetch_assoc()): ?>
                    <option value="<?php echo $sub['id']; ?>" <?php if($sub['id']==$edit_data['sublocality_id']) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($sub['name']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <button type="submit" name="update_technician">Update Technician</button>
        </form>
    <?php } ?>

</div>

</body>
</html>
