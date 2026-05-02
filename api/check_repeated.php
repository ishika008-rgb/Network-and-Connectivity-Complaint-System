<?php
// ============================================================
// api/check_repeated.php - JSON API: Check Repeated Complaint
// Implements Odd Rule (U=69): Same spot + category within 7 days
// ============================================================
header('Content-Type: application/json');
require_once '../config/db.php';
require_once '../includes/functions.php';

$spot_id     = (int)($_GET['spot_id'] ?? 0);
$category_id = (int)($_GET['category_id'] ?? 0);

if (!$spot_id || !$category_id) {
    echo json_encode(['is_repeated' => false]);
    exit;
}

$is_repeated = checkRepeatedComplaint($spot_id, $category_id);
echo json_encode(['is_repeated' => $is_repeated]);
?>
