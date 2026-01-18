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

$message = "";

if (isset($_POST['add_officer'])) {
    $officer_name = $_POST['officer_name'];
    $officer_email = $_POST['officer_email'];
    $officer_password = password_hash($_POST['officer_password'], PASSWORD_DEFAULT);

    // Check if email already exists
    $stmt = $conn->prepare("SELECT * FROM officers WHERE email=?");
    $stmt->bind_param("s", $officer_email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $message = "Officer email already exists!";
    } else {
        $stmt = $conn->prepare("INSERT INTO officers (name, email, password, district) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $officer_name, $officer_email, $officer_password, $collector_district);
        if ($stmt->execute()) {
            $message = "✅ Officer added successfully under your district!";
        } else {
            $message = "❌ Error adding officer. Try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add Officer - Drop2Life</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap');

body {
    font-family: 'Poppins', sans-serif;
     background: linear-gradient(135deg, #cce0ff, #e6f2ff); 
    height: 100vh;
    margin: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    position: relative;
}

/* Floating circles */
body::before, body::after {
    content: '';
    position: absolute;
    border-radius: 50%;
    background: rgba(255,255,255,0.08);
    animation: float 8s ease-in-out infinite alternate;
}
body::before { width: 180px; height: 180px; top: 10%; left: 8%; }
body::after { width: 260px; height: 260px; bottom: 10%; right: 10%; animation-delay: 2s; }

@keyframes float { 
    0% { transform: translateY(0); } 
    100% { transform: translateY(-20px); } 
}

.container {
    background: rgba(255,255,255,0.95);
    padding: 45px 40px;
    border-radius: 20px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.25);
    width: 440px;
    max-width: 90%;
    text-align: center;
    backdrop-filter: blur(10px);
    position: relative;
    z-index: 2;
}

.logo img {
    width: 200px;
    height: 200px;
    display: block;
    margin: 0 auto 15px auto;
    border-radius: 0;
   
}

@keyframes pulse {
    0% { box-shadow: 0 0 15px rgba(25,118,210,0.5); }
    100% { box-shadow: 0 0 35px rgba(25,118,210,1); }
}

.app-name {
    font-size: 28px;
    font-weight: 600;
    color: #0d47a1;
    margin-bottom: 10px;
}

h2 {
    color: #1976d2;
    font-size: 22px;
    margin-bottom: 20px;
}

.note {
    color: #333;
    font-size: 14px;
    margin-bottom: 20px;
}

input[type=text], input[type=email], input[type=password] {
    width: 100%;
    padding: 12px;
    border: 1.5px solid #ccc;
    border-radius: 8px;
    font-size: 16px;
    margin-bottom: 18px;
    transition: 0.3s;
    box-sizing: border-box;
}

input:focus {
    outline: none;
    border-color: #2196f3;
    box-shadow: 0 0 10px rgba(33,150,243,0.3);
}

button {
    width: 100%;
    padding: 12px;
     background: linear-gradient(90deg, #0056b3, #00bcd4);
    color: #fff;
    border: none;
    border-radius: 8px;
    font-size: 18px;
    font-weight: bold;
    cursor: pointer;
    transition: 0.3s;
}

button:hover {
    transform: scale(1.05);
    background: linear-gradient(90deg, #1565c0, #0d47a1);
}

.message {
    margin-top: 15px;
    font-size: 15px;
    font-weight: 500;
}

.message.error {
    color: red;
}

.message.success {
    color: green;
}

.back-btn {
    position: absolute;
    top: 20px;
    right: 20px;
    background: #6c757d;
    color: #fff;
    padding: 8px 14px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 14px;
    transition: 0.3s;
}
.back-btn:hover {
    background: #5a6268;
}

@media(max-width:500px){
    .container { padding:35px 25px; width:85%; }
    .app-name { font-size:22px; }
    .logo img { width:120px; height:120px; }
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
<div class="container">
    <a href="view_officers.php" class="back-btn">&larr; Back</a>
    <div class="logo">
        <img src="images/logo.png" alt="Drop2Life Logo">
    </div>
    <div class="app-name">Drop2Life</div>
    <h2>Add District Officer</h2>
    <p class="note">You are adding an officer under your district: <b><?php echo htmlspecialchars($collector_district); ?></b></p>
    <form method="post">
        <input type="text" name="officer_name" placeholder="Officer Name" required>
        <input type="email" name="officer_email" placeholder="Officer Email" required>
        <input type="password" name="officer_password" placeholder="Password" required>
        <button type="submit" name="add_officer">Add Officer</button>
    </form>
    <?php if ($message != ""): ?>
        <p class="message <?php echo (strpos($message, 'Error') !== false || strpos($message, 'exists') !== false) ? 'error' : 'success'; ?>">
            <?php echo $message; ?>
        </p>
    <?php endif; ?>
</div>
</body>
</html>
