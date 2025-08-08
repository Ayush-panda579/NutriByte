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
$today = date('Y-m-d');

// Handle food item addition
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_food'])) {
    $food_name = trim($_POST['food_name']);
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
    $date = date('Y-m-d');

    if (!empty($food_name) && $calories >= 0 && $grams > 0) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO food_entries (
                    user_id, food_name, calories, grams, protein, carbs_simple, carbs_complex, 
                    fat, fiber, sugar, sodium, vitamin_c, vitamin_d, calcium, iron, entry_date
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $user_id, $food_name, $calories, $grams, $protein, $carbs_simple, $carbs_complex,
                $fat, $fiber, $sugar, $sodium, $vitamin_c, $vitamin_d, $calcium, $iron, $date
            ]);
            $_SESSION['message'] = "Food item added successfully!";
        } catch (PDOException $e) {
            error_log("Food Entry Error: " . $e->getMessage(), 3, 'error.log');
            $_SESSION['error'] = "Error adding food item: " . htmlspecialchars($e->getMessage());
        }
    } else {
        $_SESSION['error'] = "Invalid food entry data. Ensure food name is provided, calories are non-negative, and grams are positive.";
    }
    header('Location: calorie_counter.php');
    exit();
}

// Handle food item deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $entry_id = $_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM food_entries WHERE id = ? AND user_id = ?");
        $stmt->execute([$entry_id, $user_id]);
        $_SESSION['message'] = "Food entry deleted successfully!";
    } catch (PDOException $e) {
        error_log("Delete Entry Error: " . $e->getMessage(), 3, 'error.log');
        $_SESSION['error'] = "Error deleting food entry: " . htmlspecialchars($e->getMessage());
    }
    header('Location: calorie_counter.php');
    exit();
}

// Get today's entries
try {
    $stmt = $pdo->prepare("SELECT * FROM food_entries WHERE user_id = ? AND entry_date = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id, $today]);
    $entries = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Fetch Entries Error: " . $e->getMessage(), 3, 'error.log');
    $_SESSION['error'] = "Error fetching food entries: " . htmlspecialchars($e->getMessage());
    $entries = [];
}

// Calculate daily total calories
$daily_total_calories = 0;
foreach ($entries as $entry) {
    $daily_total_calories += $entry['calories'];
}

// Fetch user's nutrition goals
$goals = [
    'calories_target' => 2000,
    'protein_target' => 150,
    'carbs_target' => 250,
    'fat_target' => 65,
    'fiber_target' => 25,
    'sodium_limit' => 2300
];
try {
    $stmt = $pdo->prepare("SELECT calories_target, protein_target, carbs_target, fat_target, fiber_target, sodium_limit FROM nutrition_goals WHERE user_id = ?");
    $stmt->execute([$user_id]);
    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $goals = $row;
    }
} catch (PDOException $e) {
    error_log("Fetch Goals Error: " . $e->getMessage(), 3, 'error.log');
    $_SESSION['error'] = "Error fetching nutrition goals: " . htmlspecialchars($e->getMessage());
}

// Fetch food database for search and auto-fill
$food_database = [];
try {
    $stmt = $pdo->query("
        SELECT id, name, calories, grams, protein, carbs_simple, carbs_complex, fat, 
               fiber, sugar, sodium, vitamin_c, vitamin_d, calcium, iron 
        FROM food_database
    ");
    $food_database = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Fetch Food Database Error: " . $e->getMessage(), 3, 'error.log');
    $_SESSION['error'] = "Error fetching food database: " . htmlspecialchars($e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calorie Counter - NutriByte</title>
    <link rel="stylesheet" href="css/style.css">
    <script>
        const foodDatabase = <?php echo json_encode($food_database); ?>;
        let addedFoods = [];

        function calculateNutrition() {
            const foodNameInput = document.getElementById('food_name');
            const gramsInput = document.getElementById('grams');
            const caloriesInput = document.getElementById('calories');
            const proteinInput = document.getElementById('protein');
            const carbsSimpleInput = document.getElementById('carbs_simple');
            const carbsComplexInput = document.getElementById('carbs_complex');
            const fatInput = document.getElementById('fat');
            const fiberInput = document.getElementById('fiber');
            const sugarInput = document.getElementById('sugar');
            const sodiumInput = document.getElementById('sodium');
            const vitaminCInput = document.getElementById('vitamin_c');
            const vitaminDInput = document.getElementById('vitamin_d');
            const calciumInput = document.getElementById('calcium');
            const ironInput = document.getElementById('iron');

            const selectedFood = foodDatabase.find(food => food.name === foodNameInput.value);
            const grams = parseFloat(gramsInput.value) || 100;

            if (selectedFood && !isNaN(grams) && grams > 0) {
                const ratio = grams / selectedFood.grams;
                caloriesInput.value = (selectedFood.calories * ratio).toFixed(1);
                proteinInput.value = (selectedFood.protein * ratio).toFixed(1);
                carbsSimpleInput.value = (selectedFood.carbs_simple * ratio).toFixed(1);
                carbsComplexInput.value = (selectedFood.carbs_complex * ratio).toFixed(1);
                fatInput.value = (selectedFood.fat * ratio).toFixed(1);
                fiberInput.value = (selectedFood.fiber * ratio).toFixed(1);
                sugarInput.value = (selectedFood.sugar * ratio).toFixed(1);
                sodiumInput.value = (selectedFood.sodium * ratio).toFixed(1);
                vitaminCInput.value = (selectedFood.vitamin_c * ratio).toFixed(1);
                vitaminDInput.value = (selectedFood.vitamin_d * ratio).toFixed(1);
                calciumInput.value = (selectedFood.calcium * ratio).toFixed(1);
                ironInput.value = (selectedFood.iron * ratio).toFixed(1);
            } else {
                // Clear fields if no food is selected or grams is invalid
                caloriesInput.value = '';
                proteinInput.value = '';
                carbsSimpleInput.value = '';
                carbsComplexInput.value = '';
                fatInput.value = '';
                fiberInput.value = '';
                sugarInput.value = '';
                sodiumInput.value = '';
                vitaminCInput.value = '';
                vitaminDInput.value = '';
                calciumInput.value = '';
                ironInput.value = '';
            }
        }

        function updateCalculationsFromManualInput() {
            const calories = parseFloat(document.getElementById('calories').value) || 0;
            const protein = parseFloat(document.getElementById('protein').value) || 0;
            const carbsSimple = parseFloat(document.getElementById('carbs_simple').value) || 0;
            const carbsComplex = parseFloat(document.getElementById('carbs_complex').value) || 0;
            const fat = parseFloat(document.getElementById('fat').value) || 0;

            // Recalculate calories based on macronutrients
            const calculatedCalories = (protein * 4) + ((carbsSimple + carbsComplex) * 4) + (fat * 9);
            if (calories === 0 || Math.abs(calories - calculatedCalories) > 5) {
                document.getElementById('calories').value = calculatedCalories.toFixed(1);
            }
        }

        // Add event listeners for real-time updates
        document.addEventListener('DOMContentLoaded', () => {
            const foodNameInput = document.getElementById('food_name');
            const gramsInput = document.getElementById('grams');
            if (foodNameInput && gramsInput) {
                foodNameInput.addEventListener('input', calculateNutrition);
                gramsInput.addEventListener('input', calculateNutrition);
            }
            ['calories', 'protein', 'carbs_simple', 'carbs_complex', 'fat'].forEach(id => {
                const input = document.getElementById(id);
                if (input) input.addEventListener('input', updateCalculationsFromManualInput);
            });
        });

        // Food search functionality
        document.addEventListener('DOMContentLoaded', () => {
            const searchInput = document.getElementById('food-search');
            if (searchInput) {
                searchInput.addEventListener('input', function() {
                    const query = this.value.toLowerCase();
                    const suggestions = document.getElementById('food-suggestions');
                    
                    if (query.length < 2) {
                        suggestions.style.display = 'none';
                        return;
                    }
                    
                    const matches = foodDatabase.filter(food => 
                        food.name.toLowerCase().includes(query)
                    ).slice(0, 5);
                    
                    if (matches.length > 0) {
                        suggestions.innerHTML = matches.map(food => `
                            <button type="button" class="list-group-item list-group-item-action"
                                    onclick="selectFood(${food.id}, '${food.name.replace(/'/g, "\\'")}', ${food.calories}, ${food.grams}, ${food.protein || 0}, ${food.carbs_simple || 0}, ${food.carbs_complex || 0}, ${food.fat || 0}, ${food.fiber || 0}, ${food.sugar || 0}, ${food.sodium || 0}, ${food.vitamin_c || 0}, ${food.vitamin_d || 0}, ${food.calcium || 0}, ${food.iron || 0})">
                                ${food.name} - ${food.calories} cal/${food.grams}g
                            </button>
                        `).join('');
                        suggestions.style.display = 'block';
                    } else {
                        suggestions.style.display = 'none';
                    }
                });
            }
        });

        // Select food function
        function selectFood(id, name, calories, grams, protein, carbs_simple, carbs_complex, fat, fiber, sugar, sodium, vitamin_c, vitamin_d, calcium, iron) {
            const foodNameInput = document.getElementById('food_name');
            foodNameInput.value = name;
            document.getElementById('grams').value = grams;
            document.getElementById('calories').value = calories.toFixed(1);
            document.getElementById('protein').value = protein.toFixed(1);
            document.getElementById('carbs_simple').value = carbs_simple.toFixed(1);
            document.getElementById('carbs_complex').value = carbs_complex.toFixed(1);
            document.getElementById('fat').value = fat.toFixed(1);
            document.getElementById('fiber').value = fiber.toFixed(1);
            document.getElementById('sugar').value = sugar.toFixed(1);
            document.getElementById('sodium').value = sodium.toFixed(1);
            document.getElementById('vitamin_c').value = vitamin_c.toFixed(1);
            document.getElementById('vitamin_d').value = vitamin_d.toFixed(1);
            document.getElementById('calcium').value = calcium.toFixed(1);
            document.getElementById('iron').value = iron.toFixed(1);
            document.getElementById('food-suggestions').style.display = 'none';
            calculateNutrition();
        }

        // Remove unused quick-add and addedFoods functionality (not used in form submission)
        document.addEventListener('click', function(e) {
            if (!e.target.closest('#food-search') && !e.target.closest('#food-suggestions')) {
                document.getElementById('food-suggestions').style.display = 'none';
            }
        });
    </script>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col-12">
                <div class="card bg-gradient-primary text-white">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h2 class="mb-1">Hello, <?php echo htmlspecialchars($username); ?>!</h2>
                                <p class="mb-0 opacity-75">Track your daily calorie and nutrition intake</p>
                            </div>
                            <div class="col-md-4 text-end">
                                <i class="fas fa-fire fa-4x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <!-- Food Entry Form -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0"><i class="fas fa-utensils me-2"></i>Add Food Entry</h4>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_SESSION['message'])): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <?php echo $_SESSION['message']; unset($_SESSION['message']); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        <?php if (isset($_SESSION['error'])): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        <form method="POST" action="">
                            <div class="mb-3 position-relative">
                                <label for="food-search" class="form-label"><i class="fas fa-search me-1"></i>Search Food</label>
                                <input type="text" class="form-control" id="food-search" placeholder="Start typing to search foods...">
                                <div id="food-suggestions" class="list-group position-absolute w-100" style="z-index: 1000; display: none;"></div>
                            </div>
                            <div class="mb-3">
                                <label for="food_name" class="form-label"><i class="fas fa-apple-alt me-1"></i>Food Name</label>
                                <input type="text" class="form-control" id="food_name" name="food_name" required>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="grams" class="form-label"><i class="fas fa-weight-hanging me-1"></i>Weight (grams)</label>
                                    <input type="number" step="0.1" class="form-control" id="grams" name="grams" value="100" min="0.1" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="calories" class="form-label"><i class="fas fa-fire me-1"></i>Calories</label>
                                    <input type="number" step="0.1" class="form-control" id="calories" name="calories" min="0" required>
                                </div>
                            </div>
                            <div class="card bg-light mb-3">
                                <div class="card-header bg-primary text-white py-2">
                                    <h6 class="mb-0"><i class="fas fa-dna me-2"></i>Nutritional Information</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6 mb-2">
                                            <label for="protein" class="form-label"><i class="fas fa-drumstick-bite me-1 text-success"></i>Protein (g)</label>
                                            <input type="number" step="0.1" class="form-control" id="protein" name="protein" min="0">
                                        </div>
                                        <div class="col-md-6 mb-2">
                                            <label for="carbs_simple" class="form-label"><i class="fas fa-candy-cane me-1 text-warning"></i>Simple Carbs (g)</label>
                                            <input type="number" step="0.1" class="form-control" id="carbs_simple" name="carbs_simple" min="0">
                                        </div>
                                        <div class="col-md-6 mb-2">
                                            <label for="carbs_complex" class="form-label"><i class="fas fa-bread-slice me-1 text-warning"></i>Complex Carbs (g)</label>
                                            <input type="number" step="0.1" class="form-control" id="carbs_complex" name="carbs_complex" min="0">
                                        </div>
                                        <div class="col-md-6 mb-2">
                                            <label for="fat" class="form-label"><i class="fas fa-cheese me-1 text-danger"></i>Fat (g)</label>
                                            <input type="number" step="0.1" class="form-control" id="fat" name="fat" min="0">
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-2">
                                            <label for="fiber" class="form-label"><i class="fas fa-seedling me-1 text-success"></i>Fiber (g)</label>
                                            <input type="number" step="0.1" class="form-control" id="fiber" name="fiber" min="0">
                                        </div>
                                        <div class="col-md-6 mb-2">
                                            <label for="sugar" class="form-label"><i class="fas fa-cubes me-1 text-warning"></i>Sugar (g)</label>
                                            <input type="number" step="0.1" class="form-control" id="sugar" name="sugar" min="0">
                                        </div>
                                        <div class="col-md-6 mb-2">
                                            <label for="sodium" class="form-label"><i class="fas fa-tint me-1 text-info"></i>Sodium (mg)</label>
                                            <input type="number" step="0.1" class="form-control" id="sodium" name="sodium" min="0">
                                        </div>
                                        <div class="col-md-6 mb-2">
                                            <label for="vitamin_c" class="form-label"><i class="fas fa-lemon me-1 text-warning"></i>Vitamin C (mg)</label>
                                            <input type="number" step="0.1" class="form-control" id="vitamin_c" name="vitamin_c" min="0">
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-2">
                                            <label for="vitamin_d" class="form-label"><i class="fas fa-sun me-1 text-warning"></i>Vitamin D (µg)</label>
                                            <input type="number" step="0.1" class="form-control" id="vitamin_d" name="vitamin_d" min="0">
                                        </div>
                                        <div class="col-md-6 mb-2">
                                            <label for="calcium" class="form-label"><i class="fas fa-bone me-1 text-info"></i>Calcium (mg)</label>
                                            <input type="number" step="0.1" class="form-control" id="calcium" name="calcium" min="0">
                                        </div>
                                        <div class="col-md-6 mb-2">
                                            <label for="iron" class="form-label"><i class="fas fa-tint me-1 text-danger"></i>Iron (mg)</label>
                                            <input type="number" step="0.1" class="form-control" id="iron" name="iron" min="0">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" name="add_food" class="btn btn-primary w-100"><i class="fas fa-plus me-2"></i>Add Food</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <!-- Daily Summary -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Daily Summary (<?php echo date('M d, Y'); ?>)</h5>
                    </div>
                    <div class="card-body text-center">
                        <h1 class="display-4 text-primary"><?php echo round($daily_total_calories); ?></h1>
                        <p class="lead text-muted">Total Calories Consumed</p>
                        <hr>
                        <h6 class="text-muted">Your Goal: <?php echo $goals['calories_target']; ?> Calories</h6>
                        <div class="progress" style="height: 25px;">
                            <?php
                            $goal = $goals['calories_target'];
                            $percentage = ($daily_total_calories / $goal) * 100;
                            $progress_color = 'bg-success';
                            if ($percentage > 100) {
                                $progress_color = 'bg-danger';
                            } elseif ($percentage > 75) {
                                $progress_color = 'bg-warning';
                            }
                            ?>
                            <div class="progress-bar <?php echo $progress_color; ?>" role="progressbar" style="width: <?php echo min($percentage, 100); ?>%;" aria-valuenow="<?php echo min($percentage, 100); ?>" aria-valuemin="0" aria-valuemax="100">
                                <?php echo round($percentage); ?>%
                            </div>
                        </div>
                        <?php if ($daily_total_calories > $goal): ?>
                            <p class="text-danger mt-2">You are over your calorie goal by <?php echo round($daily_total_calories - $goal); ?> calories.</p>
                        <?php elseif ($daily_total_calories < $goal): ?>
                            <p class="text-success mt-2">You have <?php echo round($goal - $daily_total_calories); ?> calories remaining for your goal.</p>
                        <?php else: ?>
                            <p class="text-muted mt-2">You have reached your calorie goal!</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Today's Food Log -->
        <div class="card shadow-sm mt-4">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0"><i class="fas fa-list me-2"></i>Today's Food Log</h4>
            </div>
            <div class="card-body">
                <?php if (empty($entries)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-utensils fa-3x mb-3"></i>
                        <p>No food items logged today. Start tracking!</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Food Name</th>
                                    <th>Calories</th>
                                    <th>Weight (g)</th>
                                    <th>Protein (g)</th>
                                    <th>Carbs (g)</th>
                                    <th>Fat (g)</th>
                                    <th>Time</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($entries as $entry): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($entry['food_name']); ?></td>
                                        <td><span class="badge bg-warning"><?php echo round($entry['calories']); ?> cal</span></td>
                                        <td><span class="badge bg-secondary"><?php echo $entry['grams']; ?>g</span></td>
                                        <td><?php echo number_format($entry['protein'], 1); ?></td>
                                        <td><?php echo number_format($entry['carbs_simple'] + $entry['carbs_complex'], 1); ?></td>
                                        <td><?php echo number_format($entry['fat'], 1); ?></td>
                                        <td class="text-muted small"><?php echo date('g:i A', strtotime($entry['created_at'])); ?></td>
                                        <td>
                                            <a href="?delete=<?php echo $entry['id']; ?>" 
                                               class="btn btn-sm btn-outline-danger"
                                               onclick="return confirm('Are you sure you want to delete this entry?')">
                                                <i class="fas fa-trash"></i> Delete
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html>