<?php
session_start();
include("db.php");

// Check if officer is logged in
if (!isset($_SESSION['dws_logged_in'])) {
    echo "<script>alert('Access Denied! You must log in.'); window.location='dws_login.php';</script>";
    exit();
}

$officer_email = $_SESSION['officer_email'];
$message = "";

// Fetch officer name and district
$stmt = $conn->prepare("SELECT name, district FROM officers WHERE email=?");
$stmt->bind_param("s", $officer_email);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows == 0){
    echo "<script>alert('Officer not found!'); window.location='dws_login.php';</script>";
    exit();
}

$officer = $result->fetch_assoc();
$district = $officer['district'];

// ======================= Handle Add Block =======================
if(isset($_POST['add_block'])){
    $block_name = trim($_POST['block_name']);
    if(!empty($block_name)){
        $ins = $conn->prepare("INSERT INTO blocks (name, district) VALUES (?, ?)");
        $ins->bind_param("ss", $block_name, $district);
        if($ins->execute()){
            $_SESSION['msg'] = "Block added successfully!";
        } else {
            $_SESSION['msg'] = "Error adding block!";
        }
    }
    header("Location: view_blocks.php"); 
    exit();
}

// ======================= Handle Edit Block =======================
if(isset($_POST['edit_block'])){
    $edit_id = $_POST['block_id'];
    $new_name = trim($_POST['block_name']);
    $upd = $conn->prepare("UPDATE blocks SET name=? WHERE id=? AND district=?");
    $upd->bind_param("sis", $new_name, $edit_id, $district);
    if($upd->execute()){
        $_SESSION['msg'] = "Block updated successfully!";
    } else {
        $_SESSION['msg'] = "Error updating block!";
    }
    header("Location: view_blocks.php"); 
    exit();
}

// ======================= Handle Delete =======================
if(isset($_GET['delete_id'])){
    $delete_id = $_GET['delete_id'];
    $del_stmt = $conn->prepare("DELETE FROM blocks WHERE id=? AND district=?");
    $del_stmt->bind_param("is", $delete_id, $district);
    if($del_stmt->execute()){
        $_SESSION['msg'] = "Block deleted successfully!";
    } else {
        $_SESSION['msg'] = "Error deleting block!";
    }
    header("Location: view_blocks.php");
    exit();
}

// Fetch all blocks again
$stmt = $conn->prepare("SELECT * FROM blocks WHERE district=? ORDER BY name ASC");
$stmt->bind_param("s", $district);
$stmt->execute();
$blocks = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>View Blocks - Drop2Life</title>
<style>
body {
    font-family: 'Segoe UI', sans-serif;
    background: linear-gradient(135deg, #f0f6ff, #e6f0ff);
    margin: 0; padding: 0;
}
header {
    background:#007BFF;
    color:#fff;
    padding:15px 30px;
    display:flex;
    align-items:center;
    justify-content:space-between;
}
header h1 { margin:0; font-size:22px; }
header img { height:40px; margin-right:10px; vertical-align:middle; }
header .right { display:flex; align-items:center; gap:15px; }
header a {
    background:#fff;
    color:#007BFF;
    padding:8px 15px;
    border-radius:6px;
    text-decoration:none;
    font-weight:bold;
}
header a:hover { background:#f0f0f0; }

.container {
    max-width: 900px;
    margin: 30px auto;
    background: #fff;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 8px 30px rgba(0,0,0,0.15);
}
h2 { color:#007BFF; text-align:center; }

form { margin-bottom:20px; text-align:center; }
input[type="text"] {
    padding:10px;
    width:60%;
    border:1px solid #ccc;
    border-radius:6px;
}
button {
    padding:10px 15px;
    border:none;
    border-radius:6px;
    background:#007BFF;
    color:#fff;
    cursor:pointer;
}
button:hover { background:#0056b3; }

table {
    width:100%; border-collapse: collapse;
}
table th, table td {
    padding:12px; border-bottom:1px solid #ccc; text-align:left;
}
table th { background:#007BFF; color:#fff; }
.action-btn { padding:6px 12px; border:none; border-radius:6px; cursor:pointer; }
.edit-btn { background:#28a745; color:#fff; }
.delete-btn { background:#dc3545; color:#fff; }
.edit-btn:hover { background:#218838; }
.delete-btn:hover { background:#c82333; }

.message { margin:15px 0; text-align:center; color:green; font-weight:bold; }
</style>
<script>
function confirmDelete(id) {
    if(confirm("Are you sure you want to delete this block?")) {
        window.location = "view_blocks.php?delete_id=" + id;
    }
}
</script>
</head>
<body>
<header>
    <div>
        <img src="logo.png" alt="Logo">
        <h1 style="display:inline;">Drop2Life</h1>
    </div>
    <div class="right">
        <span>Welcome, <b><?php echo htmlspecialchars($officer['name']); ?></b></span>
        <a href="dws_dashboard.php">Dashboard</a>
    </div>
</header>

<div class="container">
    <h2>Manage Blocks - <?php echo htmlspecialchars($district); ?></h2>

    <?php if(isset($_SESSION['msg'])) { 
        echo "<p class='message'>".$_SESSION['msg']."</p>"; 
        unset($_SESSION['msg']); 
    } ?>

    <!-- Add Block Form -->
    <form method="POST">
        <input type="text" name="block_name" placeholder="Enter new block name" required>
        <button type="submit" name="add_block">+ Add Block</button>
    </form>

    <!-- Blocks Table -->
    <table>
        <tr>
            <th>#</th>
            <th>Block Name</th>
            <th>Actions</th>
        </tr>
        <?php 
        $i=1;
        while($block = $blocks->fetch_assoc()): ?>
        <tr>
            <td><?php echo $i++; ?></td>
            <td>
                <?php if(isset($_GET['edit_id']) && $_GET['edit_id']==$block['id']) { ?>
                    <!-- Inline Edit Form -->
                    <form method="POST" style="display:flex; gap:10px;">
                        <input type="hidden" name="block_id" value="<?php echo $block['id']; ?>">
                        <input type="text" name="block_name" value="<?php echo htmlspecialchars($block['name']); ?>" required>
                        <button type="submit" name="edit_block">Save</button>
                    </form>
                <?php } else { ?>
                    <?php echo htmlspecialchars($block['name']); ?>
                <?php } ?>
            </td>
            <td>
                <?php if(!isset($_GET['edit_id']) || $_GET['edit_id']!=$block['id']) { ?>
                    <a href="view_blocks.php?edit_id=<?php echo $block['id']; ?>" class="action-btn edit-btn">Edit</a>
                    <button onclick="confirmDelete(<?php echo $block['id']; ?>)" class="action-btn delete-btn">Delete</button>
                <?php } ?>
            </td>
        </tr>
        <?php endwhile; ?>

        <?php if($blocks->num_rows==0): ?>
        <tr><td colspan="3" style="text-align:center; color:#555;">No blocks found.</td></tr>
        <?php endif; ?>
    </table>
</div>
</body>
</html>
