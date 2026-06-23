<?php
include '../config/database.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'];
    $full_name = $_POST['full_name'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $membership_type = $_POST['membership_type'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    
    // Get current photo
    $stmt = $conn->prepare("SELECT photo FROM members WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $member = $result->fetch_assoc();
    $photo = $member['photo'];
    $stmt->close();
    
    // Handle file upload
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        $file_type = $_FILES['photo']['type'];
        $file_size = $_FILES['photo']['size'];
        
        if (in_array($file_type, $allowed_types) && $file_size <= $max_size) {
            // Delete old photo if exists
            if ($photo && file_exists('../' . $photo)) {
                unlink('../' . $photo);
            }
            
            $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $filename = time() . '_' . uniqid() . '.' . $ext;
            $upload_dir = '../uploads/members/';
            
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $filename)) {
                $photo = 'uploads/members/' . $filename;
            }
        }
    }
    
    $stmt = $conn->prepare("UPDATE members SET full_name = ?, phone = ?, email = ?, membership_type = ?, start_date = ?, end_date = ?, photo = ? WHERE id = ?");
    $stmt->bind_param("sssisssi", $full_name, $phone, $email, $membership_type, $start_date, $end_date, $photo, $id);
    
    if ($stmt->execute()) {
        header("Location: members_list.php?success=1");
    } else {
        header("Location: members_list.php?error=1");
    }
    $stmt->close();
} else {
    header("Location: members_list.php");
}
exit();
?>

