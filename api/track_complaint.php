<?php
// ============================================================
// api/track_complaint.php - JSON API Endpoint 1
// Usage: GET /api/track_complaint.php?code=CMP-2025-0001
// Returns complaint details + full history timeline
// ============================================================
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../config/db.php';

$code = trim($_GET['code'] ?? '');

if (empty($code)) {
    http_response_code(400);
    echo json_encode(['error' => 'Complaint code is required. Use ?code=CMP-YYYY-NNNN']);
    exit;
}

$db   = getDB();
$stmt = $db->prepare("SELECT * FROM v_complaints_full WHERE complaint_code = ? LIMIT 1");
$stmt->bind_param('s', $code);
$stmt->execute();
$complaint = $stmt->get_result()->fetch_assoc();

if (!$complaint) {
    http_response_code(404);
    echo json_encode(['error' => 'Complaint not found', 'code' => $code]);
    exit;
}

// Fetch history timeline
$stmt2 = $db->prepare("SELECT ch.changed_at, ch.remark,
                        sm_old.status_name AS old_status,
                        sm_new.status_name AS new_status,
                        sm_new.status_color,
                        u.full_name AS changed_by
                        FROM complaint_history ch
                        LEFT JOIN status_master sm_old ON ch.old_status_id = sm_old.status_id
                        JOIN status_master sm_new ON ch.new_status_id = sm_new.status_id
                        JOIN users u ON ch.changed_by = u.user_id
                        WHERE ch.complaint_id = ?
                        ORDER BY ch.changed_at ASC");
$stmt2->bind_param('i', $complaint['complaint_id']);
$stmt2->execute();
$history_result = $stmt2->get_result();
$history = [];
while ($h = $history_result->fetch_assoc()) {
    $history[] = $h;
}

echo json_encode([
    'success'   => true,
    'complaint' => [
        'code'              => $complaint['complaint_code'],
        'title'             => $complaint['title'],
        'category'          => $complaint['category_name'],
        'priority'          => $complaint['priority'],
        'current_status'    => $complaint['status_name'],
        'status_color'      => $complaint['status_color'],
        'location'          => $complaint['zone_name'] . ' → ' . $complaint['sector_name'] . ' → ' . $complaint['spot_name'],
        'filed_by'          => $complaint['complainant_name'],
        'filed_on'          => $complaint['created_at'],
        'assigned_staff'    => $complaint['assigned_staff_name'] ?? 'Not Yet Assigned',
        'is_repeated'       => (bool)$complaint['is_repeated'],
        'is_escalated'      => (bool)$complaint['is_escalated'],
        'response_sla'      => $complaint['response_deadline'],
        'resolution_sla'    => $complaint['resolution_deadline'],
        'response_sla_breached'  => (bool)$complaint['response_sla_breached'],
        'resolution_sla_breached'=> (bool)$complaint['resolution_sla_breached'],
    ],
    'timeline'  => $history
], JSON_PRETTY_PRINT);
?>
