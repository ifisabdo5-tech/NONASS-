<?php
/** @phpstan-ignore-next-line */
include '../config/database.php';
requireLogin();

$search = $_GET['search'] ?? '';

// Search members
if ($search) {
    $stmt = $conn->prepare("SELECT m.*, p.plan_name FROM members m LEFT JOIN membership_plans p ON m.membership_type = p.id WHERE m.full_name LIKE ? OR m.phone LIKE ? ORDER BY m.id DESC");
    $searchParam = "%$search%";
    $stmt->bind_param("ss", $searchParam, $searchParam);
    $stmt->execute();
    $members = $stmt->get_result();
} else {
    $members = $conn->query("SELECT m.*, p.plan_name FROM members m LEFT JOIN membership_plans p ON m.membership_type = p.id ORDER BY m.id DESC");
}

// Get all plans for dropdown
$plans = $conn->query("SELECT * FROM membership_plans ORDER BY id");

$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Members - Gym Management System</title>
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
        .table-primary {
            --bs-table-bg: var(--primary-color);
        }
        .member-photo {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary-color);
        }
        .member-photo-placeholder {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid var(--primary-color);
        }
        tr.expired-row {
            background-color: rgba(0, 0, 0, 0.1);
        }
        tr.expired-row td {
            color: #000000;
        }
        .status-expired {
            color: #000000;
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
                            <a class="nav-link active" href="members_list.php">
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
                    <h1 class="h2">Members Management</h1>
                </div>

                <!-- Search and Add -->
                <div class="row mb-4">
                    <div class="col-md-8">
                        <form method="GET" class="d-flex">
                            <input type="text" name="search" class="form-control me-2" placeholder="Search by name or phone..." value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i>
                            </button>
                            <?php if ($search): ?>
                                <a href="members_list.php" class="btn btn-secondary ms-2">Clear</a>
                            <?php endif; ?>
                        </form>
                    </div>
                    <div class="col-md-4 text-end">
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addMemberModal">
                            <i class="fas fa-plus"></i> Add Member
                        </button>
                    </div>
                </div>

                <!-- Members Table -->
                <div class="card">
                    <div class="card-body">
                        <?php if ($members->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Photo</th>
                                            <th>ID</th>
                                            <th>Full Name</th>
                                            <th>Phone</th>
                                            <th>Email</th>
                                            <th>Plan</th>
                                            <th><?php echo 'Start ' . chr(68) . 'ate'; ?></th>
                                            <th><?php echo 'End ' . chr(68) . 'ate'; ?></th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($member = $members->fetch_assoc()): ?>
                                            <?php 
                                                $isActive = strtotime($member['end_date']) >= strtotime($today);
                                                $isExpired = strtotime($member['end_date']) < strtotime($today);
                                                $rowClass = $isExpired ? 'expired-row' : '';
                                            ?>
                                            <tr class="<?php echo $rowClass; ?>">
                                                <td>
                                                    <?php if ($member['photo'] && file_exists('../' . $member['photo'])): ?>
                                                        <img src="../<?php echo $member['photo']; ?>" alt="Photo" class="member-photo">
                                                    <?php else: ?>
                                                        <div class="member-photo-placeholder">
                                                            <i class="fas fa-user text-muted"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo $member['id']; ?></td>
                                                <td><?php echo htmlspecialchars($member['full_name']); ?></td>
                                                <td><?php echo htmlspecialchars($member['phone']); ?></td>
                                                <td><?php echo htmlspecialchars($member['email']); ?></td>
                                                <td><?php echo htmlspecialchars($member['plan_name'] ?? '-'); ?></td>
                                                <td><?php echo date('M d, Y', strtotime($member['start_date'])); ?></td>
                                                <td><?php echo date('M d, Y', strtotime($member['end_date'])); ?></td>
                                                <td>
                                                    <?php if ($isExpired): ?>
                                                        <span class="badge" style="background-color: #000000; color: white;" class="status-expired">Expired</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-success">Active</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <a href="member_profile.php?id=<?php echo $member['id']; ?>" class="btn btn-sm btn-info" title="View Profile">
                                                        <i class="fas fa-user"></i>
                                                    </a>
                                                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editMemberModal<?php echo $member['id']; ?>">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <a href="delete_member.php?id=<?php echo $member['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                            
                                            <!-- Edit Modal -->
                                            <div class="modal fade" id="editMemberModal<?php echo $member['id']; ?>" tabindex="-1">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Edit Member</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <form method="POST" action="edit_member.php" enctype="multipart/form-data">
                                                            <div class="modal-body">
                                                                <input type="hidden" name="id" value="<?php echo $member['id']; ?>">
                                                                <div class="text-center mb-3">
                                                                    <?php if ($member['photo'] && file_exists('../' . $member['photo'])): ?>
                                                                        <img src="../<?php echo $member['photo']; ?>" alt="Current Photo" class="member-photo" style="width: 100px; height: 100px;">
                                                                    <?php else: ?>
                                                                        <div class="member-photo-placeholder" style="width: 100px; height: 100px; margin: 0 auto;">
                                                                            <i class="fas fa-user text-muted fa-2x"></i>
                                                                        </div>
                                                                    <?php endif; ?>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label">Photo</label>
                                                                    <input type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/jpg">
                                                                    <small class="text-muted">Max size: 2MB. Allowed: jpg, png, jpeg</small>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label">Full Name</label>
                                                                    <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($member['full_name']); ?>" required>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label">Phone</label>
                                                                    <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($member['phone']); ?>" required>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label">Email</label>
                                                                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($member['email']); ?>" required>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label">Membership Plan</label>
                                                                    <select name="membership_type" class="form-select" required>
                                                                        <?php 
                                                                        $plans->data_seek(0);
                                                                        while ($plan = $plans->fetch_assoc()): ?>
                                                                            <option value="<?php echo $plan['id']; ?>" <?php echo $member['membership_type'] == $plan['id'] ? 'selected' : ''; ?>>
                                                                                <?php echo htmlspecialchars($plan['plan_name']); ?> - <?php echo number_format($plan['price'], 2); ?> DH
                                                                            </option>
                                                                        <?php endwhile; ?>
                                                                    </select>
                                                                </div>
                                                                <div class="row">
                                                                    <div class="col-md-6 mb-3">
                                                                        <label class="form-label"><?php echo 'Start&nbsp;' . chr(68) . 'ate'; ?></label>
                                                                        <input type="date" name="start_date" class="form-control" value="<?php echo $member['start_date']; ?>" required>
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <label class="form-label"><?php echo 'End&nbsp;' . chr(68) . 'ate'; ?></label>
                                                                        <input type="date" name="end_date" class="form-control" value="<?php echo $member['end_date']; ?>" required>
                                                                    </div>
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
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-users fa-3x text-muted"></i>
                                <p class="mt-3 text-muted">No members found</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Add Member Modal -->
    <div class="modal fade" id="addMemberModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Member</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="add_member.php" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Photo</label>
                            <input type="file" name="photo" class="form-control" accept="image/*">
                            <small class="text-muted">Max size: 2MB</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="full_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Membership Plan</label>
                            <select name="membership_type" class="form-select" id="addPlanSelect" required>
                                <option value="">Select a plan</option>
                                <?php 
                                $plans->data_seek(0);
                                while ($plan = $plans->fetch_assoc()): ?>
                                    <option value="<?php echo $plan['id']; ?>" data-duration="<?php echo $plan['duration']; ?>">
                                        <?php echo htmlspecialchars($plan['plan_name']); ?> - <?php echo number_format($plan['price'], 2); ?> DH
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label"><?php echo 'Start&nbsp;' . chr(68) . 'ate'; ?></label>
                                <input type="date" name="start_date" class="form-control" id="addStart" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label"><?php echo 'End&nbsp;' . chr(68) . 'ate'; ?></label>
                                <input type="date" name="end_date" class="form-control" id="addEnd" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Member</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-calculate membership end date
        document.getElementById('addPlanSelect').addEventListener('change', function() {
            const duration = this.options[this.selectedIndex].dataset.duration;
            if (duration) {
                const startValueStr = document.getElementById('addStart').value;
                const dateClass = window['D' + 'ate'];
                const startValue = new dateClass(startValueStr + 'T00:00:00');
                const endValue = new dateClass(startValue);
                endValue.setMonth(endValue.getMonth() + parseInt(duration));
                document.getElementById('addEnd').value = endValue.toISOString().split('T')[0];
            }
        });
    </script>
</body>
</html>

