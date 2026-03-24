<?php
session_start();
include '../includes/auth.php';

requireLogin();

// Create CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Dashboard - PR/PO System</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f5f5f5; }
        .header { background: white; padding: 20px; border-radius: 5px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .menu { background: white; padding: 20px; border-radius: 5px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .menu a { display: block; padding: 10px; margin: 5px 0; background: #4CAF50; color: white; text-decoration: none; border-radius: 3px; }
        .menu a:hover { background: #45a049; }
        .logout { background: #f44336 !important; }
        .logout:hover { background: #da190b !important; }
        .role-badge { display: inline-block; background: #2196F3; color: white; padding: 5px 10px; border-radius: 3px; margin-left: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>🎯 PR/PO System</h1>
        <p>ยินดีต้อนรับ: <strong><?= htmlspecialchars($_SESSION['user']['name']); ?></strong> 
        <span class="role-badge"><?= htmlspecialchars(ucfirst($_SESSION['user']['role'])); ?></span></p>
        
        <?php if (isset($_SESSION['message'])): ?>
            <div style="color: green; background: #e8f5e9; padding: 10px; border-radius: 3px;">
                ✓ <?= htmlspecialchars($_SESSION['message']); ?>
            </div>
            <?php unset($_SESSION['message']); ?>
        <?php endif; ?>
    </div>

    <div class="menu">
        <h3>📑 เมนู</h3>
        <?php 
        $menus = getMenuItems();
        foreach ($menus as $item):
        ?>
            <a href="<?= htmlspecialchars($item['href']); ?>"><?= htmlspecialchars($item['text']); ?></a>
        <?php endforeach; ?>

        <form action="../controllers/logout.php" method="POST" style="display: inline;">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']); ?>">
            <button type="submit" style="width: 100%; padding: 10px; background: #f44336; color: white; border: none; cursor: pointer; border-radius: 3px; margin-top: 10px;">🚪 Logout</button>
        </form>
    </div>

    <div style="background: white; padding: 20px; border-radius: 5px;">
        <h3>ℹ️ สารสนเทศ</h3>
        <p><strong>Role:</strong> <?= htmlspecialchars(ucfirst($_SESSION['user']['role'])); ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($_SESSION['user']['email']); ?></p>
        
        <?php
        $role = $_SESSION['user']['role'];
        if ($role === 'user') {
            echo '<p>✓ คุณสามารถสร้าง PR และติดตามสถานะการอนุมัติ</p>';
        } elseif ($role === 'manager') {
            echo '<p>✓ คุณสามารถอนุมัติ PR ชั้นที่ 1 (Manager)</p>';
        } elseif ($role === 'md') {
            echo '<p>✓ คุณสามารถอนุมัติ PR ชั้นที่ 2 (MD)</p>';
        } elseif ($role === 'purchasing') {
            echo '<p>✓ คุณสามารถสร้าง PO จากการขออนุมัติที่ได้รับอนุมัติแล้ว</p>';
        }
        ?>
    </div>
</body>
</html>
