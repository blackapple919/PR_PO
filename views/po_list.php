<?php
session_start();
include '../includes/auth.php';

requireLogin();
requireRole('purchasing');

include '../config/db.php';

// Create CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fetch all purchase orders with request info
$sql = "SELECT po.*, r.title, r.user_id FROM purchase_orders po 
        JOIN requests r ON po.request_id = r.id 
        ORDER BY po.created_at DESC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Database error: " . $conn->error);
}

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>รายการ PO</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: #2196F3; color: white; }
        a { color: #2196F3; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <h2>🧾 รายการ Purchase Order</h2>
    <a href="dashboard.php">← กลับหน้าหลัก</a><br><br>
    
    <table>
        <tr>
            <th>ID</th>
            <th>PO Number</th>
            <th>หัวข้อ</th>
            <th>Vendor</th>
            <th>วันที่สร้าง</th>
            <th>การกระทำ</th>
        </tr>
        
        <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['id']); ?></td>
                <td><?= htmlspecialchars($row['po_number']); ?></td>
                <td><?= htmlspecialchars($row['title']); ?></td>
                <td><?= htmlspecialchars($row['vendor_name']); ?></td>
                <td><?= htmlspecialchars(date('Y-m-d H:i', strtotime($row['created_at']))); ?></td>
                <td>
                    <a href="../pdf/generate_po.php?po=<?= htmlspecialchars($row['po_number']); ?>" target="_blank">📄 PDF</a>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>
    
    <?php if ($result->num_rows == 0): ?>
        <p style="color: #666;">ไม่มีรายการ PO</p>
    <?php endif; ?>
    
    <?php $stmt->close(); ?>
</body>
</html>