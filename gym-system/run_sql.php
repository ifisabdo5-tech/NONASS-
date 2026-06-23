<?php
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'gym_management';

try {
    $conn = new mysqli($host, $username, $password, $database);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    // Check if photo column exists
    $result = $conn->query("SHOW COLUMNS FROM members LIKE 'photo'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE members ADD COLUMN photo VARCHAR(255) DEFAULT NULL");
        echo "Added photo column<br>";
    }
    
    echo "Database updated successfully!";
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
?>

