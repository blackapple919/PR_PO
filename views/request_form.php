<?php
session_start();
include '../includes/auth.php';

requireLogin();
requireRole('user');

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>สร้าง PR ใหม่</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 600px; margin: 20px auto; }
        .form-container { background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        label { display: block; margin-top: 15px; font-weight: bold; }
        input, textarea { width: 100%; padding: 8px; margin-top: 5px; border: 1px solid #ddd; border-radius: 3px; box-sizing: border-box; }
        textarea { min-height: 150px; }
        button { margin-top: 15px; padding: 10px 20px; background: #4CAF50; color: white; border: none; border-radius: 3px; cursor: pointer; }
        button:hover { background: #45a049; }
        a { color: #2196F3; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="form-container">
        <a href="dashboard.php">← กลับหน้าหลัก</a>
        <h2>สร้าง Purchase Request ใหม่</h2>
        
        <form method="POST" action="../controllers/request.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']); ?>">
            
            <label>หัวข้อ:</label>
            <input type="text" name="title" placeholder="ระบุหัวข้อ PR" required maxlength="255">
            
            <label>คำอธิบาย:</label>
            <textarea name="description" placeholder="ระบุรายละเอียด PR" required maxlength="5000"></textarea>
            
            <button type="submit">📤 ส่ง PR</button>
            <a href="dashboard.php"><button type="button" style="background: #666;">ยกเลิก</button></a>
        </form>
    </div>
</body>
</html>