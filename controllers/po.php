<?php
session_start();
include '../includes/auth.php';

// Check authentication
requireLogin();

// Only purchasing role can create POs
requireRole('purchasing');

include '../config/db.php';

// Verify CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    http_response_code(403);
    die("CSRF token validation failed");
}

// Input validation
if (!isset($_POST['request_id']) || !isset($_POST['vendor'])) {
    http_response_code(400);
    die("ข้อมูลไม่สมบูรณ์");
}

$request_id = (int)$_POST['request_id'];
$vendor = trim($_POST['vendor']);

if (empty($vendor)) {
    http_response_code(400);
    die("ชื่อผู้ขายจำเป็นต้องระบุ");
}

if (strlen($vendor) > 255) {
    http_response_code(400);
    die("ชื่อผู้ขายยาวเกินไป");
}

// Check if request exists and is md_approved
$check_sql = "SELECT status FROM requests WHERE id = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("i", $request_id);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows == 0) {
    $check_stmt->close();
    http_response_code(404);
    die("ไม่พบ PR");
}

$request_row = $check_result->fetch_assoc();
$check_stmt->close();

if ($request_row['status'] !== 'md_approved') {
    http_response_code(400);
    die("PR นี้ยังไม่ได้รับการอนุมัติอย่างสมบูรณ์");
}

// Check if PO already exists
$existing_sql = "SELECT 1 FROM purchase_orders WHERE request_id = ?";
$existing_stmt = $conn->prepare($existing_sql);
$existing_stmt->bind_param("i", $request_id);
$existing_stmt->execute();

if ($existing_stmt->get_result()->num_rows > 0) {
    $existing_stmt->close();
    http_response_code(400);
    die("PO สำหรับ PR นี้มีอยู่แล้ว");
}
$existing_stmt->close();

$po_number = "PO-" . time();

// Use prepared statement
$sql = "INSERT INTO purchase_orders (request_id, po_number, vendor_name) VALUES (?, ?, ?)";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    http_response_code(500);
    die("Database error: " . $conn->error);
}

$stmt->bind_param("iss", $request_id, $po_number, $vendor);

if ($stmt->execute()) {
    $_SESSION['message'] = "สร้าง PO สำเร็จ";
    header("Location: ../views/po_list.php");
    exit();
} else {
    http_response_code(500);
    die("เกิดข้อผิดพลาดในการสร้าง PO: " . $stmt->error);
}

$stmt->close();
?>