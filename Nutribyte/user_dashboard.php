<?php
session_start();
require_once 'db.php';

// Restrict access to logged-in non-admin users
if (!isset($_SESSION['user_id']) || (isset($_SESSION['role']) && $_SESSION['role'] === 'admin')) {
    header('Location: login.php');
    exit();
}

// Fetch food names for autocomplete
try {
    $stmt = $pdo->prepare("SELECT name FROM food_database ORDER BY name");
    $stmt->execute();
    $foods = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    error_log("Fetch Foods Error: " . $e->getMessage(), 3, 'error.log');
    $foods = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriByte - User Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            overflow-x: hidden;
            background: linear-gradient(135deg, #2c7744 0%, #38a169 100%);
            min-height: 100vh;
        }

        /* Navigation */
        .navbar-3d {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
            transition: background 0.3s ease;
        }

        .navbar-brand {
            font-weight: 800;
            font-size: 1.8rem;
            color: white !important;
        }

        .nav-link {
            color: white !important;
            font-weight: 500;
            transition: color 0.3s ease, transform 0.3s ease;
        }

        .nav-link:hover {
            color: #68d391 !important;
            transform: translateY(-2px);
        }

        /* Hero Section */
        .hero-3d {
            position: relative;
            padding-top: 80px;
            min-height: 100vh;
            display: flex;
            align-items: center;
            background: linear-gradient(135deg, #2c7744 0%, #38a169 100%);
            overflow: hidden;
        }

        #three-canvas {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
        }

        .container {
            z-index: 10;
        }

        /* Food Selection */
        .food-selection {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 1.5rem;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            transform-style: preserve-3d;
            transition: transform 0.3s ease;
            max-width: 500px;
            margin: 0 auto 2rem;
        }

        .food-selection:hover {
            transform: translateY(-10px) translateZ(20px);
        }

        .food-selection input {
            border-radius: 25px;
            border: 1px solid #68d391;
            background: rgba(255, 255, 255, 0.95);
            padding: 10px 20px;
            width: 100%;
            margin-bottom: 1rem;
        }

        .food-selection button {
            background: linear-gradient(135deg, #38a169, #68d391);
            border: none;
            border-radius: 25px;
            padding: 10px 20px;
            color: white;
            font-weight: 600;
            width: 100%;
            transition: transform 0.3s ease;
        }

        .food-selection button:hover {
            transform: translateZ(10px);
        }

        /* Nutrition Details and Analyze Section */
        #nutrition-details, #analyze-section {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 2rem;
            margin: 1rem auto;
            transform-style: preserve-3d;
            transition: all 0.3s ease;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            max-width: 600px;
            color: #2d3436;
        }

        #nutrition-details:hover, #analyze-section:hover {
            transform: translateY(-10px) rotateX(5deg) rotateY(5deg);
        }

        #nutrition-chart {
            max-width: 300px;
            margin: 1rem auto;
        }

        /* 3D Buttons */
        .btn-3d {
            padding: 10px 20px;
            font-size: 1rem;
            font-weight: 600;
            border: none;
            border-radius: 50px;
            background: linear-gradient(135deg, #38a169, #68d391);
            color: white;
            text-decoration: none;
            display: inline-block;
            margin: 0.5rem;
            transform-style: preserve-3d;
            transition: all 0.3s ease;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.3);
        }

        .btn-3d:hover {
            transform: translateY(-5px) translateZ(15px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.4);
        }

        /* Animations */
        @keyframes slideIn3d {
            from {
                opacity: 0;
                transform: translateY(50px) translateZ(-100px);
            }
            to {
                opacity: 1;
                transform: translateY(0) translateZ(0);
            }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .food-selection, #nutrition-details, #analyze-section {
                padding: 1rem;
                margin: 0.5rem;
            }

            .btn-3d {
                padding: 8px 15px;
                font-size: 0.9rem;
            }

            #nutrition-chart {
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-3d">
        <div class="container">
            <a class="navbar-brand" href="#"><i class="fas fa-leaf me-2"></i>NutriByte</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="user_dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="profile.php">Profile</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Dashboard Section -->
    <section class="hero-3d">
        <canvas id="three-canvas"></canvas>
        <div class="container">
            <h1 class="text-center text-white mb-4" style="font-size: 3rem; text-shadow: 0 8px 20px rgba(0, 0, 0, 0.4);">Welcome to Your Dashboard</h1>
            
            <!-- Food Selection -->
            <div class="food-selection">
                <input type="text" id="food-input" placeholder="Type a food name (e.g., Apple)" aria-label="Food name input">
                <button onclick="getNutrition()">View Nutrition Details</button>
            </div>

            <!-- Nutrition Details -->
            <div id="nutrition-details" style="display: none;">
                <h3 class="text-center mb-3">Nutrition Details</h3>
                <div id="nutrition-content"></div>
            </div>

            <!-- Analyze Section -->
            <div id="analyze-section" style="display: none;">
                <h3 class="text-center mb-3">Nutrition Analysis</h3>
                <div id="analyze-content"></div>
                <canvas id="nutrition-chart"></canvas>
            </div>
        </div>
    </section>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r134/three.min.js"></script>
    <script>
        // Three.js Setup for Background
        const scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(75, window.innerWidth / window.innerHeight, 0.1, 1000);
        const renderer = new THREE.WebGLRenderer({ canvas: document.getElementById('three-canvas'), alpha: true });
        renderer.setSize(window.innerWidth, window.innerHeight);

        const ambientLight = new THREE.AmbientLight(0xffffff, 0.6);
        scene.add(ambientLight);

        const directionalLight = new THREE.DirectionalLight(0xffffff, 0.5);
        directionalLight.position.set(1, 1, 1);
        scene.add(directionalLight);

        const fruitGeometries = [
            new THREE.SphereGeometry(0.5, 32, 32), // Apple
            new THREE.SphereGeometry(0.4, 32, 16), // Banana
            new THREE.SphereGeometry(0.45, 32, 32) // Orange
        ];
        const fruitMaterials = [
            new THREE.MeshPhongMaterial({ color: 0xff4040, shininess: 100, specular: 0xaaaaaa }), // Apple
            new THREE.MeshPhongMaterial({ color: 0xffd700, shininess: 80, specular: 0xaaaaaa }), // Banana
            new THREE.MeshPhongMaterial({ color: 0xff8c00, shininess: 100, specular: 0xaaaaaa }) // Orange
        ];
        const fruits = fruitGeometries.map((geom, i) => {
            const mesh = new THREE.Mesh(geom, fruitMaterials[i]);
            mesh.position.set(
                (Math.random() - 0.5) * 10,
                (Math.random() - 0.5) * 5,
                (Math.random() - 0.5) * 5
            );
            if (i === 1) {
                mesh.scale.set(0.8, 1.2, 0.8);
            }
            scene.add(mesh);
            return mesh;
        });

        camera.position.z = 5;

        function animate() {
            requestAnimationFrame(animate);
            fruits.forEach((fruit, i) => {
                fruit.rotation.x += 0.01 * (i + 1);
                fruit.rotation.y += 0.01 * (i + 1);
                fruit.position.y += Math.sin(Date.now() * 0.001 + i) * 0.02;
            });
            renderer.render(scene, camera);
        }
        animate();

        window.addEventListener('resize', () => {
            renderer.setSize(window.innerWidth, window.innerHeight);
            camera.aspect = window.innerWidth / window.innerHeight;
            camera.updateProjectionMatrix();
        });

        // Navbar scroll effect
        window.addEventListener('scroll', () => {
            const navbar = document.querySelector('.navbar-3d');
            navbar.style.background = window.scrollY > 50
                ? 'rgba(255, 255, 255, 0.95)'
                : 'rgba(255, 255, 255, 0.1)';
            navbar.style.backdropFilter = window.scrollY > 50 ? 'blur(20px)' : 'blur(12px)';
        });

        // Autocomplete for food input
        const availableFoods = <?php echo json_encode($foods); ?>;
        $("#food-input").autocomplete({
            source: availableFoods,
            minLength: 2
        });

        // Nutrition Details and Chart
        let nutritionChart;
        function getNutrition() {
            const foodName = document.getElementById('food-input').value.trim();
            const nutritionDetails = document.getElementById('nutrition-details');
            const nutritionContent = document.getElementById('nutrition-content');
            const analyzeSection = document.getElementById('analyze-section');
            const analyzeContent = document.getElementById('analyze-content');

            if (!foodName) {
                nutritionDetails.style.display = 'none';
                analyzeSection.style.display = 'none';
                return;
            }

            $.ajax({
                url: 'get_nutrition.php',
                method: 'POST',
                data: { food_name: foodName },
                success: function(response) {
                    try {
                        const data = JSON.parse(response);
                        if (data.error) {
                            nutritionContent.innerHTML = `<p class="text-danger">${data.error}</p>`;
                            analyzeContent.innerHTML = `<p class="text-danger">${data.error}</p>`;
                            nutritionDetails.style.display = 'block';
                            analyzeSection.style.display = 'block';
                            if (nutritionChart) nutritionChart.destroy();
                        } else {
                            const detailsHtml = `
                                <p><strong>Name:</strong> ${data.name}</p>
                                <p><strong>Calories:</strong> ${data.calories} kcal</p>
                                <p><strong>Weight:</strong> ${data.grams} g</p>
                                <p><strong>Protein:</strong> ${data.protein} g</p>
                                <p><strong>Carbs:</strong> ${(parseFloat(data.carbs_simple) + parseFloat(data.carbs_complex)).toFixed(1)} g</p>
                                <p><strong>Fat:</strong> ${data.fat} g</p>
                                <p><strong>Fiber:</strong> ${data.fiber} g</p>
                                <p><strong>Sugar:</strong> ${data.sugar} g</p>
                                <p><strong>Sodium:</strong> ${data.sodium} mg</p>
                                <p><strong>Vitamin C:</strong> ${data.vitamin_c} mg</p>
                                <p><strong>Vitamin D:</strong> ${data.vitamin_d} µg</p>
                                <p><strong>Calcium:</strong> ${data.calcium} mg</p>
                                <p><strong>Iron:</strong> ${data.iron} mg</p>
                            `;
                            nutritionContent.innerHTML = detailsHtml;
                            analyzeContent.innerHTML = `
                                <p><strong>${data.name} Analysis</strong></p>
                                <p>Calories: ${data.calories} kcal</p>
                                <p>Protein: ${data.protein} g</p>
                                <p>Carbs: ${(parseFloat(data.carbs_simple) + parseFloat(data.carbs_complex)).toFixed(1)} g</p>
                                <p>Fat: ${data.fat} g</p>
                                <p>Fiber: ${data.fiber} g</p>
                            `;
                            nutritionDetails.style.display = 'block';
                            analyzeSection.style.display = 'block';

                            // Update Chart
                            if (nutritionChart) nutritionChart.destroy();
                            nutritionChart = new Chart(document.getElementById('nutrition-chart'), {
                                type: 'pie',
                                data: {
                                    labels: ['Calories (kcal)', 'Protein (g)', 'Carbs (g)', 'Fat (g)', 'Fiber (g)'],
                                    datasets: [{
                                        data: [
                                            data.calories,
                                            data.protein,
                                            parseFloat(data.carbs_simple) + parseFloat(data.carbs_complex),
                                            data.fat,
                                            data.fiber
                                        ],
                                        backgroundColor: ['#ff4040', '#ffd700', '#ff8c00', '#68d391', '#2c7744']
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    plugins: {
                                        legend: { position: 'top' }
                                    }
                                }
                            });

                            // Log selection to user_food_log
                            $.ajax({
                                url: 'log_food.php',
                                method: 'POST',
                                data: { food_name: data.name },
                                success: function() {
                                    console.log('Food selection logged');
                                },
                                error: function() {
                                    console.error('Error logging food selection');
                                }
                            });
                        }
                    } catch (e) {
                        nutritionContent.innerHTML = '<p class="text-danger">Error parsing response.</p>';
                        analyzeContent.innerHTML = '<p class="text-danger">Error parsing response.</p>';
                        nutritionDetails.style.display = 'block';
                        analyzeSection.style.display = 'block';
                        if (nutritionChart) nutritionChart.destroy();
                    }
                },
                error: function() {
                    nutritionContent.innerHTML = '<p class="text-danger">Error fetching nutrition data.</p>';
                    analyzeContent.innerHTML = '<p class="text-danger">Error fetching nutrition data.</p>';
                    nutritionDetails.style.display = 'block';
                    analyzeSection.style.display = 'block';
                    if (nutritionChart) nutritionChart.destroy();
                }
            });
        }
    </script>
</body>
</html>