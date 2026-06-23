<?php
include '../config/database.php';
requireLogin();

// Handle add payment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_payment'])) {
    $member_id = $_POST['member_id'];
    $plan_id = $_POST['plan_id'];
    $amount = $_POST['amount'];
    $payment_date = $_POST['payment_date'];
    
    $stmt = $conn->prepare("INSERT INTO payments (member_id, plan_id, amount, payment_date) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iids", $member_id, $plan_id, $amount, $payment_date);
    $stmt->execute();
    $stmt->close();
    
    // Update member's membership dates
    $plan = $conn->query("SELECT duration FROM membership_plans WHERE id = $plan_id")->fetch_assoc() ?: ['duration' => 1];
    $start_date = $payment_date;
    $end_date = date('Y-m-d', strtotime("+{$plan['duration']} months", strtotime($payment_date)));
    
    $stmt = $conn->prepare("UPDATE members SET membership_type = ?, start_date = ?, end_date = ? WHERE id = ?");
    $stmt->bind_param("issi", $plan_id, $start_date, $end_date, $member_id);
    $stmt->execute();
    $stmt->close();
    
    header("Location: payments.php?success=1");
    exit();
}

// Handle delete payment
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM payments WHERE id = $id");
    header("Location: payments.php?deleted=1");
    exit();
}

// Get all payments (legacy compatible)
$payments = $conn->query("
    SELECT p.*, m.full_name, pl.plan_name, pl.price
    FROM payments p 
    JOIN members m ON p.member_id = m.id 
    JOIN membership_plans pl ON p.plan_id = pl.id 
    ORDER BY p.id DESC
");

// Get total payments
$totalPayments = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM payments")->fetch_assoc()['total'];

// Get all members for dropdown
$members = $conn->query("SELECT * FROM members ORDER BY full_name");

// Get all plans for dropdown
    $plans = $conn->query("SELECT * FROM membership_plans ORDER BY duration");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments - Gym Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #ff6600;
            --secondary-color: #1a1a1a;
        }
        .sidebar {
            min-height: 100vh;
            background: var(--secondary-color);
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,0.7);
            padding: 15px 20px;
            border-left: 3px solid transparent;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: rgba(255,255,255,0.1);
            color: white;
            border-left-color: var(--primary-color);
        }
        .sidebar .nav-link i {
            width: 25px;
        }
        .btn-primary {
            background: var(--primary-color);
            border-color: var(--primary-color);
        }
        .btn-primary:hover {
            background: #e55c00;
            border-color: #e55c00;
        }
        .stat-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse show">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4">
                        <i class="fas fa-dumbbell fa-2x text-white"></i>
                        <h5 class="text-white mt-2">Gym Manager</h5>
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="../dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../members/members_list.php">
                                <i class="fas fa-users"></i> Members
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../plans/plans.php">
                                <i class="fas fa-tags"></i> Memberships
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="payments.php">
                                <i class="fas fa-money-bill-wave"></i> Payments
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../auth/logout.php">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Payments</h1>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPaymentModal">
                        <i class="fas fa-plus"></i> Record Payment
                    </button>
                </div>

                <!-- Statistics -->
                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <div class="card stat-card p-3">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon me-3" style="background: linear-gradient(135deg, #ff6600, #e55c00); width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-money-bill-wave text-white"></i>
                                </div>
                                <div>
                                    <h6 class="text-muted mb-1">Total Payments</h6>
                                    <h3 class="mb-0"><?php echo number_format($totalPayments, 2); ?> DH</h3>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card stat-card p-3">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon me-3" style="background: linear-gradient(135deg, #ff6600, #e55c00); width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-receipt text-white"></i>
                                </div>
                                <div>
                                    <h6 class="text-muted mb-1">Total Transactions</h6>
                                    <h3 class="mb-0"><?php echo $payments->num_rows; ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payments Table -->
                <div class="card">
                    <div class="card-body">
                        <?php if ($payments->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Member Name</th>
                                            <th>Plan</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                            <th>Period</th>
                                            <th>Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($payment = $payments->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $payment['id']; ?></td>
                                                <td><?php echo $payment['full_name']; ?></td>
                                                <td><?php echo $payment['plan_name']; ?></td>
                                                <td class="text-success fw-bold"><?php echo number_format($payment['amount'], 2); ?> DH</td>
                                                <td>
                                                    <?php 
                                                    $badgeClass = match($payment['payment_status'] ?? 'pending') {
                                                        'pending' => 'warning',
                                                        'paid' => 'success',
                                                        'cancelled' => 'danger',
                                                        'expired' => 'secondary',
                                                        default => 'info'
                                                    };
                                                    echo '<span class="badge bg-' . $badgeClass . '">' . ucfirst($payment['payment_status'] ?? 'pending') . '</span>';
                                                    ?>
                                                </td>
                                                <td><?php echo ($payment['start_date'] ?? '') . ' - ' . ($payment['end_date'] ?? ''); ?></td>
                                                <td><?php echo $payment['payment_date'] ? date('M d, Y', strtotime($payment['payment_date'])) : 'N/A'; ?></td>
                                                <td>
                                                    <a href="payments.php?delete=<?php echo $payment['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-money-bill-wave fa-3x text-muted"></i>
                                <p class="mt-3 text-muted">No payments found</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Add Payment Modal -->
    <div class="modal fade" id="addPaymentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Record Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="add_payment" value="1">
                        <div class="mb-3">
                            <label class="form-label">Member</label>
                            <select name="member_id" class="form-select" id="paymentMember" required>
                                <option value="">Select a member</option>
                                <?php while ($member = $members->fetch_assoc()): ?>
                                    <option value="<?php echo $member['id']; ?>"><?php echo $member['full_name']; ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Membership Plan</label>
                            <select name="plan_id" class="form-select" id="paymentPlan" required>
                                <option value="">Select a plan</option>
                                <?php 
                                $plans->data_seek(0);
                                while ($plan = $plans->fetch_assoc()): ?>
                                    <option value="<?php echo $plan['id']; ?>" data-price="<?php echo $plan['price']; ?>">
                                        <?php echo $plan['plan_name']; ?> - <?php echo number_format($plan['price'], 2); ?> DH
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Amount (DH)</label>
                            <input type="number" name="amount" class="form-control" id="paymentAmount" step="0.01" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Date</label>
                            <input type="date" name="payment_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Payment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-fill amount when plan is selected
        document.getElementById('paymentPlan').addEventListener('change', function() {
            const price = this.options[this.selectedIndex].dataset.price;
            if (price) {
                document.getElementById('paymentAmount').value = price;
            }
        });
    </script>
</body>
</html>

