<?php
session_start();
include("db.php");

// ✅ Check if DWS officer is logged in
if (!isset($_SESSION['dws_logged_in'])) {
    echo "<script>alert('Access Denied! You must log in.'); window.location='dws_login.php';</script>";
    exit();
}

$officer_email = $_SESSION['officer_email'];
$message = "";

// ✅ Fetch DWS officer details
$stmt = $conn->prepare("SELECT name, district FROM officers WHERE email=?");
$stmt->bind_param("s", $officer_email);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows == 0){
    echo "<script>alert('Officer not found!'); window.location='dws_login.php';</script>";
    exit();
}

$officer = $result->fetch_assoc();
$district = $officer['district'];

// ✅ Handle Add Block Officer
if(isset($_POST['add_officer'])){
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT); // store hashed password
    $block_id = $_POST['block_id'];

    if(!empty($name) && !empty($email) && !empty($password) && !empty($block_id)){
        $ins = $conn->prepare("INSERT INTO block_officers (name, email, password, block_id, district) VALUES (?, ?, ?, ?, ?)");
        $ins->bind_param("sssis", $name, $email, $password, $block_id, $district);
        if($ins->execute()){
            $message = "Block Officer added successfully!";
        } else {
            $message = "Error adding Block Officer!";
        }
    } else {
        $message = "All fields are required!";
    }
}

// ✅ Fetch blocks for this district
$blocks_stmt = $conn->prepare("SELECT id, name FROM blocks WHERE district=? ORDER BY name ASC");
$blocks_stmt->bind_param("s", $district);
$blocks_stmt->execute();
$blocks = $blocks_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add Block Officer - Drop2Life</title>
<style>
/* ---------- General ---------- */
body {
    font-family: 'Segoe UI', sans-serif;
    background: linear-gradient(135deg, #e0f0ff, #c2e0ff);
    margin:0;
    padding:0;
    display:flex;
    justify-content:center;
    align-items:center;
    min-height:100vh;
}

/* ---------- Container ---------- */
.container {
    width: 100%;
    max-width: 600px;
    background: #ffffff;
    border-radius: 15px;
    padding: 40px 30px 30px 30px;
    box-shadow: 0 10px 30px rgba(0, 123, 255, 0.2);
    position: relative;
    text-align: center;
    transition: all 0.3s ease;
}
.container:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 35px rgba(0, 123, 255, 0.3);
}

/* ---------- Logo ---------- */
.logo {
    display: block;
    margin: 0 auto 20px auto;
    max-width: 120px;
    border-radius: 50%;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

/* ---------- Back Button ---------- */
.back-btn {
    position: absolute;
    top: 20px;
    right: 20px;
    padding: 8px 16px;
    background: #0056b3;
    color: #fff;
    text-decoration: none;
    border-radius: 8px;
    font-weight: bold;
    transition: 0.3s;
}
.back-btn:hover { background: #004494; }

/* ---------- Heading ---------- */
h2 {
    color:#007BFF;
    margin-bottom: 25px;
    font-size: 26px;
    font-weight: 600;
}

/* ---------- Messages ---------- */
.message {
    text-align:center;
    font-weight:bold;
    color:green;
    margin-bottom: 20px;
    font-size: 15px;
}

/* ---------- Form ---------- */
form {
    display:flex;
    flex-direction:column;
    gap: 20px;
    text-align: left;
}
input, select {
    padding: 12px 15px;
    border: 1px solid #ccc;
    border-radius: 10px;
    font-size: 16px;
    transition: all 0.3s;
}
input:focus, select:focus {
    border-color: #007BFF;
    box-shadow: 0 0 8px rgba(0,123,255,0.2);
    outline: none;
}
button {
    padding: 12px;
    border:none;
    border-radius: 10px;
    background:#007BFF;
    color:#fff;
    cursor:pointer;
    font-size: 18px;
    font-weight: bold;
    transition: all 0.3s ease;
}
button:hover {
    background:#0056b3;
    transform: translateY(-2px);
}

/* ---------- Responsive ---------- */
@media(max-width:640px){
    .container { padding:30px 20px; }
    h2 { font-size: 22px; }
    button { font-size:16px; }
}
</style>
</head>
<body>
<div class="container">
    <!-- Logo -->
    <img src="logo.png" alt="Drop2Life Logo" class="logo">

    <!-- Back Button -->
    <a href="view_block_officers.php" class="back-btn">← Back</a>

    <!-- Heading -->
    <h2>Add Block Officer (<?php echo htmlspecialchars($district); ?>)</h2>

    <!-- Messages -->
    <?php if($message!="") echo "<p class='message'>$message</p>"; ?>

    <!-- Form -->
    <form method="POST">
        <input type="text" name="name" placeholder="Officer Name" required>
        <input type="email" name="email" placeholder="Officer Email" required>
        <input type="password" name="password" placeholder="Password" required>

        <select name="block_id" required>
            <option value="">-- Select Block --</option>
            <?php while($block = $blocks->fetch_assoc()): ?>
                <option value="<?php echo $block['id']; ?>">
                    <?php echo htmlspecialchars($block['name']); ?>
                </option>
            <?php endwhile; ?>
        </select>

        <button type="submit" name="add_officer">Add Officer</button>
    </form>
</div>
</body>
</html>
