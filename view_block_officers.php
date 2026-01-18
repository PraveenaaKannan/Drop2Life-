<?php
session_start();
include("db.php");

// Check if DWS officer is logged in
if (!isset($_SESSION['dws_logged_in'])) {
    echo "<script>alert('Access Denied! Please login.'); window.location='dws_login.php';</script>";
    exit();
}

$officer_email = $_SESSION['officer_email'];

// Fetch DWS officer district
$stmt = $conn->prepare("SELECT district FROM officers WHERE email=?");
$stmt->bind_param("s", $officer_email);
$stmt->execute();
$result = $stmt->get_result();
if($result->num_rows == 0){
    echo "<script>alert('Officer not found!'); window.location='dws_login.php';</script>";
    exit();
}
$district = $result->fetch_assoc()['district'];

// Handle delete
if(isset($_GET['delete'])){
    $del_id = intval($_GET['delete']);
    $del_stmt = $conn->prepare("DELETE FROM block_officers WHERE id=? AND district=?");
    $del_stmt->bind_param("is", $del_id, $district);
    $del_stmt->execute();
    header("Location: view_block_officers.php");
    exit();
}

// Handle edit submission
if(isset($_POST['update_officer'])){
    $id = $_POST['id'];
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if(!empty($password)){
        $password_hash = password_hash($password, PASSWORD_BCRYPT);
        $update_stmt = $conn->prepare("UPDATE block_officers SET name=?, email=?, password=? WHERE id=? AND district=?");
        $update_stmt->bind_param("sssds", $name, $email, $password_hash, $id, $district);
    } else {
        $update_stmt = $conn->prepare("UPDATE block_officers SET name=?, email=? WHERE id=? AND district=?");
        $update_stmt->bind_param("ssds", $name, $email, $id, $district);
    }
    $update_stmt->execute();
    header("Location: view_block_officers.php");
    exit();
}

// Fetch all block officers
$officers_stmt = $conn->prepare("SELECT bo.id, bo.name, bo.email, b.name AS block_name 
                                 FROM block_officers bo
                                 JOIN blocks b ON bo.block_id = b.id
                                 WHERE bo.district=? ORDER BY bo.name ASC");
$officers_stmt->bind_param("s", $district);
$officers_stmt->execute();
$officers = $officers_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>View Block Officers - Drop2Life</title>
<style>
body { font-family: 'Segoe UI', sans-serif; background: linear-gradient(135deg,#e0f0ff,#c2e0ff); margin:0; padding:0;}
header { background:#007BFF; color:#fff; display:flex; justify-content:space-between; align-items:center; padding:15px 30px; box-shadow:0 4px 10px rgba(0,0,0,0.1);}
header h1 { margin:0; font-size:24px; }
header a { text-decoration:none; color:#fff; background:#0056b3; padding:8px 16px; border-radius:8px; font-weight:bold; transition:0.3s;}
header a:hover { background:#004494; }
.container { max-width:950px; margin:40px auto; background:#fff; padding:25px; border-radius:15px; box-shadow:0 8px 25px rgba(0,0,0,0.15);}
h2 { text-align:center; color:#007BFF; margin-bottom:20px; }
table { width:100%; border-collapse:collapse; margin-bottom:20px;}
table th, table td { border:1px solid #ccc; padding:12px; text-align:left;}
table th { background:#007BFF; color:#fff; }
table tr:nth-child(even) { background:#f7f9fc; }
button { padding:6px 12px; border:none; border-radius:6px; cursor:pointer; font-weight:bold; transition:0.3s;}
.edit-btn { background:#28a745; color:#fff; }
.edit-btn:hover { background:#218838; }
.delete-btn { background:#dc3545; color:#fff; }
.delete-btn:hover { background:#c82333; }
.add-btn { display:inline-block; margin-bottom:20px; background:#007BFF; color:#fff; padding:10px 20px; border-radius:8px; text-decoration:none; font-weight:bold; transition:0.3s; }
.add-btn:hover { background:#0056b3; }

/* Modal */
.modal { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; }
.modal-content { background:#fff; padding:25px; border-radius:15px; width:400px; position:relative; }
.close-btn { position:absolute; top:10px; right:15px; font-size:20px; font-weight:bold; cursor:pointer; color:#555; }
.modal input { width:100%; padding:10px; margin-bottom:15px; border:1px solid #ccc; border-radius:6px; }
.modal button { width:100%; padding:10px; background:#007BFF; color:#fff; border:none; border-radius:6px; cursor:pointer; }
.modal button:hover { background:#0056b3; }
</style>
</head>
<body>

<header>
    <h1>Drop2Life - Block Officers</h1>
    <a href="dws_dashboard.php">← Dashboard</a>
</header>

<div class="container">
    <h2>Block Officers in <?php echo htmlspecialchars($district); ?></h2>
    <a href="add_block_officer.php" class="add-btn">+ Add Block Officer</a>

    <table>
        <tr>
            <th>#</th>
            <th>Name</th>
            <th>Email</th>
            <th>Block</th>
            <th>Actions</th>
        </tr>
        <?php if($officers->num_rows > 0): $i=1; ?>
        <?php while($row = $officers->fetch_assoc()): ?>
        <tr>
            <td><?php echo $i++; ?></td>
            <td><?php echo htmlspecialchars($row['name']); ?></td>
            <td><?php echo htmlspecialchars($row['email']); ?></td>
            <td><?php echo htmlspecialchars($row['block_name']); ?></td>
            <td>
                <button class="edit-btn" onclick="openModal(<?php echo $row['id']; ?>,'<?php echo htmlspecialchars($row['name'],ENT_QUOTES); ?>','<?php echo htmlspecialchars($row['email'],ENT_QUOTES); ?>')">Edit</button>
                <a href="view_block_officers.php?delete=<?php echo $row['id']; ?>" onclick="return confirm('Are you sure?');">
                    <button class="delete-btn">Delete</button>
                </a>
            </td>
        </tr>
        <?php endwhile; else: ?>
        <tr><td colspan="5" style="text-align:center;">No block officers found.</td></tr>
        <?php endif; ?>
    </table>
</div>

<!-- Edit Modal -->
<div class="modal" id="editModal">
    <div class="modal-content">
        <span class="close-btn" onclick="closeModal()">&times;</span>
        <h3>Edit Officer</h3>
        <form method="POST">
            <input type="hidden" name="id" id="modal_id">
            <input type="text" name="name" id="modal_name" placeholder="Name" required>
            <input type="email" name="email" id="modal_email" placeholder="Email" required>
            <input type="password" name="password" placeholder="New Password (leave blank if unchanged)">
            <button type="submit" name="update_officer">Update</button>
        </form>
    </div>
</div>

<script>
function openModal(id,name,email){
    document.getElementById('modal_id').value = id;
    document.getElementById('modal_name').value = name;
    document.getElementById('modal_email').value = email;
    document.getElementById('editModal').style.display = 'flex';
}
function closeModal(){
    document.getElementById('editModal').style.display = 'none';
}
// Close modal when clicking outside
window.onclick = function(event){
    if(event.target == document.getElementById('editModal')){
        closeModal();
    }
}
</script>

</body>
</html>
