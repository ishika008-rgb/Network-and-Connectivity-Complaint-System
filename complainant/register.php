<?php
if (!defined('INITIAL_RESPONSE_SLA_HOURS')) define('INITIAL_RESPONSE_SLA_HOURS', 24);
if (!defined('INITIAL_RESOLUTION_SLA_HOURS')) define('INITIAL_RESOLUTION_SLA_HOURS', 72);
if (!defined('RESOLUTION_SLA_HOURS')) define('RESOLUTION_SLA_HOURS', 72);
// ============================================================
// complainant/register.php - File a New Complaint
// Implements: Dependent Dropdowns, Repeated Check, File Upload,
//             Cookie for Recent Area, SLA calculation
// ============================================================
define('BASE_URL', '..');
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireRole('Complainant');

$db   = getDB();
$user = currentUser();
$success = $error = '';

// Fetch Zones (level 1) for initial dropdown
$zones = $db->query("SELECT area_id, area_name FROM area_master WHERE area_level='Zone' AND is_active=1 ORDER BY area_name");

// Fetch categories
$categories = $db->query("SELECT * FROM complaint_categories WHERE is_active=1 ORDER BY category_name");

// Get recent area cookie
$recentArea = getRecentArea();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = clean($_POST['title'] ?? '');
    $description = clean($_POST['description'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $zone_id     = (int)($_POST['zone_id'] ?? 0);
    $sector_id   = (int)($_POST['sector_id'] ?? 0);
    $spot_id     = (int)($_POST['spot_id'] ?? 0);
    $exact_loc   = clean($_POST['exact_location'] ?? '');
    $priority    = clean($_POST['priority'] ?? 'Medium');

    // Server-side validation
    $errors = [];
    if (strlen($title) < 10)       $errors[] = 'Title must be at least 10 characters.';
    if (strlen($description) < 20) $errors[] = 'Description must be at least 20 characters.';
    if (!$category_id)             $errors[] = 'Please select a category.';
    if (!$spot_id)                 $errors[] = 'Please select a specific spot/location.';
    if (!in_array($priority, ['Low','Medium','High','Critical'])) $errors[] = 'Invalid priority.';

    // File upload validation
    $attachment = null;
    if (!empty($_FILES['proof_file']['name'])) {
        $upload = handleFileUpload($_FILES['proof_file'], 'complaint_proof');
        if (!$upload['success']) $errors[] = $upload['msg'];
        else $attachment = $upload;
    }

    if (empty($errors)) {
        // Check repeated complaint (Odd Rule: U=69)
        $is_repeated = checkRepeatedComplaint($spot_id, $category_id) ? 1 : 0;

        // Calculate SLA deadlines
        $response_deadline   = date('Y-m-d H:i:s', strtotime('+' . INITIAL_RESPONSE_SLA_HOURS . ' hours'));
        $resolution_deadline = date('Y-m-d H:i:s', strtotime('+' . RESOLUTION_SLA_HOURS . ' hours'));

        $code = generateComplaintCode();
        $submitted_status = getStatusId('Submitted');

        $stmt = $db->prepare("INSERT INTO complaints 
            (complaint_code, complainant_id, category_id, spot_id, exact_location, title, description, 
             priority, status_id, is_repeated, response_deadline, resolution_deadline) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        // ગણતરી: 1(s) + 3(i) + 4(s) + 2(i) + 2(s) = 12 total
        $types = "siiissssiiis"; 
        
        $stmt->bind_param($types, 
            $code, $user['user_id'], $category_id, $spot_id, $exact_loc, $title, 
            $description, $priority, $submitted_status, $is_repeated, 
            $response_deadline, $resolution_deadline);

        if ($stmt->execute()) {
            $complaint_id = $db->insert_id;

            // Log history
            logHistory($complaint_id, $user['user_id'], null, $submitted_status, 'Complaint filed by user.');

            // Save attachment
            if ($attachment) {
                $stmt2 = $db->prepare("INSERT INTO complaint_attachments
                    (complaint_id, file_name, original_name, file_type, file_size, attachment_purpose, uploaded_by)
                    VALUES (?,?,?,?,?,'Complaint Proof',?)");
                $stmt2->bind_param('isssii', $complaint_id, $attachment['file_name'],
                    $attachment['original_name'], $attachment['file_type'], $attachment['file_size'], $user['user_id']);
                $stmt2->execute();
            }

            // Save cookie for recent area
            saveRecentArea($zone_id, $sector_id, $spot_id);

            $flag = $is_repeated ? ' ⚠️ <strong>Note:</strong> This complaint has been flagged as <span class="text-danger">REPEATED</span> (same spot & category within 7 days).' : '';
            $success = "Complaint <strong>$code</strong> filed successfully! $flag";
        } else {
            $error = 'Database error: ' . $db->error;
        }
    } else {
        $error = implode('<br>', $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>File Complaint | NetTrack</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
:root{--primary:#0a2463;--accent:#3e92cc;}
body{background:#f0f4ff;font-family:'Segoe UI',sans-serif;}
.page-card{background:#fff;border-radius:16px;padding:32px;box-shadow:0 4px 20px rgba(0,0,0,.08);max-width:760px;margin:30px auto;}
.form-label{font-weight:600;font-size:.88rem;color:#333;}
.form-control,.form-select{border-radius:8px;border:1.5px solid #dee2e6;font-size:.9rem;padding:10px 14px;}
.form-control:focus,.form-select:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(62,146,204,.15);}
.btn-submit{background:linear-gradient(135deg,var(--accent),var(--primary));color:#fff;border:none;border-radius:10px;padding:12px 32px;font-weight:600;}
.section-title{font-weight:700;color:var(--primary);border-left:4px solid var(--accent);padding-left:12px;margin-bottom:18px;}
.repeat-alert{display:none;background:#fff3cd;border:1px solid #ffc107;border-radius:8px;padding:12px 16px;margin-top:8px;}
.upload-box{border:2px dashed #dee2e6;border-radius:10px;padding:24px;text-align:center;cursor:pointer;transition:.3s;}
.upload-box:hover{border-color:var(--accent);background:#f0f8ff;}
</style>
</head>
<body>
<div class="page-card">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h4 class="fw-bold mb-1" style="color:var(--primary)"><i class="fas fa-plus-circle me-2"></i>File a New Complaint</h4>
      <small class="text-muted">Domain: Network & Connectivity | SLA: 5h Response / 36h Resolution</small>
    </div>
    <a href="../dashboard.php" class="btn btn-sm btn-outline-secondary rounded-pill">← Dashboard</a>
  </div>

  <?php if ($success): ?>
    <div class="alert alert-success rounded-3" role="alert"><?= $success ?> <a href="my_complaints.php">View My Complaints</a></div>
  <?php endif; ?>
  <?php if ($error): ?>
    <div class="alert alert-danger rounded-3"><?= $error ?></div>
  <?php endif; ?>

  <form method="POST" enctype="multipart/form-data" id="complaintForm" novalidate>

    <!-- === COMPLAINT DETAILS === -->
    <div class="section-title mb-3 mt-2"><i class="fas fa-info-circle me-2"></i>Complaint Details</div>
    <div class="mb-3">
      <label class="form-label">Complaint Title *</label>
      <input type="text" class="form-control" name="title" id="title"
             placeholder="e.g., WiFi completely down in CS Lab 1" minlength="10" maxlength="200" required
             value="<?= htmlspecialchars($_POST['title'] ?? '') ?>">
      <div class="invalid-feedback">Title must be at least 10 characters.</div>
    </div>
    <div class="mb-3">
      <label class="form-label">Category *</label>
      <select class="form-select" name="category_id" id="category_id" required>
        <option value="">-- Select Network Issue Type --</option>
        <?php while ($cat = $categories->fetch_assoc()): ?>
        <option value="<?= $cat['category_id'] ?>" <?= (($_POST['category_id'] ?? '') == $cat['category_id']) ? 'selected' : '' ?>>
          <?= htmlspecialchars($cat['category_name']) ?>
        </option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Description *</label>
      <textarea class="form-control" name="description" rows="4" minlength="20" required
                placeholder="Describe the network issue in detail. When did it start? How many users are affected?"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
    </div>
    <div class="row">
      <div class="col-md-6 mb-3">
        <label class="form-label">Priority *</label>
        <select class="form-select" name="priority">
          <?php foreach(['Low','Medium','High','Critical'] as $p): ?>
          <option value="<?= $p ?>" <?= (($_POST['priority'] ?? 'Medium') === $p) ? 'selected' : '' ?>><?= $p ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <!-- === AREA SELECTION (Dependent Dropdowns via AJAX) === -->
    <div class="section-title mb-3 mt-4"><i class="fas fa-map-marker-alt me-2"></i>Location Details</div>
    <div class="row g-3 mb-3">
      <div class="col-md-4">
        <label class="form-label">Zone *</label>
        <select class="form-select" name="zone_id" id="zone_id" required>
          <option value="">-- Select Zone --</option>
          <?php while ($z = $zones->fetch_assoc()): ?>
          <option value="<?= $z['area_id'] ?>"
            <?= ($recentArea && $recentArea['zone'] == $z['area_id']) ? 'selected' : '' ?>>
            <?= htmlspecialchars($z['area_name']) ?>
          </option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Sector *</label>
        <select class="form-select" name="sector_id" id="sector_id" required disabled>
          <option value="">-- Select Sector --</option>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Spot *</label>
        <select class="form-select" name="spot_id" id="spot_id" required disabled>
          <option value="">-- Select Spot --</option>
        </select>
      </div>
    </div>

    <!-- Repeated complaint alert -->
    <div class="repeat-alert" id="repeatAlert">
      <i class="fas fa-exclamation-triangle text-warning me-2"></i>
      <strong>Repeated Complaint Detected!</strong> A similar complaint was already filed for this spot and category within the last 7 days. Your complaint will be <strong>flagged</strong> as repeated.
    </div>

    <!-- Recent area cookie info -->
    <?php if ($recentArea): ?>
    <div class="alert alert-info py-2 rounded-3 mb-3" style="font-size:.85rem;">
      <i class="fas fa-cookie-bite me-1"></i> <strong>Recent Area Loaded</strong> from your last session via cookie.
    </div>
    <?php endif; ?>

    <div class="mb-3">
      <label class="form-label">Exact Location</label>
      <input type="text" class="form-control" name="exact_location"
             placeholder="e.g., Near entrance door, Row 3 seat area"
             value="<?= htmlspecialchars($_POST['exact_location'] ?? '') ?>">
    </div>

    <!-- === FILE UPLOAD === -->
    <div class="section-title mb-3 mt-4"><i class="fas fa-paperclip me-2"></i>Proof / Evidence Upload</div>
    <div class="upload-box" onclick="document.getElementById('proof_file').click()">
      <i class="fas fa-cloud-upload-alt fa-2x text-muted mb-2"></i>
      <p class="mb-1">Click to upload complaint proof (screenshot, photo)</p>
      <small class="text-muted">Allowed: JPG, PNG, PDF | Max: 5MB</small>
      <div id="fileName" class="mt-2 fw-bold text-primary"></div>
    </div>
    <input type="file" name="proof_file" id="proof_file" class="d-none" accept=".jpg,.jpeg,.png,.gif,.pdf">

    <div class="mt-4 d-flex gap-3">
      <button type="submit" class="btn-submit btn"><i class="fas fa-paper-plane me-2"></i>Submit Complaint</button>
      <a href="../dashboard.php" class="btn btn-outline-secondary rounded-3">Cancel</a>
    </div>
  </form>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script>
// ============================================================
// AJAX: Dependent Dropdowns - Zone -> Sector -> Spot
// ============================================================
$('#zone_id').on('change', function() {
  const zoneId = $(this).val();
  $('#sector_id').html('<option value="">Loading...</option>').prop('disabled', true);
  $('#spot_id').html('<option value="">-- Select Spot --</option>').prop('disabled', true);
  $('#repeatAlert').hide();

  if (!zoneId) {
    $('#sector_id').html('<option value="">-- Select Sector --</option>');
    return;
  }
  $.get('../api/get_areas.php', { parent_id: zoneId, level: 'Sector' }, function(data) {
    let opts = '<option value="">-- Select Sector --</option>';
    data.forEach(a => opts += `<option value="${a.area_id}">${a.area_name}</option>`);
    $('#sector_id').html(opts).prop('disabled', false);
  }, 'json');
});

$('#sector_id').on('change', function() {
  const sectorId = $(this).val();
  $('#spot_id').html('<option value="">Loading...</option>').prop('disabled', true);
  $('#repeatAlert').hide();

  if (!sectorId) return;
  $.get('../api/get_areas.php', { parent_id: sectorId, level: 'Spot' }, function(data) {
    let opts = '<option value="">-- Select Spot --</option>';
    data.forEach(a => opts += `<option value="${a.area_id}">${a.area_name}</option>`);
    $('#spot_id').html(opts).prop('disabled', false);
  }, 'json');
});

// AJAX: Check for repeated complaint
function checkRepeated() {
  const spotId = $('#spot_id').val();
  const catId  = $('#category_id').val();
  if (!spotId || !catId) { $('#repeatAlert').hide(); return; }

  $.get('../api/check_repeated.php', { spot_id: spotId, category_id: catId }, function(data) {
    if (data.is_repeated) $('#repeatAlert').show();
    else $('#repeatAlert').hide();
  }, 'json');
}

$('#spot_id, #category_id').on('change', checkRepeated);

// File name display
$('#proof_file').on('change', function() {
  $('#fileName').text(this.files[0]?.name || '');
});

// Client-side validation
$('#complaintForm').on('submit', function(e) {
  let valid = true;
  if ($('#title').val().trim().length < 10)         { valid = false; alert('Title must be at least 10 characters.'); }
  else if ($('#category_id').val() === '')          { valid = false; alert('Please select a category.'); }
  else if ($('#spot_id').val() === '' || $('#spot_id').prop('disabled')) { valid = false; alert('Please select a Zone > Sector > Spot.'); }
  if (!valid) e.preventDefault();
});

// Load sectors if recent area cookie pre-filled zone
<?php if ($recentArea && $recentArea['zone']): ?>
$(document).ready(function() {
  const recentSector = <?= (int)$recentArea['sector'] ?>;
  const recentSpot   = <?= (int)$recentArea['spot'] ?>;
  const zoneId = $('#zone_id').val();
  if (zoneId) {
    $.get('../api/get_areas.php', { parent_id: zoneId, level: 'Sector' }, function(data) {
      let opts = '<option value="">-- Select Sector --</option>';
      data.forEach(a => {
        opts += `<option value="${a.area_id}" ${a.area_id == recentSector ? 'selected' : ''}>${a.area_name}</option>`;
      });
      $('#sector_id').html(opts).prop('disabled', false).trigger('change');
    }, 'json').then(() => {
      if (recentSector) {
        $.get('../api/get_areas.php', { parent_id: recentSector, level: 'Spot' }, function(data) {
          let opts = '<option value="">-- Select Spot --</option>';
          data.forEach(a => {
            opts += `<option value="${a.area_id}" ${a.area_id == recentSpot ? 'selected' : ''}>${a.area_name}</option>`;
          });
          $('#spot_id').html(opts).prop('disabled', false);
        }, 'json');
      }
    });
  }
});
<?php endif; ?>
</script>
</body>
</html>
