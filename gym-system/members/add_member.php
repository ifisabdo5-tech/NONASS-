<?php
include '../config/database.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = $_POST['full_name'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $membership_type = $_POST['membership_type'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    
    // Handle file upload
    $photo = null;
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        $file_type = $_FILES['photo']['type'];
        $file_size = $_FILES['photo']['size'];
        
        if (in_array($file_type, $allowed_types) && $file_size <= $max_size) {
            $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $filename = time() . '_' . uniqid() . '.' . $ext;
            $upload_dir = '../uploads/members/';
            
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $filename)) {
                $photo = 'uploads/members/' . $filename;
            }
        }
    }
    
    $stmt = $conn->prepare("INSERT INTO members (full_name, phone, email, membership_type, start_date, end_date, photo) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssisss", $full_name, $phone, $email, $membership_type, $start_date, $end_date, $photo);
    
    if ($stmt->execute()) {
        // Start transaction for member + payment
        $conn->begin_transaction();
        try {
            $new_member_id = $stmt->insert_id;
            
            // Default start_date
            $start_date = $start_date ?: date('Y-m-d');
            
            // Handle amount override, else from plan
            $amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0.0;
            $plan_id = intval($membership_type);
            $duration_months = 0;
            
            if ($plan_id > 0) {
$plan_stmt = $conn->prepare("SELECT price, duration AS duration_months FROM membership_plans WHERE id = ?");
                $plan_stmt->bind_param("i", $plan_id);
                $plan_stmt->execute();
                $plan_result = $plan_stmt->get_result();
                $plan = $plan_result->fetch_assoc();
                $plan_stmt->close();
                
                if ($plan) {
                    $amount = $amount ?: $plan['price'];
                    $duration_months = $plan['duration_months'];
                }
            }
            
            // Calculate end_date if not set
            if (empty($end_date)) {
                $end_date = date('Y-m-d', strtotime("+{$duration_months} months", strtotime($start_date)));
            }
            
            // Create pending payment record
            $payment_stmt = $conn->prepare("
                INSERT INTO payments (member_id, plan_id, amount, payment_status, start_date, end_date) 
                VALUES (?, ?, ?, 'pending', ?, ?)
            ");
            $payment_stmt->bind_param("iddss", $new_member_id, $plan_id, $amount, $start_date, $end_date);
            $payment_stmt->execute();
            $payment_stmt->close();
            
            $conn->commit();
            header("Location: members_list.php?success=1&payment_created=1");
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Payment creation failed: " . $e->getMessage());
            header("Location: members_list.php?error=1");
        }
    } else {
        header("Location: members_list.php?error=1");
    }
    $stmt->close();
} else {
    header("Location: members_list.php");
}
exit();
?>

