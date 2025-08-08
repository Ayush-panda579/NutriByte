<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$is_admin = isAdmin();
$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_new_password = $_POST['confirm_new_password'];
    
    // Fetch current hashed password from DB
    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    $stmt->close();

    if (!$user || !password_verify($current_password, $user['password_hash'])) {
        $message = '<div class="alert alert-danger">Current password is incorrect.</div>';
    } elseif (strlen($new_password) < 8) {
        $message = '<div class="alert alert-danger">New password must be at least 8 characters long.</div>';
    } elseif ($new_password !== $confirm_new_password) {
        $message = '<div class="alert alert-danger">New passwords do not match.</div>';
    } else {
        // Hash the new password
        $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

        // Update password in DB
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        if ($stmt->execute([$new_hashed_password, $user_id])) {
            $message = '<div class="alert alert-success">Password changed successfully!</div>';
            // Log the activity
            $action = "password_change";
            $description = "User " . $_SESSION['username'] . " changed their password.";
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
            $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
            $log_stmt->execute([$user_id, $action, $description, $ip_address]);
            $log_stmt->close();
        } else {
            $message = '<div class="alert alert-danger">Failed to change password. Please try again.</div>';
        }
        $stmt->close();
    }
}

include 'includes/header.php';
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <!-- Header Card -->
            <div class="card bg-gradient-primary text-white mb-4">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h2 class="mb-1"><i class="fas fa-key me-2"></i>Change Password</h2>
                            <p class="mb-0 opacity-75">Update your account password for security</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <i class="fas fa-shield-alt fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Password Change Form -->
            <div class="card shadow-lg">
                <div class="card-header bg-warning text-dark">
                    <h4 class="mb-0">
                        <i class="fas fa-lock me-2"></i>Security Settings
                        <?php if ($is_admin): ?>
                            <span class="badge bg-danger ms-2">Admin Account</span>
                        <?php endif; ?>
                    </h4>
                </div>
                <div class="card-body p-4">
                    <?php echo $message; ?>
                    
                    <!-- Account Info -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <i class="fas fa-user-circle fa-3x text-primary mb-2"></i>
                                    <h5 class="mb-1"><?php echo htmlspecialchars($username); ?></h5>
                                    <small class="text-muted">
                                        <?php echo $is_admin ? 'Administrator' : 'User'; ?> Account
                                    </small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6 class="card-title"><i class="fas fa-info-circle me-2"></i>Password Requirements</h6>
                                    <ul class="list-unstyled mb-0 small">
                                        <li><i class="fas fa-check text-success me-2"></i>At least 8 characters long</li>
                                        <li><i class="fas fa-check text-success me-2"></i>Different from current password</li>
                                        <li><i class="fas fa-check text-success me-2"></i>Mix of letters and numbers recommended</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <form method="POST" action="" id="password-form">
                        <div class="mb-3">
                            <label for="current_password" class="form-label">
                                <i class="fas fa-lock me-2"></i>Current Password
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-key"></i></span>
                                <input type="password" class="form-control" id="current_password" 
                                       name="current_password" required>
                                <button class="btn btn-outline-secondary" type="button" 
                                        onclick="togglePassword('current_password', this)">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="new_password" class="form-label">
                                <i class="fas fa-plus-circle me-2"></i>New Password
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" id="new_password" 
                                       name="new_password" minlength="8" required>
                                <button class="btn btn-outline-secondary" type="button" 
                                        onclick="togglePassword('new_password', this)">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="form-text">
                                <div id="password-strength" class="mt-2"></div>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="confirm_new_password" class="form-label">
                                <i class="fas fa-check-double me-2"></i>Confirm New Password
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" id="confirm_new_password" 
                                       name="confirm_new_password" minlength="8" required>
                                <button class="btn btn-outline-secondary" type="button" 
                                        onclick="togglePassword('confirm_new_password', this)">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div id="password-match" class="form-text mt-2"></div>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg" id="submit-btn">
                                <i class="fas fa-save me-2"></i>Change Password
                            </button>
                            <a href="<?php echo $is_admin ? 'admin_dashboard.php' : 'user_dashboard.php'; ?>" 
                               class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Security Tips -->
            <div class="card shadow-sm mt-4">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="fas fa-shield-alt me-2"></i>Security Tips</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="tip-item mb-3">
                                <h6 class="text-success"><i class="fas fa-check-circle me-1"></i>Strong Passwords</h6>
                                <p class="small text-muted">Use a combination of uppercase, lowercase, numbers, and symbols.</p>
                            </div>
                            
                            <div class="tip-item mb-3">
                                <h6 class="text-warning"><i class="fas fa-clock me-1"></i>Regular Updates</h6>
                                <p class="small text-muted">Change your password regularly, especially if you suspect it's been compromised.</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="tip-item mb-3">
                                <h6 class="text-primary"><i class="fas fa-user-secret me-1"></i>Keep it Private</h6>
                                <p class="small text-muted">Never share your password with others or write it down in unsecure places.</p>
                            </div>
                            
                            <div class="tip-item">
                                <h6 class="text-danger"><i class="fas fa-exclamation-triangle me-1"></i>Unique Passwords</h6>
                                <p class="small text-muted">Use different passwords for different accounts to enhance security.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Password visibility toggle
function togglePassword(fieldId, button) {
    const field = document.getElementById(fieldId);
    const icon = button.querySelector('i');
    
    if (field.type === 'password') {
        field.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        field.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Password strength checker
document.getElementById('new_password').addEventListener('input', function() {
    const password = this.value;
    const strengthDiv = document.getElementById('password-strength');
    
    let strength = 0;
    let feedback = [];
    
    // Length check
    if (password.length >= 8) strength++;
    else feedback.push('At least 8 characters');
    
    // Uppercase check
    if (/[A-Z]/.test(password)) strength++;
    else feedback.push('One uppercase letter');
    
    // Lowercase check
    if (/[a-z]/.test(password)) strength++;
    else feedback.push('One lowercase letter');
    
    // Number check
    if (/\d/.test(password)) strength++;
    else feedback.push('One number');
    
    // Special character check
    if (/[!@#$%^&*(),.?":{}|<>]/.test(password)) strength++;
    else feedback.push('One special character');
    
    // Display strength
    let strengthText = '';
    let strengthClass = '';
    
    if (password.length === 0) {
        strengthDiv.innerHTML = '';
        return;
    }
    
    switch (strength) {
        case 0:
        case 1:
            strengthText = 'Very Weak';
            strengthClass = 'text-danger';
            break;
        case 2:
            strengthText = 'Weak';
            strengthClass = 'text-warning';
            break;
        case 3:
            strengthText = 'Fair';
            strengthClass = 'text-info';
            break;
        case 4:
            strengthText = 'Good';
            strengthClass = 'text-success';
            break;
        case 5:
            strengthText = 'Strong';
            strengthClass = 'text-success fw-bold';
            break;
    }
    
    const progressWidth = (strength / 5) * 100;
    const progressClass = strength <= 1 ? 'bg-danger' : strength <= 2 ? 'bg-warning' : strength <= 3 ? 'bg-info' : 'bg-success';
    
    strengthDiv.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-1">
            <small class="${strengthClass}">Password Strength: ${strengthText}</small>
            <small class="text-muted">${strength}/5</small>
        </div>
        <div class="progress" style="height: 4px;">
            <div class="progress-bar ${progressClass}" style="width: ${progressWidth}%"></div>
        </div>
        ${feedback.length > 0 ? `<small class="text-muted">Missing: ${feedback.join(', ')}</small>` : ''}
    `;
});

// Password match checker
document.getElementById('confirm_new_password').addEventListener('input', function() {
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = this.value;
    const matchDiv = document.getElementById('password-match');
    
    if (confirmPassword.length === 0) {
        matchDiv.innerHTML = '';
        return;
    }
    
    if (newPassword === confirmPassword) {
        matchDiv.innerHTML = '<small class="text-success"><i class="fas fa-check me-1"></i>Passwords match</small>';
    } else {
        matchDiv.innerHTML = '<small class="text-danger"><i class="fas fa-times me-1"></i>Passwords do not match</small>';
    }
});

// Form validation
document.getElementById('password-form').addEventListener('submit', function(e) {
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = document.getElementById('confirm_new_password').value;
    
    if (newPassword !== confirmPassword) {
        e.preventDefault();
        alert('Passwords do not match!');
        return false;
    }
    
    if (newPassword.length < 8) {
        e.preventDefault();
        alert('Password must be at least 8 characters long!');
        return false;
    }
    
    // Show loading state
    const submitBtn = document.getElementById('submit-btn');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Changing Password...';
});

// Auto-hide alerts after 5 seconds
setTimeout(function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
    });
}, 5000);
</script>

<?php include 'includes/footer.php'; ?>
