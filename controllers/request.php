<?php
session_start();
include '../includes/auth.php';

// Check authentication
requireLogin();

// Only 'user' role can create requests
requireRole('user');

include '../config/db.php';

// Verify CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    http_response_code(403);
    die("CSRF token validation failed");
}

// Input validation
if (!isset($_POST['title']) || !isset($_POST['description'])) {
    http_response_code(400);
    die("ข้อมูลไม่สมบูรณ์");
}

$title = trim($_POST['title']);
$desc = trim($_POST['description']);
$user_id = (int)$_SESSION['user']['id'];

if (empty($title) || empty($desc)) {
    http_response_code(400);
    die("หัวข้อและคำอธิบายจำเป็นต้องระบุ");
}

if (strlen($title) > 255) {
    http_response_code(400);
    die("หัวข้อยาวเกินไป");
}

// Use prepared statement
$sql = "INSERT INTO requests (title, description, user_id, status) VALUES (?, ?, ?, 'pending')";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    http_response_code(500);
    die("Database error: " . $conn->error);
}

$stmt->bind_param("ssi", $title, $desc, $user_id);

if (!$stmt->execute()) {
    $stmt->close();
    http_response_code(500);
    die("เกิดข้อผิดพลาดในการสร้าง PR: " . $stmt->error);
}

$request_id = $conn->insert_id;
$stmt->close();

// สร้าง approval 2 ชั้น using prepared statements
$sql = "INSERT INTO approvals (request_id, level, status) VALUES (?, ?, 'pending')";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    http_response_code(500);
    die("Database error: " . $conn->error);
}

$levels = ['manager', 'md'];
foreach ($levels as $level) {
    $stmt->bind_param("is", $request_id, $level);
    if (!$stmt->execute()) {
        $stmt->close();
        http_response_code(500);
        die("เกิดข้อผิดพลาดในการสร้าง approval: " . $stmt->error);
    }
}
$stmt->close();

// Redirect with success message
$_SESSION['message'] = "สร้าง PR สำเร็จ";
header("Location: ../views/dashboard.php");
exit();
?>