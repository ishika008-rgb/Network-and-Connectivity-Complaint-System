<?php
// ============================================================
// api/get_areas.php - JSON API: Fetch Sectors/Spots by parent
// Used by AJAX dependent dropdowns
// ============================================================
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../config/db.php';

$parent_id = (int)($_GET['parent_id'] ?? 0);
$level     = $_GET['level'] ?? '';

if (!$parent_id || !in_array($level, ['Zone','Sector','Spot'])) {
    echo json_encode([]);
    exit;
}

$db   = getDB();
$stmt = $db->prepare("SELECT area_id, area_name FROM area_master
                      WHERE parent_id = ? AND area_level = ? AND is_active = 1
                      ORDER BY area_name");
$stmt->bind_param('is', $parent_id, $level);
$stmt->execute();
$result = $stmt->get_result();

$areas = [];
while ($row = $result->fetch_assoc()) {
    $areas[] = $row;
}
echo json_encode($areas);
?>
