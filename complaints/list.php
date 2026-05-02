<?php
// ============================================================
// complaints/list.php - All Complaints (Supervisor / Staff)
// ============================================================
define('BASE_URL', '..');
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireRoles(['Supervisor', 'Staff']);

$db   = getDB();
$user = currentUser();
$uid  = $user['user_id'];
$role = $user['role_name'];

$filter = clean($_GET['filter'] ?? 'all');
$search = clean($_GET['search'] ?? '');

$where = "WHERE 1=1";
if ($role === 'Staff') $where .= " AND assigned_to='$uid'";

if ($filter === 'escalated') $where .= " AND is_escalated=1";
if ($filter === 'repeated')  $where .= " AND is_repeated=1";
if ($filter === 'open')      $where .= " AND status_name NOT IN ('Closed','Resolved')";
if ($filter === 'sla')       $where .= " AND (response_sla_breached=1 OR resolution_sla_breached=1)";

if ($search) {
    $s = $db->real_escape_string($search);
    $where .= " AND (complaint_code LIKE '%$s%' OR title LIKE '%$s%' OR complainant_name LIKE '%$s%')";
}

$complaints = $db->query("SELECT * FROM v_complaints_full $where ORDER BY created_at DESC");
$total = $complaints ? $complaints->num_rows : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Complaints | NetTrack</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
body{background:#f0f4ff;font-family:'Segoe UI',sans-serif;}
.page-wrap{margin:24px;}
.top-card{background:#fff;border-radius:14px;padding:22px 28px;box-shadow:0 2px 12px rgba(0,0,0,.07);margin-bottom:20px;}
.table-card{background:#fff;border-radius:14px;padding:24px;box-shadow:0 2px 12px rgba(0,0,0,.07);}
.badge-status{padding:4px 11px;border-radius:18px;font-size:.76rem;font-weight:600;}
</style>
</head>
<body>
<div class="page-wrap">
  <div class="top-card d-flex justify-content-between align-items-center flex-wrap gap-3">
    <div>
      <h4 class="fw-bold mb-1"><i class="fas fa-list me-2"></i>All Complaints</h4>
      <small class="text-muted">Showing <strong><?= $total ?></strong> complaint(s)</small>
    </div>
    <a href="../dashboard.php" class="btn btn-sm btn-outline-secondary rounded-pill">← Dashboard</a>
  </div>

  <!-- Filters & Search -->
  <div class="top-card py-3 d-flex flex-wrap gap-2 align-items-center">
    <a href="?filter=all"      class="btn btn-sm <?= $filter==='all'      ? 'btn-dark'    : 'btn-outline-dark'    ?> rounded-pill">All</a>
    <a href="?filter=open"     class="btn btn-sm <?= $filter==='open'     ? 'btn-warning' : 'btn-outline-warning' ?> rounded-pill">Open</a>
    <a href="?filter=escalated"class="btn btn-sm <?= $filter==='escalated'? 'btn-danger'  : 'btn-outline-danger'  ?> rounded-pill">Escalated</a>
    <a href="?filter=repeated" class="btn btn-sm <?= $filter==='repeated' ? 'btn-warning' : 'btn-outline-warning' ?> rounded-pill">⚠ Repeated</a>
    <a href="?filter=sla"      class="btn btn-sm <?= $filter==='sla'      ? 'btn-danger'  : 'btn-outline-danger'  ?> rounded-pill">SLA Breached</a>
    <form class="ms-auto d-flex gap-2" method="GET">
      <input type="hidden" name="filter" value="<?= $filter ?>">
      <input type="text" name="search" class="form-control form-control-sm rounded-pill" placeholder="Search code, title, name..." value="<?= $search ?>" style="min-width:220px;">
      <button class="btn btn-sm btn-primary rounded-pill px-3">Search</button>
    </form>
  </div>

  <div class="table-card">
    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead class="table-dark">
          <tr>
            <th>Code</th><th>Title</th><th>Category</th>
            <th>Location</th><th>Priority</th><th>Status</th>
            <th>Filed By</th><th>SLA</th>
            <?php if ($role === 'Supervisor'): ?><th>Staff</th><?php endif; ?>
            <th>Date</th>
          </tr>
        </thead>
        <tbody>
        <?php if ($complaints && $complaints->num_rows > 0):
          while ($c = $complaints->fetch_assoc()): ?>
          <tr <?= $c['is_escalated'] ? 'class="table-danger"' : ($c['is_repeated'] ? 'class="table-warning"' : '') ?>>
            <td>
              <code style="font-size:.82rem;"><?= $c['complaint_code'] ?></code>
              <?php if($c['is_repeated']): ?><br><span class="badge bg-warning text-dark" style="font-size:.68rem;">⚠ Repeated</span><?php endif; ?>
              <?php if($c['is_escalated']): ?><br><span class="badge bg-danger" style="font-size:.68rem;">Escalated</span><?php endif; ?>
            </td>
            <td style="max-width:180px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
              <?= htmlspecialchars($c['title']) ?>
            </td>
            <td style="font-size:.83rem;"><?= $c['category_name'] ?></td>
            <td style="font-size:.8rem;"><?= $c['zone_name'] ?><br><span class="text-muted"><?= $c['sector_name'] ?> › <?= $c['spot_name'] ?></span></td>
            <td>
              <?php
              $pc = ['Critical'=>'danger','High'=>'warning','Medium'=>'info','Low'=>'success'][$c['priority']] ?? 'secondary';
              ?>
              <span class="badge bg-<?= $pc ?>" style="font-size:.76rem;"><?= $c['priority'] ?></span>
            </td>
            <td>
              <span class="badge-status" style="background:<?= $c['status_color'] ?>22;color:<?= $c['status_color'] ?>;border:1px solid <?= $c['status_color'] ?>55">
                <?= $c['status_name'] ?>
              </span>
            </td>
            <td style="font-size:.82rem;"><?= htmlspecialchars($c['complainant_name']) ?></td>
            <td style="font-size:.78rem;">
              <?= slaBadge($c['response_deadline'], $c['first_response_at']) ?><br>
              <?= slaBadge($c['resolution_deadline'], $c['resolved_at']) ?>
            </td>
            <?php if ($role === 'Supervisor'): ?>
            <td style="font-size:.82rem;"><?= $c['assigned_staff_name'] ?? '<span class="text-muted">Unassigned</span>' ?></td>
            <?php endif; ?>
            <td style="font-size:.78rem;"><?= fdt($c['created_at']) ?></td>
          </tr>
          <?php endwhile; else: ?>
          <tr><td colspan="10" class="text-center py-5 text-muted">No complaints found for current filter.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>
