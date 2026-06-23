<?php
include '../config/database.php';
requireLogin();

// Check if member ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: members_list.php");
    exit();
}

$member_id = $_GET['id'];

// Get member details
$stmt = $conn->prepare("SELECT m.*, p.plan_name FROM members m LEFT JOIN membership_plans p ON m.membership_type = p.id WHERE m.id = ?");
$stmt->bind_param("i", $member_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: members_list.php");
    exit();
}

$member = $result->fetch_assoc();
$stmt->close();

$today = date('Y-m-d');
$isActive = strtotime($member['end_date']) >= strtotime($today);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Profile - Gym Management System</title>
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
        .profile-photo {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--primary-color);
        }
        .profile-photo-placeholder {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 4px solid var(--primary-color);
        }
        .status-active {
            color: #198754;
            font-weight: bold;
        }
        .status-expired {
            color: #dc3545;
            font-weight: bold;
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
                            <a class="nav-link" href="members_list.php">
                                <i class="fas fa-users"></i> Members
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../plans/plans.php">
                                <i class="fas fa-tags"></i> Memberships
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../payments/payments.php">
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
                    <h1 class="h2">Member Profile</h1>
                    <a href="members_list.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Members
                    </a>
                </div>

                <div class="row">
                    <!-- Member Details -->
                    <div class="col-md-4">
                        <div class="card mb-4">
                            <div class="card-body text-center">
                                <?php if ($member['photo'] && file_exists('../' . $member['photo'])): ?>
                                    <img src="../<?php echo $member['photo']; ?>" alt="Photo" class="profile-photo mb-3">
                                <?php else: ?>
                                    <div class="profile-photo-placeholder mb-3">
                                        <i class="fas fa-user text-muted fa-4x"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <h3><?php echo $member['full_name']; ?></h3>
                                <p class="text-muted"><?php echo $member['plan_name'] ?? 'No Plan'; ?></p>
                                
                                <?php if ($isActive): ?>
                                    <span class="badge bg-success fs-6">Active Membership</span>
                                <?php else: ?>
                                    <span class="badge bg-danger fs-6">Expired Membership</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Member Information -->
                    <div class="col-md-8">
                        <div class="card mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="fas fa-info-circle text-primary"></i> Member Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label text-muted">Member ID</label>
                                        <p class="fw-bold">#<?php echo $member['id']; ?></p>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label text-muted">Full Name</label>
                                        <p class="fw-bold"><?php echo $member['full_name']; ?></p>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label text-muted">Phone</label>
                                        <p class="fw-bold"><?php echo $member['phone']; ?></p>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label text-muted">Email</label>
                                        <p class="fw-bold"><?php echo $member['email']; ?></p>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label text-muted">Membership Plan</label>
                                        <p class="fw-bold"><?php echo $member['plan_name'] ?? '-'; ?></p>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label text-muted">Membership Status</label>
                                        <p>
                                            <?php if ($isActive): ?>
                                                <span class="status-active"><i class="fas fa-check-circle"></i> Active</span>
                                            <?php else: ?>
                                                <span class="status-expired"><i class="fas fa-times-circle"></i> Expired</span>
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label text-muted">Start Date</label>
                                        <p class="fw-bold"><?php echo date('M d, Y', strtotime($member['start_date'])); ?></p>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label text-muted">End Date</label>
                                        <p class="fw-bold"><?php echo date('M d, Y', strtotime($member['end_date'])); ?></p>
                                        <?php 
                                            $daysLeft = ceil((strtotime($member['end_date']) - strtotime($today)) / (60 * 60 * 24));
                                            if ($isActive && $daysLeft <= 30): 
                                        ?>
                                            <span class="badge bg-warning"><?php echo $daysLeft; ?> days remaining</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label text-muted">Member Since</label>
                                        <p class="fw-bold"><?php echo date('M d, Y', strtotime($member['created_at'])); ?></p>
                                    </div>
                                </div>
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

