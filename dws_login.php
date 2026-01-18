<?php
session_start();
include("db.php");
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

$message = "";

if(isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];
    $role = $_POST['role'];

    if($role == "District & Sanitation Officer") {
        $table = "officers";
        $redirect = "dws_dashboard.php";
    } elseif($role == "Block Officer") {
        $table = "block_officers";
        $redirect = "block_dashboard.php";
    } elseif($role == "Panchayat Secretary") {
        $table = "panchayat_officers";
        $redirect = "panchayat_dashboard.php";
    } else {
        $message = "Selected role is not implemented yet!";
        $table = "";
        $redirect = "";
    }

    if($table != "") {
        $stmt = $conn->prepare("SELECT * FROM $table WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if($result->num_rows > 0) {
            $user = $result->fetch_assoc();

            if(password_verify($password, $user['password'])) {
                $otp = rand(100000,999999);
                $_SESSION['otp'] = $otp;
                $_SESSION['login_email'] = $email;
                $_SESSION['role'] = $role;
                $_SESSION['otp_time'] = time();
                $_SESSION['redirect'] = $redirect;

                $mail = new PHPMailer(true);
                try {
                    $mail->isSMTP();
                    $mail->Host = 'smtp.gmail.com';
                    $mail->SMTPAuth = true;
                    $mail->Username = 'preethiviswanathan0@gmail.com'; 
                    $mail->Password = 'wgck hdcp stdi evcf';
                    $mail->SMTPSecure = 'tls';
                    $mail->Port = 587;

                    $mail->setFrom('preethiviswanathan0@gmail.com', 'Drop2Life OTP');
                    $mail->addAddress($email);

                    $mail->isHTML(true);
                    $mail->Subject = 'Your OTP for Drop2Life Login';
                    $mail->Body = "<h3>Your OTP is: <b>$otp</b></h3><p>Valid for 5 minutes</p>";

                    $mail->send();
                    header("Location: dws_verify_otp.php");
                    exit();
                } catch (Exception $e) {
                    $message = "OTP could not be sent. Mailer Error: {$mail->ErrorInfo}";
                }

            } else {
                $message = "Invalid Password!";
            }
        } else {
            $message = "Email not found!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Login - Drop2Life</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap');

body {
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg, #cce7ff, #e6f4ff, #f0faff);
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

@keyframes float { 0% { transform: translateY(0); } 100% { transform: translateY(-20px); } }

.container {
    background: rgba(255,255,255,0.95);
    padding: 50px 35px;
    border-radius: 20px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.25);
    width: 420px;
    max-width: 90%;
    text-align: center;
    backdrop-filter: blur(10px);
    z-index: 2;
}

.logo img {
    width: 200px;
    height: 200px;
    margin-bottom: 15px;
    display: block;
    margin-left: auto;
    margin-right: auto;
    border-radius: 0; /* Removed white circle */
    
}

@keyframes pulse {
    0% { box-shadow: 0 0 15px rgba(25,118,210,0.5); }
    100% { box-shadow: 0 0 35px rgba(25,118,210,1); }
}

.app-name {
    font-size: 26px;
    font-weight: 600;
    color: #0d47a1;
    margin-bottom: 20px;
}

h2 {
    color: #1976d2;
    font-size: 20px;
    margin-bottom: 25px;
}

input, select {
    width: 100%;
    padding: 12px;
    border: 1.5px solid #ccc;
    border-radius: 8px;
    font-size: 16px;
    margin-bottom: 20px;
    transition: 0.3s;
    box-sizing: border-box;
}

input:focus, select:focus {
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
     background: linear-gradient(90deg, #0056b3, #00bcd4);
}

.message {
    color: red;
    font-size: 14px;
    margin-top: 10px;
}

/* Mobile */
@media(max-width:500px){
    .container { padding:35px 25px; width:85%; }
    .app-name { font-size:22px; }
    .logo img { width:120px; height:120px; }
}
</style>
</head>
<body>
<div class="container">
    <div class="logo">
        <img src="images/logo.png" alt="Drop2Life Logo">
    </div>
    <div class="app-name">Drop2Life</div>
    <h2>Login</h2>
    <form method="post">
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <select name="role" required>
            <option value="">Select Role</option>
            <option value="District & Sanitation Officer">District & Sanitation Officer</option>
            <option value="Block Officer">Block Officer</option>
            <option value="Panchayat Secretary">Panchayat Secretary</option>
        </select>
        <button type="submit" name="login">Login</button>
    </form>
    <?php if($message!="") echo "<div class='message'>$message</div>"; ?>
</div>
</body>
</html>
