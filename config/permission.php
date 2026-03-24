<?php
function checkLogin() {
    if (!isset($_SESSION['user'])) {
        header("Location: ../index.php");
        exit();
    }
}

function checkRole($roles = []) {
    if (!in_array($_SESSION['user']['role'], $roles)) {
        die("⛔ คุณไม่มีสิทธิ์เข้าถึงหน้านี้");
    }
}