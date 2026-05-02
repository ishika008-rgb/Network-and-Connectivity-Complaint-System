<?php
// ============================================================
// admin/manage_areas.php - Add / Disable Areas (Zone/Sector/Spot)
// ============================================================
define('BASE_URL', '..');
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireRole('Supervisor');

$db  = getDB();
$msg = '';

// Handle Add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $name      = clean($_POST['area_name']);
    $level     = clean($_POST['area_level']);
    $parent_id = (int)$_POST['parent_id'] ?: 'NULL';

    if ($name && in_array($level, ['Zone','Sector','Spot'])) {
        $stmt = $db->prepare("INSERT INTO area_master (parent_id, area_level, area_name) VALUES (?,?,?)");
        $pid  = $parent_id === 'NULL' ? null : (int)$parent_id;
        $stmt->bind_param('iss', $pid, $level, $name);
        $stmt->execute() ? $msg = '<div class="alert alert-success">Area added!</div>'
                         : $msg = '<div class="alert alert-danger">Error: ' . $db->error . '</div>';
    }
}

// Handle Toggle active
if (isset($_GET['toggle'])) {
    $id  = (int)$_GET['toggle'];
    $db->query("UPDATE area_master SET is_active = NOT is_active WHERE area_id=$id");
    header('Location: manage_areas.php');
    exit;
}

// Fetch all areas
$zones   = $db->query("SELECT * FROM area_master WHERE area_level='Zone' ORDER BY area_name");
$sectors = $db->query("SELECT s.*, z.area_name AS zone_name FROM area_master s JOIN area_master z ON s.parent_id=z.area_id WHERE s.area_level='Sector' ORDER BY z.area_name, s.area_name");
$spots   = $db->query("SELECT sp.*, se.area_name AS sector_name, z.area_name AS zone_name FROM area_master sp JOIN area_master se ON sp.parent_id=se.area_id JOIN area_master z ON se.parent_id=z.area_id WHERE sp.area_level='Spot' ORDER BY z.area_name, se.area_name, sp.area_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Manage Areas | NetTrack</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
body{background:#f0f4ff;font-family:'Segoe UI',sans-serif;}
.page-wrap{margin:24px;}
.card{border-radius:14px;border:none;box-shadow:0 2px 12px rgba(0,0,0,.07);}
</style>
</head>
<body>
<div class="page-wrap">
  <div class="d-flex justify-content-between mb-4">
    <h4 class="fw-bold"><i class="fas fa-map-marker-alt me-2"></i>Manage Area Hierarchy (Zone → Sector → Spot)</h4>
    <a href="../dashboard.php" class="btn btn-sm btn-outline-secondary">← Dashboard</a>
  </div>
  <?= $msg ?>

  <!-- ADD FORM -->
  <div class="card p-4 mb-4">
    <h6 class="fw-bold mb-3">Add New Area</h6>
    <form method="POST" class="row g-3">
      <div class="col-md-3">
        <label class="form-label">Level</label>
        <select class="form-select" name="area_level" id="levelSel" required>
          <option value="Zone">Zone</option>
          <option value="Sector">Sector</option>
          <option value="Spot">Spot</option>
        </select>
      </div>
      <div class="col-md-4" id="parentWrap" style="display:none;">
        <label class="form-label">Parent</label>
        <select class="form-select" name="parent_id" id="parentSel">
          <option value="">-- Select Parent --</option>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Area Name</label>
        <input type="text" class="form-control" name="area_name" placeholder="e.g. CS Lab 3" required>
      </div>
      <div class="col-md-2 d-flex align-items-end">
        <button name="add" class="btn btn-primary w-100"><i class="fas fa-plus me-1"></i>Add</button>
      </div>
    </form>
  </div>

  <!-- ZONES TABLE -->
  <div class="card p-4 mb-3">
    <h6 class="fw-bold mb-3">Zones</h6>
    <table class="table table-sm table-hover">
      <thead class="table-light"><tr><th>ID</th><th>Name</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
      <?php while($z = $zones->fetch_assoc()): ?>
      <tr>
        <td><?= $z['area_id'] ?></td>
        <td><?= htmlspecialchars($z['area_name']) ?></td>
        <td><span class="badge bg-<?= $z['is_active'] ? 'success' : 'secondary' ?>"><?= $z['is_active'] ? 'Active' : 'Disabled' ?></span></td>
        <td><a href="?toggle=<?= $z['area_id'] ?>" class="btn btn-xs btn-sm btn-outline-<?= $z['is_active'] ? 'danger' : 'success' ?>" style="font-size:.78rem;"><?= $z['is_active'] ? 'Disable' : 'Enable' ?></a></td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>

  <!-- SECTORS TABLE -->
  <div class="card p-4 mb-3">
    <h6 class="fw-bold mb-3">Sectors</h6>
    <table class="table table-sm table-hover">
      <thead class="table-light"><tr><th>ID</th><th>Name</th><th>Zone</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
      <?php while($s = $sectors->fetch_assoc()): ?>
      <tr>
        <td><?= $s['area_id'] ?></td>
        <td><?= htmlspecialchars($s['area_name']) ?></td>
        <td><?= htmlspecialchars($s['zone_name']) ?></td>
        <td><span class="badge bg-<?= $s['is_active'] ? 'success' : 'secondary' ?>"><?= $s['is_active'] ? 'Active' : 'Disabled' ?></span></td>
        <td><a href="?toggle=<?= $s['area_id'] ?>" class="btn btn-sm btn-outline-<?= $s['is_active'] ? 'danger' : 'success' ?>" style="font-size:.78rem;"><?= $s['is_active'] ? 'Disable' : 'Enable' ?></a></td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>

  <!-- SPOTS TABLE -->
  <div class="card p-4">
    <h6 class="fw-bold mb-3">Spots</h6>
    <table class="table table-sm table-hover">
      <thead class="table-light"><tr><th>ID</th><th>Spot Name</th><th>Sector</th><th>Zone</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
      <?php while($sp = $spots->fetch_assoc()): ?>
      <tr>
        <td><?= $sp['area_id'] ?></td>
        <td><?= htmlspecialchars($sp['area_name']) ?></td>
        <td><?= htmlspecialchars($sp['sector_name']) ?></td>
        <td><?= htmlspecialchars($sp['zone_name']) ?></td>
        <td><span class="badge bg-<?= $sp['is_active'] ? 'success' : 'secondary' ?>"><?= $sp['is_active'] ? 'Active' : 'Disabled' ?></span></td>
        <td><a href="?toggle=<?= $sp['area_id'] ?>" class="btn btn-sm btn-outline-<?= $sp['is_active'] ? 'danger' : 'success' ?>" style="font-size:.78rem;"><?= $sp['is_active'] ? 'Disable' : 'Enable' ?></a></td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script>
// Dynamically load parent options based on selected level
const zonesData   = <?php
  $db->data_seek($zones ?? null, 0) ?? '';
  $zArr = [];
  $res = getDB()->query("SELECT area_id, area_name FROM area_master WHERE area_level='Zone' AND is_active=1");
  while($r = $res->fetch_assoc()) $zArr[] = $r;
  echo json_encode($zArr);
?>;
const sectorsData = <?php
  $sArr = [];
  $res2 = getDB()->query("SELECT s.area_id, CONCAT(z.area_name,' › ',s.area_name) AS area_name FROM area_master s JOIN area_master z ON s.parent_id=z.area_id WHERE s.area_level='Sector' AND s.is_active=1");
  while($r = $res2->fetch_assoc()) $sArr[] = $r;
  echo json_encode($sArr);
?>;

$('#levelSel').on('change', function() {
  const lvl = $(this).val();
  if (lvl === 'Zone') { $('#parentWrap').hide(); return; }
  const data = lvl === 'Sector' ? zonesData : sectorsData;
  let opts = '<option value="">-- Select Parent --</option>';
  data.forEach(d => opts += `<option value="${d.area_id}">${d.area_name}</option>`);
  $('#parentSel').html(opts);
  $('#parentWrap').show();
}).trigger('change');
</script>
</body>
</html>
