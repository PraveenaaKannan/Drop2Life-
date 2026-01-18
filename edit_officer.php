<?php
session_start();
include("db.php");

// Redirect if collector not logged in
if (!isset($_SESSION['collector_email'])) {
    header("Location: login.php");
    exit();
}

$collector_email = $_SESSION['collector_email'];

// Fetch collector's district
$stmt = $conn->prepare("SELECT district FROM collectors WHERE email=?");
$stmt->bind_param("s", $collector_email);
$stmt->execute();
$collector_result = $stmt->get_result();
$collector_data = $collector_result->fetch_assoc();
$collector_district = $collector_data['district'];

if (!isset($_GET['id'])) {
    header("Location: view_officers.php");
    exit();
}

$officer_id = $_GET['id'];

// Fetch officer data
$stmt = $conn->prepare("SELECT * FROM officers WHERE id=? AND district=?");
$stmt->bind_param("is", $officer_id, $collector_district);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows == 0) {
    echo "<script>alert('Officer not found!'); window.location='view_officers.php';</script>";
    exit();
}
$officer = $result->fetch_assoc();

$message = "";

if (isset($_POST['update_officer'])) {
    $name = $_POST['officer_name'];
    $email = $_POST['officer_email'];
    $password = $_POST['officer_password'];

    if (!empty($password)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE officers SET name=?, email=?, password=? WHERE id=? AND district=?");
        $stmt->bind_param("sssds", $name, $email, $hashed_password, $officer_id, $collector_district);
    } else {
        $stmt = $conn->prepare("UPDATE officers SET name=?, email=? WHERE id=? AND district=?");
        $stmt->bind_param("ssds", $name, $email, $officer_id, $collector_district);
    }

    if ($stmt->execute()) {
        $message = "Officer updated successfully!";
        $officer['name'] = $name;
        $officer['email'] = $email;
    } else {
        $message = "Error updating officer!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Officer - Drop2Life</title>
<style>
    @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap');

   
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #cce7ff, #e6f4ff, #f0faff);
            height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
    }

    @keyframes glowBackground {
        0% { filter: brightness(100%); }
        100% { filter: brightness(115%); }
    }

    .container {
        position: relative;
        background: #ffffff;
        padding: 50px 40px 40px 40px;
        border-radius: 20px;
        box-shadow: 0 0 25px rgba(0, 123, 255, 0.3);
        width: 480px;
        max-width: 90%;
        text-align: center;
        transition: 0.3s ease;
        animation: fadeIn 1.2s ease;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(30px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .logo {
        margin-bottom: 10px;
    }

    .logo img {
        width: 160px; /* Increased size */
        height: auto;
        border-radius: 0; /* Removed white circle */
    }

    .app-name {
        font-size: 24px;
        font-weight: 700;
        color: #007bff;
        margin-bottom: 25px;
    }

    h2 {
        color: #007bff;
        font-weight: 600;
        margin-bottom: 25px;
    }

    input[type=text], input[type=email], input[type=password] {
        width: 100%;
        padding: 14px;
        margin-bottom: 18px;
        border: 1px solid #ccc;
        border-radius: 12px;
        font-size: 15px;
        outline: none;
        transition: 0.3s;
    }

    input:focus {
        border-color: #007bff;
        box-shadow: 0 0 10px rgba(33, 113, 198, 0.66);
    }

    button {
        width: 100%;
        padding: 14px;
        background: linear-gradient(90deg, #0056b3, #00bcd4);
        color: #fff;
        border: none;
        border-radius: 12px;
        font-size: 17px;
        font-weight: 600;
        cursor: pointer;
        transition: 0.3s;
    }

    button:hover {
        background: linear-gradient(90deg, #1f7adbff, #00bcd4);
        box-shadow: 0 0 15px rgba(0,123,255,0.4);
    }

    .back-btn {
        position: absolute;
        top: 20px;
        left: 20px;
        padding: 8px 16px;
        background: #6c757d;
        color: #fff;
        border-radius: 10px;
        text-decoration: none;
        font-weight: 500;
        transition: 0.3s;
    }

    .back-btn:hover {
        background: #5a6268;
    }

    .message {
        margin-top: 15px;
        font-size: 15px;
        color: green;
        font-weight: 500;
    }
</style>
<script>
    // Disable back button
    history.pushState(null, null, location.href);
    window.onpopstate = function () { history.go(1); };
</script>
</head>
<body>
<div class="container">
    <a href="view_officers.php" class="back-btn">&larr; Back</a>
    <div class="logo">
        <img src="images/logo.png" alt="Drop2Life Logo">
    </div>
    <div class="app-name">Drop2Life</div>
    <h2>Edit Officer</h2>
    <form method="post">
        <input type="text" name="officer_name" placeholder="Officer Name" value="<?php echo htmlspecialchars($officer['name']); ?>" required>
        <input type="email" name="officer_email" placeholder="Officer Email" value="<?php echo htmlspecialchars($officer['email']); ?>" required>
        <input type="password" name="officer_password" placeholder="New Password (leave blank to keep current)">
        <button type="submit" name="update_officer">Update Officer</button>
    </form>
    <?php if($message!="") echo "<p class='message'>$message</p>"; ?>
</div>
</body>
</html>
