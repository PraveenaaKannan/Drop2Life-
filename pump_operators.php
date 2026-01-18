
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

// Fetch all Pump Operators
$op_stmt = $conn->prepare("SELECT po.id, po.name, po.email, po.phone, sub.id AS sub_id, sub.name AS sublocality_name
                           FROM pump_operators po
                           JOIN sublocalities sub ON po.sublocality_id = sub.id
                           WHERE sub.panchayat_id=?
                           ORDER BY sub.name, po.name");
$op_stmt->bind_param("i", $panchayat_id);
$op_stmt->execute();
$operators = $op_stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Pump Operators - <?php echo htmlspecialchars($officer['panchayat_name']); ?></title>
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
    padding: 50px 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
}

/* Logo */
header .logo {
    position: absolute;
    left: 30px;
}
header .logo img {
    height: 100px;
    border-radius: 8px;
}

/* Title */
header h1 {
    margin: 0;
    font-size: 28px;
    text-align: center;
    flex-grow: 1;
}

/* Back button */
.back-btn {
    position: absolute;
    right: 30px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 20px;
    color: #fff;
    text-decoration: none;
    font-weight: bold;
    background: rgba(0,0,0,0.2);
    padding: 8px 14px;
    border-radius: 8px;
}
.back-btn:hover {
    color: #ffeb3b;
}

/* Add button */
.add-operator-btn {
    display: inline-block;
    margin: 25px 0 0 50px;
    background: #0056b3;
    color: #fff;
    padding: 10px 20px;
    text-decoration: none;
    border-radius: 8px;
    font-weight: bold;
}
.add-operator-btn:hover {
    background: #004494;
}

/* Container */
.container {
    max-width: 1100px;
    margin: 20px auto;
    background: #fff;
    padding: 25px;
    border-radius: 15px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

/* Headings */
h2 {
    text-align: center;
    color: #0056b3;
    margin-bottom: 20px;
}

/* Table */
table {
    width: 100%;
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

/* Action buttons */
a.action {
    text-decoration: none;
    color: #fff;
    padding: 5px 10px;
    border-radius: 5px;
    margin-right: 5px;
}
a.edit { background: #28a745; }
a.delete { background: #dc3545; }

.message {
    text-align: center;
    color: green;
    font-weight: bold;
    margin-bottom: 15px;
}
</style>
</head>

<body>

<header>
    <div class="logo">
        <img src="images/logo.png" alt="Logo">
    </div>
    <h1><?php echo htmlspecialchars($officer['panchayat_name']); ?> - Pump Operators</h1>
    <a href="panchayat_dashboard.php" class="back-btn">&#8592; Back</a>
</header>

<!-- Add Pump Operator Button -->
<a href="add_pump_operator.php" class="add-operator-btn">+ Add Pump Operator</a>

<div class="container">
    <h2>Existing Pump Operators</h2>
    <table>
        <tr>
            <th>S.No</th>
            <th>Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Sublocality</th>
            <th>Actions</th>
        </tr>
        <?php $i=1; while($row = $operators->fetch_assoc()): ?>
        <tr>
            <td><?php echo $i++; ?></td>
            <td><?php echo htmlspecialchars($row['name']); ?></td>
            <td><?php echo htmlspecialchars($row['email']); ?></td>
            <td><?php echo htmlspecialchars($row['phone']); ?></td>
            <td><?php echo htmlspecialchars($row['sublocality_name']); ?></td>
            <td>
                <a class="action edit" href="add_pump_operator.php?edit=<?php echo $row['id']; ?>">Edit</a>
                <a class="action delete" href="delete_pump_operator.php?id=<?php echo $row['id']; ?>" onclick="return confirm('Are you sure you want to delete this operator?');">Delete</a>
            </td>
        </tr>
        <?php endwhile; ?>
        <?php if($operators->num_rows == 0): ?>
            <tr><td colspan="6" style="text-align:center; color:#555;">No Pump Operators found.</td></tr>
        <?php endif; ?>
    </table>
</div>

</body>
</html>