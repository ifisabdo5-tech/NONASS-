<?php
header('Content-Type: application/json');
include '../config/database.php';

// Get all members
$stmt = $conn->query("SELECT * FROM members ORDER BY id DESC");
$members = $stmt->fetch_all(MYSQLI_ASSOC);

echo json_encode($members);
?>

