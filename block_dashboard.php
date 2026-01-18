<?php
session_start();
include("db.php");

// ✅ Check if Block Officer is logged in
if(!isset($_SESSION['block_logged_in'])){
    header("Location: dws_login.php");
    exit();
}

$block_email = $_SESSION['block_email'];

// Fetch Block Officer details including their block
$stmt = $conn->prepare("SELECT bo.id AS officer_id, bo.name AS officer_name, bo.district, b.id AS block_id, b.name AS block_name
                        FROM block_officers bo
                        JOIN blocks b ON bo.block_id = b.id
                        WHERE bo.email=?");
$stmt->bind_param("s", $block_email);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows == 0){
    echo "<script>alert('Officer not found!'); window.location='login.php';</script>";
    exit();
}

$officer = $result->fetch_assoc();
$officer_name = $officer['officer_name'];
$district = $officer['district'];
$block_name = $officer['block_name'];
$block_id = $officer['block_id'];

// Get total number of Panchayats in this district and block
$stmt = $conn->prepare("SELECT COUNT(*) AS total_panchayats FROM panchayats WHERE block_id=?");
$stmt->bind_param("i", $block_id);
$stmt->execute();
$total_panchayats = $stmt->get_result()->fetch_assoc()['total_panchayats'];

// Get major panchayats (most complaints)
$stmt = $conn->prepare("SELECT p.name, COUNT(c.id) AS total_complaints 
                        FROM panchayats p
                        LEFT JOIN sublocalities s ON p.id = s.panchayat_id
                        LEFT JOIN complaints c ON s.name = c.sub_locality
                        WHERE p.block_id=?
                        GROUP BY p.id
                        ORDER BY total_complaints DESC
                        LIMIT 3");
$stmt->bind_param("i", $block_id);
$stmt->execute();
$major_panchayats = $stmt->get_result();

// Get total complaints in this block
$stmt = $conn->prepare("SELECT COUNT(c.id) AS total_complaints 
                        FROM complaints c
                        JOIN sublocalities s ON c.sub_locality = s.name
                        JOIN panchayats p ON s.panchayat_id = p.id
                        WHERE p.block_id=?");
$stmt->bind_param("i", $block_id);
$stmt->execute();
$total_complaints = $stmt->get_result()->fetch_assoc()['total_complaints'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Block Officer Dashboard - Drop2Life</title>
<style>
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: linear-gradient(135deg, #cce0ff, #e6f2ff); /* Cloudy blue */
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

    .navbar button.logout-btn {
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

    .navbar button.logout-btn:hover {
        background: linear-gradient(90deg, #1565c0, #0d47a1);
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

    /* Main Content */
    .content {
        padding: 120px 30px 30px 30px;
        transition: margin-left 0.3s;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }

    h2 {
        color: #1976d2;
        font-size: 28px;
        margin-bottom: 5px;
    }

    p {
        font-size: 18px;
        color: #333;
    }

    /* Dashboard Cards - Vertical Layout */
    .dashboard-cards {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 25px;
        margin-top: 40px;
        width: 100%;
    }

    .card {
        background: rgba(240, 250, 255, 0.95);
        border-radius: 20px;
        box-shadow: 0 4px 15px rgba(0, 100, 200, 0.2);
        width: 350px;
        text-align: center;
        padding: 25px;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .card h5 {
        color: #0056b3;
        font-size: 20px;
        margin-bottom: 10px;
    }

    .card p, .card ul {
        font-size: 18px;
        color: #333;
        margin: 0;
        padding: 0;
        list-style: none;
    }

    .card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0, 100, 200, 0.3);
    }
</style>
</head>
<body>

<!-- Sidebar -->
<div id="mySidebar" class="sidebar">
    <button class="close-btn" onclick="toggleSidebar()">×</button>
    <a href="view_panchayats.php">Add Panchayat</a>
    <a href="view_panchayat_officers.php">Add Panchayat Officer</a>
    <a href="view_pan_comp.php">View Panchayat Complaints</a>
</div>

<!-- Navbar -->
<div class="navbar">
    <div style="display:flex; align-items:center;">
        <button class="menu-btn" onclick="toggleSidebar()">☰</button>
        <h1><img src="images/logo.png" alt="Drop2Life Logo">Drop2Life</h1>
    </div>
    <form method="post" action="dws_login.php">
        <button type="submit" class="logout-btn">Logout</button>
    </form>
</div>

<!-- Main Content -->
<div class="content">
    <center>
        <h2>Welcome, <?php echo htmlspecialchars($officer_name); ?> 👋</h2>
        <p>District: <b><?php echo htmlspecialchars($district); ?></b> | Block: <b><?php echo htmlspecialchars($block_name); ?></b></p>
    </center>

    <div class="dashboard-cards">
        <div class="card">
            <h5>Total Panchayats in Block</h5>
            <p><?php echo $total_panchayats; ?></p>
        </div>

        <div class="card">
            <h5>Total Complaints in Block</h5>
            <p><?php echo $total_complaints; ?></p>
        </div>

        <div class="card">
            <h5>Major Panchayats (Most Complaints)</h5>
            <ul>
                <?php while($mp = $major_panchayats->fetch_assoc()): ?>
                    <li><?php echo htmlspecialchars($mp['name']); ?> (<?php echo $mp['total_complaints']; ?> complaints)</li>
                <?php endwhile; ?>
            </ul>
        </div>
    </div>
</div>

<script>
    let sidebarOpen = false;
    function toggleSidebar() {
        const sidebar = document.getElementById("mySidebar");
        if (sidebarOpen) {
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
