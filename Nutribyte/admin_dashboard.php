<?php
session_start();
require_once 'db.php';
requireAdmin(); // Only admin can access this page

$message = '';

// Handle single user deletion
if (isset($_GET['delete_user']) && is_numeric($_GET['delete_user'])) {
    $user_id_to_delete = $_GET['delete_user'];
    if ($user_id_to_delete != $_SESSION['user_id']) { // Prevent admin from deleting themselves
        try {
            $pdo->beginTransaction();
            // Delete related food entries
            $stmt = $pdo->prepare("DELETE FROM food_entries WHERE user_id = ?");
            $stmt->execute([$user_id_to_delete]);
            // Delete related nutrition goals
            $stmt = $pdo->prepare("DELETE FROM nutrition_goals WHERE user_id = ?");
            $stmt->execute([$user_id_to_delete]);
            // Delete the user
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$user_id_to_delete]);
            $pdo->commit();
            $message = '<div class="alert alert-success">User and all associated data deleted successfully!</div>';
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log("User Delete Error: " . $e->getMessage(), 3, 'error.log');
            $message = '<div class="alert alert-danger">Error deleting user: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    } else {
        $message = '<div class="alert alert-danger">You cannot delete your own admin account.</div>';
    }
}

// Handle bulk user deletion
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_users'])) {
    $user_ids = $_POST['user_ids'] ?? [];
    if (!empty($user_ids) && !in_array($_SESSION['user_id'], $user_ids)) {
        try {
            $pdo->beginTransaction();
            foreach ($user_ids as $user_id) {
                // Delete related food entries
                $stmt = $pdo->prepare("DELETE FROM food_entries WHERE user_id = ?");
                $stmt->execute([$user_id]);
                // Delete related nutrition goals
                $stmt = $pdo->prepare("DELETE FROM nutrition_goals WHERE user_id = ?");
                $stmt->execute([$user_id]);
                // Delete the user
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
            }
            $pdo->commit();
            $message = '<div class="alert alert-success">Selected users and their data deleted successfully!</div>';
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log("Bulk User Delete Error: " . $e->getMessage(), 3, 'error.log');
            $message = '<div class="alert alert-danger">Error deleting users: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    } else {
        $message = '<div class="alert alert-danger">Invalid selection or you cannot delete your own account.</div>';
    }
}

// Fetch all users
try {
    $stmt = $pdo->query("SELECT id, username, email, role, created_at FROM users ORDER BY created_at DESC");
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Users Query Error: " . $e->getMessage(), 3, 'error.log');
    $message = '<div class="alert alert-danger">Error fetching users: ' . htmlspecialchars($e->getMessage()) . '</div>';
}

// Fetch total food items in database
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM food_database");
    $total_food_items = $stmt->fetchColumn();
} catch (PDOException $e) {
    error_log("Food Items Count Error: " . $e->getMessage(), 3, 'error.log');
    $total_food_items = 0;
    $message .= '<div class="alert alert-danger">Error fetching food items count: ' . htmlspecialchars($e->getMessage()) . '</div>';
}

// Fetch total food entries logged by all users
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM food_entries");
    $total_food_entries = $stmt->fetchColumn();
} catch (PDOException $e) {
    error_log("Food Entries Count Error: " . $e->getMessage(), 3, 'error.log');
    $total_food_entries = 0;
    $message .= '<div class="alert alert-danger">Error fetching food entries count: ' . htmlspecialchars($e->getMessage()) . '</div>';
}

// Fetch total registered users
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $total_users = $stmt->fetchColumn();
} catch (PDOException $e) {
    error_log("Users Count Error: " . $e->getMessage(), 3, 'error.log');
    $total_users = 0;
    $message .= '<div class="alert alert-danger">Error fetching users count: ' . htmlspecialchars($e->getMessage()) . '</div>';
}

include 'includes/header.php';
?>

<div class="container mt-4">
    <div class="row mb-4">
        <div class="col-12">
            <div class="card bg-gradient-success text-white">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h2 class="mb-1">Admin Dashboard</h2>
                            <p class="mb-0 text-white opacity-100">Manage users, food database, and system statistics</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <i class="fas fa-user-shield fa-4x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-dismissible fade show" role="alert">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- System Statistics -->
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>System Overview</h5>
                </div>
                <div class="card-body text-center">
                    <div class="mb-3">
                        <h1 class="display-4 text-primary"><?php echo $total_users; ?></h1>
                        <p class="lead text-muted">Registered Users</p>
                    </div>
                    <div class="mb-3">
                        <h1 class="display-4 text-success"><?php echo $total_food_items; ?></h1>
                        <p class="lead text-muted">Food Items in Database</p>
                    </div>
                    <div>
                        <h1 class="display-4 text-info"><?php echo $total_food_entries; ?></h1>
                        <p class="lead text-muted">Total Food Entries Logged</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- User Management -->
        <div class="col-md-8 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="fas fa-users-cog me-2"></i>User Management</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="mb-0">All Registered Users</h6>
                            <div>
                                <button type="submit" name="delete_users" class="btn btn-sm btn-danger me-2" onclick="return confirm('Are you sure you want to delete selected users and all their data? This cannot be undone!')">
                                    <i class="fas fa-trash me-1"></i>Delete Selected
                                </button>
                                <a href="admin_password_reset.php" class="btn btn-sm btn-warning">
                                    <i class="fas fa-redo me-1"></i>Reset User Password
                                </a>
                            </div>
                        </div>
                        <?php if (empty($users)): ?>
                            <div class="text-center text-muted py-4">
                                <i class="fas fa-user-slash fa-3x mb-3"></i>
                                <p>No users registered yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover table-striped">
                                    <thead class="table-light">
                                        <tr>
                                            <th><input type="checkbox" id="select-all-users"></th>
                                            <th>ID</th>
                                            <th>Username</th>
                                            <th>Email</th>
                                            <th>Role</th>
                                            <th>Registered On</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($users as $user): ?>
                                            <tr>
                                                <td>
                                                    <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                                                        <input type="checkbox" name="user_ids[]" value="<?php echo $user['id']; ?>" class="user-checkbox">
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo $user['id']; ?></td>
                                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                                <td><span class="badge bg-<?php echo ($user['role'] === 'admin' ? 'danger' : 'primary'); ?>"><?php echo htmlspecialchars($user['role']); ?></span></td>
                                                <td><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td>
                                                <td>
                                                    <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                                                        <a href="?delete_user=<?php echo $user['id']; ?>" 
                                                           class="btn btn-sm btn-outline-danger"
                                                           onclick="return confirm('Are you sure you want to delete <?php echo htmlspecialchars($user['username']); ?> and all their data? This cannot be undone!')">
                                                            <i class="fas fa-trash"></i> Delete
                                                        </a>
                                                    <?php else: ?>
                                                        <button class="btn btn-sm btn-outline-secondary" disabled>Self</button>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Food Database Management Link -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-body text-center">
                    <h4 class="mb-3">
                        <i class="fas fa-carrot me-2 text-warning"></i>Manage Food Database
                    </h4>
                    <p class="text-muted">Add, edit, or delete food items in the central nutrition database.</p>
                    <a href="manage_foods.php" class="btn btn-warning btn-lg">
                        <i class="fas fa-edit me-2"></i>Go to Food Management
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Select all users checkbox
    document.getElementById('select-all-users').addEventListener('change', function() {
        document.querySelectorAll('.user-checkbox').forEach(checkbox => {
            checkbox.checked = this.checked;
        });
    });
</script>

<?php include 'includes/footer.php'; ?>