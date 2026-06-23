<?php
header('Content-Type: application/json');
include '../config/database.php';

$stmt = $conn->query("SELECT * FROM membership_plans ORDER BY id");
$plans = $stmt->fetch_all(MYSQLI_ASSOC);

echo json_encode($plans);
?>

