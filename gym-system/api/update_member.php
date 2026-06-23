<?php
header('Content-Type: application/json');
include '../config/database.php';

$data = json_decode(file_get_contents('php://input'), true);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $data['id'] ?? 0;
    $full_name = $data['full_name'] ?? '';
    $first_name = $data['first_name'] ?? '';
    $last_name = $data['last_name'] ?? '';
    $phone = $data['phone'] ?? '';
    $email = $data['email'] ?? '';
    $membership_type = $data['membership_type'] ?? null;
    $start_date = $data['start_date'] ?? date('Y-m-d');
    $end_date = $data['end_date'] ?? date('Y-m-d');
    
    $stmt = $conn->prepare("UPDATE members SET full_name = ?, first_name = ?, last_name = ?, phone = ?, email = ?, membership_type = ?, start_date = ?, end_date = ? WHERE id = ?");
    $stmt->bind_param("sssssissi", $full_name, $first_name, $last_name, $phone, $email, $membership_type, $start_date, $end_date, $id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $stmt->error]);
    }
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
}
?>

