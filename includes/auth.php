<?php
/**
 * Role-Based Access Control Helper
 * ตรวจสอบสิทธิ์ของผู้ใช้
 */

/**
 * ตรวจสอบว่าผู้ใช้ logged in หรือไม่
 */
function requireLogin() {
    if (!isset($_SESSION['user'])) {
        header("Location: ../views/login.php");
        exit();
    }
}

/**
 * ตรวจสอบ role ของผู้ใช้
 */
function requireRole($required_roles) {
    requireLogin();
    
    if (!is_array($required_roles)) {
        $required_roles = [$required_roles];
    }
    
    if (!in_array($_SESSION['user']['role'], $required_roles)) {
        http_response_code(403);
        die("คุณไม่มีสิทธิ์เข้าถึงหน้านี้");
    }
}

/**
 * ตรวจสอบว่ามี role หรือไม่
 */
function hasRole($role) {
    if (!isset($_SESSION['user'])) {
        return false;
    }
    return $_SESSION['user']['role'] === $role;
}

/**
 * ตรวจสอบว่ามี roles ใดก็ได้หรือไม่
 */
function hasAnyRole($roles) {
    if (!isset($_SESSION['user'])) {
        return false;
    }
    return in_array($_SESSION['user']['role'], $roles);
}

/**
 * ตรวจสอบว่า PO สามารถสร้างได้หรือไม่
 * (เฉพาะ purchasing และหลัง MD approved)
 */
function canCreatePO($request_id) {
    if (!hasRole('purchasing')) {
        return false;
    }
    
    // Check if request is md_approved
    include '../config/db.php';
    $sql = "SELECT status FROM requests WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        return false;
    }
    
    $row = $result->fetch_assoc();
    $stmt->close();
    
    return $row['status'] === 'md_approved';
}

/**
 * ตรวจสอบว่าสามารถ approve/reject ได้หรือไม่
 */
function canApproveRequest($request_id) {
    if (!hasAnyRole(['manager', 'md'])) {
        return false;
    }
    
    include '../config/db.php';
    
    $user_role = $_SESSION['user']['role'];
    $user_id = $_SESSION['user']['id'];
    
    // Check if user is the right approver for this status
    $sql = "SELECT r.status FROM requests r 
            WHERE r.id = ? 
            AND EXISTS (
                SELECT 1 FROM approvals a 
                WHERE a.request_id = r.id 
                AND a.level = ? 
                AND a.status = 'pending'
            )";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $request_id, $user_role);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    
    return $result->num_rows > 0;
}

/**
 * Get menu items based on role
 */
function getMenuItems() {
    $role = $_SESSION['user']['role'];
    
    $menus = [
        'user' => [
            ['text' => '➕ สร้าง PR', 'href' => 'request_form.php'],
            ['text' => '📄 รายการ PR ของฉัน', 'href' => 'request_list.php'],
        ],
        'manager' => [
            ['text' => '📋 รายการ PR รอการอนุมัติ', 'href' => 'request_list.php'],
            ['text' => '✅ รายการ PR ของฉัน', 'href' => 'request_list.php'],
        ],
        'md' => [
            ['text' => '📋 รายการ PR รอการอนุมัติ', 'href' => 'request_list.php'],
            ['text' => '✅ รายการ PR ของฉัน', 'href' => 'request_list.php'],
        ],
        'purchasing' => [
            ['text' => '📋 รายการ PR (สร้าง PO)', 'href' => 'request_list.php'],
            ['text' => '🧾 รายการ PO ของฉัน', 'href' => 'po_list.php'],
        ],
    ];
    
    return $menus[$role] ?? [];
}
?>
