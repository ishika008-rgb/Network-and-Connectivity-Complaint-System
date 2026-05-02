<?php
define('BASE_URL', '');
require_once '../config/db.php';
require_once '../includes/auth.php';
requireLogin();

if (!isSupervisor()) { header('Location: ../dashboard.php'); exit; }
$db = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $complaint_id = (int)$_POST['complaint_id'];
    $action = $_POST['action'] ?? '';
    $staff_id = (int)($_POST['staff_id'] ?? 0);

    // Get status_ids
    $s_res = $db->query("SELECT status_id, status_name FROM status_master WHERE status_name IN ('Verified', 'Assigned')");
    $statuses = [];
    while($row = $s_res->fetch_assoc()) { $statuses[$row['status_name']] = $row['status_id']; }

    if ($action === 'verify' && isset($statuses['Verified'])) {
        $sid = $statuses['Verified'];
        $db->query("UPDATE complaints SET status_id=$sid, updated_at=NOW() WHERE complaint_id=$complaint_id");
    }

    if ($action === 'assign' && $staff_id > 0 && isset($statuses['Assigned'])) {
        $sid = $statuses['Assigned'];
        $db->query("UPDATE complaints SET status_id=$sid, assigned_to=$staff_id, updated_at=NOW() WHERE complaint_id=$complaint_id");
    }

    header('Location: assign.php');
    exit;
}

$complaints = $db->query("
    SELECT c.*, 
           sm.status_name,
           cc.category_name,
           am_spot.area_name   AS spot_name,
           am_sector.area_name AS sector_name,
           am_zone.area_name   AS zone_name
    FROM complaints c
    LEFT JOIN status_master sm ON c.status_id = sm.status_id
    LEFT JOIN complaint_categories cc ON c.category_id = cc.category_id
    LEFT JOIN area_master am_spot   ON c.spot_id = am_spot.area_id
    LEFT JOIN area_master am_sector ON am_spot.parent_id = am_sector.area_id
    LEFT JOIN area_master am_zone   ON am_sector.parent_id = am_zone.area_id
    WHERE sm.status_name IN ('Submitted','Verified')
    ORDER BY c.created_at DESC
")->fetch_all(MYSQLI_ASSOC);

$staff_list = $db->query("SELECT u.user_id, u.full_name FROM users u JOIN roles r ON u.role_id = r.role_id WHERE r.role_name='Staff' AND u.is_active=1")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Assign Complaints</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
</head>
<body class="bg-light text-dark">
<div class="container py-4">
    <h3>Assign Complaints</h3>
    <div class="card shadow-sm mt-3">
        <table class="table mb-0">
            <thead class="table-dark">
                <tr>
                    <th>Code</th><th>Title</th><th>Location</th><th>Status</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($complaints as $c): ?>
                <tr>
                    <td><?= htmlspecialchars($c['complaint_code']) ?></td>
                    <td><?= htmlspecialchars($c['title']) ?></td>
                    <td><?= htmlspecialchars($c['spot_name']) ?></td>
                    <td><span class="badge bg-primary"><?= $c['status_name'] ?></span></td>
                    <td>
                        <?php if ($c['status_name'] === 'Submitted'): ?>
                            <form method="POST">
                                <input type="hidden" name="complaint_id" value="<?= $c['complaint_id'] ?>">
                                <input type="hidden" name="action" value="verify">
                                <button class="btn btn-sm btn-info">Verify</button>
                            </form>
                        <?php else: ?>
                            <form method="POST" class="d-flex gap-2">
                                <input type="hidden" name="complaint_id" value="<?= $c['complaint_id'] ?>">
                                <input type="hidden" name="action" value="assign">
                                <select name="staff_id" class="form-select form-select-sm" required>
                                    <option value="">Select Staff</option>
                                    <?php foreach ($staff_list as $s): ?>
                                        <option value="<?= $s['user_id'] ?>"><?= htmlspecialchars($s['full_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-sm btn-success">Assign</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="mt-3"><a href="../dashboard.php" class="btn btn-secondary">Back to Dashboard</a></div>
</div>
</body>
</html>