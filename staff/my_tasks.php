<?php
define('BASE_URL', '');
require_once '../config/db.php';
require_once '../includes/auth.php';
requireLogin();

if (!isStaff()) { header('Location: ../dashboard.php'); exit; }
$db = getDBConnection();
$user_id = $_SESSION['user_id'];

// Fetch assigned complaints for the logged-in staff
$complaints = $db->query("
    SELECT c.*, 
           sm.status_name,
           cc.category_name,
           am_spot.area_name   AS spot_name,
           am_sector.area_name AS sector_name,
           am_zone.area_name   AS zone_name,
           u.full_name AS complainant_name
    FROM complaints c
    LEFT JOIN status_master sm ON c.status_id = sm.status_id
    LEFT JOIN complaint_categories cc ON c.category_id = cc.category_id
    LEFT JOIN area_master am_spot   ON c.spot_id = am_spot.area_id
    LEFT JOIN area_master am_sector ON am_spot.parent_id = am_sector.area_id
    LEFT JOIN area_master am_zone   ON am_sector.parent_id = am_zone.area_id
    LEFT JOIN users u ON c.complainant_id = u.user_id
    WHERE c.assigned_to = $user_id
    ORDER BY c.created_at DESC
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>My Assigned Tasks</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3><i class="fas fa-tasks me-2"></i>My Assigned Tasks</h3>
        <a href="../dashboard.php" class="btn btn-outline-secondary">← Dashboard</a>
    </div>

    <?php if (empty($complaints)): ?>
        <div class="alert alert-info">No tasks assigned to you yet.</div>
    <?php else: foreach ($complaints as $c): ?>
        <div class="card shadow-sm mb-3 border-start border-4 border-primary">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <h5 class="card-title text-primary"><?= htmlspecialchars($c['title']) ?></h5>
                    <span class="badge bg-warning text-dark"><?= htmlspecialchars($c['status_name']) ?></span>
                </div>
                <p class="text-muted small mb-2">Code: <?= htmlspecialchars($c['complaint_code']) ?> | Category: <?= htmlspecialchars($c['category_name'] ?? 'N/A') ?></p>
                <p class="mb-1"><strong>Location:</strong> <?= htmlspecialchars($c['zone_name'] ?? '') ?> → <?= htmlspecialchars($c['spot_name'] ?? 'N/A') ?></p>
                <p class="mb-3"><strong>Complainant:</strong> <?= htmlspecialchars($c['complainant_name'] ?? 'Anonymous') ?></p>
                
                <a href="update_status.php?id=<?= $c['complaint_id'] ?>" class="btn btn-sm btn-primary">
                    <i class="fas fa-edit me-1"></i> Update Status
                </a>
            </div>
        </div>
    <?php endforeach; endif; ?>
</div>
</body>
</html>