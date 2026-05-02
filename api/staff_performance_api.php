<?php
// ============================================================
// api/staff_performance_api.php - JSON API Endpoint 2
// Mandatory Report R=3: Staff Performance Summary
// Usage: GET /api/staff_performance_api.php
// Optional filters: ?staff_id=2  ?month=2025-01
// ============================================================
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../config/db.php';

$db = getDB();

$where = "WHERE u.role_id = 2"; // role_id 2 = Staff
$params = [];

if (!empty($_GET['staff_id'])) {
    $sid    = (int)$_GET['staff_id'];
    $where .= " AND u.user_id = $sid";
}

if (!empty($_GET['month'])) {
    $month  = $db->real_escape_string($_GET['month']); // e.g. 2025-01
    $where .= " AND DATE_FORMAT(c.created_at, '%Y-%m') = '$month'";
}

$sql = "SELECT
    u.user_id,
    u.full_name AS staff_name,
    u.email,
    COUNT(c.complaint_id)                                          AS total_assigned,
    SUM(c.status_id = 5 OR c.status_id = 6)                      AS resolved_count,
    SUM(c.status_id NOT IN (5,6))                                 AS pending_count,
    SUM(c.is_escalated = 1)                                       AS escalated_count,
    AVG(TIMESTAMPDIFF(HOUR, c.created_at, c.resolved_at))        AS avg_resolution_hours,
    MIN(TIMESTAMPDIFF(HOUR, c.created_at, c.resolved_at))        AS min_resolution_hours,
    MAX(TIMESTAMPDIFF(HOUR, c.created_at, c.resolved_at))        AS max_resolution_hours,
    SUM(c.first_response_at IS NOT NULL
        AND c.first_response_at <= c.response_deadline)           AS on_time_response_count,
    ROUND(
        SUM(c.status_id IN (5,6)) / NULLIF(COUNT(c.complaint_id),0) * 100, 2
    )                                                             AS resolution_rate_pct
FROM users u
LEFT JOIN complaints c ON c.assigned_to = u.user_id
$where
GROUP BY u.user_id, u.full_name, u.email
ORDER BY resolved_count DESC";

$result = $db->query($sql);
$staff_data = [];
while ($row = $result->fetch_assoc()) {
    $staff_data[] = [
        'staff_id'            => (int)$row['user_id'],
        'staff_name'          => $row['staff_name'],
        'email'               => $row['email'],
        'total_assigned'      => (int)$row['total_assigned'],
        'resolved'            => (int)$row['resolved_count'],
        'pending'             => (int)$row['pending_count'],
        'escalated'           => (int)$row['escalated_count'],
        'avg_resolution_h'    => round((float)$row['avg_resolution_hours'], 2),
        'min_resolution_h'    => round((float)$row['min_resolution_hours'], 2),
        'max_resolution_h'    => round((float)$row['max_resolution_hours'], 2),
        'on_time_responses'   => (int)$row['on_time_response_count'],
        'resolution_rate_pct' => (float)$row['resolution_rate_pct'],
        'sla_target_hours'    => 36,  // Resolution SLA for U=69
    ];
}

echo json_encode([
    'success'      => true,
    'report'       => 'Staff Performance Summary (R=3)',
    'student'      => 'Enrollment: 230210107069 | U=69',
    'generated_at' => date('Y-m-d H:i:s'),
    'filters'      => [
        'staff_id' => $_GET['staff_id'] ?? 'all',
        'month'    => $_GET['month']    ?? 'all time'
    ],
    'data'         => $staff_data
], JSON_PRETTY_PRINT);
?>
