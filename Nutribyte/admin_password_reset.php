<?php
session_start();
require_once 'db.php';
requireAdmin(); // Only admin can access this page

$message = '';
$users = [];

// Fetch all users for selection
$stmt = $pdo->query("SELECT id, username, email FROM users ORDER BY username");
$users = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id_to_reset = $_POST['user_id'];
    $new_password = $_POST['new_password'];
    $confirm_new_password = $_POST['confirm_new_password'];

    if (empty($new_password) || empty($confirm_new_password)) {
        $message = '<div class="alert alert-danger">New password and confirmation are required.</div>';
    } elseif (strlen($new_password) < 8) {
        $message = '<div class="alert alert-danger">New password must be at least 8 characters long.</div>';
    } elseif ($new_password !== $confirm_new_password) {
        $message = '<div class="alert alert-danger">New passwords do not match.</div>';
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        if ($stmt->execute([$hashed_password, $user_id_to_reset])) {
            $message = '<div class="alert alert-success">Password for selected user reset successfully!</div>';
        } else {
            $message = '<div class="alert alert-danger">Failed to reset password. Please try again.</div>';
        }
    }
}

include 'includes/header.php';
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-danger text-white text-center">
                    <h3 class="mb-0"><i class="fas fa-user-lock me-2"></i>Admin: Reset User Password</h3>
                </div>
                <div class="card-body">
                    <?php echo $message; ?>
                    <form action="admin_password_reset.php" method="POST">
                        <div class="mb-3">
                            <label for="user_id" class="form-label"><i class="fas fa-user me-2"></i>Select User</label>
                            <select class="form-select" id="user_id" name="user_id" required>
                                <option value="">-- Select a user --</option>
                                <?php foreach ($users as $user): ?>
                                    <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['username']); ?> (<?php echo htmlspecialchars($user['email']); ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="new_password" class="form-label"><i class="fas fa-lock me-2"></i>New Password</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" required>
                        </div>
                        <div class="mb-3">
                            <label for="confirm_new_password" class="form-label"><i class="fas fa-lock me-2"></i>Confirm New Password</label>
                            <input type="password" class="form-control" id="confirm_new_password" name="confirm_new_password" required>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-danger btn-lg"><i class="fas fa-redo me-2"></i>Reset Password</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>