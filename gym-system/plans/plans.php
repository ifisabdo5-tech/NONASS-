<?php
include '../config/database.php';
requireLogin();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_plan'])) {
        $plan_name = $_POST['plan_name'];
        $price = $_POST['price'];
        $duration = $_POST['duration'];
        $description = $_POST['description'];
        
        $stmt = $conn->prepare("INSERT INTO membership_plans (plan_name, price, duration, description) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("sdis", $plan_name, $price, $duration, $description);
        $stmt->execute();
        $stmt->close();
    } elseif (isset($_POST['update_plan'])) {
        $id = $_POST['id'];
        $plan_name = $_POST['plan_name'];
        $price = $_POST['price'];
        $duration = $_POST['duration'];
        $description = $_POST['description'];
        
        $stmt = $conn->prepare("UPDATE membership_plans SET plan_name = ?, price = ?, duration = ?, description = ? WHERE id = ?");
        $stmt->bind_param("sdisi", $plan_name, $price, $duration, $description, $id);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: plans.php");
    exit();
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM membership_plans WHERE id = $id");
    header("Location: plans.php");
    exit();
}

// Get all plans
$plans = $conn->query("SELECT * FROM membership_plans ORDER BY duration");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Membership Plans - Gym Management System</title>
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
        .plan-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .plan-card:hover {
            transform: translateY(-5px);
        }
        .plan-header {
            background: linear-gradient(135deg, var(--primary-color), #e55c00);
            color: white;
            border-radius: 10px 10px 0 0;
            padding: 25px;
            text-align: center;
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
                            <a class="nav-link active" href="plans.php">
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
                    <h1 class="h2">Membership Plans</h1>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPlanModal">
                        <i class="fas fa-plus"></i> Add Plan
                    </button>
                </div>

                <!-- Plans Grid -->
                <div class="row g-4">
                    <?php while ($plan = $plans->fetch_assoc()): ?>
                        <div class="col-md-6 col-lg-3">
                            <div class="plan-card">
                                <div class="plan-header">
                                    <h4><?php echo $plan['plan_name']; ?></h4>
                                    <p class="mb-0"><?php echo $plan['duration']; ?> month<?php echo $plan['duration'] > 1 ? 's' : ''; ?></p>
                                </div>
                                <div class="card-body text-center">
                                    <h2 class="text-primary mb-3"><?php echo number_format($plan['price'], 2); ?> <small class="text-muted">DH</small></h2>
                                    <p class="text-muted"><?php echo $plan['description']; ?></p>
                                    
                                    <div class="d-flex justify-content-center gap-2 mt-3">
                                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editPlanModal<?php echo $plan['id']; ?>">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <a href="plans.php?delete=<?php echo $plan['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Edit Modal -->
                        <div class="modal fade" id="editPlanModal<?php echo $plan['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Edit Plan</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST">
                                        <div class="modal-body">
                                            <input type="hidden" name="update_plan" value="1">
                                            <input type="hidden" name="id" value="<?php echo $plan['id']; ?>">
                                            <div class="mb-3">
                                                <label class="form-label">Plan Name</label>
                                                <input type="text" name="plan_name" class="form-control" value="<?php echo $plan['plan_name']; ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Duration (months)</label>
                                                <input type="number" name="duration" class="form-control" value="<?php echo $plan['duration']; ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Price (DH)</label>
                                                <input type="number" name="price" class="form-control" value="<?php echo $plan['price']; ?>" step="0.01" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Description</label>
                                                <textarea name="description" class="form-control"><?php echo $plan['description']; ?></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary">Save Changes</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </main>
        </div>
    </div>

    <!-- Add Plan Modal -->
    <div class="modal fade" id="addPlanModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Plan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="add_plan" value="1">
                        <div class="mb-3">
                            <label class="form-label">Plan Name</label>
                            <input type="text" name="plan_name" class="form-control" placeholder="e.g., Monthly, 3 Months" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Duration (months)</label>
                            <input type="number" name="duration" class="form-control" placeholder="e.g., 1, 3, 6, 12" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Price (DH)</label>
                            <input type="number" name="price" class="form-control" placeholder="e.g., 500" step="0.01" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" placeholder="Optional description"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Plan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

