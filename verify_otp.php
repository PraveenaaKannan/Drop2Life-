<?php
session_start();
include("db.php");
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (!isset($_SESSION['collector_email'])) {
    header("Location: login.php");
    exit();
}

$message = "";

// Resend OTP
if (isset($_POST['resend_otp'])) {
    $otp = random_int(100000, 999999);
    $_SESSION['collector_otp'] = $otp;
    $_SESSION['otp_time'] = time();
    $_SESSION['otp_sent'] = true; // flag for JS timer reset

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'preethiviswanathan0@gmail.com';
        $mail->Password   = 'wgck hdcp stdi evcf';
        $mail->SMTPSecure = 'tls';
        $mail->Port       = 587;

        $mail->setFrom('preethiviswanathan0@gmail.com', 'Drop2Life');
        $mail->addAddress($_SESSION['collector_email'], $_SESSION['collector_name']);

        $mail->isHTML(true);
        $mail->Subject = 'Your OTP for Drop2Life Login';
        $mail->Body    = "Hello ".$_SESSION['collector_name'].",<br>Your new OTP is: <b>$otp</b><br>It is valid for 5 minutes.";

        $mail->send();
        $message = "New OTP sent successfully!";
    } catch (Exception $e) {
        $message = "Mailer Error: {$mail->ErrorInfo}";
    }
}

// Verify OTP
if (isset($_POST['verify_otp'])) {
    $entered_otp = $_POST['otp'];
    $stored_otp = $_SESSION['collector_otp'];
    $otp_time = $_SESSION['otp_time'];

    if ((time() - $otp_time) > 300) { // 5 minutes
        $message = "OTP expired. Please resend OTP.";
    } elseif ($entered_otp == $stored_otp) {
        echo "<script>alert('Login Successful!'); window.location='dashboard.php';</script>";
        exit();
    } else {
        $message = "Invalid OTP. Try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Verify OTP - Drop2Life</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap');

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #cce7ff, #e6f4ff, #f0faff);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }

        .container {
            background: rgba(255,255,255,0.95);
            padding: 50px 35px;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.25);
            width: 420px;
            max-width: 90%;
            text-align: center;
            backdrop-filter: blur(10px);
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .logo img {
            width: 200px;
            height: 200px;
            margin-bottom: 15px;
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

        form {
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        input[type=number] {
            width: 100%;
            padding: 12px;
            border: 1.5px solid #ccc;
            border-radius: 8px;
            font-size: 16px;
            margin-bottom: 20px;
            transition: 0.3s;
            box-sizing: border-box;
        }

        input[type=number]:focus {
            border-color: #2196f3;
            box-shadow: 0 0 10px rgba(33,150,243,0.3);
            outline: none;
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
            margin-bottom: 10px;
        }

        button:hover {
            transform: scale(1.05);
             background: linear-gradient(90deg, #0056b3, #00bcd4);
        }

        .timer {
            font-size: 16px;
            color: #0d47a1;
            margin-bottom: 15px;
        }

        .note {
            font-size: 14px;
            color: #555;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <img src="images/logo.png" alt="Drop2Life Logo">
        </div>
        <div class="app-name">Drop2Life</div>
        <h2>Verify OTP</h2>

        <form method="post">
            <input type="number" name="otp" placeholder="Enter OTP" required>
            <button type="submit" name="verify_otp">Verify OTP</button>
        </form>

        <div class="timer" id="timer">05:00</div>

        <form method="post" style="width:100%;">
            <button type="submit" name="resend_otp" id="resend_btn">Resend OTP</button>
        </form>

        <?php if($message) echo "<p class='note'>$message</p>"; ?>
        <p class="note">The OTP is valid for <b>5 minutes</b>.</p>
    </div>

    <script>
        let timeLeft = <?php echo isset($_SESSION['otp_time']) ? max(0, 300 - (time() - $_SESSION['otp_time'])) : 300; ?>;
        const timerEl = document.getElementById('timer');
        const resendBtn = document.getElementById('resend_btn');

        function startTimer() {
            if(timeLeft <= 0){
                timerEl.textContent = "OTP expired";
                resendBtn.disabled = false;
                return;
            }

            resendBtn.disabled = true;

            const interval = setInterval(() => {
                let minutes = Math.floor(timeLeft / 60);
                let seconds = timeLeft % 60;
                timerEl.textContent = `${minutes.toString().padStart(2,'0')}:${seconds.toString().padStart(2,'0')}`;
                timeLeft--;

                if(timeLeft < 0){
                    clearInterval(interval);
                    timerEl.textContent = "OTP expired";
                    resendBtn.disabled = false;
                }
            }, 1000);
        }

        startTimer();
    </script>
</body>
</html>
