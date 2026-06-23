-- Gym Management System Database (Clean - No Checkins)
-- Create database
CREATE DATABASE IF NOT EXISTS gym_management;
USE gym_management;

-- Admins table
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Membership Plans table
CREATE TABLE IF NOT EXISTS membership_plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    plan_name VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    duration INT NOT NULL COMMENT 'Duration in months',
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Members table
CREATE TABLE IF NOT EXISTS members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    membership_type INT,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    photo VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (membership_type) REFERENCES membership_plans(id) ON DELETE SET NULL
);

-- Payments table
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    plan_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES membership_plans(id) ON DELETE CASCADE
);

-- Insert default admin (username: admin, password: admin123 - hashed)
INSERT INTO admins (username, password) VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Insert default membership plans
INSERT INTO membership_plans (plan_name, price, duration, description) VALUES 
('Monthly', 500.00, 1, 'One month access to all facilities'),
('3 Months', 1400.00, 3, 'Three months access with discount'),
('6 Months', 2500.00, 6, 'Six months access with great savings'),
('1 Year', 4500.00, 12, 'Full year access best value');

-- Note: No checkins table created

-- =======================================
-- MIGRATIONS FOR AUTO PAYMENT INITIALIZATION
-- =======================================

-- Add columns to payments table
ALTER TABLE payments 
ADD COLUMN payment_status ENUM('pending', 'paid', 'cancelled', 'expired') DEFAULT 'pending' AFTER payment_date,
ADD COLUMN start_date DATE AFTER payment_status,
ADD COLUMN end_date DATE AFTER start_date;

-- Rename duration to duration_months in membership_plans for clarity
ALTER TABLE membership_plans CHANGE COLUMN duration duration_months INT NOT NULL COMMENT 'Duration in months';

