<?php
session_start();
include("db.php");

// ✅ Check if Block Officer is logged in
if (!isset($_SESSION['block_logged_in'])) {
    echo "<script>alert('Access Denied!'); window.location='login.php';</script>";
    exit();
}

$block_email = $_SESSION['block_email'];
$message = "";

// Fetch Block Officer details with block info
$stmt = $conn->prepare("SELECT bo.name AS officer_name, bo.district, b.name AS block_name, b.id AS block_id
                        FROM block_officers bo
                        JOIN blocks b ON bo.block_id = b.id
                        WHERE bo.email=?");
$stmt->bind_param("s", $block_email);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows == 0) {
    echo "<script>alert('Officer not found!'); window.location='login.php';</script>";
    exit();
}

$officer = $result->fetch_assoc();
$block_id = $officer['block_id'];
$block_name = $officer['block_name'];
$district = $officer['district'];

// ======================= Handle Add Panchayat =======================
if (isset($_POST['add_panchayat'])) {
    $panchayat_name = trim($_POST['panchayat_name']);
    if (!empty($panchayat_name)) {
        $ins = $conn->prepare("INSERT INTO panchayats (name, block_id, district) VALUES (?, ?, ?)");
        $ins->bind_param("sis", $panchayat_name, $block_id, $district);
        if ($ins->execute()) {
            $_SESSION['msg'] = "Panchayat added successfully!";
        } else {
            $_SESSION['msg'] = "Error adding Panchayat!";
        }
    }
    header("Location: view_panchayats.php");
    exit();
}

// ======================= Handle Edit Panchayat =======================
if (isset($_POST['edit_panchayat'])) {
    $edit_id = $_POST['panchayat_id'];
    $new_name = trim($_POST['panchayat_name']);
    $upd = $conn->prepare("UPDATE panchayats SET name=? WHERE id=? AND block_id=?");
    $upd->bind_param("sii", $new_name, $edit_id, $block_id);
    if ($upd->execute()) {
        $_SESSION['msg'] = "Panchayat updated successfully!";
    } else {
        $_SESSION['msg'] = "Error updating Panchayat!";
    }
    header("Location: view_panchayats.php");
    exit();
}

// ======================= Handle Delete Panchayat =======================
if (isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];
    $del_stmt = $conn->prepare("DELETE FROM panchayats WHERE id=? AND block_id=?");
    $del_stmt->bind_param("ii", $delete_id, $block_id);
    if ($del_stmt->execute()) {
        $_SESSION['msg'] = "Panchayat deleted successfully!";
    } else {
        $_SESSION['msg'] = "Error deleting Panchayat!";
    }
    header("Location: view_panchayats.php");
    exit();
}

// Fetch all Panchayats under this block
$stmt = $conn->prepare("SELECT * FROM panchayats WHERE block_id=? ORDER BY name ASC");
$stmt->bind_param("i", $block_id);
$stmt->execute();
$panchayats = $stmt->get_result(); // may be mysqli_result or false
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?php echo htmlspecialchars($block_name); ?> - Manage Panchayats</title>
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

/* Title */
h3 {
    color: #0056b3;
    text-align: center;
    margin-top: 0;
}

/* Form */
form {
    text-align: center;
    margin-bottom: 25px;
}
input[type="text"] {
    padding: 10px;
    width: 60%;
    border: 1px solid #ccc;
    border-radius: 6px;
}
button {
    padding: 10px 15px;
    border: none;
    border-radius: 6px;
    background: linear-gradient(90deg, #0056b3, #00bcd4);
    color: #fff;
    cursor: pointer;
    transition: 0.3s;
}
button:hover { background: #007acc; }

/* Table */
table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    border-radius: 10px;
    overflow: hidden;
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

/* Buttons inside table */
.action-btn {
    padding: 6px 12px;
    border-radius: 6px;
    text-decoration: none;
    color: #fff;
    font-size: 14px;
}
.edit-btn { background: #28a745; }
.delete-btn { background: #dc3545; }
.edit-btn:hover { background: #218838; }
.delete-btn:hover { background: #c82333; }

/* Message */
.message {
    text-align: center;
    color: #007bff;
    font-weight: bold;
    margin-bottom: 15px;
}
</style>
<script>
function confirmDelete(id) {
    if (confirm("Are you sure you want to delete this Panchayat?")) {
        window.location = "view_panchayats.php?delete_id=" + id;
    }
}
</script>
</head>
<body>

<header>
    <img src="images/logo.png" alt="Drop2Life Logo">
    <h2><?php echo htmlspecialchars($block_name); ?> - Manage Panchayats</h2>
    <a href="block_dashboard.php" class="back-btn">&#8592; Back</a>
</header>

<div class="container">
    <h3>Manage Panchayats of <?php echo htmlspecialchars($block_name); ?></h3>

    <?php if (isset($_SESSION['msg'])) {
        echo "<p class='message'>" . htmlspecialchars($_SESSION['msg']) . "</p>";
        unset($_SESSION['msg']);
    } ?>

    <!-- Add Panchayat Form -->
    <form method="POST" autocomplete="off">
        <input type="text" name="panchayat_name" placeholder="Enter new Panchayat name" required>
        <button type="submit" name="add_panchayat">+ Add Panchayat</button>
    </form>

    <!-- Panchayats Table -->
    <table>
        <tr>
            <th>S.No</th>
            <th>Panchayat Name</th>
            <th>Actions</th>
        </tr>

        <?php
        $i = 1;
        if ($panchayats && $panchayats->num_rows > 0):
            while ($p = $panchayats->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $i++; ?></td>
                    <td>
                        <?php if (isset($_GET['edit_id']) && (int)$_GET['edit_id'] === (int)$p['id']) { ?>
                            <form method="POST" style="display:flex; gap:10px; align-items:center;">
                                <input type="hidden" name="panchayat_id" value="<?php echo (int)$p['id']; ?>">
                                <input type="text" name="panchayat_name" value="<?php echo htmlspecialchars($p['name']); ?>" required>
                                <button type="submit" name="edit_panchayat">Save</button>
                            </form>
                        <?php } else {
                            echo htmlspecialchars($p['name']);
                        } ?>
                    </td>
                    <td>
                        <?php if (!isset($_GET['edit_id']) || (int)$_GET['edit_id'] !== (int)$p['id']) { ?>
                            <a href="view_panchayats.php?edit_id=<?php echo (int)$p['id']; ?>" class="action-btn edit-btn">Edit</a>
                            <button onclick="confirmDelete(<?php echo (int)$p['id']; ?>)" class="action-btn delete-btn">Delete</button>
                        <?php } ?>
                    </td>
                </tr>
            <?php endwhile;
        else: ?>
            <tr><td colspan="3" style="text-align:center; color:#555;">No Panchayats found.</td></tr>
        <?php endif; ?>
    </table>
</div>

</body>
</html>
