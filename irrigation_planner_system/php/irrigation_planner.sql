CREATE DATABASE IF NOT EXISTS irrigation_planner;
USE irrigation_planner;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    password_hash VARCHAR(255),
    role ENUM('farmer', 'admin') DEFAULT 'farmer'
);

CREATE TABLE farms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    crop_type VARCHAR(50),
    field_size DECIMAL(10,2),
    soil_type VARCHAR(50),
    location TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE watering_schedule (
    id INT AUTO_INCREMENT PRIMARY KEY,
    farm_id INT,
    date DATE,
    water_needed_liters DECIMAL(10,2),
    advice TEXT,
    FOREIGN KEY (farm_id) REFERENCES farms(id)
);