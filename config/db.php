<?php
$conn = new mysqli("localhost", "root", "", "prpo_db");

if ($conn->connect_error) {
    http_response_code(500);
    error_log("Database connection failed: " . $conn->connect_error);
    die("เกิดข้อผิดพลาดในการเชื่อมต่อฐานข้อมูล");
}

// Set charset to UTF8
$conn->set_charset("utf8mb4");
?>