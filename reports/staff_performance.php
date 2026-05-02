<?php
// ============================================================
// reports/staff_performance.php - Mandatory Report R=3
// Staff Performance Summary
// ============================================================
define('BASE_URL', '..');
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireRole('Supervisor');

$db   = getDB();

$sql = "SELECT
    u.user_id, u.full_name, u.email,
    COUNT(c.complaint_id)                                   AS total_assigned,
    SUM(IFNULL(c.status_id IN (5,6), 0))                  AS resolved_count,
    SUM(IFNULL(c.status_id NOT IN (5,6), 0))              AS pending_count,
    SUM(IFNULL(c.is_escalated, 0))                        AS escalated_count,
    ROUND(AVG(TIMESTAMPDIFF(HOUR, c.created_at, c.resolved_at)), 1) AS avg_hours,
    ROUND(SUM(c.status_id IN (5,6)) / NULLIF(COUNT(c.complaint_id),0) * 100, 1) AS rate
FROM users u
LEFT JOIN complaints c ON c.assigned_to = u.user_id
WHERE u.role_id = 2
GROUP BY u.user_id ORDER BY resolved_count DESC";

$staff_data = $db->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Staff Performance Report | NetTrack</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
body{background:#f0f4ff;font-family:'Segoe UI',sans-serif;}
.report-card{background:#fff;border-radius:16px;padding:32px;margin:24px;box-shadow:0 4px 20px rgba(0,0,0,.08);}
.progress{height:8px;border-radius:20px;}
.config-badge{background:#0a246320;color:#0a2463;border:1px solid #0a246350;border-radius:6px;padding:4px 10px;font-size:.8rem;font-weight:600;}
</style>
</head>
<body>
<div class="report-card">
  <div class="d-flex justify-content-between mb-4">
    <div>
      <h4 class="fw-bold mb-1"><i class="fas fa-chart-bar me-2"></i>Staff Performance Summary</h4>
      <small class="text-muted">Mandatory Report R=3 | Enrollment 230210107069 | U=69</small><br>
      <div class="mt-2 d-flex gap-2 flex-wrap">
        <span class="config-badge">Domain: Network & Connectivity (D=5)</span>
        <span class="config-badge">SLA: 5h / 36h</span>
        <span class="config-badge">Rule: Repeated Flagging (Odd U)</span>
      </div>
    </div>
    <div>
      <a href="../dashboard.php" class="btn btn-sm btn-outline-secondary me-2">← Dashboard</a>
      <a href="../api/staff_performance_api.php" target="_blank" class="btn btn-sm btn-outline-primary">
        <i class="fas fa-code me-1"></i> JSON API
      </a>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table table-hover align-middle">
      <thead class="table-dark">
        <tr>
          <th>Staff Name</th>
          <th class="text-center">Assigned</th>
          <th class="text-center">Resolved</th>
          <th class="text-center">Pending</th>
          <th class="text-center">Escalated</th>
          <th class="text-center">Avg Resolution</th>
          <th>Resolution Rate</th>
          <th class="text-center">SLA Target</th>
        </tr>
      </thead>
      <tbody>
      <?php if ($staff_data && $staff_data->num_rows > 0):
        while ($s = $staff_data->fetch_assoc()):
          $rate = (float)($s['rate'] ?? 0);
          $barColor = $rate >= 80 ? '#198754' : ($rate >= 50 ? '#ffc107' : '#dc3545');
      ?>
      <tr>
        <td>
          <div class="fw-bold"><?= htmlspecialchars($s['full_name']) ?></div>
          <small class="text-muted"><?= $s['email'] ?></small>
        </td>
        <td class="text-center"><strong><?= $s['total_assigned'] ?></strong></td>
        <td class="text-center"><span class="badge bg-success"><?= $s['resolved_count'] ?></span></td>
        <td class="text-center"><span class="badge bg-warning text-dark"><?= $s['pending_count'] ?></span></td>
        <td class="text-center"><span class="badge bg-danger"><?= $s['escalated_count'] ?></span></td>
        <td class="text-center">
          <?= $s['avg_hours'] ? $s['avg_hours'] . ' hrs' : '<span class="text-muted">N/A</span>' ?>
        </td>
        <td style="min-width:140px;">
          <div class="d-flex align-items-center gap-2">
            <div class="progress flex-grow-1">
              <div class="progress-bar" style="width:<?= $rate ?>%;background:<?= $barColor ?>"></div>
            </div>
            <small class="fw-bold" style="color:<?= $barColor ?>"><?= $rate ?>%</small>
          </div>
        </td>
        <td class="text-center">
          <?php
          $avg = (float)($s['avg_hours'] ?? 0);
          if (!$avg) echo '<span class="text-muted">-</span>';
          elseif ($avg <= 36) echo '<span class="badge bg-success">Within SLA</span>';
          else echo '<span class="badge bg-danger">Exceeded</span>';
          ?>
        </td>
      </tr>
      <?php endwhile; else: ?>
      <tr><td colspan="8" class="text-center py-4 text-muted">No staff data found.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
  <small class="text-muted">Resolution SLA Target: <strong>36 hours</strong> | Generated: <?= date('d M Y H:i A') ?></small>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>
