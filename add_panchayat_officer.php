<?php
session_start();
include("db.php");

// ✅ Check if Block Officer is logged in
if(!isset($_SESSION['block_logged_in'])){
    header("Location: login.php");
    exit();
}

$block_email = $_SESSION['block_email'];
$message = "";

// Fetch Block Officer details and their block
$stmt = $conn->prepare("SELECT bo.name AS officer_name, bo.district, b.id AS block_id, b.name AS block_name
                        FROM block_officers bo
                        JOIN blocks b ON bo.block_id = b.id
                        WHERE bo.email=?");
$stmt->bind_param("s", $block_email);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows == 0){
    echo "<script>alert('Officer not found!'); window.location='login.php';</script>";
    exit();
}

$officer = $result->fetch_assoc();
$block_id = $officer['block_id'];
$block_name = $officer['block_name'];
$district = $officer['district'];

// Fetch Panchayats under this block
$pan_stmt = $conn->prepare("SELECT id, name FROM panchayats WHERE block_id=? ORDER BY name ASC");
$pan_stmt->bind_param("i", $block_id);
$pan_stmt->execute();
$panchayats = $pan_stmt->get_result();

// ✅ Handle Add Panchayat Officer
if(isset($_POST['add_officer'])){
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $panchayat_id = $_POST['panchayat_id'];

    if(!empty($name) && !empty($email) && !empty($password) && !empty($panchayat_id)){
        $ins = $conn->prepare("INSERT INTO panchayat_officers (name, email, password, panchayat_id, block_id, district) VALUES (?, ?, ?, ?, ?, ?)");
        $ins->bind_param("sssiss", $name, $email, $password, $panchayat_id, $block_id, $district);
        if($ins->execute()){
            $message = "Panchayat Officer added successfully!";
        } else {
            $message = "Error adding Panchayat Officer!";
        }
    } else {
        $message = "All fields are required!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add Panchayat Officer - Drop2Life</title>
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
    color: green;
    font-size: 14px;
    margin-top: 10px;
    font-weight: bold;
}

/* Mobile */
@media(max-width:500px){
    .container { padding:35px 25px; width:85%; }
    .app-name { font-size:22px; }
    .logo img { width:120px; height:120px; }
}
.back-btn {
    position: absolute;
    top: 20px;
    left: 20px; /* Change to right:20px if you prefer right side */
    padding: 8px 16px;
    background: linear-gradient(90deg, #0056b3, #00bcd4);
    color: #fff;
    text-decoration: none;
    border-radius: 8px;
    font-weight: bold;
    transition: 0.3s;
    z-index: 3;
}
.back-btn:hover {
 background: linear-gradient(90deg, #0056b3, #00bcd4);
}

</style>
</head>
<body>
<div class="container">
    <!-- Back Button -->
<a href="block_dashboard.php" class="back-btn">← Back</a>

    <div class="logo">
        <img src="images/logo.png" alt="Drop2Life Logo">
    </div>
    <div class="app-name">Drop2Life</div>
    <h2>Add Panchayat Officer (<?php echo htmlspecialchars($block_name); ?>)</h2>

    <form method="POST">
        <input type="text" name="name" placeholder="Officer Name" required>
        <input type="email" name="email" placeholder="Officer Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <select name="panchayat_id" required>
            <option value="">-- Select Panchayat --</option>
            <?php while($p = $panchayats->fetch_assoc()): ?>
                <option value="<?php echo $p['id']; ?>">
                    <?php echo htmlspecialchars($p['name']); ?>
                </option>
            <?php endwhile; ?>
        </select>
        <button type="submit" name="add_officer">Add Officer</button>
    </form>

    <?php if($message!="") echo "<div class='message'>$message</div>"; ?>
</div>
</body>
</html>
