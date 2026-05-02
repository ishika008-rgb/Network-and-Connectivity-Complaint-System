<?php
// ============================================================
// admin/manage_users.php - Supervisor manages users
// ============================================================
define('BASE_URL', '..');
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireRole('Supervisor');

$db  = getDB();
$msg = '';

// Add user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $name  = clean($_POST['full_name']);
    $email = clean($_POST['email']);
    $phone = clean($_POST['phone']);
    $role  = (int)$_POST['role_id'];
    $pass  = $_POST['password'];

    if ($name && $email && $pass && $role) {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO users (role_id, full_name, email, phone, password_hash) VALUES (?,?,?,?,?)");
        $stmt->bind_param('issss', $role, $name, $email, $phone, $hash);
        $stmt->execute()
            ? $msg = '<div class="alert alert-success">User added successfully!</div>'
            : $msg = '<div class="alert alert-danger">Error: ' . $db->error . ' (Email may already exist)</div>';
    }
}

// Toggle active
if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    $db->query("UPDATE users SET is_active = NOT is_active WHERE user_id=$id");
    header('Location: manage_users.php');
    exit;
}

$users = $db->query("SELECT u.*, r.role_name FROM users u JOIN roles r ON u.role_id=r.role_id ORDER BY r.role_id, u.full_name");
$roles = $db->query("SELECT * FROM roles");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Manage Users | NetTrack</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>body{background:#f0f4ff;font-family:'Segoe UI',sans-serif;}.page-wrap{margin:24px;}.card{border-radius:14px;border:none;box-shadow:0 2px 12px rgba(0,0,0,.07);}</style>
</head>
<body>
<div class="page-wrap">
  <div class="d-flex justify-content-between mb-4">
    <h4 class="fw-bold"><i class="fas fa-users me-2"></i>Manage Users</h4>
    <a href="../dashboard.php" class="btn btn-sm btn-outline-secondary">← Dashboard</a>
  </div>
  <?= $msg ?>

  <!-- Add User Form -->
  <div class="card p-4 mb-4">
    <h6 class="fw-bold mb-3">Add New User</h6>
    <form method="POST" class="row g-3">
      <div class="col-md-3"><input type="text"  name="full_name" class="form-control" placeholder="Full Name" required></div>
      <div class="col-md-3"><input type="email" name="email"     class="form-control" placeholder="Email" required></div>
      <div class="col-md-2"><input type="text"  name="phone"     class="form-control" placeholder="Phone"></div>
      <div class="col-md-2">
        <select name="role_id" class="form-select" required>
          <option value="">-- Role --</option>
          <?php while($r = $roles->fetch_assoc()): ?>
          <option value="<?= $r['role_id'] ?>"><?= $r['role_name'] ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="col-md-2"><input type="password" name="password" class="form-control" placeholder="Password" required></div>
      <div class="col-12"><button name="add_user" class="btn btn-primary"><i class="fas fa-plus me-1"></i>Add User</button></div>
    </form>
  </div>

  <!-- Users Table -->
  <div class="card p-4">
    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead class="table-dark">
          <tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th>Action</th></tr>
        </thead>
        <tbody>
        <?php while($u = $users->fetch_assoc()): ?>
        <tr>
          <td><strong><?= htmlspecialchars($u['full_name']) ?></strong></td>
          <td><?= htmlspecialchars($u['email']) ?></td>
          <td><?= $u['phone'] ?: '-' ?></td>
          <td>
            <?php $rc = ['Supervisor'=>'danger','Staff'=>'warning','Complainant'=>'info'][$u['role_name']] ?? 'secondary'; ?>
            <span class="badge bg-<?= $rc ?>"><?= $u['role_name'] ?></span>
          </td>
          <td><span class="badge bg-<?= $u['is_active'] ? 'success' : 'secondary' ?>"><?= $u['is_active'] ? 'Active' : 'Inactive' ?></span></td>
          <td>
            <a href="?toggle=<?= $u['user_id'] ?>" class="btn btn-sm btn-outline-<?= $u['is_active'] ? 'danger' : 'success' ?>" style="font-size:.78rem;" onclick="return confirm('Toggle user status?')">
              <?= $u['is_active'] ? 'Deactivate' : 'Activate' ?>
            </a>
          </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>
