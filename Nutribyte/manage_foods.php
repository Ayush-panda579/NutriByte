<?php
session_start();
require_once 'db.php';
requireAdmin(); // Only admin can access this page

$message = '';

// Handle food addition
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_food'])) {
    $name = trim($_POST['name']);
    $calories = floatval($_POST['calories']) ?: 0;
    $grams = floatval($_POST['grams']) ?: 100;
    $protein = floatval($_POST['protein']) ?: 0;
    $carbs_simple = floatval($_POST['carbs_simple']) ?: 0;
    $carbs_complex = floatval($_POST['carbs_complex']) ?: 0;
    $fat = floatval($_POST['fat']) ?: 0;
    $fiber = floatval($_POST['fiber']) ?: 0;
    $sugar = floatval($_POST['sugar']) ?: 0;
    $sodium = floatval($_POST['sodium']) ?: 0;
    $vitamin_c = floatval($_POST['vitamin_c']) ?: 0;
    $vitamin_d = floatval($_POST['vitamin_d']) ?: 0;
    $calcium = floatval($_POST['calcium']) ?: 0;
    $iron = floatval($_POST['iron']) ?: 0;

    if (!empty($name) && $calories >= 0 && $grams > 0) {
        try {
            $stmt = $pdo->prepare("INSERT INTO food_entries (FoodName, WeightGrams, Calories, ProteinGrams, SimpleCarbsGrams, ComplexCarbsGrams, FatGrams, FiberGrams, SugarGrams, SodiumMilligrams, VitaminCMilligrams, VitaminDMicrograms, CalciumMilligrams, IronMilligrams) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $grams, $calories, $protein, $carbs_simple, $carbs_complex, $fat, $fiber, $sugar, $sodium, $vitamin_c, $vitamin_d, $calcium, $iron]);
            $message = '<div class="alert alert-success">Food item added successfully!</div>';
        } catch (PDOException $e) {
            error_log("Food Insert Error: " . $e->getMessage(), 3, 'error.log');
            $message = '<div class="alert alert-danger">Error adding food: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    } else {
        $message = '<div class="alert alert-danger">Please provide a valid food name, non-negative calories, and positive grams.</div>';
    }
}

// Handle food update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_food'])) {
    $food_id = $_POST['food_id'];
    $name = trim($_POST['name']);
    $calories = floatval($_POST['calories']) ?: 0;
    $grams = floatval($_POST['grams']) ?: 100;
    $protein = floatval($_POST['protein']) ?: 0;
    $carbs_simple = floatval($_POST['carbs_simple']) ?: 0;
    $carbs_complex = floatval($_POST['carbs_complex']) ?: 0;
    $fat = floatval($_POST['fat']) ?: 0;
    $fiber = floatval($_POST['fiber']) ?: 0;
    $sugar = floatval($_POST['sugar']) ?: 0;
    $sodium = floatval($_POST['sodium']) ?: 0;
    $vitamin_c = floatval($_POST['vitamin_c']) ?: 0;
    $vitamin_d = floatval($_POST['vitamin_d']) ?: 0;
    $calcium = floatval($_POST['calcium']) ?: 0;
    $iron = floatval($_POST['iron']) ?: 0;

    if (!empty($name) && $calories >= 0 && $grams > 0) {
        try {
            $stmt = $pdo->prepare("UPDATE food_entries SET FoodName = ?, WeightGrams = ?, Calories = ?, ProteinGrams = ?, SimpleCarbsGrams = ?, ComplexCarbsGrams = ?, FatGrams = ?, FiberGrams = ?, SugarGrams = ?, SodiumMilligrams = ?, VitaminCMilligrams = ?, VitaminDMicrograms = ?, CalciumMilligrams = ?, IronMilligrams = ? WHERE food_id = ?");
            $stmt->execute([$name, $grams, $calories, $protein, $carbs_simple, $carbs_complex, $fat, $fiber, $sugar, $sodium, $vitamin_c, $vitamin_d, $calcium, $iron, $food_id]);
            $message = '<div class="alert alert-success">Food item updated successfully!</div>';
        } catch (PDOException $e) {
            error_log("Food Update Error: " . $e->getMessage(), 3, 'error.log');
            $message = '<div class="alert alert-danger">Error updating food: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    } else {
        $message = '<div class="alert alert-danger">Please provide a valid food name, non-negative calories, and positive grams.</div>';
    }
}

// Handle single food deletion
if (isset($_GET['delete_food']) && is_numeric($_GET['delete_food'])) {
    $food_id = $_GET['delete_food'];
    try {
        $stmt = $pdo->prepare("DELETE FROM food_entries WHERE food_id = ?");
        $stmt->execute([$food_id]);
        $message = '<div class="alert alert-success">Food item deleted successfully!</div>';
    } catch (PDOException $e) {
        error_log("Food Delete Error: " . $e->getMessage(), 3, 'error.log');
        $message = '<div class="alert alert-danger">Error deleting food: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}

// Handle bulk food deletion
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_foods'])) {
    $food_ids = $_POST['food_ids'] ?? [];
    if (!empty($food_ids)) {
        try {
            $placeholders = implode(',', array_fill(0, count($food_ids), '?'));
            $stmt = $pdo->prepare("DELETE FROM food_entries WHERE food_id IN ($placeholders)");
            $stmt->execute($food_ids);
            $message = '<div class="alert alert-success">Selected food items deleted successfully!</div>';
        } catch (PDOException $e) {
            error_log("Bulk Food Delete Error: " . $e->getMessage(), 3, 'error.log');
            $message = '<div class="alert alert-danger">Error deleting foods: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    } else {
        $message = '<div class="alert alert-danger">No foods selected for deletion.</div>';
    }
}

// Handle food selection
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['select_foods'])) {
    $selected_foods = $_POST['selected_foods'] ?? [];
    $weights = $_POST['weights'] ?? [];
    
    try {
        // Clear previous selections
        $stmt = $pdo->prepare("DELETE FROM selected_foods");
        $stmt->execute();
        
        // Insert new selections
        foreach ($selected_foods as $index => $food_id) {
            $weight = floatval($weights[$index]) ?: 100;
            if ($food_id && $weight > 0) {
                $stmt = $pdo->prepare("INSERT INTO selected_foods (food_id, weight_grams) VALUES (?, ?)");
                $stmt->execute([$food_id, $weight]);
            }
        }
        $message = '<div class="alert alert-success">Foods selected successfully!</div>';
    } catch (PDOException $e) {
        error_log("Food Selection Error: " . $e->getMessage(), 3, 'error.log');
        $message = '<div class="alert alert-danger">Error selecting foods: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}

// Fetch all foods
try {
    $stmt = $pdo->query("SELECT * FROM food_entries ORDER BY FoodName");
    $foods = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Foods Query Error: " . $e->getMessage(), 3, 'error.log');
    $message = '<div class="alert alert-danger">Error fetching foods: ' . htmlspecialchars($e->getMessage()) . '</div>';
    $foods = [];
}

// Fetch nutritional totals
try {
    $stmt = $pdo->query("
        SELECT 
            SUM(fn.Calories * sf.weight_grams / 100) AS total_calories,
            SUM(fn.ProteinGrams * sf.weight_grams / 100) AS total_protein_g,
            SUM(fn.SimpleCarbsGrams * sf.weight_grams / 100) AS total_simple_carbs_g,
            SUM(fn.ComplexCarbsGrams * sf.weight_grams / 100) AS total_complex_carbs_g,
            SUM(fn.FatGrams * sf.weight_grams / 100) AS total_fat_g,
            SUM(fn.FiberGrams * sf.weight_grams / 100) AS total_fiber_g,
            SUM(fn.SugarGrams * sf.weight_grams / 100) AS total_sugar_g,
            SUM(fn.SodiumMilligrams * sf.weight_grams / 100) AS total_sodium_mg,
            SUM(fn.VitaminCMilligrams * sf.weight_grams / 100) AS total_vitamin_c_mg,
            SUM(fn.VitaminDMicrograms * sf.weight_grams / 100) AS total_vitamin_d_ug,
            SUM(fn.CalciumMilligrams * sf.weight_grams / 100) AS total_calcium_mg,
            SUM(fn.IronMilligrams * sf.weight_grams / 100) AS total_iron_mg
        FROM selected_foods sf
        JOIN food_entries fn ON sf.food_id = fn.food_id
    ");
    $totals = $stmt->fetch();
} catch (PDOException $e) {
    error_log("Totals Query Error: " . $e->getMessage(), 3, 'error.log');
    $message = '<div class="alert alert-danger">Error fetching totals: ' . htmlspecialchars($e->getMessage()) . '</div>';
    $totals = [];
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
                            <h2 class="mb-1">Manage Food Database</h2>
                            <p class="mb-0 opacity-75">Add, edit, delete, or select food items</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <i class="fas fa-carrot fa-4x opacity-50"></i>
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

    <!-- Nutritional Totals -->
    <?php if ($totals && array_sum(array_filter((array)$totals)) > 0): ?>
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-info text-white">
                <h4 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Nutritional Totals</h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3"><strong>Calories:</strong> <?php echo number_format($totals['total_calories'], 1); ?> cal</div>
                    <div class="col-md-3"><strong>Protein:</strong> <?php echo number_format($totals['total_protein_g'], 1); ?> g</div>
                    <div class="col-md-3"><strong>Simple Carbs:</strong> <?php echo number_format($totals['total_simple_carbs_g'], 1); ?> g</div>
                    <div class="col-md-3"><strong>Complex Carbs:</strong> <?php echo number_format($totals['total_complex_carbs_g'], 1); ?> g</div>
                </div>
                <div class="row">
                    <div class="col-md-3"><strong>Fat:</strong> <?php echo number_format($totals['total_fat_g'], 1); ?> g</div>
                    <div class="col-md-3"><strong>Fiber:</strong> <?php echo number_format($totals['total_fiber_g'], 1); ?> g</div>
                    <div class="col-md-3"><strong>Sugar:</strong> <?php echo number_format($totals['total_sugar_g'], 1); ?> g</div>
                    <div class="col-md-3"><strong>Sodium:</strong> <?php echo number_format($totals['total_sodium_mg'], 1); ?> mg</div>
                </div>
                <div class="row">
                    <div class="col-md-3"><strong>Vitamin C:</strong> <?php echo number_format($totals['total_vitamin_c_mg'], 1); ?> mg</div>
                    <div class="col-md-3"><strong>Vitamin D:</strong> <?php echo number_format($totals['total_vitamin_d_ug'], 1); ?> µg</div>
                    <div class="col-md-3"><strong>Calcium:</strong> <?php echo number_format($totals['total_calcium_mg'], 1); ?> mg</div>
                    <div class="col-md-3"><strong>Iron:</strong> <?php echo number_format($totals['total_iron_mg'], 1); ?> mg</div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Select Foods Form -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0"><i class="fas fa-check-square me-2"></i>Select Foods</h4>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <div class="mb-3">
                    <label for="selected_foods" class="form-label"><i class="fas fa-utensils me-1"></i>Select Foods</label>
                    <select class="form-control" id="selected_foods" name="selected_foods[]" multiple size="5">
                        <?php foreach ($foods as $food): ?>
                            <option value="<?php echo $food['food_id']; ?>"><?php echo htmlspecialchars($food['FoodName']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="weight_inputs">
                    <!-- JavaScript will dynamically add weight inputs for selected foods -->
                </div>
                <div class="d-grid">
                    <button type="submit" name="select_foods" class="btn btn-primary btn-lg"><i class="fas fa-plus me-2"></i>Calculate Totals</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Food Form -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-success text-white">
            <h4 class="mb-0"><i class="fas fa-plus me-2"></i>Add New Food</h4>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label"><i class="fas fa-utensils me-1"></i>Food Name *</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="col-md-3">
                        <label for="grams" class="form-label"><i class="fas fa-weight me-1"></i>Weight (grams) *</label>
                        <input type="number" step="0.1" class="form-control" id="grams" name="grams" value="100" min="0.1" required>
                    </div>
                    <div class="col-md-3">
                        <label for="calories" class="form-label"><i class="fas fa-fire me-1"></i>Calories *</label>
                        <input type="number" step="0.1" class="form-control" id="calories" name="calories" value="0" min="0" required>
                    </div>
                </div>
                <div class="card bg-light mb-3">
                    <div class="card-header bg-primary text-white py-2">
                        <h6 class="mb-0"><i class="fas fa-dna me-2"></i>Nutritional Information</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 mb-2">
                                <label for="protein" class="form-label"><i class="fas fa-drumstick-bite me-1 text-success"></i>Protein (g)</label>
                                <input type="number" step="0.1" class="form-control" id="protein" name="protein" value="0" min="0">
                            </div>
                            <div class="col-md-3 mb-2">
                                <label for="carbs_simple" class="form-label"><i class="fas fa-candy-cane me-1 text-warning"></i>Simple Carbs (g)</label>
                                <input type="number" step="0.1" class="form-control" id="carbs_simple" name="carbs_simple" value="0" min="0">
                            </div>
                            <div class="col-md-3 mb-2">
                                <label for="carbs_complex" class="form-label"><i class="fas fa-bread-slice me-1 text-warning"></i>Complex Carbs (g)</label>
                                <input type="number" step="0.1" class="form-control" id="carbs_complex" name="carbs_complex" value="0" min="0">
                            </div>
                            <div class="col-md-3 mb-2">
                                <label for="fat" class="form-label"><i class="fas fa-cheese me-1 text-danger"></i>Fat (g)</label>
                                <input type="number" step="0.1" class="form-control" id="fat" name="fat" value="0" min="0">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-3 mb-2">
                                <label for="fiber" class="form-label"><i class="fas fa-seedling me-1 text-success"></i>Fiber (g)</label>
                                <input type="number" step="0.1" class="form-control" id="fiber" name="fiber" value="0" min="0">
                            </div>
                            <div class="col-md-3 mb-2">
                                <label for="sugar" class="form-label"><i class="fas fa-cubes me-1 text-warning"></i>Sugar (g)</label>
                                <input type="number" step="0.1" class="form-control" id="sugar" name="sugar" value="0" min="0">
                            </div>
                            <div class="col-md-3 mb-2">
                                <label for="sodium" class="form-label"><i class="fas fa-tint me-1 text-info"></i>Sodium (mg)</label>
                                <input type="number" step="0.1" class="form-control" id="sodium" name="sodium" value="0" min="0">
                            </div>
                            <div class="col-md-3 mb-2">
                                <label for="vitamin_c" class="form-label"><i class="fas fa-lemon me-1 text-warning"></i>Vitamin C (mg)</label>
                                <input type="number" step="0.1" class="form-control" id="vitamin_c" name="vitamin_c" value="0" min="0">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-3 mb-2">
                                <label for="vitamin_d" class="form-label"><i class="fas fa-sun me-1 text-warning"></i>Vitamin D (µg)</label>
                                <input type="number" step="0.1" class="form-control" id="vitamin_d" name="vitamin_d" value="0" min="0">
                            </div>
                            <div class="col-md-3 mb-2">
                                <label for="calcium" class="form-label"><i class="fas fa-bone me-1 text-info"></i>Calcium (mg)</label>
                                <input type="number" step="0.1" class="form-control" id="calcium" name="calcium" value="0" min="0">
                            </div>
                            <div class="col-md-3 mb-2">
                                <label for="iron" class="form-label"><i class="fas fa-tint me-1 text-danger"></i>Iron (mg)</label>
                                <input type="number" step="0.1" class="form-control" id="iron" name="iron" value="0" min="0">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="d-grid">
                    <button type="submit" name="add_food" class="btn btn-success btn-lg"><i class="fas fa-plus me-2"></i>Add Food</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Food Database Table -->
    <div class="card shadow-sm">
        <div class="card-header bg-success text-white">
            <h4 class="mb-0"><i class="fas fa-database me-2"></i>Food Database</h4>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="mb-0">All Food Items</h6>
                    <button type="submit" name="delete_foods" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete selected food items? This cannot be undone!')">
                        <i class="fas fa-trash me-1"></i>Delete Selected
                    </button>
                </div>
                <?php if (empty($foods)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-carrot fa-3x mb-3"></i>
                        <p>No food items in the database yet.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-striped">
                            <thead class="table-light">
                                <tr>
                                    <th><input type="checkbox" id="select-all-foods"></th>
                                    <th>Name</th>
                                    <th>Calories</th>
                                    <th>Grams</th>
                                    <th>Protein (g)</th>
                                    <th>Carbs (g)</th>
                                    <th>Fat (g)</th>
                                    <th>Fiber (g)</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($foods as $food): ?>
                                    <tr>
                                        <td><input type="checkbox" name="food_ids[]" value="<?php echo $food['food_id']; ?>" class="food-checkbox"></td>
                                        <td><?php echo htmlspecialchars($food['FoodName']); ?></td>
                                        <td><?php echo number_format($food['Calories'], 1); ?> cal</td>
                                        <td><?php echo number_format($food['WeightGrams'], 1); ?> g</td>
                                        <td><?php echo number_format($food['ProteinGrams'], 1); ?></td>
                                        <td><?php echo number_format(($food['SimpleCarbsGrams'] + $food['ComplexCarbsGrams']), 1); ?></td>
                                        <td><?php echo number_format($food['FatGrams'], 1); ?></td>
                                        <td><?php echo number_format($food['FiberGrams'], 1); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary edit-food" 
                                                    data-food='<?php echo json_encode($food); ?>'
                                                    data-bs-toggle="modal" data-bs-target="#editFoodModal">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <a href="?delete_food=<?php echo $food['food_id']; ?>" 
                                               class="btn btn-sm btn-outline-danger"
                                               onclick="return confirm('Are you sure you want to delete <?php echo htmlspecialchars($food['FoodName']); ?>? This cannot be undone!')">
                                                <i class="fas fa-trash"></i> Delete
                                            </a>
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

    <!-- Edit Food Modal -->
    <div class="modal fade" id="editFoodModal" tabindex="-1" aria-labelledby="editFoodModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editFoodModalLabel"><i class="fas fa-edit me-2"></i>Edit Food Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" action="">
                        <input type="hidden" name="food_id" id="edit_food_id">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="edit_name" class="form-label"><i class="fas fa-utensils me-1"></i>Food Name *</label>
                                <input type="text" class="form-control" id="edit_name" name="name" required>
                            </div>
                            <div class="col-md-3">
                                <label for="edit_grams" class="form-label"><i class="fas fa-weight me-1"></i>Weight (grams) *</label>
                                <input type="number" step="0.1" class="form-control" id="edit_grams" name="grams" min="0.1" required>
                            </div>
                            <div class="col-md-3">
                                <label for="edit_calories" class="form-label"><i class="fas fa-fire me-1"></i>Calories *</label>
                                <input type="number" step="0.1" class="form-control" id="edit_calories" name="calories" min="0" required>
                            </div>
                        </div>
                        <div class="card bg-light mb-3">
                            <div class="card-header bg-primary text-white py-2">
                                <h6 class="mb-0"><i class="fas fa-dna me-2"></i>Nutritional Information</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3 mb-2">
                                        <label for="edit_protein" class="form-label"><i class="fas fa-drumstick-bite me-1 text-success"></i>Protein (g)</label>
                                        <input type="number" step="0.1" class="form-control" id="edit_protein" name="protein" min="0">
                                    </div>
                                    <div class="col-md-3 mb-2">
                                        <label for="edit_carbs_simple" class="form-label"><i class="fas fa-candy-cane me-1 text-warning"></i>Simple Carbs (g)</label>
                                        <input type="number" step="0.1" class="form-control" id="edit_carbs_simple" name="carbs_simple" min="0">
                                    </div>
                                    <div class="col-md-3 mb-2">
                                        <label for="edit_carbs_complex" class="form-label"><i class="fas fa-bread-slice me-1 text-warning"></i>Complex Carbs (g)</label>
                                        <input type="number" step="0.1" class="form-control" id="edit_carbs_complex" name="carbs_complex" min="0">
                                    </div>
                                    <div class="col-md-3 mb-2">
                                        <label for="edit_fat" class="form-label"><i class="fas fa-cheese me-1 text-danger"></i>Fat (g)</label>
                                        <input type="number" step="0.1" class="form-control" id="edit_fat" name="fat" min="0">
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-3 mb-2">
                                        <label for="edit_fiber" class="form-label"><i class="fas fa-seedling me-1 text-success"></i>Fiber (g)</label>
                                        <input type="number" step="0.1" class="form-control" id="edit_fiber" name="fiber" min="0">
                                    </div>
                                    <div class="col-md-3 mb-2">
                                        <label for="edit_sugar" class="form-label"><i class="fas fa-cubes me-1 text-warning"></i>Sugar (g)</label>
                                        <input type="number" step="0.1" class="form-control" id="edit_sugar" name="sugar" min="0">
                                    </div>
                                    <div class="col-md-3 mb-2">
                                        <label for="edit_sodium" class="form-label"><i class="fas fa-tint me-1 text-info"></i>Sodium (mg)</label>
                                        <input type="number" step="0.1" class="form-control" id="edit_sodium" name="sodium" min="0">
                                    </div>
                                    <div class="col-md-3 mb-2">
                                        <label for="edit_vitamin_c" class="form-label"><i class="fas fa-lemon me-1 text-warning"></i>Vitamin C (mg)</label>
                                        <input type="number" step="0.1" class="form-control" id="edit_vitamin_c" name="vitamin_c" min="0">
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-3 mb-2">
                                        <label for="edit_vitamin_d" class="form-label"><i class="fas fa-sun me-1 text-warning"></i>Vitamin D (µg)</label>
                                        <input type="number" step="0.1" class="form-control" id="edit_vitamin_d" name="vitamin_d" min="0">
                                    </div>
                                    <div class="col-md-3 mb-2">
                                        <label for="edit_calcium" class="form-label"><i class="fas fa-bone me-1 text-info"></i>Calcium (mg)</label>
                                        <input type="number" step="0.1" class="form-control" id="edit_calcium" name="calcium" min="0">
                                    </div>
                                    <div class="col-md-3 mb-2">
                                        <label for="edit_iron" class="form-label"><i class="fas fa-tint me-1 text-danger"></i>Iron (mg)</label>
                                        <input type="number" step="0.1" class="form-control" id="edit_iron" name="iron" min="0">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="d-grid">
                            <button type="submit" name="update_food" class="btn btn-primary btn-lg"><i class="fas fa-save me-2"></i>Update Food</button>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Select all foods checkbox
    document.getElementById('select-all-foods').addEventListener('change', function() {
        document.querySelectorAll('.food-checkbox').forEach(checkbox => {
            checkbox.checked = this.checked;
        });
    });

    // Populate edit modal
    document.querySelectorAll('.edit-food').forEach(button => {
        button.addEventListener('click', function() {
            const food = JSON.parse(this.dataset.food);
            document.getElementById('edit_food_id').value = food.food_id;
            document.getElementById('edit_name').value = food.FoodName;
            document.getElementById('edit_calories').value = food.Calories;
            document.getElementById('edit_grams').value = food.WeightGrams;
            document.getElementById('edit_protein').value = food.ProteinGrams || 0;
            document.getElementById('edit_carbs_simple').value = food.SimpleCarbsGrams || 0;
            document.getElementById('edit_carbs_complex').value = food.ComplexCarbsGrams || 0;
            document.getElementById('edit_fat').value = food.FatGrams || 0;
            document.getElementById('edit_fiber').value = food.FiberGrams || 0;
            document.getElementById('edit_sugar').value = food.SugarGrams || 0;
            document.getElementById('edit_sodium').value = food.SodiumMilligrams || 0;
            document.getElementById('edit_vitamin_c').value = food.VitaminCMilligrams || 0;
            document.getElementById('edit_vitamin_d').value = food.VitaminDMicrograms || 0;
            document.getElementById('edit_calcium').value = food.CalciumMilligrams || 0;
            document.getElementById('edit_iron').value = food.IronMilligrams || 0;
        });
    });

    // Dynamically add weight inputs for selected foods
    document.getElementById('selected_foods').addEventListener('change', function() {
        const selectedOptions = Array.from(this.selectedOptions).map(option => ({
            id: option.value,
            name: option.text
        }));
        const weightInputs = document.getElementById('weight_inputs');
        weightInputs.innerHTML = '';
        selectedOptions.forEach((option, index) => {
            weightInputs.innerHTML += `
                <div class="mb-3">
                    <label for="weight_${index}" class="form-label"><i class="fas fa-weight me-1"></i>Weight for ${option.name} (grams)</label>
                    <input type="number" step="0.1" class="form-control" id="weight_${index}" name="weights[]" value="100" min="0.1">
                </div>
            `;
        });
    });
</script>

<?php include 'includes/footer.php'; ?>