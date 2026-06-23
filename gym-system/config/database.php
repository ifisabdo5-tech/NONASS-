<?php
// Database Configuration
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'gym_management';

try {
    $conn = new mysqli($host, $username, $password, $database);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    // Set charset to UTF-8
    $conn->set_charset("utf8mb4");
    
    // Check if we need to update the table structure
    $result = $conn->query("SHOW COLUMNS FROM members LIKE 'first_name'");
    if ($result->num_rows == 0) {
        // Check if full_name exists and split it
        $result = $conn->query("SHOW COLUMNS FROM members LIKE 'full_name'");
        if ($result->num_rows > 0) {
            // Add first_name and last_name columns
            $conn->query("ALTER TABLE members ADD COLUMN first_name VARCHAR(100) DEFAULT NULL AFTER full_name");
            $conn->query("ALTER TABLE members ADD COLUMN last_name VARCHAR(100) DEFAULT NULL AFTER first_name");
            
            // Copy data from full_name to first_name
            $conn->query("UPDATE members SET first_name = full_name");
        }
    }
    
    // Auto-migrate database - add photo column if not exists
    $result = $conn->query("SHOW COLUMNS FROM members LIKE 'photo'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE members ADD COLUMN photo VARCHAR(255) DEFAULT NULL");
    }
    
} catch (Exception $e) {
    die("Database connection error: " . $e->getMessage());
}

// Start session
session_start();

// Function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['admin_id']);
}

// Function to redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: ../auth/login.php");
        exit();
    }
}
?>

