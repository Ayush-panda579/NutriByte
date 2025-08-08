<?php
session_start();
require_once 'db.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username_or_email = filter_var(trim($_POST['username_or_email'] ?? ''), FILTER_SANITIZE_STRING);
    $password = $_POST['password'] ?? '';

    if (empty($username_or_email) || empty($password)) {
        $message = '<div class="alert alert-danger">Please enter both username/email and password.</div>';
    } else {
        try {
            // Check if input is an email or username
            if (filter_var($username_or_email, FILTER_VALIDATE_EMAIL)) {
                $stmt = $pdo->prepare("SELECT id, username, password_hash, role FROM users WHERE email = ?");
            } else {
                $stmt = $pdo->prepare("SELECT id, username, password_hash, role FROM users WHERE username = ?");
            }
            $stmt->execute([$username_or_email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                // Regenerate session ID to prevent session fixation
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                if ($user['role'] === 'admin') {
                    header("Location: admin_dashboard.php");
                } else {
                    header("Location: user_dashboard.php");
                }
                exit();
            } else {
                $message = '<div class="alert alert-danger">Invalid username/email or password.</div>';
            }
        } catch (PDOException $e) {
            error_log("Login Error: " . $e->getMessage(), 3, 'error.log');
            $message = '<div class="alert alert-danger">An error occurred during login. Please try again later.</div>';
        }
    }
}

include 'includes/header.php';
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white text-center">
                    <h3 class="mb-0"><i class="fas fa-sign-in-alt me-2"></i>Login to NutriByte</h3>
                </div>
                <div class="card-body">
                    <?php echo $message; ?>
                    <form action="login.php" method="POST">
                        <div class="mb-3">
                            <label for="username_or_email" class="form-label"><i class="fas fa-user me-2"></i>Username or Email</label>
                            <input type="text" class="form-control" id="username_or_email" name="username_or_email" required>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label"><i class="fas fa-lock me-2"></i>Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-sign-in-alt me-2"></i>Login</button>
                        </div>
                    </form>
                    <div class="mt-3 text-center">
                        Don't have an account? <a href="register.php"class="btn btn-danger btn-lg">Register here</a>
                    </div>
                    <div class="mt-2 text-center">
                        <a href="forgot-password.php" class="btn btn-primary btn-lg">Forgot Password?</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>