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
$stmt = $conn->prepare("SELECT po.id AS officer_id, po.name AS officer_name, p.id AS panchayat_id, 
                               p.name AS panchayat_name, b.name AS block_name, po.district
                        FROM panchayat_officers po
                        JOIN panchayats p ON po.panchayat_id = p.id
                        JOIN blocks b ON p.block_id = b.id
                        WHERE po.email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows == 0){
    echo "<script>alert('Panchayat Secretary not assigned to any Panchayat!'); window.location='login.php';</script>";
    exit();
}

$officer = $result->fetch_assoc();
$panchayat_id = $officer['panchayat_id'];

// Fetch total sublocalities count for this Panchayat
$sublocalityQuery = $conn->prepare("SELECT COUNT(*) AS total_sublocalities FROM sublocalities WHERE panchayat_id = ?");
$sublocalityQuery->bind_param("i", $panchayat_id);
$sublocalityQuery->execute();
$totalSublocalities = $sublocalityQuery->get_result()->fetch_assoc()['total_sublocalities'];

// Fetch total complaints (from complaints + op_complaints)
$totalComplaintsQuery = $conn->prepare("
    SELECT COUNT(*) AS total_complaints FROM (
        SELECT sub_locality FROM complaints WHERE district = ? 
        UNION ALL 
        SELECT sub_locality FROM op_complaints WHERE district = ?
    ) AS all_complaints
");
$totalComplaintsQuery->bind_param("ss", $officer['district'], $officer['district']);
$totalComplaints = $totalComplaintsQuery->execute() ? $totalComplaintsQuery->get_result()->fetch_assoc()['total_complaints'] : 0;

// Fetch major complaint area
$majorComplaintQuery = $conn->prepare("
    SELECT sub_locality, COUNT(*) AS count FROM (
        SELECT sub_locality FROM complaints WHERE district = ?
        UNION ALL
        SELECT sub_locality FROM op_complaints WHERE district = ?
    ) AS combined
    GROUP BY sub_locality ORDER BY count DESC LIMIT 1
");
$majorComplaintQuery->bind_param("ss", $officer['district'], $officer['district']);
$majorComplaintQuery->execute();
$majorAreaResult = $majorComplaintQuery->get_result()->fetch_assoc();
$majorArea = $majorAreaResult ? $majorAreaResult['sub_locality'] : 'No Data';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Panchayat Dashboard - Drop2Life</title>
<style>
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: linear-gradient(135deg, #cce0ff, #e6f2ff);
    margin: 0;
    padding: 0;
}

/* Navbar */
.navbar {
    width: 100%;
    height: 90px;
    background: linear-gradient(90deg, #0056b3, #00bcd4);
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 25px;
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    position: fixed;
    top: 0;
    z-index: 1000;
}

.navbar h1 {
    margin: 0;
    font-size: 28px;
    display: flex;
    align-items: center;
    color: #fff;
}

.navbar h1 img {
    height: 100px;
    margin-right: 15px;
}

.navbar form button.logout-btn {
    padding: 10px 20px;
    background: linear-gradient(90deg, #1976d2, #0d47a1);
    border: none;
    border-radius: 6px;
    color: #fff;
    font-size: 16px;
    cursor: pointer;
    transition: 0.3s;
    margin-right: 50px;
}

.navbar form button.logout-btn:hover {
    background: linear-gradient(90deg, #0d47a1, #1976d2);
}

/* Menu Button */
.menu-btn {
    font-size: 30px;
    cursor: pointer;
    color: #fff;
    background: none;
    border: none;
    margin-right: 15px;
}

/* Sidebar */
.sidebar {
    height: 100%;
    width: 0;
    position: fixed;
    top: 0;
    left: 0;
    background: linear-gradient(90deg, #0056b3, #00bcd4);
    overflow-x: hidden;
    transition: 0.3s;
    padding-top: 90px;
    z-index: 999;
}

.sidebar a {
    display: block;
    color: #fff;
    padding: 18px 30px;
    text-decoration: none;
    font-size: 20px;
    transition: 0.3s;
}

.sidebar a:hover {
    background: linear-gradient(90deg, #1976d2, #0d47a1);
}

.sidebar .close-btn {
    position: absolute;
    top: 20px;
    right: 25px;
    font-size: 35px;
    cursor: pointer;
    color: #fff;
    background: none;
    border: none;
}

/* Content */
.content {
    padding: 120px 30px 30px 30px;
    transition: margin-left 0.3s;
}

.stat-box {
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.15);
    padding: 20px;
    margin: 15px auto;
    max-width: 500px;
    text-align: center;
}

.stat-box h3 {
    color: #1976d2;
    font-size: 22px;
    margin-bottom: 10px;
}

.stat-box p {
    font-size: 20px;
    font-weight: bold;
    color: #0056b3;
}
</style>
</head>
<body>

<!-- Sidebar -->
<div id="mySidebar" class="sidebar">
    <button class="close-btn" onclick="toggleSidebar()">×</button>
    <a href="add_operator.php">Add Operators</a>
    <a href="add_technicians.php">Add Technicians</a>
    <a href="manage_complaints.php">Manage Complaints</a>
    <a href="area_reports.php">Area Reports</a>
</div>

<!-- Navbar -->
<div class="navbar">
    <div style="display:flex; align-items:center;">
        <button class="menu-btn" onclick="toggleSidebar()">☰</button>
        <h1><img src="images/logo.png" alt="Drop2Life Logo">Drop2Life</h1>
    </div>
    <form method="post" action="logout.php">
        <button type="submit" class="logout-btn">Logout</button>
    </form>
</div>

<!-- Main Content -->
<div class="content">
    <center>
        <h2>Welcome, <?php echo htmlspecialchars($officer['officer_name']); ?> 👋</h2>
        <p><strong>District:</strong> <?php echo htmlspecialchars($officer['district']); ?></p>
        <p><strong>Block:</strong> <?php echo htmlspecialchars($officer['block_name']); ?></p>
        <p><strong>Panchayat:</strong> <?php echo htmlspecialchars($officer['panchayat_name']); ?></p>
    </center>

    <div class="stat-box">
        <h3>Total Sublocalities</h3>
        <p><?php echo $totalSublocalities; ?></p>
    </div>

    <div class="stat-box">
        <h3>Total Complaints</h3>
        <p><?php echo $totalComplaints; ?></p>
    </div>

    <div class="stat-box">
        <h3>Major Complaint Area</h3>
        <p><?php echo htmlspecialchars($majorArea); ?></p>
    </div>
</div>

<script>
let sidebarOpen = false;
function toggleSidebar() {
    const sidebar = document.getElementById("mySidebar");
    if(sidebarOpen) {
        sidebar.style.width = "0";
        sidebarOpen = false;
    } else {
        sidebar.style.width = "250px";
        sidebarOpen = true;
    }
}
</script>

</body>
</html>
