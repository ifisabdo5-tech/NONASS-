-- Gym Management System - Database Updates
-- Run this script to add new features

USE gym_management;

-- Add photo column to members table
ALTER TABLE members ADD COLUMN photo VARCHAR(255) DEFAULT NULL;

-- Create checkins table
CREATE TABLE IF NOT EXISTS checkins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    checkin_date DATE NOT NULL,
    checkin_time TIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE
);

-- Create index for faster lookups
CREATE INDEX idx_checkin_member ON checkins(member_id);
CREATE INDEX idx_checkin_date ON checkins(checkin_date);

