<?php
/**
 * Database Migration Script - Clean Setup
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

$conn = new mysqli("localhost", "root", "", "");

if ($conn->connect_error) {
    die("Connection Error: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

echo "<h2>PR/PO Database Setup</h2>";

// Step 1: Drop and recreate database
echo "<h3>Step 1: เตรียมฐานข้อมูล...</h3>";

$conn->query("DROP DATABASE IF EXISTS prpo_db");
echo "✓ Dropped old database<br>";

if (!$conn->query("CREATE DATABASE prpo_db")) {
    die("✗ Error: " . $conn->error);
}
echo "✓ Database created<br>";

if (!$conn->select_db("prpo_db")) {
    die("✗ Error: " . $conn->error);
}
echo "✓ Database selected<br>";

// Step 2: Create tables
echo "<h3>Step 2: สร้างตาราง...</h3>";

// Users table
if ($conn->query("CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'manager', 'md', 'purchasing') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")) {
    echo "✓ Table 'users' created<br>";
} else {
    die("✗ Error: " . $conn->error);
}

// Requests table
if ($conn->query("CREATE TABLE requests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description LONGTEXT NOT NULL,
    user_id INT NOT NULL,
    status ENUM('pending', 'manager_approved', 'md_approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")) {
    echo "✓ Table 'requests' created<br>";
} else {
    die("✗ Error: " . $conn->error);
}

// Approvals table
if ($conn->query("CREATE TABLE approvals (
    id INT PRIMARY KEY AUTO_INCREMENT,
    request_id INT NOT NULL,
    level ENUM('manager', 'md') NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    approved_by INT DEFAULT NULL,
    approved_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY unique_approval (request_id, level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")) {
    echo "✓ Table 'approvals' created<br>";
} else {
    die("✗ Error: " . $conn->error);
}

// Purchase orders table
if ($conn->query("CREATE TABLE purchase_orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    request_id INT NOT NULL,
    po_number VARCHAR(50) UNIQUE NOT NULL,
    vendor_name VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")) {
    echo "✓ Table 'purchase_orders' created<br>";
} else {
    die("✗ Error: " . $conn->error);
}

// Step 3: Insert sample users
echo "<h3>Step 3: เพิ่มผู้ใช้...</h3>";

$users = [
    ['User Demo', 'user@example.com', 'password123', 'user'],
    ['Manager Demo', 'manager@example.com', 'password123', 'manager'],
    ['MD Demo', 'md@example.com', 'password123', 'md'],
    ['Purchasing Demo', 'purchasing@example.com', 'password123', 'purchasing'],
];

foreach ($users as $user) {
    $name = $user[0];
    $email = $user[1];
    $password = password_hash($user[2], PASSWORD_BCRYPT);
    $role = $user[3];
    
    $insert_sql = "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($insert_sql);
    
    if (!$stmt) {
        echo "✗ Prepare Error: " . $conn->error . "<br>";
        continue;
    }
    
    $stmt->bind_param("ssss", $name, $email, $password, $role);
    
    if ($stmt->execute()) {
        echo "✓ Created: " . htmlspecialchars($email) . " (password: password123)<br>";
    } else {
        echo "✗ Error: " . $stmt->error . "<br>";
    }
    $stmt->close();
}

echo "<h3 style='color:green;'>✓ Setup สำเร็จ!</h3>";
echo "<p><strong>ข้อมูล Login:</strong></p>";
echo "<table border='1' cellpadding='10'>";
echo "<tr><th>Email</th><th>Password</th><th>Role</th></tr>";
echo "<tr><td>user@example.com</td><td>password123</td><td>User</td></tr>";
echo "<tr><td>manager@example.com</td><td>password123</td><td>Manager</td></tr>";
echo "<tr><td>md@example.com</td><td>password123</td><td>MD</td></tr>";
echo "</table>";
echo "<p><br><a href='views/login.php'><button style='padding:10px 20px; background:#4CAF50; color:white; border:none; cursor:pointer;'>ไปที่ Login →</button></a></p>";

$conn->close();
?>