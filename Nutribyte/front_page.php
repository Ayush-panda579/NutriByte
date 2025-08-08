<?php
session_start();
require_once 'db.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        header('Location: admin_dashboard.php');
    } else {
        header('Location: user_dashboard.php');
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriByte - Immersive Nutrition Tracking</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700;800&display=swap" rel="stylesheet">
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
            height: 100vh;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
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

        .hero-content {
            text-align: center;
            color: white;
            z-index: 10;
            transform-style: preserve-3d;
            animation: slideIn3d 1s ease-out;
            max-width: 800px;
        }

        .hero-title {
            font-size: 4.5rem;
            font-weight: 800;
            margin-bottom: 1rem;
            text-shadow: 0 8px 20px rgba(0, 0, 0, 0.4);
            transform: translateZ(60px);
            animation: glow 2s ease-in-out infinite alternate;
        }

        .hero-subtitle {
            font-size: 1.6rem;
            margin-bottom: 2rem;
            opacity: 0.9;
            transform: translateZ(40px);
        }

        /* Nutrition Counter */
        .nutrition-counter {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 1.5rem;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            transform-style: preserve-3d;
            transition: transform 0.3s ease;
            max-width: 500px;
            margin: 0 auto;
        }

        .nutrition-counter:hover {
            transform: translateY(-10px) translateZ(20px);
        }

        .nutrition-counter input {
            border-radius: 25px;
            border: 1px solid #68d391;
            background: rgba(255, 255, 255, 0.95);
            padding: 10px 20px;
            width: 100%;
            margin-bottom: 1rem;
        }

        .nutrition-counter button {
            background: linear-gradient(135deg, #38a169, #68d391);
            border: none;
            border-radius: 25px;
            padding: 10px 20px;
            color: white;
            font-weight: 600;
            width: 100%;
            transition: transform 0.3s ease;
        }

        .nutrition-counter button:hover {
            transform: translateZ(10px);
        }

        .nutrition-counter button:disabled {
            background: #6b7280;
            cursor: not-allowed;
        }

        #nutrition-results {
            margin-top: 1rem;
            color: white;
            background: rgba(0, 0, 0, 0.3);
            border-radius: 10px;
            padding: 1rem;
            transform: translateZ(10px);
        }

        #query-counter {
            font-size: 0.9rem;
            color: #9ae6b4;
            margin-top: 0.5rem;
        }

        /* 3D Buttons */
        .btn-3d {
            padding: 15px 40px;
            font-size: 1.2rem;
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
            position: relative;
            overflow: hidden;
        }

        .btn-3d::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
            transition: left 0.5s ease;
        }

        .btn-3d:hover::before {
            left: 100%;
        }

        .btn-3d:hover {
            transform: translateY(-5px) translateZ(15px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.4);
        }

        .btn-secondary-3d {
            background: linear-gradient(135deg, #68d391, #9ae6b4);
        }

        /* Modal Pop-Up */
        .modal-content {
            background: linear-gradient(135deg, #2c7744, #38a169);
            color: white;
            border: none;
            border-radius: 15px;
            transform-style: preserve-3d;
        }

        .modal-header {
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }

        .modal-title {
            font-weight: 700;
        }

        .modal-body {
            font-size: 1.1rem;
        }

        .modal-footer {
            border-top: 1px solid rgba(255, 255, 255, 0.2);
        }

        /* Features Section */
        .features-section {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 5rem 0;
        }

        .card-3d {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 2rem;
            margin: 1rem;
            transform-style: preserve-3d;
            transition: all 0.3s ease;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .card-3d:hover {
            transform: translateY(-10px) rotateX(5deg) rotateY(5deg);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
        }

        .feature-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 1rem;
            background: linear-gradient(135deg, #2c7744, #38a169);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
            transform: translateZ(20px);
            transition: transform 0.3s ease;
        }

        .card-3d:hover .feature-icon {
            transform: translateZ(30px) rotateY(360deg);
        }

        /* CTA Section */
        .cta-section {
            background: linear-gradient(135deg, #2d3436 0%, #636e72 100%);
            color: white;
            padding: 5rem 0;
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

        @keyframes glow {
            from {
                text-shadow: 0 8px 20px rgba(0, 0, 0, 0.4);
            }
            to {
                text-shadow: 0 8px 20px rgba(255, 255, 255, 0.3);
            }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 3rem;
            }

            .hero-subtitle {
                font-size: 1.3rem;
            }

            .card-3d {
                margin: 0.5rem;
                padding: 1.5rem;
            }

            .btn-3d {
                padding: 10px 30px;
                font-size: 1rem;
            }

            .nutrition-counter {
                padding: 1rem;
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
                        <a class="nav-link" href="#features">Features</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#about">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="register.php">Register</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section with Nutrition Counter -->
    <section class="hero-3d">
        <canvas id="three-canvas"></canvas>
        <div class="container hero-content">
            <h1 class="hero-title">NutriByte: 3D Nutrition Revolution</h1>
            <p class="hero-subtitle">Explore nutritional insights with immersive 3D visuals</p>
            <div class="nutrition-counter">
                <input type="text" id="food-input" placeholder="Enter food name (e.g., Apple)" required>
                <button id="search-btn" onclick="searchNutrition()">Get Nutrition Info</button>
                <div id="nutrition-results"></div>
                <p id="query-counter"></p>
            </div>
            <div class="mt-4">
                <a href="register.php" class="btn-3d">Start Your Journey</a>
                <a href="login.php" class="btn-3d btn-secondary-3d">Login</a>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features-section" id="features">
        <div class="container">
            <h2 class="text-center mb-5 fw-bold" style="font-size: 3rem; color: #2d3436;">Why NutriByte?</h2>
            <div class="row">
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card-3d text-center">
                        <div class="feature-icon"><i class="fas fa-utensils"></i></div>
                        <h4 class="fw-bold mb-3">Interactive 3D Tracking</h4>
                        <p class="text-muted">Visualize your meals in 3D with real-time nutritional breakdowns.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card-3d text-center">
                        <div class="feature-icon"><i class="fas fa-chart-pie"></i></div>
                        <h4 class="fw-bold mb-3">Smart Analytics</h4>
                        <p class="text-muted">Explore your health data with dynamic 3D charts and AI-driven insights.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card-3d text-center">
                        <div class="feature-icon"><i class="fas fa-database"></i></div>
                        <h4 class="fw-bold mb-3">Rich Food Database</h4>
                        <p class="text-muted">Access a vast library of foods with detailed 3D nutritional models.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container text-center">
            <h2 class="mb-4 fw-bold" style="font-size: 3rem;">Join the Nutrition Revolution</h2>
            <p class="lead mb-5" style="font-size: 1.3rem;">Transform your health with NutriByte’s cutting-edge 3D tracking.</p>
            <a href="register.php" class="btn-3d" style="font-size: 1.3rem; padding: 20px 50px;">Get Started Now</a>
        </div>
    </section>

    <!-- Login/Register Modal -->
    <div class="modal fade" id="authModal" tabindex="-1" aria-labelledby="authModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="authModalLabel">Join NutriByte</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>You've reached the limit of 3 free nutrition queries. Log in or register to continue exploring!</p>
                </div>
                <div class="modal-footer">
                    <a href="login.php" class="btn btn-3d btn-secondary-3d">Login</a>
                    <a href="register.php" class="btn btn-3d">Register</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r134/three.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Three.js Setup for Hero Section
        const scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(75, window.innerWidth / window.innerHeight, 0.1, 1000);
        const renderer = new THREE.WebGLRenderer({ canvas: document.getElementById('three-canvas'), alpha: true });
        renderer.setSize(window.innerWidth, window.innerHeight);

        // Add ambient light
        const ambientLight = new THREE.AmbientLight(0xffffff, 0.6);
        scene.add(ambientLight);

        // Add directional light
        const directionalLight = new THREE.DirectionalLight(0xffffff, 0.5);
        directionalLight.position.set(1, 1, 1);
        scene.add(directionalLight);

        // Create 3D fruit models (simplified spheres with fruit-like appearance)
        const fruitGeometries = [
            new THREE.SphereGeometry(0.5, 32, 32), // Apple
            new THREE.SphereGeometry(0.4, 32, 16), // Banana (slightly elongated)
            new THREE.SphereGeometry(0.45, 32, 32) // Orange
        ];
        const fruitMaterials = [
            new THREE.MeshPhongMaterial({ color: 0xff4040, shininess: 100, specular: 0xaaaaaa }), // Apple (red)
            new THREE.MeshPhongMaterial({ color: 0xffd700, shininess: 80, specular: 0xaaaaaa }), // Banana (yellow)
            new THREE.MeshPhongMaterial({ color: 0xff8c00, shininess: 100, specular: 0xaaaaaa }) // Orange
        ];
        const fruits = fruitGeometries.map((geom, i) => {
            const mesh = new THREE.Mesh(geom, fruitMaterials[i]);
            mesh.position.set(
                (Math.random() - 0.5) * 10,
                (Math.random() - 0.5) * 5,
                (Math.random() - 0.5) * 5
            );
            // Slightly scale banana to elongate
            if (i === 1) {
                mesh.scale.set(0.8, 1.2, 0.8);
            }
            scene.add(mesh);
            return mesh;
        });

        camera.position.z = 5;

        // Animation loop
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

        // Handle window resize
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

        // Intersection observer for cards
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0) rotateX(0deg) rotateY(0deg)';
                }
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });

        document.querySelectorAll('.card-3d').forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(50px) rotateX(10deg) rotateY(10deg)';
            card.style.transition = 'all 0.6s ease';
            observer.observe(card);
        });

        // Nutrition Counter Logic
        const maxQueries = 3;
        let queryCount = parseInt(localStorage.getItem('nutritionQueries')) || 0;
        const queryCounter = document.getElementById('query-counter');
        const searchBtn = document.getElementById('search-btn');
        const foodInput = document.getElementById('food-input');
        const resultsDiv = document.getElementById('nutrition-results');

        function updateQueryCounter() {
            queryCounter.innerHTML = `Queries remaining: ${maxQueries - queryCount}`;
            if (queryCount >= maxQueries) {
                searchBtn.disabled = true;
                foodInput.disabled = true;
                resultsDiv.innerHTML = '<p>Query limit reached. Please log in or register.</p>';
                showAuthModal();
            }
        }

        function showAuthModal() {
            const authModal = new bootstrap.Modal(document.getElementById('authModal'), {
                backdrop: 'static',
                keyboard: false
            });
            authModal.show();
        }

        updateQueryCounter();

        function searchNutrition() {
            if (queryCount >= maxQueries) {
                showAuthModal();
                return;
            }

            const foodName = foodInput.value.trim();
            
            if (!foodName) {
                resultsDiv.innerHTML = '<p>Please enter a food name.</p>';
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
                            resultsDiv.innerHTML = `<p>${data.error}</p>`;
                        } else {
                            resultsDiv.innerHTML = `
                                <h5>${data.name}</h5>
                                <p>Calories: ${data.calories} kcal</p>
                                <p>Weight: ${data.grams} g</p>
                                <p>Protein: ${data.protein} g</p>
                                <p>Carbs: ${parseFloat(data.carbs_simple) + parseFloat(data.carbs_complex)} g</p>
                                <p>Fat: ${data.fat} g</p>
                                <p>Fiber: ${data.fiber} g</p>
                            `;
                            queryCount++;
                            localStorage.setItem('nutritionQueries', queryCount);
                            updateQueryCounter();
                        }
                    } catch (e) {
                        resultsDiv.innerHTML = '<p>Error parsing response.</p>';
                    }
                },
                error: function() {
                    resultsDiv.innerHTML = '<p>Error fetching nutrition data.</p>';
                }
            });
        }
    </script>
</body>
</html>