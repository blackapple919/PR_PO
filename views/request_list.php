<?php
session_start();
include '../includes/auth.php';

requireLogin();

include '../config/db.php';

// Create CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fetch requests based on user role
$user_id = (int)$_SESSION['user']['id'];
$user_role = $_SESSION['user']['role'];

if ($user_role == 'user') {
    // Regular user sees only their own requests
    $sql = "SELECT * FROM requests WHERE user_id = ? ORDER BY created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $page_title = "📄 รายการ PR ของฉัน";
} elseif ($user_role == 'manager') {
    // Manager sees all requests pending manager approval
    $sql = "SELECT DISTINCT r.* FROM requests r
            JOIN approvals a ON r.id = a.request_id
            WHERE a.level = 'manager' AND a.status = 'pending'
            ORDER BY r.created_at DESC";
    $stmt = $conn->prepare($sql);
    $page_title = "📋 รายการ PR รอการอนุมัติ (Manager)";
} elseif ($user_role == 'md') {
    // MD sees all requests pending md approval
    $sql = "SELECT DISTINCT r.* FROM requests r
            JOIN approvals a ON r.id = a.request_id
            WHERE a.level = 'md' AND a.status = 'pending'
            ORDER BY r.created_at DESC";
    $stmt = $conn->prepare($sql);
    $page_title = "📋 รายการ PR รอการอนุมัติ (MD)";
} elseif ($user_role == 'purchasing') {
    // Purchasing sees only md_approved requests
    $sql = "SELECT * FROM requests WHERE status = 'md_approved' ORDER BY created_at DESC";
    $stmt = $conn->prepare($sql);
    $page_title = "📋 รายการ PR (สร้าง PO)";
} else {
    die("Unknown role");
}

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title><?= htmlspecialchars($page_title); ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: #4CAF50; color: white; }
        .status-pending { color: orange; }
        .status-manager_approved { color: blue; }
        .status-md_approved { color: green; }
        .status-rejected { color: red; }
        a { color: #2196F3; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <h2><?= htmlspecialchars($page_title); ?></h2>
    <a href="dashboard.php">← กลับหน้าหลัก</a><br><br>
    
    <table>
        <tr>
            <th>ID</th>
            <th>หัวข้อ</th>
            <th>สถานะ</th>
            <th>ผู้สร้าง</th>
            <th>วันที่สร้าง</th>
            <th>การกระทำ</th>
        </tr>
        
        <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['id']); ?></td>
                <td><?= htmlspecialchars($row['title']); ?></td>
                <td class="status-<?= htmlspecialchars($row['status']); ?>">
                    <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $row['status']))); ?>
                </td>
                <td>
                    <?php
                    // Get creator name if different from current user
                    $creator_sql = "SELECT name FROM users WHERE id = ?";
                    $creator_stmt = $conn->prepare($creator_sql);
                    $creator_stmt->bind_param("i", $row['user_id']);
                    $creator_stmt->execute();
                    $creator_result = $creator_stmt->get_result();
                    $creator_row = $creator_result->fetch_assoc();
                    $creator_stmt->close();
                    echo htmlspecialchars($creator_row['name'] ?? 'Unknown');
                    ?>
                </td>
                <td><?= htmlspecialchars(date('Y-m-d H:i', strtotime($row['created_at']))); ?></td>
                <td>
                    <a href="request_detail.php?id=<?= htmlspecialchars($row['id']); ?>">ดู</a>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>
    
    <?php if ($result->num_rows == 0): ?>
        <p style="color: #666;">ไม่มีรายการ PR</p>
    <?php endif; ?>
    
    <?php $stmt->close(); ?>
</body>
</html>