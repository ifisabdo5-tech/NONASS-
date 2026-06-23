<?php
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'gym_management';

try {
    // Connect without database first
    $conn = new mysqli($host, $username, $password);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    // Create database if not exists
    $conn->query("CREATE DATABASE IF NOT EXISTS $database");
    $conn->query("USE $database");
    
    // Create admins table
    $conn->query("CREATE TABLE IF NOT EXISTS admins (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Create membership_plans table
    $conn->query("CREATE TABLE IF NOT EXISTS membership_plans (
        id INT AUTO_INCREMENT PRIMARY KEY,
        plan_name VARCHAR(100) NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        duration INT NOT NULL,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Create members table
    $conn->query("CREATE TABLE IF NOT EXISTS members (
        id INT AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(100) NOT NULL,
        phone VARCHAR(20) NOT NULL,
        email VARCHAR(100) NOT NULL,
        membership_type INT,
        start_date DATE NOT NULL,
        end_date DATE NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        photo VARCHAR(255) DEFAULT NULL,
        FOREIGN KEY (membership_type) REFERENCES membership_plans(id) ON DELETE SET NULL
    )");
    
    // Create payments table
    $conn->query("CREATE TABLE IF NOT EXISTS payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        member_id INT NOT NULL,
        plan_id INT NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        payment_date DATE NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
        FOREIGN KEY (plan_id) REFERENCES membership_plans(id) ON DELETE CASCADE
    )");
    
    // Create checkins table
    $conn->query("CREATE TABLE IF NOT EXISTS checkins (
        id INT AUTO_INCREMENT PRIMARY KEY,
        member_id INT NOT NULL,
        checkin_date DATE NOT NULL,
        checkin_time TIME NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE
    )");
    
    // Insert default admin if not exists
    $result = $conn->query("SELECT * FROM admins WHERE username = 'admin'");
    if ($result->num_rows == 0) {
        $conn->query("INSERT INTO admins (username, password) VALUES ('admin', 'admin123')");
    }
    
    // Insert default plans if not exists
    $result = $conn->query("SELECT * FROM membership_plans");
    if ($result->num_rows == 0) {
        $conn->query("INSERT INTO membership_plans (plan_name, price, duration, description) VALUES 
            ('Monthly', 500, 1, 'One month access to all facilities'),
            ('3 Months', 1400, 3, 'Three months access with discount'),
            ('6 Months', 2500, 6, 'Six months access with great savings'),
            ('1 Year', 4500, 12, 'Full year access best value')");
    }
    
    echo "Database setup completed successfully!";
    
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
?>
