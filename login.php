<?php
session_start();
include("db.php");

// Load PHPMailer classes
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (isset($_POST['send_otp'])) {
    $email = $_POST['email'];

    $stmt = $conn->prepare("SELECT * FROM collectors WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $collector = $result->fetch_assoc();

        // Generate OTP
        $otp = random_int(100000, 999999);
        $_SESSION['collector_id'] = $collector['id'];
        $_SESSION['collector_email'] = $collector['email'];
        $_SESSION['collector_name'] = $collector['name'];
        $_SESSION['collector_otp'] = $otp;
        $_SESSION['otp_time'] = time();

        // Send OTP via PHPMailer
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'preethiviswanathan0@gmail.com';
            $mail->Password   = 'wgck hdcp stdi evcf'; // Gmail App Password
            $mail->SMTPSecure = 'tls';
            $mail->Port       = 587;

            $mail->setFrom('preethiviswanathan0@gmail.com', 'Drop2Life');
            $mail->addAddress($collector['email'], $collector['name']);

            $mail->isHTML(true);
            $mail->Subject = 'Your OTP for Drop2Life Login';
            $mail->Body    = "Hello " . $collector['name'] . ",<br>Your OTP is: <b>$otp</b><br>It is valid for 5 minutes.";

            if ($mail->send()) {
                header("Location: verify_otp.php");
                exit();
            } else {
                echo "<script>alert('Failed to send OTP. Please try again.');</script>";
            }
        } catch (Exception $e) {
            echo "<script>alert('Mailer Error: {$mail->ErrorInfo}');</script>";
        }
    } else {
        echo "<script>alert('Collector email not found!');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Collector OTP Login - Drop2Life</title>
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
        }

        /* Floating background circles */
        body::before, body::after {
            content: '';
            position: absolute;
            border-radius: 50%;
            background: rgba(255,255,255,0.08);
            animation: float 8s ease-in-out infinite alternate;
        }
        body::before {
            width: 180px;
            height: 180px;
            top: 10%;
            left: 8%;
        }
        body::after {
            width: 260px;
            height: 260px;
            bottom: 10%;
            right: 10%;
            animation-delay: 2s;
        }

        @keyframes float {
            0% { transform: translateY(0); }
            100% { transform: translateY(-20px); }
        }

        .container {
            background: rgba(255,255,255,0.95);
            padding: 50px 35px;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.25);
            width: 420px;
            max-width: 90%;
            text-align: center;
            animation: fadeIn 1s ease;
            backdrop-filter: blur(10px);
            z-index: 2;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(25px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* ✅ Updated logo: No circle, 160px size */
        .logo {
            width: 200px;
            height: 200px;
            margin: 0 auto 15px;
            display: block;
            border-radius: 0; /* remove circular mask */
            box-shadow: none; /* remove glowing white ring */
        }

        .app-name {
            font-size: 26px;
            font-weight: 600;
            color: #0d47a1;
            margin-bottom: 10px;
        }

        h2 {
            color: #1976d2;
            font-size: 20px;
            margin-bottom: 25px;
        }

        label {
            float: left;
            font-weight: 600;
            margin-top: 10px;
            margin-bottom: 5px;
            color: #333;
        }

        input[type=email] {
            width: 90%;
            padding: 12px;
            border: 1.5px solid #ccc;
            border-radius: 8px;
            font-size: 16px;
            margin-bottom: 20px;
            transition: 0.3s;
        }

        input[type=email]:focus {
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
            box-shadow: 0 5px 15px rgba(13,71,161,0.4);
        }

        button:hover {
            transform: scale(1.05);
            background: linear-gradient(90deg, #0056b3, #00bcd4);
            box-shadow: 0 8px 25px rgba(13,71,161,0.6);
        }

        .footer {
            margin-top: 18px;
            font-size: 14px;
            color: #555;
        }

        .footer a {
            color: #1976d2;
            text-decoration: none;
        }

        .footer a:hover {
            text-decoration: underline;
        }

        @media(max-width: 500px) {
            .container {
                padding: 35px 25px;
                width: 85%;
            }
            .app-name {
                font-size: 22px;
            }
            .logo {
                width: 120px;
                height: 120px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <img src="images/logo.png" alt="Drop2Life Logo" class="logo">
        <div class="app-name">Drop2Life</div>
        <h2>Collector OTP Login</h2>
        <form method="post">
            <label>Collector Email</label>
            <input type="email" name="email" placeholder="Enter your registered email" required>
            <button type="submit" name="send_otp">Send OTP</button>
        </form>
        <div class="footer">
            &copy; 2025 Drop2Life. All Rights Reserved.
        </div>
    </div>
</body>
</html>
