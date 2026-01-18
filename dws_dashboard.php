<?php
session_start();
include("db.php");

// Redirect if not logged in
if (!isset($_SESSION['dws_logged_in'])) {
    header("Location: dws_login.php");
    exit();
}

$dws_email = $_SESSION['dws_email'];

// Fetch DWSO name and district from officers table
$stmt = $conn->prepare("SELECT name, district FROM officers WHERE email=?");
$stmt->bind_param("s", $dws_email);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $dws = $result->fetch_assoc();
    $dws_name = $dws['name'];
    $dws_district = $dws['district'];
} else {
    echo "<script>alert('User not found!'); window.location='dws_login.php';</script>";
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>DWSO Dashboard - Drop2Life</title>
<style>
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    margin:0; padding:0;
    background: linear-gradient(135deg,#f0f6ff,#e6f0ff);
}
.navbar {
    display:flex; justify-content:space-between; align-items:center;
    background:#007BFF; color:#fff; padding:15px 30px; box-shadow:0 4px 8px rgba(0,0,0,0.1);
}
.navbar h1 { margin:0; font-size:24px; }
.navbar form button {
    background:#fff; color:#007BFF; border:none; padding:10px 18px; border-radius:6px;
    font-weight:bold; cursor:pointer; transition:0.3s;
}
.navbar form button:hover { background:#e6e6e6; }
.container { padding:40px; text-align:center; }
h2 { color:#007BFF; margin-bottom:10px; }
.cards {
    display:flex; justify-content:center; flex-wrap:wrap; gap:20px; margin-top:30px;
}
.card {
    background:#fff; padding:20px; border-radius:15px; width:250px; box-shadow:0 8px 25px rgba(0,0,0,0.15);
    transition:0.3s; cursor:pointer;
}
.card:hover { transform:translateY(-5px); box-shadow:0 12px 30px rgba(0,0,0,0.2);}
.card h3 { margin:0; color:#007BFF; }
.card p { color:#555; margin-top:10px; }
</style>
<script>
    // Disable back button
    history.pushState(null, null, location.href);
    window.onpopstate = function () { history.go(1); };
</script>
</head>
<body>
<div class="navbar">
    <h1>Drop2Life</h1>
    <form method="post" action="dws_login.php">
        <button type="submit">Logout</button>
    </form>
</div>

<div class="container">
    <h2>Welcome, <?php echo htmlspecialchars($dws_name); ?> 👋</h2>
    <p>District: <b><?php echo htmlspecialchars($dws_district); ?></b></p>

    <div class="cards">
        <div class="card" onclick="window.location='add_block.php';">
            <h3>Add Block</h3>
            <p>Add a new block for your district</p>
        </div>
        <div class="card" onclick="window.location='view_blocks.php';">
            <h3>View Blocks</h3>
            <p>View all blocks under your district</p>
        </div>
        <div class="card" onclick="window.location='add_block_officer.php';">
            <h3>Add Block Officer</h3>
            <p>Assign officers to your district blocks</p>
        </div>
        <div class="card" onclick="window.location='view_block_officers.php';">
            <h3>View Block Officers</h3>
            <p>See all officers assigned to blocks</p>
        </div>
    </div>
</div>
</body>
</html>
