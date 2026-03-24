<?php
session_start();
include '../config/db.php';

// Check if form submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die("Method not allowed");
}

// Input validation
if (!isset($_POST['email']) || !isset($_POST['password'])) {
    http_response_code(400);
    die("ข้อมูลไม่สมบูรณ์");
}

$email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
$password = $_POST['password'];

if (empty($email) || empty($password)) {
    http_response_code(400);
    die("อีเมลและรหัสผ่านจำเป็นต้องระบุ");
}

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    die("รูปแบบอีเมลไม่ถูกต้อง");
}

// Check database connection
if (!$conn) {
    http_response_code(500);
    die("เกิดข้อผิดพลาดในการเชื่อมต่อฐานข้อมูล");
}

// Use prepared statement
$sql = "SELECT * FROM users WHERE email=?";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    http_response_code(500);
    error_log("Prepare error: " . $conn->error);
    die("ข้อผิดพลาดฐานข้อมูล");
}

$stmt->bind_param("s", $email);

if (!$stmt->execute()) {
    http_response_code(500);
    error_log("Execute error: " . $stmt->error);
    die("ข้อผิดพลาดฐานข้อมูล");
}

$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    
    // Verify password using password_verify()
    if (password_verify($password, $user['password'])) {
        // Login successful
        $_SESSION['user'] = $user;
        $stmt->close();
        header("Location: ../views/dashboard.php");
        exit();
    } else {
        // Wrong password
        $stmt->close();
        header("Location: ../views/login.php?error=wrong_password");
        exit();
    }
} else {
    // User not found
    $stmt->close();
    header("Location: ../views/login.php?error=user_not_found");
    exit();
}

$stmt->close();
$conn->close();
?>