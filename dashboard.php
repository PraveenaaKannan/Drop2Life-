<?php
session_start();

// Prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

if (!isset($_SESSION['collector_email'])) {
    header("Location: login.php");
    exit();
}

$collector_name = $_SESSION['collector_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Collector Dashboard - Drop2Life</title>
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
            height: 90px; /* increased height */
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
            font-size: 28px; /* bigger font */
            display: flex;
            align-items: center;
            color: #fff;
        }

        .navbar h1 img {
            height: 100px; /* bigger logo */
            margin-right: 15px;
        }

        .navbar button.logout-btn {
            padding: 10px 20px;
             background: linear-gradient(90deg, #1976d2, #0d47a1);/* hover/darker color */
            border: none;
            border-radius: 6px;
            color: #fff;
            font-size: 16px;
            cursor: pointer;
            transition: 0.3s;
            margin-right: 50px;
        }

        .navbar button.logout-btn:hover {
             background: linear-gradient(90deg, #1976d2, #0d47a1);
        }

        /* Menu Button */
        .menu-btn {
            font-size: 30px; /* bigger menu icon */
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
             background: linear-gradient(90deg, #0056b3, #00bcd4);/* main color */
            overflow-x: hidden;
            transition: 0.3s;
            padding-top: 90px; /* space for navbar */
            z-index: 999;
        }

        .sidebar a {
            display: block;
            color: #fff;
            padding: 18px 30px; /* bigger padding */
            text-decoration: none;
            font-size: 20px; /* bigger font */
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
            padding: 120px 30px 30px 30px; /* space for larger navbar */
            transition: margin-left 0.3s;
        }

        h2 {
            color: #1976d2;
            font-size: 28px;
        }

        button.main-btn {
            padding: 14px 24px;
             background: linear-gradient(90deg, #1976d2, #0d47a1);
            border: none;
            border-radius: 6px;
            font-size: 18px;
            color: #fff;
            cursor: pointer;
            transition: 0.3s;
            margin-top: 20px;
        }

        button.main-btn:hover {
             background: linear-gradient(90deg, #1976d2, #0d47a1);
        }
    </style>
</head>
<body>

    <!-- Sidebar -->
    <div id="mySidebar" class="sidebar">
        <button class="close-btn" onclick="toggleSidebar()">×</button>
        <a href="view_officers.php">View Officer</a>
        <a href="report.php">Report</a>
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
        <h2>Welcome, <?php echo htmlspecialchars($collector_name); ?> 👋</h2>
        <p>This is your Collector Dashboard.</p>
    </center>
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
