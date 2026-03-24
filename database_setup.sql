-- PR/PO Database Setup Script
-- การตั้งค่าฐานข้อมูลและตารางสำหรับระบบ PR/PO

-- สร้างฐานข้อมูล
CREATE DATABASE IF NOT EXISTS prpo_db;
USE prpo_db;

-- ตาราง users
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'manager', 'md') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ตาราง requests
CREATE TABLE IF NOT EXISTS requests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    user_id INT NOT NULL,
    status ENUM('pending', 'manager_approved', 'md_approved', 'rejected') DEFAULT 'pending',
    rejected_by INT DEFAULT NULL,
    rejected_at TIMESTAMP DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (rejected_by) REFERENCES users(id)
);

-- ตาราง approvals
CREATE TABLE IF NOT EXISTS approvals (
    id INT PRIMARY KEY AUTO_INCREMENT,
    request_id INT NOT NULL,
    level ENUM('manager', 'md') NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    approved_by INT DEFAULT NULL,
    approved_at TIMESTAMP DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES requests(id),
    FOREIGN KEY (approved_by) REFERENCES users(id),
    UNIQUE KEY unique_approval (request_id, level)
);

-- ตาราง purchase_orders
CREATE TABLE IF NOT EXISTS purchase_orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    request_id INT NOT NULL,
    po_number VARCHAR(50) UNIQUE NOT NULL,
    vendor_name VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES requests(id)
);

-- เพิ่มข้อมูล sample users (ต้องเปลี่ยน password)
-- Password: 'password123' (hash ด้วย password_hash('password123', PASSWORD_BCRYPT))
INSERT IGNORE INTO users (name, email, password, role) VALUES
('User Demo', 'user@example.com', '$2y$10$YIjlrJflJ0tTvm8K8WduH.5Z5c9J2Q5Z5Zm5JJ5JJJ5JJ', 'user'),
('Manager Demo', 'manager@example.com', '$2y$10$YIjlrJflJ0tTvm8K8WduH.5Z5c9J2Q5Z5Zm5JJ5JJ5JJ', 'manager'),
('MD Demo', 'md@example.com', '$2y$10$YIjlrJflJ0tTvm8K8WduH.5Z5c9J2Q5Z5Zm5JJ5JJ5JJ', 'md');

-- หมายเหตุ: ต้องอัปเดต password ด้วย PHP script ด้านล่าง
-- ใช้คำสั่งนี้เพื่อสร้าง password hash:
-- php -r "echo password_hash('password123', PASSWORD_BCRYPT);"
