<?php
session_start();
include("db.php");

// Check if Block Officer is logged in
if (!isset($_SESSION['block_logged_in'])) {
    echo "<script>alert('Access Denied! Please login.'); window.location='login.php';</script>";
    exit();
}

$block_email = $_SESSION['block_email'];

// Fetch Block Officer details
$stmt = $conn->prepare("SELECT id, name, block_id, district FROM block_officers WHERE email=?");
$stmt->bind_param("s", $block_email);
$stmt->execute();
$result = $stmt->get_result();
if($result->num_rows == 0){
    echo "<script>alert('Officer not found!'); window.location='login.php';</script>";
    exit();
}
$officer = $result->fetch_assoc();
$block_id = $officer['block_id'];
$district = $officer['district'];

// Handle delete
if(isset($_GET['delete'])){
    $del_id = intval($_GET['delete']);
    $del_stmt = $conn->prepare("DELETE FROM panchayat_officers WHERE id=? AND block_id=?");
    $del_stmt->bind_param("ii", $del_id, $block_id);
    $del_stmt->execute();
    header("Location: view_panchayat_officers.php");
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
        $update_stmt = $conn->prepare("UPDATE panchayat_officers SET name=?, email=?, password=? WHERE id=? AND block_id=?");
        $update_stmt->bind_param("sssii", $name, $email, $password_hash, $id, $block_id);
    } else {
        $update_stmt = $conn->prepare("UPDATE panchayat_officers SET name=?, email=? WHERE id=? AND block_id=?");
        $update_stmt->bind_param("ssii", $name, $email, $id, $block_id);
    }
    $update_stmt->execute();
    header("Location: view_panchayat_officers.php");
    exit();
}

// Fetch all Panchayat Officers under the block
$officers_stmt = $conn->prepare("SELECT po.id, po.name, po.email, p.name AS panchayat_name 
                                 FROM panchayat_officers po
                                 JOIN panchayats p ON po.panchayat_id = p.id
                                 WHERE po.block_id=? ORDER BY po.name ASC");
$officers_stmt->bind_param("i", $block_id);
$officers_stmt->execute();
$officers = $officers_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Panchayat Officers - Drop2Life</title>
<style>
body {
    font-family: 'Segoe UI', Tahoma, sans-serif;
    background: #f2f7ff;
    margin: 0;
}

/* Navbar */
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
    height: 90px;
}

/* Title */
header h2 {
    margin: 0;
    font-size: 26px;
    flex-grow: 1;
    text-align: center;
}

/* Back Button */
header a {
    position: absolute;
    right: 25px;
    top: 50%;
    transform: translateY(-50%);
    color: #fff;
    font-size: 22px;
    text-decoration: none;
    font-weight: bold;
    transition: 0.3s;
}
header a:hover { color: #ffeb3b; }

/* Container */
.container {
    width: 95%;
    max-width: 1000px;
    margin: 30px auto;
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 0 15px rgba(0,0,0,0.1);
    padding: 25px;
}

/* Section Title */
h3 {
    color: #0056b3;
    text-align: center;
    margin-top: 0;
}

/* Add Button */
.add-btn {
    display: inline-block;
    background: linear-gradient(90deg, #0056b3, #00bcd4);
    color: #fff;
    padding: 10px 20px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: bold;
    transition: 0.3s;
}
.add-btn:hover { background: #007acc; }

/* Table */
table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    border-radius: 10px;
    overflow: hidden;
    margin-top: 20px;
}
th, td {
    padding: 12px;
    border-bottom: 1px solid #ddd;
    text-align: left;
}
th {
    background: linear-gradient(90deg, #0056b3, #00bcd4);
    color: #fff;
}
tr:hover { background: #f1f6ff; }

/* Buttons */
button {
    padding: 6px 12px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-weight: bold;
    color: #fff;
    transition: 0.3s;
}
.edit-btn { background: #28a745; }
.edit-btn:hover { background: #218838; }
.delete-btn { background: #dc3545; }
.delete-btn:hover { background: #c82333; }

/* Modal */
.modal { 
    display:none; 
    position:fixed; 
    top:0; left:0; 
    width:100%; height:100%; 
    background:rgba(0,0,0,0.5); 
    justify-content:center; 
    align-items:center; 
}
.modal-content { 
    background:#fff; 
    padding:25px; 
    border-radius:15px; 
    width:400px; 
    position:relative; 
    box-shadow:0 10px 25px rgba(0,0,0,0.2);
}
.close-btn { 
    position:absolute; 
    top:10px; right:15px; 
    font-size:20px; 
    font-weight:bold; 
    cursor:pointer; 
    color:#555; 
}
.modal h3 { color:#0056b3; text-align:center; }
.modal input {
    width:100%; 
    padding:10px; 
    margin-bottom:15px; 
    border:1px solid #ccc; 
    border-radius:6px;
}
.modal button { 
    width:100%; 
    padding:10px; 
    background:linear-gradient(90deg, #0056b3, #00bcd4); 
    border:none; 
    border-radius:6px; 
}
.modal button:hover { background:#007acc; }
</style>
</head>
<body>

<header>
    <img src="images/logo.png" alt="Drop2Life Logo">
    <h2>Panchayat Officers Management</h2>
    <a href="block_dashboard.php">&#8592; Back</a>
</header>

<div class="container">
    <h3>Panchayat Officers in Your Block</h3>
    <a href="add_panchayat_officer.php" class="add-btn">+ Add Panchayat Officer</a>

    <table>
        <tr>
            <th>s.No</th>
            <th>Name</th>
            <th>Email</th>
            <th>Panchayat</th>
            <th>Actions</th>
        </tr>
        <?php if($officers->num_rows > 0): $i=1; ?>
        <?php while($row = $officers->fetch_assoc()): ?>
        <tr>
            <td><?php echo $i++; ?></td>
            <td><?php echo htmlspecialchars($row['name']); ?></td>
            <td><?php echo htmlspecialchars($row['email']); ?></td>
            <td><?php echo htmlspecialchars($row['panchayat_name']); ?></td>
            <td>
                <button class="edit-btn" onclick="openModal(<?php echo $row['id']; ?>,'<?php echo htmlspecialchars($row['name'],ENT_QUOTES); ?>','<?php echo htmlspecialchars($row['email'],ENT_QUOTES); ?>')">Edit</button>
                <a href="view_panchayat_officers.php?delete=<?php echo $row['id']; ?>" onclick="return confirm('Are you sure?');">
                    <button class="delete-btn">Delete</button>
                </a>
            </td>
        </tr>
        <?php endwhile; else: ?>
        <tr><td colspan="5" style="text-align:center;">No panchayat officers found.</td></tr>
        <?php endif; ?>
    </table>
</div>

<!-- Edit Modal -->
<div class="modal" id="editModal">
    <div class="modal-content">
        <span class="close-btn" onclick="closeModal()">&times;</span>
        <h3>Edit Panchayat Officer</h3>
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
window.onclick = function(event){
    if(event.target == document.getElementById('editModal')){
        closeModal();
    }
}
</script>

</body>
</html>
