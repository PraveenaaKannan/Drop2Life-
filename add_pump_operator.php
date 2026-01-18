
<?php
session_start();
include("db.php");

// Check login
if(!isset($_SESSION['panchayat_logged_in'])){
    echo "<script>alert('Access Denied! Please login.'); window.location='login.php';</script>";
    exit();
}

$email = $_SESSION['panchayat_email'];

// Fetch Panchayat details for this officer
$stmt = $conn->prepare("SELECT po.id AS officer_id, po.name AS officer_name, p.id AS panchayat_id, p.name AS panchayat_name
                        FROM panchayat_officers po
                        JOIN panchayats p ON po.panchayat_id = p.id
                        WHERE po.email=?");
$stmt->bind_param("s", $email);
$stmt->execute();
$officer = $stmt->get_result()->fetch_assoc();
$panchayat_id = $officer['panchayat_id'];

// Fetch sublocalities of that Panchayat
$subs_stmt = $conn->prepare("SELECT id, name FROM sublocalities WHERE panchayat_id=? ORDER BY name");
$subs_stmt->bind_param("i", $panchayat_id);
$subs_stmt->execute();
$sublocalities = $subs_stmt->get_result();

// Edit or Delete existing operator
$id = $_GET['edit'] ?? null;
$delete_id = $_GET['delete'] ?? null;

// Delete operator
if ($delete_id) {
    $del = $conn->prepare("DELETE FROM pump_operators WHERE id=?");
    $del->bind_param("i", $delete_id);
    $del->execute();
    echo "<script>alert('Pump Operator deleted successfully.'); window.location='pump_operators.php';</script>";
    exit();
}

// If editing, fetch data
$edit_data = null;
if ($id) {
    $fetch = $conn->prepare("SELECT * FROM pump_operators WHERE id=?");
    $fetch->bind_param("i", $id);
    $fetch->execute();
    $edit_data = $fetch->get_result()->fetch_assoc();
}

// Add or Update logic
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $email_op = $_POST['email'];
    $phone = $_POST['phone'];
    $sublocality_id = $_POST['sublocality_id'];

    if ($id) {
        // Update
        $update = $conn->prepare("UPDATE pump_operators SET name=?, email=?, phone=?, sublocality_id=? WHERE id=?");
        $update->bind_param("sssii", $name, $email_op, $phone, $sublocality_id, $id);
        $update->execute();
        echo "<script>alert('Pump Operator updated successfully.'); window.location='pump_operators.php';</script>";
        exit();
    } else {
        // Add new
        $insert = $conn->prepare("INSERT INTO pump_operators (name, email, phone, sublocality_id) VALUES (?, ?, ?, ?)");
        $insert->bind_param("sssi", $name, $email_op, $phone, $sublocality_id);
        $insert->execute();
        echo "<script>alert('Pump Operator added successfully.'); window.location='pump_operators.php';</script>";
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?php echo $id ? 'Edit' : 'Add'; ?> Pump Operator - <?php echo htmlspecialchars($officer['panchayat_name']); ?></title>
<style>
body {
    font-family: 'Segoe UI', Tahoma, sans-serif;
    background: #f2f7ff;
    margin: 0;
}

header {
    background: linear-gradient(90deg, #0056b3, #00bcd4);
    color: #fff;
    padding: 15px 30px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

/* Logo */
header .logo img {
    height: 100px;
    border-radius: 8px;
}

/* Buttons */
.back-btn {
    color: #fff;
    text-decoration: none;
    font-size: 18px;
    background: rgba(0,0,0,0.2);
    padding: 8px 14px;
    border-radius: 8px;
}
.back-btn:hover { color: #ffeb3b; }

h1 {
    margin: 0;
    font-size: 28px;
    text-align: center;
    flex-grow: 1;
}

/* Form */
.container {
    max-width: 500px;
    margin: 60px auto;
    background: #fff;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

h2 {
    text-align: center;
    color: #0056b3;
}

label {
    display: block;
    margin-top: 15px;
    font-weight: bold;
    color: #333;
}

input, select {
    width: 95%;
    padding: 10px;
    margin-top: 8px;
    border: 1px solid #ccc;
    border-radius: 8px;
}

button {
    margin-top: 20px;
    width: 100%;
    background: #0056b3;
    color: #fff;
    border: none;
    padding: 12px;
    border-radius: 8px;
    font-size: 16px;
    cursor: pointer;
}
button:hover {
    background: #004494;
}
</style>
</head>

<body>
<header>
    <div class="logo">
        <img src="images/logo.png" alt="Logo">
    </div>
    <h1><?php echo htmlspecialchars($officer['panchayat_name']); ?> - <?php echo $id ? 'Edit' : 'Add'; ?> Pump Operator</h1>
    <div>
        <a href="pump_operators.php" class="back-btn">&#8592; Back</a>
    </div>
</header>

<div class="container">
    <h2><?php echo $id ? 'Edit Pump Operator Details' : 'Add New Pump Operator'; ?></h2>

    <form method="POST">
        <label>Name:</label>
        <input type="text" name="name" value="<?php echo htmlspecialchars($edit_data['name'] ?? ''); ?>" required>

        <label>Email:</label>
        <input type="email" name="email" value="<?php echo htmlspecialchars($edit_data['email'] ?? ''); ?>" required>

        <label>Phone:</label>
        <input type="text" name="phone" value="<?php echo htmlspecialchars($edit_data['phone'] ?? ''); ?>" required>

        <label>Sublocality:</label>
        <select name="sublocality_id" required>
            <option value="">-- Select Sublocality --</option>
            <?php while($sub = $sublocalities->fetch_assoc()): ?>
                <option value="<?php echo $sub['id']; ?>" <?php if(isset($edit_data['sublocality_id']) && $edit_data['sublocality_id']==$sub['id']) echo 'selected'; ?>>
                    <?php echo htmlspecialchars($sub['name']); ?>
                </option>
            <?php endwhile; ?>
        </select>

        <button type="submit"><?php echo $id ? 'Update' : 'Add'; ?> Operator</button>
    </form>
</div>
</body>
</html>