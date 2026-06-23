<?php
include '../config/database.php';
requireLogin();

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    $stmt = $conn->prepare("DELETE FROM members WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        header("Location: members_list.php?deleted=1");
    } else {
        header("Location: members_list.php?error=1");
    }
    $stmt->close();
} else {
    header("Location: members_list.php");
}
exit();
?>

