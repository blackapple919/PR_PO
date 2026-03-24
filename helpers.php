<?php
// Database connection helper with error handling
function getDBConnection() {
    $conn = new mysqli("localhost", "root", "", "prpo_db");
    
    if ($conn->connect_error) {
        http_response_code(500);
        error_log("Database connection failed: " . $conn->connect_error);
        die("เกิดข้อผิดพลาดในการเชื่อมต่อฐานข้อมูล");
    }
    
    // Set charset to UTF8
    $conn->set_charset("utf8mb4");
    
    return $conn;
}

// CSRF Token Helper
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Sanitize output
function safe($value) {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
