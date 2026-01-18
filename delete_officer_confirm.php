<?php
session_start();
include("db.php");

if (!isset($_SESSION['collector_email']) || !isset($_GET['id'])) {
    header("Location: view_officers.php");
    exit();
}

$officer_id = $_GET['id'];
$collector_email = $_SESSION['collector_email'];

// Fetch collector district
$stmt = $conn->prepare("SELECT district FROM collectors WHERE email=?");
$stmt->bind_param("s", $collector_email);
$stmt->execute();
$result = $stmt->get_result();
$collector_data = $result->fetch_assoc();
$collector_district = $collector_data['district'];

// Delete officer only if under collector's district
$stmt = $conn->prepare("DELETE FROM officers WHERE id=? AND district=?");
$stmt->bind_param("is", $officer_id, $collector_district);
$stmt->execute();

// Redirect back to officers list
header("Location: view_officers.php");
exit();
?>
