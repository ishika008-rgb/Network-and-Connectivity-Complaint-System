<?php
define('BASE_URL', '');
require_once '../config/db.php';
require_once '../includes/auth.php';
requireLogin();

if (!isStaff()) { header('Location: ../dashboard.php'); exit; }
$db = getDBConnection();
$user_id = $_SESSION['user_id'];
$complaint_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Handle Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status_id'])) {
    $new_status = (int)$_POST['status_id'];
    $remarks = $db->real_escape_string($_POST['remarks']);
    
    // Update complaint status
    $update_query = "UPDATE complaints SET status_id = $new_status WHERE complaint_id = $complaint_id AND assigned_to = $user_id";
    if ($db->query($update_query)) {
        header("Location: my_tasks.php?msg=Status Updated Successfully");
        exit;
    }
}

// Fetch complaint details with CORRECTED joins
$query = "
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
    WHERE c.complaint_id = $complaint_id AND c.assigned_to = $user_id
";
$result = $db->query($query);
$complaint = $result->fetch_assoc();

if (!$complaint) { die("Complaint not found or not assigned to you."); }

$statuses = $db->query("SELECT * FROM status_master WHERE status_id > 2")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Update Status</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white d-flex justify-content-between">
                    <h5 class="mb-0">Update Complaint Status</h5>
                    <a href="my_tasks.php" class="btn btn-sm btn-light">Back</a>
                </div>
                <div class="card-body">
                    <div class="mb-4">
                        <h6><strong>Title:</strong> <?= htmlspecialchars($complaint['title']) ?></h6>
                        <p class="text-muted">Code: <?= htmlspecialchars($complaint['complaint_code']) ?> | Category: <?= htmlspecialchars($complaint['category_name'] ?? 'N/A') ?></p>
                        <p><strong>Location:</strong> <?= htmlspecialchars($complaint['zone_name'] ?? '') ?> → <?= htmlspecialchars($complaint['spot_name'] ?? 'N/A') ?></p>
                    </div>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Move to Status</label>
                            <select name="status_id" class="form-select" required>
                                <option value="">-- Select Status --</option>
                                <?php foreach ($statuses as $st): ?>
                                    <option value="<?= $st['status_id'] ?>" <?= $complaint['status_id'] == $st['status_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($st['status_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Remarks</label>
                            <textarea name="remarks" class="form-control" rows="3" placeholder="Enter progress details..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Update Status</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>