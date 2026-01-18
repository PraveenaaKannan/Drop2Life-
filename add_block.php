<?php
session_start();
include("db.php");

// Redirect if DWSO not logged in
if (!isset($_SESSION['dws_logged_in'])) {
    header("Location: login.php");
    exit();
}

$dws_email = $_SESSION['dws_email'];

// Fetch DWSO district
$stmt = $conn->prepare("SELECT district FROM officers WHERE email=?");
$stmt->bind_param("s", $dws_email);
$stmt->execute();
$result = $stmt->get_result();
$dws_data = $result->fetch_assoc();
$dws_district = $dws_data['district'];

$message = "";

if (isset($_POST['add_block'])) {
    $block_name = $_POST['block_name'];

    // Check if block already exists in this district
    $stmt = $conn->prepare("SELECT * FROM blocks WHERE name=? AND district=?");
    $stmt->bind_param("ss", $block_name, $dws_district);
    $stmt->execute();
    $check = $stmt->get_result();

    if ($check->num_rows > 0) {
        $message = "This block already exists in your district!";
    } else {
        $stmt = $conn->prepare("INSERT INTO blocks (name, district) VALUES (?, ?)");
        $stmt->bind_param("ss", $block_name, $dws_district);
        if ($stmt->execute()) {
            $message = "Block added successfully under your district!";
        } else {
            $message = "Error adding block. Try again!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add Block - Drop2Life</title>
<style>
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    margin:0; padding:0;
    background: linear-gradient(135deg,#f0f6ff,#e6f0ff);
}
.container {
    background:#fff; max-width:450px; margin:60px auto; padding:40px;
    border-radius:15px; box-shadow:0 8px 30px rgba(0,0,0,0.15); text-align:center; position:relative;
}
.logo img { width:50px; }
h2 { color:#007BFF; margin:10px 0; }
input[type=text] {
    width:100%; padding:12px; margin:20px 0; border-radius:8px; border:1px solid #ccc; font-size:16px; outline:none;
}
input:focus { border-color:#007BFF; box-shadow:0 0 6px rgba(0,123,255,0.3); }
button {
    width:100%; padding:12px; background:#007BFF; color:#fff; border:none; border-radius:8px;
    font-size:18px; font-weight:bold; cursor:pointer; transition:0.3s;
}
button:hover { background:#0056b3; }
.message { margin-top:15px; font-size:14px; color:green; }
.error { color:red; }
.back-btn {
    position:absolute; top:20px; right:20px; background:#6c757d; color:#fff; padding:8px 14px;
    border-radius:6px; text-decoration:none; transition:0.3s;
}
.back-btn:hover { background:#5a6268; }
</style>
<script>
    // Disable back button
    history.pushState(null, null, location.href);
    window.onpopstate = function() { history.go(1); };
</script>
</head>
<body>

<div class="container">
    <a href="dws_dashboard.php" class="back-btn">&larr; Dashboard</a>
    <div class="logo">
        <img src="logo.png" alt="Drop2Life Logo"><br>
        <strong>Drop2Life</strong>
    </div>
    <h2>Add Block</h2>
    <p>Your District: <b><?php echo htmlspecialchars($dws_district); ?></b></p>
    
    <form method="post">
        <input type="text" name="block_name" placeholder="Block Name" required>
        <button type="submit" name="add_block">Add Block</button>
    </form>

    <?php if($message!=""): ?>
        <p class="message <?php echo strpos($message,'Error')!==false || strpos($message,'exists')!==false?'error':'';?>">
            <?php echo $message; ?>
        </p>
    <?php endif; ?>
</div>

</body>
</html>
