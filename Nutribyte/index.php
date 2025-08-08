<?php
session_start();
require_once 'db.php';

// If user is logged in, redirect to their respective dashboard
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        header("Location: admin_dashboard.php");
    } else {
        header("Location: user_dashboard.php");
    }
    exit();
} else {
    // If not logged in, show the front page
    header("Location: front_page.php");
    exit();
}
?>
