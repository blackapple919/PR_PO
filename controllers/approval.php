<?php
session_start();
include '../includes/auth.php';

// Check authentication
requireLogin();

// Only manager and md can approve
requireRole(['manager', 'md']);

include '../config/db.php';

// Verify CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    http_response_code(403);
    die("CSRF token validation failed");
}

// Input validation
if (!isset($_POST['request_id']) || !isset($_POST['action'])) {
    http_response_code(400);
    die("ข้อมูลไม่สมบูรณ์");
}

$request_id = (int)$_POST['request_id'];
$action = strtolower(trim($_POST['action']));

if (!in_array($action, ['approve', 'reject'])) {
    http_response_code(400);
    die("การกระทำไม่ถูกต้อง");
}

$user_id = (int)$_SESSION['user']['id'];
$user_role = $_SESSION['user']['role'];

// Check if user has permission to approve this request
$check_sql = "SELECT 1 FROM approvals 
              WHERE request_id = ? 
              AND level = ? 
              AND status = 'pending'";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("is", $request_id, $user_role);
$check_stmt->execute();

if ($check_stmt->get_result()->num_rows == 0) {
    $check_stmt->close();
    http_response_code(403);
    die("คุณไม่มีสิทธิ์อนุมัติ PR นี้");
}
$check_stmt->close();

if ($action == 'approve') {
    // Use prepared statement
    $sql = "UPDATE approvals SET status='approved', approved_by=?, approved_at=NOW() 
            WHERE request_id=? AND level=?";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        http_response_code(500);
        die("Database error: " . $conn->error);
    }

    $stmt->bind_param("iss", $user_id, $request_id, $user_role);
    
    if (!$stmt->execute()) {
        $stmt->close();
        http_response_code(500);
        die("เกิดข้อผิดพลาดในการอนุมัติ: " . $stmt->error);
    }
    
    $stmt->close();

    // Update request status
    $new_status = ($user_role == 'manager') ? 'manager_approved' : 'md_approved';
    
    $sql = "UPDATE requests SET status=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        http_response_code(500);
        die("Database error: " . $conn->error);
    }
    
    $stmt->bind_param("si", $new_status, $request_id);
    $stmt->execute();
    $stmt->close();

} else {
    // Reject action - only if no previous approvals
    $check_reject = "SELECT COUNT(*) as count FROM approvals 
                     WHERE request_id = ? AND status = 'approved'";
    $stmt = $conn->prepare($check_reject);
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    if ($row['count'] > 0) {
        http_response_code(400);
        die("ไม่สามารถปฏิเสธ PR ที่ผ่านการอนุมัติแล้ว");
    }
    
    $sql = "UPDATE requests SET status='rejected' WHERE id=?";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        http_response_code(500);
        die("Database error: " . $conn->error);
    }

    $stmt->bind_param("i", $request_id);
    
    if (!$stmt->execute()) {
        $stmt->close();
        http_response_code(500);
        die("เกิดข้อผิดพลาดในการปฏิเสธ: " . $stmt->error);
    }
    
    $stmt->close();
}

$_SESSION['message'] = "ดำเนินการสำเร็จ";
header("Location: ../views/request_list.php");
exit();
?>