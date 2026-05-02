<?php
// ============================================================
// complainant/track.php - Live Complaint Tracking via AJAX
// ============================================================
define('BASE_URL', '..');
require_once '../config/db.php';
require_once '../includes/auth.php';
requireRole('Complainant');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Track Complaint | NetTrack</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
body{background:#f0f4ff;font-family:'Segoe UI',sans-serif;}
.track-card{background:#fff;border-radius:16px;padding:32px;max-width:700px;margin:30px auto;box-shadow:0 4px 20px rgba(0,0,0,.08);}
.timeline{border-left:3px solid #0a2463;padding-left:24px;margin-top:20px;}
.tl-item{position:relative;padding-bottom:20px;}
.tl-item:last-child{padding-bottom:0;}
.tl-dot{position:absolute;left:-32px;top:2px;width:16px;height:16px;border-radius:50%;border:2px solid #0a2463;background:#fff;}
.tl-dot.active{background:#0a2463;}
.search-box{border-radius:12px;overflow:hidden;display:flex;box-shadow:0 4px 15px rgba(0,0,0,.1);}
.search-box input{border:none;padding:14px 20px;font-size:1rem;flex:1;outline:none;}
.search-box button{background:#0a2463;color:#fff;border:none;padding:14px 24px;cursor:pointer;font-weight:600;transition:.2s;}
.search-box button:hover{background:#3e92cc;}
#result{display:none;}
.info-row{display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #f0f0f0;font-size:.9rem;}
.info-row:last-child{border-bottom:none;}
.sla-ok{color:#198754;font-weight:600;} .sla-bad{color:#dc3545;font-weight:600;}
</style>
</head>
<body>
<div class="track-card">
  <div class="d-flex justify-content-between mb-4">
    <h4 class="fw-bold" style="color:#0a2463"><i class="fas fa-search me-2"></i>Track Your Complaint</h4>
    <a href="../dashboard.php" class="btn btn-sm btn-outline-secondary">← Back</a>
  </div>

  <div class="search-box mb-4">
    <input type="text" id="trackCode" placeholder="Enter Complaint Code (e.g. CMP-2025-0001)" />
    <button onclick="trackComplaint()"><i class="fas fa-search me-1"></i>Track</button>
  </div>
  <div id="loadingMsg" style="display:none;" class="text-center py-3">
    <div class="spinner-border text-primary" role="status"></div>
    <p class="mt-2 text-muted">Fetching complaint details...</p>
  </div>
  <div id="errorMsg" class="alert alert-danger" style="display:none;"></div>

  <div id="result">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h5 class="fw-bold mb-0" id="resTitle"></h5>
      <span id="resBadge" class="badge fs-6" style="padding:8px 16px;border-radius:20px;"></span>
    </div>
    <div id="resInfo"></div>
    <h6 class="fw-bold mt-4 mb-2" style="color:#0a2463"><i class="fas fa-clock me-2"></i>Status Timeline</h6>
    <div class="timeline" id="resTimeline"></div>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
<script>
function trackComplaint() {
  const code = $('#trackCode').val().trim().toUpperCase();
  if (!code) { alert('Please enter a complaint code.'); return; }

  $('#result, #errorMsg').hide();
  $('#loadingMsg').show();

  $.get('../api/track_complaint.php', { code }, function(data) {
    $('#loadingMsg').hide();
    if (!data.success) {
      $('#errorMsg').text(data.error || 'Complaint not found.').show();
      return;
    }
    const c = data.complaint;
    $('#resTitle').text(c.title);
    $('#resBadge').text(c.current_status).css({ background: c.status_color + '22', color: c.status_color, border: '1px solid ' + c.status_color + '55' });

    let info = `
      <div class="info-row"><span class="text-muted">Code</span><strong>${c.code}</strong></div>
      <div class="info-row"><span class="text-muted">Category</span><span>${c.category}</span></div>
      <div class="info-row"><span class="text-muted">Priority</span><span>${c.priority}</span></div>
      <div class="info-row"><span class="text-muted">Location</span><span>${c.location}</span></div>
      <div class="info-row"><span class="text-muted">Filed On</span><span>${c.filed_on}</span></div>
      <div class="info-row"><span class="text-muted">Assigned Staff</span><span>${c.assigned_staff}</span></div>
      <div class="info-row">
        <span class="text-muted">Response SLA</span>
        <span class="${c.response_sla_breached ? 'sla-bad' : 'sla-ok'}">${c.response_sla} ${c.response_sla_breached ? '⚠ Breached' : '✓ OK'}</span>
      </div>
      <div class="info-row">
        <span class="text-muted">Resolution SLA</span>
        <span class="${c.resolution_sla_breached ? 'sla-bad' : 'sla-ok'}">${c.resolution_sla} ${c.resolution_sla_breached ? '⚠ Breached' : '✓ OK'}</span>
      </div>
    `;
    if (c.is_repeated) info += `<div class="alert alert-warning py-2 mt-2" style="font-size:.85rem;">⚠ This complaint is flagged as <strong>REPEATED</strong> (same spot & category within 7 days)</div>`;
    if (c.is_escalated) info += `<div class="alert alert-danger py-2 mt-1" style="font-size:.85rem;">🔴 This complaint has been <strong>ESCALATED</strong> due to SLA breach</div>`;

    $('#resInfo').html(info);

    let tl = '';
    if (data.timeline.length === 0) {
      tl = '<p class="text-muted" style="font-size:.88rem;">No history recorded yet.</p>';
    } else {
      data.timeline.forEach((h, i) => {
        const isLast = i === data.timeline.length - 1;
        tl += `
          <div class="tl-item">
            <div class="tl-dot ${isLast ? 'active' : ''}"></div>
            <div>
              <span style="color:${h.status_color};font-weight:600;">${h.new_status}</span>
              <span class="text-muted ms-2" style="font-size:.8rem;">${h.changed_at}</span>
              <br><small class="text-muted">By: ${h.changed_by}</small>
              ${h.remark ? `<br><small class="text-secondary">${h.remark}</small>` : ''}
            </div>
          </div>`;
      });
    }
    $('#resTimeline').html(tl);
    $('#result').fadeIn();
  }, 'json').fail(function() {
    $('#loadingMsg').hide();
    $('#errorMsg').text('Server error. Please try again.').show();
  });
}

$('#trackCode').on('keypress', function(e) {
  if (e.which === 13) trackComplaint();
});
</script>
</body>
</html>
