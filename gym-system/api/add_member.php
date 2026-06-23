<?php
header('Content-Type: application/json');
include '../config/database.php';

$data = json_decode(file_get_contents('php://input'), true);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = $data['full_name'] ?? '';
    $first_name = $data['first_name'] ?? '';
    $last_name = $data['last_name'] ?? '';
    $phone = $data['phone'] ?? '';
    $email = $data['email'] ?? '';
    $membership_type = $data['membership_type'] ?? null;
    $start_date = $data['start_date'] ?? date('Y-m-d');
    $end_date = $data['end_date'] ?? date('Y-m-d');
    
    $stmt = $conn->prepare("INSERT INTO members (full_name, first_name, last_name, phone, email, membership_type, start_date, end_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssiss", $full_name, $first_name, $last_name, $phone, $email, $membership_type, $start_date, $end_date);
    
    if ($stmt->execute()) {
        // Start transaction for member + payment
        $conn->begin_transaction();
        try {
            $new_member_id = $stmt->insert_id;
            
            // Default start_date
            $start_date = $start_date ?: date('Y-m-d');
            
            // Handle amount override
            $amount = isset($data['amount']) ? floatval($data['amount']) : 0.0;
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
            echo json_encode(['success' => true, 'id' => $new_member_id, 'payment_created' => true]);
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Payment creation failed: " . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Payment creation failed']);
        }
    } else {
        echo json_encode(['success' => false, 'error' => $stmt->error]);
    }
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
}
?>

