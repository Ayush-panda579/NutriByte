<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$user_id = $_SESSION['user_id'];
$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $calories_target = floatval($_POST['calories_target']) ?: 2000;
    $protein_target = floatval($_POST['protein_target']) ?: 150;
    $carbs_target = floatval($_POST['carbs_target']) ?: 250;
    $fat_target = floatval($_POST['fat_target']) ?: 65;
    $fiber_target = floatval($_POST['fiber_target']) ?: 25;
    $sodium_limit = floatval($_POST['sodium_limit']) ?: 2300;

    try {
        $stmt = $pdo->prepare("INSERT INTO nutrition_goals (user_id, calories_target, protein_target, carbs_target, fat_target, fiber_target, sodium_limit) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE calories_target = ?, protein_target = ?, carbs_target = ?, fat_target = ?, fiber_target = ?, sodium_limit = ?");
        $stmt->execute([$user_id, $calories_target, $protein_target, $carbs_target, $fat_target, $fiber_target, $sodium_limit, $calories_target, $protein_target, $carbs_target, $fat_target, $fiber_target, $sodium_limit]);
        $message = '<div class="alert alert-success">Goals updated successfully!</div>';
    } catch (PDOException $e) {
        error_log("Edit Goals Error: " . $e->getMessage(), 3, 'error.log');
        $message = '<div class="alert alert-danger">Error updating goals: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}

$goals = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM nutrition_goals WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $goals = $stmt->fetch() ?: ['calories_target' => 2000, 'protein_target' => 150, 'carbs_target' => 250, 'fat_target' => 65, 'fiber_target' => 25, 'sodium_limit' => 2300];
} catch (PDOException $e) {
    error_log("Fetch Goals Error: " . $e->getMessage(), 3, 'error.log');
    $message = '<div class="alert alert-danger">Error fetching goals: ' . htmlspecialchars($e->getMessage()) . '</div>';
}

include 'includes/header.php';
?>
<div class="container mt-5">
    <h2>Edit Nutrition Goals</h2>
    <?php echo $message; ?>
    <form method="POST">
        <div class="mb-3">
            <label for="calories_target" class="form-label">Calories Target (cal)</label>
            <input type="number" class="form-control" id="calories_target" name="calories_target" value="<?php echo $goals['calories_target']; ?>">
        </div>
        <div class="mb-3">
            <label for="protein_target" class="form-label">Protein Target (g)</label>
            <input type="number" step="0.1" class="form-control" id="protein_target" name="protein_target" value="<?php echo $goals['protein_target']; ?>">
        </div>
        <div class="mb-3">
            <label for="carbs_target" class="form-label">Carbs Target (g)</label>
            <input type="number" step="0.1" class="form-control" id="carbs_target" name="carbs_target" value="<?php echo $goals['carbs_target']; ?>">
        </div>
        <div class="mb-3">
            <label for="fat_target" class="form-label">Fat Target (g)</label>
            <input type="number" step="0.1" class="form-control" id="fat_target" name="fat_target" value="<?php echo $goals['fat_target']; ?>">
        </div>
        <div class="mb-3">
            <label for="fiber_target" class="form-label">Fiber Target (g)</label>
            <input type="number" step="0.1" class="form-control" id="fiber_target" name="fiber_target" value="<?php echo $goals['fiber_target']; ?>">
        </div>
        <div class="mb-3">
            <label for="sodium_limit" class="form-label">Sodium Limit (mg)</label>
            <input type="number" step="0.1" class="form-control" id="sodium_limit" name="sodium_limit" value="<?php echo $goals['sodium_limit']; ?>">
        </div>
        <button type="submit" class="btn btn-primary">Save Goals</button>
        <a href="user_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </form>
</div>
<?php include 'includes/footer.php'; ?>