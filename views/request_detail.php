<?php
session_start();
include '../includes/auth.php';

requireLogin();

include '../config/db.php';

// Input validation
if (!isset($_GET['id']) || empty($_GET['id'])) {
    http_response_code(400);
    die("ระบุ ID ของ PR");
}

$request_id = (int)$_GET['id'];
$user_id = (int)$_SESSION['user']['id'];
$user_role = $_SESSION['user']['role'];

// Fetch request details
$sql = "SELECT r.*, u.name as created_by_name FROM requests r 
        JOIN users u ON r.user_id = u.id 
        WHERE r.id = ?";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    http_response_code(500);
    die("Database error");
}

$stmt->bind_param("i", $request_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    http_response_code(404);
    die("ไม่พบ PR");
}

$request = $result->fetch_assoc();
$stmt->close();

// Check permission: user can only see their own requests, others can see all if they have approval role
if ($user_role == 'user' && $request['user_id'] != $user_id) {
    http_response_code(403);
    die("Unauthorized");
}

// Create CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fetch approval status
$sql = "SELECT * FROM approvals WHERE request_id = ? ORDER BY level";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $request_id);
$stmt->execute();
$approvals_result = $stmt->get_result();

// Check if current user can approve this request
$can_approve = false;
if (in_array($user_role, ['manager', 'md'])) {
    $check_sql = "SELECT 1 FROM approvals 
                  WHERE request_id = ? 
                  AND level = ? 
                  AND status = 'pending'";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("is", $request_id, $user_role);
    $check_stmt->execute();
    $can_approve = $check_stmt->get_result()->num_rows > 0;
    $check_stmt->close();
}

// Check if PO can be created
$can_create_po = false;
if ($user_role == 'purchasing' && $request['status'] == 'md_approved') {
    $check_sql = "SELECT 1 FROM purchase_orders WHERE request_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("i", $request_id);
    $check_stmt->execute();
    $can_create_po = $check_stmt->get_result()->num_rows == 0;
    $check_stmt->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>รายละเอียด PR</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .request-detail { background-color: #f9f9f9; padding: 15px; border-radius: 5px; margin-bottom: 15px; }
        .approval-status { margin-top: 20px; }
        .approval-row { padding: 10px; border-bottom: 1px solid #ddd; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 8px; text-align: left; border-bottom: 1px solid #ddd; }
        .btn { padding: 8px 15px; margin-right: 10px; cursor: pointer; border: none; border-radius: 3px; }
        .btn-approve { background-color: green; color: white; }
        .btn-approve:hover { background-color: darkgreen; }
        .btn-reject { background-color: red; color: white; }
        .btn-reject:hover { background-color: darkred; }
        .btn-po { background-color: #2196F3; color: white; }
        .btn-po:hover { background-color: #0b7dda; }
        .no-permission { color: #999; font-size: 12px; }
    </style>
</head>
<body>
    <a href="request_list.php">← กลับรายการ PR</a><br><br>
    
    <h2>รายละเอียด Purchase Request</h2>
    
    <div class="request-detail">
        <p><strong>ID:</strong> <?= htmlspecialchars($request['id']); ?></p>
        <p><strong>หัวข้อ:</strong> <?= htmlspecialchars($request['title']); ?></p>
        <p><strong>คำอธิบาย:</strong></p>
        <p><?= nl2br(htmlspecialchars($request['description'])); ?></p>
        <p><strong>สร้างโดย:</strong> <?= htmlspecialchars($request['created_by_name']); ?></p>
        <p><strong>สถานะ:</strong> <strong style="color: green;"><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $request['status']))); ?></strong></p>
        <p><strong>วันที่สร้าง:</strong> <?= htmlspecialchars(date('Y-m-d H:i', strtotime($request['created_at']))); ?></p>
    </div>
    
    <div class="approval-status">
        <h3>ระดับการอนุมัติ</h3>
        <table>
            <tr>
                <th>ระดับ</th>
                <th>สถานะ</th>
                <th>อนุมัติโดย</th>
                <th>เวลา</th>
            </tr>
            <?php while ($approval = $approvals_result->fetch_assoc()): ?>
                <tr>
                    <td><strong><?= htmlspecialchars(ucfirst($approval['level'])); ?></strong></td>
                    <td>
                        <?php 
                        if ($approval['status'] == 'pending') {
                            echo '<span style="color: orange;">⏳ รอการอนุมัติ</span>';
                        } elseif ($approval['status'] == 'approved') {
                            echo '<span style="color: green;">✓ อนุมัติแล้ว</span>';
                        } else {
                            echo '<span style="color: red;">✗ ปฏิเสธ</span>';
                        }
                        ?>
                    </td>
                    <td><?= $approval['approved_by'] ? htmlspecialchars($approval['approved_by']) : '-'; ?></td>
                    <td><?= $approval['approved_at'] ? htmlspecialchars(date('Y-m-d H:i', strtotime($approval['approved_at']))) : '-'; ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>
    
    <!-- Approve/Reject Buttons (Manager & MD only) -->
    <?php if ($can_approve): ?>
    <div style="margin-top: 20px; padding: 15px; background: #e3f2fd; border-radius: 5px;">
        <h3>🔔 ดำเนินการ</h3>
        <p style="color: #1976d2;"><strong>คุณมีสิทธิ์อนุมัติ PR นี้</strong></p>
        
        <form method="POST" action="../controllers/approval.php" style="display: inline;">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']); ?>">
            <input type="hidden" name="request_id" value="<?= htmlspecialchars($request['id']); ?>">
            <input type="hidden" name="action" value="approve">
            <button type="submit" class="btn btn-approve">✓ อนุมัติ</button>
        </form>
        
        <form method="POST" action="../controllers/approval.php" style="display: inline;">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']); ?>">
            <input type="hidden" name="request_id" value="<?= htmlspecialchars($request['id']); ?>">
            <input type="hidden" name="action" value="reject">
            <button type="submit" class="btn btn-reject">✗ ปฏิเสธ</button>
        </form>
    </div>
    <?php elseif (in_array($user_role, ['manager', 'md'])): ?>
    <div style="margin-top: 20px; padding: 15px; background: #f5f5f5; border-radius: 5px;">
        <p class="no-permission">ℹ️ PR นี้ไม่ต้องการการอนุมัติจากคุณในตอนนี้</p>
    </div>
    <?php endif; ?>

    <!-- Create PO Button (Purchasing only) -->
    <?php if ($can_create_po): ?>
    <div style="margin-top: 20px; padding: 15px; background: #f3e5f5; border-radius: 5px;">
        <h3>📝 สร้าง Purchase Order</h3>
        <p style="color: #7b1fa2;"><strong>PR นี้พร้อมสร้าง PO</strong></p>
        
        <form method="POST" action="../controllers/po.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']); ?>">
            <input type="hidden" name="request_id" value="<?= htmlspecialchars($request['id']); ?>">
            
            <label>ชื่อผู้ขาย:</label><br>
            <input type="text" name="vendor" placeholder="ระบุชื่อผู้ขาย" required maxlength="255" style="padding: 8px; width: 300px;"><br><br>
            
            <button type="submit" class="btn btn-po">📄 สร้าง PO</button>
        </form>
    </div>
    <?php endif; ?>

    <?php $stmt->close(); ?>
</body>
</html>