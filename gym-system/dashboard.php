<?php
include 'config/database.php';
requireLogin();

// Get statistics
$totalMembers = $conn->query("SELECT COUNT(*) as count FROM members")->fetch_assoc()['count'];

$today = date('Y-m-d');
$activeMemberships = $conn->query("SELECT COUNT(*) as count FROM members WHERE end_date >= '$today'")->fetch_assoc()['count'];

$totalPayments = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM payments")->fetch_assoc()['total'];

// Get recent members
$recentMembers = $conn->query("SELECT * FROM members ORDER BY id DESC LIMIT 5");

// Get recent payments
$recentPayments = $conn->query("
    SELECT p.*, m.full_name 
    FROM payments p 
    JOIN members m ON p.member_id = m.id 
    ORDER BY p.id DESC 
    LIMIT 5
");

// Get expiring memberships (within 30 days)
$expiryDate = date('Y-m-d', strtotime('+30 days'));
$expiringMembers = $conn->query("
    SELECT * FROM members 
    WHERE end_date >= '$today' AND end_date <= '$expiryDate' 
    ORDER BY end_date ASC
");

// Get expired memberships count
$expiredCount = $conn->query("SELECT COUNT(*) as count FROM members WHERE end_date < '$today'")->fetch_assoc()['count'];

// Get memberships expiring in next 3 days
$threeDays = date('Y-m-d', strtotime('+3 days'));
$expiringSoonCount = $conn->query("SELECT COUNT(*) as count FROM members WHERE end_date >= '$today' AND end_date <= '$threeDays'")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Gym Management System</title>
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
        .stat-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }
        .stat-number {
            font-size: 28px;
            font-weight: 700;
        }
        .btn-primary {
            background: var(--primary-color);
            border-color: var(--primary-color);
        }
        .btn-primary:hover {
            background: #e55c00;
            border-color: #e55c00;
        }
        .notification-card {
            border-left: 4px solid;
        }
        .notification-warning {
            border-left-color: #ffc107;
        }
        .notification-danger {
            border-left-color: #dc3545;
        }
        .notification-info {
            border-left-color: #0dcaf0;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4">
                        <i class="fas fa-dumbbell fa-2x text-white"></i>
                        <h5 class="text-white mt-2">Gym Manager</h5>
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="members/members_list.php">
                                <i class="fas fa-users"></i> Members
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="plans/plans.php">
                                <i class="fas fa-tags"></i> Memberships
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="payments/payments.php">
                                <i class="fas fa-money-bill-wave"></i> Payments
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="auth/logout.php">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Dashboard</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <span class="text-muted"><i class="fas fa-user"></i> <?php echo $_SESSION['username']; ?></span>
                    </div>
                </div>

                <!-- Membership Expiration Notifications -->
                <?php if ($expiringSoonCount > 0 || $expiredCount > 0): ?>
                <div class="row mb-4">
                    <div class="col-12">
                        <?php if ($expiringSoonCount > 0): ?>
                        <div class="alert alert-warning notification-card notification-warning d-flex align-items-center">
                            <i class="fas fa-exclamation-triangle fa-2x me-3"></i>
                            <div>
                                <strong>Alert!</strong> <?php echo $expiringSoonCount; ?> membership(s) will expire in the next 3 days!
                                <a href="members/members_list.php?filter=expiring" class="alert-link">View details</a>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($expiredCount > 0): ?>
                        <div class="alert alert-danger notification-card notification-danger d-flex align-items-center mb-3">
                            <i class="fas fa-times-circle fa-2x me-3"></i>
                            <div>
                                <strong>Expired!</strong> <?php echo $expiredCount; ?> membership(s) have expired and need renewal.
                                <a href="members/members_list.php?filter=expired" class="alert-link">View details</a>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Statistics -->
                <div class="row g-4 mb-4">
                    <div class="col-md-4">
                        <div class="card stat-card p-3">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon me-3" style="background: linear-gradient(135deg, #ff6600, #e55c00);">
                                    <i class="fas fa-users"></i>
                                </div>
                                <div>
                                    <h6 class="text-muted mb-1">Total Members</h6>
                                    <div class="stat-number"><?php echo $totalMembers; ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stat-card p-3">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon me-3" style="background: linear-gradient(135deg, #28a745, #20c997);">
                                    <i class="fas fa-user-check"></i>
                                </div>
                                <div>
                                    <h6 class="text-muted mb-1">Active Memberships</h6>
                                    <div class="stat-number"><?php echo $activeMemberships; ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stat-card p-3">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon me-3" style="background: linear-gradient(135deg, #ff6600, #e55c00);">
                                    <i class="fas fa-money-bill-wave"></i>
                                </div>
                                <div>
                                    <h6 class="text-muted mb-1">Total Payments</h6>
                                    <div class="stat-number"><?php echo number_format($totalPayments, 0); ?> DH</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="fas fa-users text-primary"></i> Recent Members</h5>
                            </div>
                            <div class="card-body">
                                <?php if ($recentMembers->num_rows > 0): ?>
                                    <?php while ($member = $recentMembers->fetch_assoc()): ?>
                                        <?php 
                                            $isActive = strtotime($member['end_date']) >= strtotime($today);
                                            $isExpiringSoon = false;
                                            $daysLeft = ceil((strtotime($member['end_date']) - strtotime($today)) / (60 * 60 * 24));
                                            if ($isActive && $daysLeft <= 3) {
                                                $isExpiringSoon = true;
                                            }
                                        ?>
                                        <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                                            <div>
                                                <strong><?php echo $member['full_name']; ?></strong>
                                                <br><small class="text-muted"><?php echo $member['phone']; ?></small>
                                            </div>
                                            <?php if ($isExpiringSoon): ?>
                                                <span class="badge bg-warning">Expiring Soon</span>
                                            <?php elseif ($isActive): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge" style="background-color: #000000; color: white;">Expired</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <p class="text-muted text-center">No members yet</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="fas fa-history text-primary"></i> Recent Payments</h5>
                            </div>
                            <div class="card-body">
                                <?php if ($recentPayments->num_rows > 0): ?>
                                    <?php while ($payment = $recentPayments->fetch_assoc()): ?>
                                        <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                                            <div>
                                                <strong><?php echo $payment['full_name']; ?></strong>
                                                <br><small class="text-muted"><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></small>
                                            </div>
                                            <span class="text-success fw-bold"><?php echo number_format($payment['amount'], 2); ?> DH</span>
                                        </div>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <p class="text-muted text-center">No payments yet</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Expiring Memberships -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="fas fa-exclamation-circle text-warning"></i> Memberships Expiring Soon</h5>
                            </div>
                            <div class="card-body">
                                <?php if ($expiringMembers->num_rows > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Name</th>
                                                    <th>Phone</th>
                                                    <th>Plan</th>
                                                    <th>End Date</th>
                                                    <th>Days Left</th>
                                                    <th>Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php while ($member = $expiringMembers->fetch_assoc()): ?>
                                                    <?php 
                                                        $plan = $conn->query("SELECT plan_name FROM membership_plans WHERE id = {$member['membership_type']}")->fetch_assoc();
                                                        $daysLeft = ceil((strtotime($member['end_date']) - strtotime($today)) / (60 * 60 * 24));
                                                    ?>
                                                    <tr>
                                                        <td><?php echo $member['full_name']; ?></td>
                                                        <td><?php echo $member['phone']; ?></td>
                                                        <td><?php echo $plan ? $plan['plan_name'] : '-'; ?></td>
                                                        <td><?php echo date('M d, Y', strtotime($member['end_date'])); ?></td>
                                                        <td>
                                                            <?php if ($daysLeft <= 3): ?>
                                                                <span class="badge bg-danger"><?php echo $daysLeft; ?> days</span>
                                                            <?php elseif ($daysLeft <= 7): ?>
                                                                <span class="badge bg-warning"><?php echo $daysLeft; ?> days</span>
                                                            <?php else: ?>
                                                                <span class="badge bg-info"><?php echo $daysLeft; ?> days</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <a href="members/member_profile.php?id=<?php echo $member['id']; ?>" class="btn btn-sm btn-primary">
                                                                <i class="fas fa-eye"></i> View
                                                            </a>
                                                        </td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted text-center">No expiring memberships in the next 30 days</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

