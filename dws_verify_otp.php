<?php
session_start();
$message = "";

if(!isset($_SESSION['otp'])) {
    header("Location: login.php");
    exit();
}

if(isset($_POST['verify_otp'])) {
    $entered_otp = $_POST['otp'];

    if(time() - $_SESSION['otp_time'] > 300) {
        $message = "OTP expired! Please login again.";
        session_destroy();
    } elseif($entered_otp == $_SESSION['otp']) {
        // OTP correct → set proper session for dashboard
        if($_SESSION['role'] == "District & Sanitation Officer") {
            $_SESSION['dws_email'] = $_SESSION['login_email'];
            $_SESSION['dws_logged_in'] = true;
        } elseif($_SESSION['role'] == "Block Officer") {
            $_SESSION['block_email'] = $_SESSION['login_email'];
            $_SESSION['block_logged_in'] = true;
        } elseif($_SESSION['role'] == "Panchayat Secretary") {
            $_SESSION['panchayat_email'] = $_SESSION['login_email'];
            $_SESSION['panchayat_logged_in'] = true;
        }

        // cleanup
        unset($_SESSION['otp']);
        unset($_SESSION['login_email']);
        unset($_SESSION['otp_time']);
        $redirect = $_SESSION['redirect'];
        unset($_SESSION['redirect']);

        header("Location: $redirect");
        exit();
    } else {
        $message = "Invalid OTP! Try again.";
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

input:focus {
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
// OTP Timer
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
