<?php
session_start();

// Check authentication
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    die("Unauthorized");
}

// Input validation
if (!isset($_GET['po']) || empty($_GET['po'])) {
    http_response_code(400);
    die("ระบุหมายเลข PO");
}

$po_number = preg_replace('/[^A-Za-z0-9\-]/', '', $_GET['po']);

if (empty($po_number)) {
    http_response_code(400);
    die("หมายเลข PO ไม่ถูกต้อง");
}

require_once('../vendor/autoload.php');

use Dompdf\Dompdf;

// Fetch PO data from database
include '../config/db.php';

$sql = "SELECT po.*, r.title, r.description FROM purchase_orders po 
        JOIN requests r ON po.request_id = r.id 
        WHERE po.po_number = ?";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    http_response_code(500);
    die("Database error");
}

$stmt->bind_param("s", $po_number);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    http_response_code(404);
    die("ไม่พบ PO");
}

$po = $result->fetch_assoc();
$stmt->close();

$html = "<h1>Purchase Order</h1>";
$html .= "<p><strong>PO Number:</strong> " . htmlspecialchars($po['po_number']) . "</p>";
$html .= "<p><strong>Vendor:</strong> " . htmlspecialchars($po['vendor_name']) . "</p>";
$html .= "<p><strong>Title:</strong> " . htmlspecialchars($po['title']) . "</p>";
$html .= "<p><strong>Description:</strong> " . htmlspecialchars($po['description']) . "</p>";

$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->render();
$dompdf->stream("po_" . htmlspecialchars($po_number) . ".pdf");
?>