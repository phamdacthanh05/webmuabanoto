CREATE DATABASE IF NOT EXISTS oto_website;
USE oto_website;

-- Bảng users
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    fullname VARCHAR(100),
    phone VARCHAR(15),
    address TEXT,
    role ENUM('admin', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Bảng cars
CREATE TABLE cars (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    brand VARCHAR(50) NOT NULL,
    model VARCHAR(50) NOT NULL,
    year INT,
    price DECIMAL(15,2) NOT NULL,
    mileage INT,
    fuel_type VARCHAR(20),
    transmission VARCHAR(20),
    color VARCHAR(20),
    description TEXT,
    images TEXT,
    is_hot BOOLEAN DEFAULT FALSE,
    is_popular BOOLEAN DEFAULT FALSE,
    status ENUM('new', 'used') DEFAULT 'new',
    seller_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (seller_id) REFERENCES users(id)
);

-- Bảng community_cars (xe cũ đăng bán)
CREATE TABLE community_cars (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    brand VARCHAR(50),
    model VARCHAR(50),
    year INT,
    price DECIMAL(15,2),
    mileage INT,
    description TEXT,
    images TEXT,
    status ENUM('pending', 'approved', 'sold') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Bảng contacts
CREATE TABLE contacts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100),
    email VARCHAR(100),
    phone VARCHAR(15),
    message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert admin mặc định
INSERT INTO users (username, email, password, fullname, role) 
VALUES ('admin', 'admin@oto.com', '$2y$10$YourHashedPassword', 'Administrator', 'admin');
-- Mật khẩu: admin123 (dùng password_hash('admin123', PASSWORD_DEFAULT) để tạo)