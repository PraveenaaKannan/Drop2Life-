<?php
$conn = new mysqli("localhost", "root", "", "drop2life");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $password = $_POST['password'];
    $district = $_POST['district'];
    $email = $_POST['email'];

    $stmt = $conn->prepare("INSERT INTO collectors (name, password, district, email) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $password, $district, $email);
    $stmt->execute();
    $stmt->close();

    echo "<script>alert('Collector registered successfully!'); window.location='login.php';</script>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Collector Registration</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        body {
            margin:0;
            padding:0;
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(to right, #e0f0ff, #cce0ff);
            height:100vh;
            display:flex;
            justify-content:center;
            align-items:center;
        }

        .register-container {
            width: 500px;
            background: #ffffff;
            padding: 40px 50px;
            border-radius: 15px;
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
        }

        .register-container h2 {
            text-align: center;
            color: #0056b3;
            margin-bottom: 30px;
            font-weight: 700;
        }

        .input-group {
            position: relative;
            margin-bottom: 25px;
        }

        .input-group input {
            width: 100%;
            padding: 14px 15px;
            border: 1px solid #007BFF;
            border-radius: 8px;
            font-size: 16px;
            box-shadow: 2px 2px 6px rgba(0,0,0,0.1);
        }

        .input-group label {
            font-weight:500;
            color:#0056b3;
        }

        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
            margin-left: 10px;
        }

        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top:0; left:0;
            right:0; bottom:0;
            background-color:#ccc;
            transition:.4s;
            border-radius: 24px;
        }

        .slider:before {
            position:absolute;
            content:"";
            height:18px;
            width:18px;
            left:3px;
            bottom:3px;
            background-color:white;
            transition:.4s;
            border-radius:50%;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }

        input:checked + .slider {
            background-color:#007BFF;
        }

        input:checked + .slider:before {
            transform: translateX(26px);
        }

        button {
            width:100%;
            padding: 14px;
            border:none;
            border-radius:8px;
            background:#007BFF;
            color:#fff;
            font-size:16px;
            cursor:pointer;
            font-weight:500;
            box-shadow: 2px 4px 10px rgba(0,0,0,0.2);
            transition:0.3s;
        }

        button:hover {
            background:#0056b3;
        }

        .links {
            margin-top: 15px;
            text-align:center;
        }

        .links a {
            margin: 0 10px;
            color:#007BFF;
            text-decoration:none;
            font-weight:500;
        }

        .links a:hover {
            text-decoration:underline;
        }

    </style>
</head>
<body>
<div class="register-container">
    <h2>Collector Registration</h2>
    <form method="post">
        <div class="input-group">
            <input type="text" name="name" placeholder="Collector Name" required>
        </div>
        <div class="input-group">
            <input type="password" id="password" name="password" placeholder="Password" required>
            <label>Show Password
                <label class="toggle-switch">
                    <input type="checkbox" id="togglePassword">
                    <span class="slider"></span>
                </label>
            </label>
        </div>
        <div class="input-group">
            <input type="text" name="district" placeholder="District" required>
        </div>
        <div class="input-group">
            <input type="email" name="email" placeholder="Email" required>
        </div>
        <button type="submit">Register</button>
    </form>
    <div class="links">
        <a href="login.php">Back to Login</a>
    </div>
</div>

<script>
    const toggle = document.getElementById('togglePassword');
    const password = document.getElementById('password');

    toggle.addEventListener('change', () => {
        password.type = toggle.checked ? 'text' : 'password';
    });
</script>
</body>
</html>
