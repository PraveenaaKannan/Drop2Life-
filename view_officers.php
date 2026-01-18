<?php
session_start();
include("db.php");

// Redirect if collector not logged in
if (!isset($_SESSION['collector_email'])) {
    header("Location: login.php");
    exit();
}

// Get collector's email from session
$collector_email = $_SESSION['collector_email'];

// Fetch collector's district from DB
$stmt = $conn->prepare("SELECT district FROM collectors WHERE email=?");
$stmt->bind_param("s", $collector_email);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $collector_data = $result->fetch_assoc();
    $collector_district = $collector_data['district'];
} else {
    echo "<script>alert('Collector district not found!'); window.location='dashboard.php';</script>";
    exit();
}

// Fetch officers under collector's district
$stmt = $conn->prepare("SELECT * FROM officers WHERE district=?");
$stmt->bind_param("s", $collector_district);
$stmt->execute();
$officers_result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>View Officers - Drop2Life</title>
<style>
    /* Cloudy blue background */
    body {
        font-family: 'Poppins', sans-serif;
        margin: 0;
        padding: 0;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        align-items: center;
        background: linear-gradient(135deg, #cce0ff, #e6f2ff);
        background-size: 200% 200%;
        animation: gradientFlow 8s ease infinite;
    }

    @keyframes gradientFlow {
        0% { background-position: 0% 50%; }
        50% { background-position: 100% 50%; }
        100% { background-position: 0% 50%; }
    }

    /* Navbar */
    .navbar {
        width: 100%;
          background: linear-gradient(90deg, #0056b3, #00bcd4); /* main navbar color */
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 20px 40px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        position: fixed;
        top: 0;
        left: 0;
        z-index: 10;
    }

    .navbar .logo {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .navbar .logo img {
        width: 80px;
        height: 80px;
        object-fit: contain;
    }

    .navbar .app-name {
        font-size: 28px;
        font-weight: bold;
        color: #fff;
    }

    .back-btn {
         background: linear-gradient(90deg, #1976d2, #0d47a1); /* hover/darker color */
        color: white;
        padding: 10px 20px;
        border-radius: 8px;
        text-decoration: none;
        transition: 0.3s;
        font-weight: 600;
        margin-right: 50px;
    }

    .back-btn:hover {
        background: #08306b;
    }

    /* Add Officer button */
    .add-officer-btn {
        margin-top: 140px;
        align-self: flex-start;
        margin-left: 40px;
        background: linear-gradient(90deg, #1976d2, #0d47a1);
        color: #fff;
        border: none;
        padding: 12px 22px;
        border-radius: 8px;
        font-size: 16px;
        font-weight: bold;
        cursor: pointer;
        text-decoration: none;
        box-shadow: 0 5px 20px rgba(25, 118, 210, 0.3);
        transition: 0.3s;
    }

    .add-officer-btn:hover {
        background: #0d47a1;
        transform: translateY(-2px);
    }

    /* Main Container */
    .container {
        background: #fff;
        border-radius: 15px;
        box-shadow: 0 12px 25px rgba(0,0,0,0.2);
        width: 90%;
        max-width: 1100px;
        padding: 40px;
        margin: 20px 0 60px 0;
    }

    h2 {
        text-align: center;
        color: #1976d2;
        margin-bottom: 25px;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        text-align: center;
        margin-top: 10px;
    }

    th, td {
        padding: 12px 15px;
        border: 1px solid #ddd;
    }

    th {
         background: linear-gradient(90deg, #0056b3, #00bcd4);
        color: white;
    }

    tr:nth-child(even) {
        background: #f9f9f9;
    }

    tr:hover {
        background: #eaf2ff;
    }

    .action-btn {
        padding: 6px 12px;
        border-radius: 6px;
        border: none;
        cursor: pointer;
        font-size: 14px;
        font-weight: bold;
        transition: 0.3s;
        text-decoration: none;
    }

    .edit-btn {
        background: #28a745;
        color: #fff;
    }

    .edit-btn:hover {
        background: #1e7e34;
    }

    .delete-btn {
        background: #dc3545;
        color: #fff;
    }

    .delete-btn:hover {
        background: #a71d2a;
    }

    @media (max-width: 768px) {
        .container {
            width: 95%;
            padding: 25px;
        }

        .add-officer-btn {
            margin-left: 20px;
            padding: 10px 16px;
            font-size: 14px;
        }

        table th, table td {
            font-size: 13px;
        }

        .navbar .logo img {
            width: 60px;
            height: 60px;
        }

        .navbar .app-name {
            font-size: 22px;
        }
    }
</style>
<script>
    // Disable browser back button
    history.pushState(null, null, location.href);
    window.onpopstate = function () {
        history.go(1);
    };
</script>
</head>
<body>

<!-- Navbar -->
<div class="navbar">
    <div class="logo">
        <img src="images/logo.png" alt="Drop2Life Logo">
        <div class="app-name">Drop2Life</div>
    </div>
    <a href="dashboard.php" class="back-btn">&larr; Dashboard</a>
</div>

<!-- Add Officer Button -->
<a href="add_officer.php" class="add-officer-btn">+ Add Officer</a>

<!-- Officer Container -->
<div class="container">
    <h2>Officers in <?php echo htmlspecialchars($collector_district); ?> District</h2>

    <table>
        <tr>
            <th>#</th>
            <th>Name</th>
            <th>Email</th>
            <th>District</th>
            <th>Actions</th>
        </tr>
        <?php
        $count = 1;
        while ($row = $officers_result->fetch_assoc()):
        ?>
        <tr>
            <td><?php echo $count++; ?></td>
            <td><?php echo htmlspecialchars($row['name']); ?></td>
            <td><?php echo htmlspecialchars($row['email']); ?></td>
            <td><?php echo htmlspecialchars($row['district']); ?></td>
            <td>
                <a href="edit_officer.php?id=<?php echo $row['id']; ?>" class="action-btn edit-btn">Edit</a>
                <a href="delete_officer.php?id=<?php echo $row['id']; ?>" class="action-btn delete-btn" onclick="return confirm('Are you sure you want to delete this officer?');">Delete</a>
            </td>
        </tr>
        <?php endwhile; ?>
        <?php if ($officers_result->num_rows == 0): ?>
        <tr><td colspan="5">No officers found under your district.</td></tr>
        <?php endif; ?>
    </table>
</div>

</body>
</html>
