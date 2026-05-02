<?php
// ============================================================
// includes/functions.php - Common Utility Functions
// Personalized for Enrollment: 230210107069 (U=69)
// ============================================================
require_once __DIR__ . '/../config/db.php';

// તમારા રૂલ મુજબ ૭ દિવસ સેટ કરો (U=69 is Odd)
if (!defined('REPEATED_COMPLAINT_DAYS')) {
    define('REPEATED_COMPLAINT_DAYS', 7); 
}

// Generate unique complaint code
function generateComplaintCode() {
    $db   = getDB();
    $year = date('Y');
    $res  = $db->query("SELECT COUNT(*) AS cnt FROM complaints WHERE YEAR(created_at) = $year");
    $row  = $res->fetch_assoc();
    $seq  = str_pad($row['cnt'] + 1, 4, '0', STR_PAD_LEFT);
    return "CMP-{$year}-{$seq}";
}

// Check for repeated complaint (Odd Rule: U=69)
// Same spot + same category within 7 days => flag as repeated
function checkRepeatedComplaint($spot_id, $category_id) {
    $db    = getDB();
    $days  = REPEATED_COMPLAINT_DAYS; // 7 Days for U=69[cite: 1]
    $stmt  = $db->prepare("SELECT complaint_id FROM complaints
                            WHERE spot_id = ? AND category_id = ?
                            AND created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
                            AND status_id NOT IN (6) LIMIT 1");
    $stmt->bind_param('iii', $spot_id, $category_id, $days);
    $stmt->execute();
    $res = $stmt->get_result();
    return $res->num_rows > 0;
}

// Log complaint history
function logHistory($complaint_id, $changed_by, $old_status, $new_status, $remark = '') {
    $db   = getDB();
    $stmt = $db->prepare("INSERT INTO complaint_history
                          (complaint_id, changed_by, old_status_id, new_status_id, remark)
                          VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param('iiiss', $complaint_id, $changed_by, $old_status, $new_status, $remark);
    return $stmt->execute();
}

// Get status ID by name
function getStatusId($name) {
    $db  = getDB();
    $n   = $db->real_escape_string($name);
    $res = $db->query("SELECT status_id FROM status_master WHERE status_name = '$n' LIMIT 1");
    $row = $res ? $res->fetch_assoc() : null;
    return $row ? $row['status_id'] : null;
}

// Secure file upload
function handleFileUpload($file, $purpose = 'complaint_proof') {
    $allowed_types = ['image/jpeg','image/png','image/gif','application/pdf'];
    $max_size      = 5 * 1024 * 1024; // 5MB

    if ($file['error'] !== UPLOAD_ERR_OK)      return ['success' => false, 'msg' => 'Upload error'];
    if ($file['size'] > $max_size)             return ['success' => false, 'msg' => 'File too large (max 5MB)'];
    if (!in_array($file['type'], $allowed_types)) return ['success' => false, 'msg' => 'Invalid file type'];

    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $new_name = uniqid('file_', true) . '.' . strtolower($ext);
    $dest_dir = __DIR__ . "/../assets/uploads/{$purpose}/";
    $dest     = $dest_dir . $new_name;

    if (!is_dir($dest_dir)) mkdir($dest_dir, 0755, true);
    if (!move_uploaded_file($file['tmp_name'], $dest)) return ['success' => false, 'msg' => 'Could not save file'];

    return ['success' => true, 'file_name' => $new_name, 'original_name' => $file['name'], 'file_type' => $file['type'], 'file_size' => $file['size']];
}

// Sanitize input
function clean($val) {
    return htmlspecialchars(strip_tags(trim($val)), ENT_QUOTES, 'UTF-8');
}

// Format datetime
function fdt($dt) {
    return $dt ? date('d M Y, h:i A', strtotime($dt)) : 'N/A';
}

// SLA status badge
function slaBadge($deadline, $done_at = null) {
    if ($done_at) return '<span class="badge bg-success">Within SLA</span>';
    if (!$deadline) return '';
    $diff = strtotime($deadline) - time();
    if ($diff < 0)     return '<span class="badge bg-danger">SLA Breached</span>';
    // 3600 seconds = 1 hour left warning
    if ($diff < 3600)  return '<span class="badge bg-warning text-dark">SLA Critical</span>';
    return '<span class="badge bg-info text-dark">On Track</span>';
}

// Cookie: save recent area selection
function saveRecentArea($zone_id, $sector_id, $spot_id) {
    $val = json_encode(['zone' => $zone_id, 'sector' => $sector_id, 'spot' => $spot_id]);
    // Cookie valid for 30 days
    setcookie('recent_area', $val, time() + (30 * 24 * 3600), '/');
}

function getRecentArea() {
    if (isset($_COOKIE['recent_area'])) {
        return json_decode($_COOKIE['recent_area'], true);
    }
    return null;
}
?>