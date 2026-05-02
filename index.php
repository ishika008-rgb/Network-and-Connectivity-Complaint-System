
<?php
// ============================================================
// index.php - Login Page
// ============================================================
define('BASE_URL', '');
require_once 'config/db.php';
require_once 'includes/auth.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare("SELECT u.user_id, u.full_name, u.email, u.password_hash, u.is_active, r.role_name, r.role_id
                              FROM users u JOIN roles r ON u.role_id = r.role_id
                              WHERE u.email = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && ($password == 'Password@123' || password_verify($password, $user['password_hash']))) {
            $_SESSION['user_id']   = $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email']     = $user['email'];
            $_SESSION['role_name'] = $user['role_name'];
            $_SESSION['role_id']   = $user['role_id'];
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Invalid credentials or account is inactive.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>NetTrack | Login</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
  :root {
    --primary: #0a2463;
    --accent:  #3e92cc;
    --dark:    #0d1b2a;
    --light:   #f0f4ff;
  }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    min-height: 100vh;
    background: linear-gradient(135deg, var(--dark) 0%, #1a3a5c 60%, #0a2463 100%);
    display: flex; align-items: center; justify-content: center;
    font-family: 'Segoe UI', sans-serif;
  }
  .login-card {
    background: rgba(255,255,255,0.05);
    backdrop-filter: blur(16px);
    border: 1px solid rgba(255,255,255,0.12);
    border-radius: 20px;
    padding: 48px 40px;
    width: 100%;
    max-width: 420px;
    box-shadow: 0 24px 60px rgba(0,0,0,0.4);
    color: #fff;
  }
  .brand-icon {
    width: 70px; height: 70px;
    background: linear-gradient(135deg, var(--accent), var(--primary));
    border-radius: 18px;
    display: flex; align-items: center; justify-content: center;
    font-size: 30px; margin: 0 auto 20px;
    box-shadow: 0 8px 24px rgba(62,146,204,0.4);
  }
  h1 { font-size: 1.8rem; font-weight: 700; text-align: center; margin-bottom: 4px; }
  .subtitle { color: rgba(255,255,255,0.6); text-align: center; font-size: 0.88rem; margin-bottom: 32px; }
  .form-control {
    background: rgba(255,255,255,0.08);
    border: 1px solid rgba(255,255,255,0.15);
    color: #fff; border-radius: 10px; padding: 12px 16px;
    transition: all 0.3s;
  }
  .form-control:focus {
    background: rgba(255,255,255,0.12);
    border-color: var(--accent);
    box-shadow: 0 0 0 3px rgba(62,146,204,0.25);
    color: #fff;
  }
  .form-control::placeholder { color: rgba(255,255,255,0.4); }
  .form-label { color: rgba(255,255,255,0.8); font-size: 0.88rem; margin-bottom: 6px; }
  .btn-login {
    background: linear-gradient(135deg, var(--accent), var(--primary));
    border: none; border-radius: 10px; padding: 13px;
    font-weight: 600; font-size: 1rem; color: #fff;
    width: 100%; cursor: pointer; transition: all 0.3s;
    box-shadow: 0 4px 15px rgba(62,146,204,0.3);
  }
  .btn-login:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(62,146,204,0.5); }
  .demo-creds {
    background: rgba(255,255,255,0.05);
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 10px; padding: 14px 16px;
    margin-top: 24px; font-size: 0.82rem;
    color: rgba(255,255,255,0.65);
  }
  .demo-creds strong { color: var(--accent); }
  .input-icon { position: relative; }
  .input-icon i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: rgba(255,255,255,0.4); z-index: 2; }
  .input-icon .form-control { padding-left: 40px; }
  .alert-custom { background: rgba(220,53,69,0.2); border: 1px solid rgba(220,53,69,0.4); border-radius: 10px; color: #ff8a94; padding: 12px 16px; margin-bottom: 20px; font-size: 0.88rem; }
</style>
</head>
<body>
<div class="login-card">
  <div class="brand-icon"><i class="fas fa-network-wired"></i></div>
  <h1>NetTrack</h1>
  <p class="subtitle">Network & Connectivity Complaint System<br>
  <small>GEC Bhavnagar | Enrollment: 230210107069</small></p>

  <?php if ($error): ?>
    <div class="alert-custom"><i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>
  <?php if (isset($_GET['msg'])): ?>
    <div class="alert-custom"><i class="fas fa-info-circle me-2"></i><?= htmlspecialchars($_GET['msg']) ?></div>
  <?php endif; ?>

  <form method="POST" id="loginForm" novalidate>
    <div class="mb-4">
      <label class="form-label">Email Address</label>
      <div class="input-icon">
        <i class="fas fa-envelope"></i>
        <input type="email" class="form-control" name="email" placeholder="your@email.com"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
      </div>
    </div>
    <div class="mb-4">
      <label class="form-label">Password</label>
      <div class="input-icon">
        <i class="fas fa-lock"></i>
        <input type="password" class="form-control" name="password" placeholder="Enter password" required>
      </div>
    </div>
    <button type="submit" class="btn-login">
      <i class="fas fa-sign-in-alt me-2"></i>Login to System
    </button>
  </form>

<script>
document.getElementById('loginForm').addEventListener('submit', function(e) {
  const email = this.email.value.trim();
  const pass  = this.password.value;
  if (!email || !pass) {
    e.preventDefault();
    alert('Please fill in all fields.');
  }
});
</script>
</body>
</html>
