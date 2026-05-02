<?php
// ============================================================
// dashboard.php - Role-based Dashboard Router
// ============================================================
define('BASE_URL', '');
require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
requireLogin();

$db   = getDB();
$user = currentUser();
$uid  = $user['user_id'];
$role = $user['role_name'];

// --- Fetch stats based on role ---
if ($role === 'Supervisor') {
    $total    = $db->query("SELECT COUNT(*) AS c FROM complaints")->fetch_assoc()['c'];
    $open     = $db->query("SELECT COUNT(*) AS c FROM complaints WHERE status_id NOT IN (6)")->fetch_assoc()['c'];
    $escalated= $db->query("SELECT COUNT(*) AS c FROM complaints WHERE is_escalated=1")->fetch_assoc()['c'];
    $repeated = $db->query("SELECT COUNT(*) AS c FROM complaints WHERE is_repeated=1")->fetch_assoc()['c'];

    $recent = $db->query("SELECT complaint_code, title, status_name, status_color, created_at
                          FROM v_complaints_full ORDER BY created_at DESC LIMIT 8");

} elseif ($role === 'Staff') {
    $total    = $db->query("SELECT COUNT(*) AS c FROM complaints WHERE assigned_to=$uid")->fetch_assoc()['c'];
    $open     = $db->query("SELECT COUNT(*) AS c FROM complaints WHERE assigned_to=$uid AND status_id NOT IN (5,6)")->fetch_assoc()['c'];
    $escalated= $db->query("SELECT COUNT(*) AS c FROM complaints WHERE assigned_to=$uid AND is_escalated=1")->fetch_assoc()['c'];
    $repeated = 0;

    $recent = $db->query("SELECT complaint_code, title, status_name, status_color, created_at
                          FROM v_complaints_full WHERE assigned_to='$uid' ORDER BY created_at DESC LIMIT 8");

} else { // Complainant
    $total    = $db->query("SELECT COUNT(*) AS c FROM complaints WHERE complainant_id=$uid")->fetch_assoc()['c'];
    $open     = $db->query("SELECT COUNT(*) AS c FROM complaints WHERE complainant_id=$uid AND status_id NOT IN (6)")->fetch_assoc()['c'];
    $escalated= 0;
    $repeated = $db->query("SELECT COUNT(*) AS c FROM complaints WHERE complainant_id=$uid AND is_repeated=1")->fetch_assoc()['c'];

    $recent = $db->query("SELECT complaint_code, title, status_name, status_color, created_at
                          FROM v_complaints_full WHERE complainant_id='$uid' ORDER BY created_at DESC LIMIT 8");
}

// SLA alerts (Supervisor / Staff)
$sla_breached = [];
if ($role !== 'Complainant') {
    $q = $role === 'Supervisor'
        ? "SELECT complaint_code, title, response_deadline, resolution_deadline, first_response_at, resolved_at, assigned_staff_name FROM v_complaints_full WHERE status_id NOT IN (5,6)"
        : "SELECT complaint_code, title, response_deadline, resolution_deadline, first_response_at, resolved_at, assigned_staff_name FROM v_complaints_full WHERE assigned_to='$uid' AND status_id NOT IN (5,6)";
    $res = $db->query($q);
    while ($row = $res->fetch_assoc()) {
        if ((!$row['first_response_at'] && strtotime($row['response_deadline']) < time()) ||
            (!$row['resolved_at']       && strtotime($row['resolution_deadline']) < time())) {
            $sla_breached[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>NetTrack | Dashboard</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
:root { --primary:#0a2463; --accent:#3e92cc; --dark:#0d1b2a; --sidebar-w:260px; }
body { font-family:'Segoe UI',sans-serif; background:#f0f4ff; min-height:100vh; }
.sidebar {
  width:var(--sidebar-w); background:linear-gradient(180deg,var(--dark),#0a2463);
  height:100vh; position:fixed; left:0; top:0; z-index:100;
  display:flex; flex-direction:column; color:#fff;
}
.sidebar .brand { padding:24px 20px; border-bottom:1px solid rgba(255,255,255,.1); }
.sidebar .brand h2 { font-size:1.3rem; font-weight:700; margin:0; }
.sidebar .brand small { color:rgba(255,255,255,.5); font-size:.75rem; }
.sidebar .nav-link {
  color:rgba(255,255,255,.7); padding:11px 20px; border-radius:8px;
  margin:2px 10px; font-size:.9rem; transition:all .2s;
}
.sidebar .nav-link:hover, .sidebar .nav-link.active {
  background:rgba(255,255,255,.12); color:#fff;
}
.sidebar .nav-link i { width:22px; }
.main-content { margin-left:var(--sidebar-w); padding:28px; }
.stat-card {
  background:#fff; border-radius:14px; padding:24px;
  box-shadow:0 2px 12px rgba(0,0,0,.06); border-left:4px solid;
  transition:transform .2s;
}
.stat-card:hover { transform:translateY(-3px); }
.stat-card .number { font-size:2.2rem; font-weight:700; line-height:1; }
.stat-card .label { color:#6c757d; font-size:.85rem; margin-top:6px; }
.table-card { background:#fff; border-radius:14px; padding:24px; box-shadow:0 2px 12px rgba(0,0,0,.06); margin-top:24px; }
.badge-status { padding:5px 12px; border-radius:20px; font-size:.78rem; font-weight:600; }
.sla-alert { background:#fff3cd; border:1px solid #ffc107; border-radius:10px; padding:14px 18px; margin-bottom:16px; }
.topbar { background:#fff; border-radius:14px; padding:16px 24px; margin-bottom:24px; box-shadow:0 2px 12px rgba(0,0,0,.06); display:flex; justify-content:space-between; align-items:center; }
@media(max-width:768px){.sidebar{width:100%;height:auto;position:relative}.main-content{margin-left:0}}
</style>
</head>
<body>
<!-- SIDEBAR -->
<div class="sidebar">
  <div class="brand">
    <h2><i class="fas fa-network-wired me-2"></i>NetTrack</h2>
    <small>Network Complaint System</small>
  </div>
  <nav class="mt-3 flex-grow-1">
    <a href="dashboard.php"  class="nav-link active"><i class="fas fa-th-large"></i> Dashboard</a>
    <?php if ($role !== 'Complainant'): ?>
    <a href="complaints/list.php" class="nav-link"><i class="fas fa-list"></i> All Complaints</a>
    <?php endif; ?>
    <?php if ($role === 'Complainant'): ?>
    <a href="complainant/register.php" class="nav-link"><i class="fas fa-plus-circle"></i> File Complaint</a>
    <a href="complainant/my_complaints.php" class="nav-link"><i class="fas fa-folder"></i> My Complaints</a>
    <a href="complainant/track.php" class="nav-link"><i class="fas fa-search"></i> Track Complaint</a>
    <?php endif; ?>
    <?php if ($role === 'Supervisor'): ?>
    <a href="admin/manage_areas.php"  class="nav-link"><i class="fas fa-map-marker-alt"></i> Manage Areas</a>
    <a href="admin/manage_users.php"  class="nav-link"><i class="fas fa-users"></i> Manage Users</a>
    <a href="admin/assign.php"        class="nav-link"><i class="fas fa-user-check"></i> Assign Complaints</a>
    <a href="reports/staff_performance.php" class="nav-link"><i class="fas fa-chart-bar"></i> Staff Report</a>
    <?php endif; ?>
    <?php if ($role === 'Staff'): ?>
    <a href="staff/my_tasks.php" class="nav-link"><i class="fas fa-tasks"></i> My Tasks</a>
    <a href="staff/update_status.php" class="nav-link"><i class="fas fa-edit"></i> Update Status</a>
    <?php endif; ?>
  </nav>
  <div class="p-3 border-top" style="border-color:rgba(255,255,255,.1)!important;">
    <div class="d-flex align-items-center gap-2 mb-2">
      <div style="width:36px;height:36px;background:var(--accent);border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;">
        <?= strtoupper(substr($user['full_name'],0,1)) ?>
      </div>
      <div>
        <div style="font-size:.85rem;font-weight:600;"><?= htmlspecialchars($user['full_name']) ?></div>
        <div style="font-size:.75rem;color:rgba(255,255,255,.5);"><?= $role ?></div>
      </div>
    </div>
    <a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </div>
</div>

<!-- MAIN CONTENT -->
<div class="main-content">
  <div class="topbar">
    <div>
      <h4 class="mb-0 fw-bold" style="color:var(--dark)">Welcome, <?= htmlspecialchars($user['full_name']) ?>!</h4>
      <small class="text-muted"><?= date('l, d F Y') ?> &mdash; Role: <strong><?= $role ?></strong></small>
    </div>
    <div>
      <?php if ($role === 'Complainant'): ?>
      <a href="complainant/register.php" class="btn btn-sm" style="background:var(--primary);color:#fff;border-radius:8px;">
        <i class="fas fa-plus me-1"></i> File New Complaint
      </a>
      <?php endif; ?>
    </div>
  </div>

  <!-- SLA ALERTS -->
  <?php if (!empty($sla_breached)): ?>
  <div class="sla-alert">
    <strong><i class="fas fa-exclamation-triangle me-2 text-warning"></i>SLA Breach Alert!</strong>
    <?= count($sla_breached) ?> complaint(s) have exceeded SLA limits.
    <a href="complaints/list.php?filter=escalated" class="ms-2 fw-bold text-danger">View Now →</a>
  </div>
  <?php endif; ?>

  <!-- STAT CARDS -->
  <div class="row g-3 mb-4">
    <div class="col-md-3">
      <div class="stat-card" style="border-color:#0d6efd;">
        <div class="number text-primary"><?= $total ?></div>
        <div class="label"><i class="fas fa-file-alt me-1"></i>Total Complaints</div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="stat-card" style="border-color:#fd7e14;">
        <div class="number text-warning"><?= $open ?></div>
        <div class="label"><i class="fas fa-hourglass-half me-1"></i>Open / Pending</div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="stat-card" style="border-color:#dc3545;">
        <div class="number text-danger"><?= $role === 'Complainant' ? $repeated : $escalated ?></div>
        <div class="label"><i class="fas fa-exclamation-circle me-1"></i><?= $role === 'Complainant' ? 'Repeated Flagged' : 'Escalated' ?></div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="stat-card" style="border-color:#198754;">
        <div class="number text-success"><?= $total - $open ?></div>
        <div class="label"><i class="fas fa-check-circle me-1"></i>Resolved / Closed</div>
      </div>
    </div>
  </div>

  <!-- RECENT COMPLAINTS TABLE -->
  <div class="table-card">
    <h5 class="fw-bold mb-3" style="color:var(--dark)"><i class="fas fa-clock me-2"></i>Recent Complaints</h5>
    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead class="table-light">
          <tr>
            <th>Code</th><th>Title</th><th>Status</th><th>Filed On</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($recent && $recent->num_rows > 0):
            while ($row = $recent->fetch_assoc()): ?>
          <tr>
            <td><code><?= $row['complaint_code'] ?></code></td>
            <td><?= htmlspecialchars($row['title']) ?></td>
            <td><span class="badge-status" style="background:<?= $row['status_color'] ?>22;color:<?= $row['status_color'] ?>;border:1px solid <?= $row['status_color'] ?>44"><?= $row['status_name'] ?></span></td>
            <td><?= fdt($row['created_at']) ?></td>
          </tr>
          <?php endwhile; else: ?>
          <tr><td colspan="4" class="text-center text-muted py-4">No complaints found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>
