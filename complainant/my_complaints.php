<?php
// ============================================================
// complainant/my_complaints.php
// ============================================================
define('BASE_URL', '..');
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireRole('Complainant');

$db  = getDB();
$uid = currentUser()['user_id'];

$filter = clean($_GET['filter'] ?? 'all');
$where  = "WHERE complainant_id='$uid'";
if ($filter === 'open')     $where .= " AND status_name NOT IN ('Closed')";
if ($filter === 'repeated') $where .= " AND is_repeated=1";
if ($filter === 'escalated')$where .= " AND is_escalated=1";

$complaints = $db->query("SELECT * FROM v_complaints_full $where ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>My Complaints | NetTrack</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
body{background:#f0f4ff;font-family:'Segoe UI',sans-serif;}
.page-wrap{margin:24px;}
.top-card{background:#fff;border-radius:14px;padding:24px;box-shadow:0 2px 12px rgba(0,0,0,.07);margin-bottom:20px;}
.complaint-row{background:#fff;border-radius:12px;padding:18px 22px;box-shadow:0 2px 10px rgba(0,0,0,.06);margin-bottom:14px;border-left:4px solid #dee2e6;transition:.2s;}
.complaint-row:hover{transform:translateX(4px);}
.badge-status{padding:5px 12px;border-radius:20px;font-size:.78rem;font-weight:600;}
.priority-badge{padding:3px 10px;border-radius:12px;font-size:.76rem;font-weight:600;}
</style>
</head>
<body>
<div class="page-wrap">
  <div class="top-card d-flex justify-content-between align-items-center">
    <div>
      <h4 class="fw-bold mb-1"><i class="fas fa-folder me-2"></i>My Complaints</h4>
      <small class="text-muted">All complaints filed by you</small>
    </div>
    <div class="d-flex gap-2">
      <a href="register.php" class="btn btn-sm btn-primary rounded-pill"><i class="fas fa-plus me-1"></i>New</a>
      <a href="../dashboard.php" class="btn btn-sm btn-outline-secondary rounded-pill">← Dashboard</a>
    </div>
  </div>

  <!-- Filters -->
  <div class="mb-3 d-flex gap-2 flex-wrap">
    <a href="?filter=all"      class="btn btn-sm <?= $filter==='all'      ? 'btn-primary' : 'btn-outline-secondary' ?> rounded-pill">All</a>
    <a href="?filter=open"     class="btn btn-sm <?= $filter==='open'     ? 'btn-warning' : 'btn-outline-warning'   ?> rounded-pill">Open</a>
    <a href="?filter=repeated" class="btn btn-sm <?= $filter==='repeated' ? 'btn-danger'  : 'btn-outline-danger'   ?> rounded-pill">⚠ Repeated</a>
    <a href="?filter=escalated"class="btn btn-sm <?= $filter==='escalated'? 'btn-danger'  : 'btn-outline-danger'   ?> rounded-pill">🔴 Escalated</a>
  </div>

  <?php if ($complaints && $complaints->num_rows > 0):
    while ($c = $complaints->fetch_assoc()):
      $border = $c['is_escalated'] ? '#dc3545' : ($c['is_repeated'] ? '#ffc107' : $c['status_color']);
  ?>
  <div class="complaint-row" style="border-left-color:<?= $border ?>">
    <div class="d-flex justify-content-between align-items-start">
      <div>
        <div class="d-flex align-items-center gap-2 mb-1">
          <code style="font-size:.85rem;"><?= $c['complaint_code'] ?></code>
          <?php if($c['is_repeated']): ?><span class="badge bg-warning text-dark" style="font-size:.7rem;">⚠ Repeated</span><?php endif; ?>
          <?php if($c['is_escalated']): ?><span class="badge bg-danger" style="font-size:.7rem;">Escalated</span><?php endif; ?>
        </div>
        <h6 class="fw-bold mb-1"><?= htmlspecialchars($c['title']) ?></h6>
        <small class="text-muted">
          <i class="fas fa-map-marker-alt me-1"></i><?= $c['zone_name'] ?> › <?= $c['sector_name'] ?> › <?= $c['spot_name'] ?>
          &nbsp;|&nbsp;
          <i class="fas fa-tag me-1"></i><?= $c['category_name'] ?>
          &nbsp;|&nbsp;
          <i class="fas fa-clock me-1"></i><?= fdt($c['created_at']) ?>
        </small>
      </div>
      <div class="text-end">
        <span class="badge-status" style="background:<?= $c['status_color'] ?>22;color:<?= $c['status_color'] ?>;border:1px solid <?= $c['status_color'] ?>55">
          <?= $c['status_name'] ?>
        </span>
        <br><br>
        <a href="track.php" onclick="fillCode('<?= $c['complaint_code'] ?>')" class="btn btn-sm btn-outline-primary rounded-pill" style="font-size:.78rem;">
          <i class="fas fa-search me-1"></i>Track
        </a>
      </div>
    </div>
    <div class="mt-2 d-flex gap-3" style="font-size:.8rem;">
      <span>Staff: <strong><?= $c['assigned_staff_name'] ?? 'Not Assigned' ?></strong></span>
      <span><?= slaBadge($c['resolution_deadline'], $c['resolved_at']) ?></span>
    </div>
  </div>
  <?php endwhile; else: ?>
  <div class="text-center text-muted py-5">
    <i class="fas fa-folder-open fa-3x mb-3"></i>
    <h5>No complaints found.</h5>
    <a href="register.php" class="btn btn-primary mt-2">File Your First Complaint</a>
  </div>
  <?php endif; ?>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script>
function fillCode(code) {
  sessionStorage.setItem('trackCode', code);
}
</script>
</body>
</html>
