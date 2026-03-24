<?php
session_start();

// Verify CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    http_response_code(403);
    die("CSRF token validation failed");
}

// Destroy session
session_unset();
session_destroy();

// Redirect to login
header("Location: ../views/login.php");
exit();
?>