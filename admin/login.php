<?php
require '../config.php';
require 'admin_config.php';

if (isAdminLoggedIn()) { header('Location: index.php'); exit; }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pw    = $_POST['password'] ?? '';

    if (!$email || !$pw) {
        $errors[] = 'Please enter email and password.';
    } else {
        $stmt = db()->prepare('SELECT * FROM admin_users WHERE email = ?');
        $stmt->execute([$email]);
        $row = $stmt->fetch();

        if ($row && password_verify($pw, $row['password'])) {
            $_SESSION['admin_id']   = $row['id'];
            $_SESSION['admin_name'] = $row['name'];
            $_SESSION['admin_role'] = $row['role'];
            header('Location: index.php');
            exit;
        } else {
            $errors[] = 'Invalid admin email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Admin Login – HomeLandBD</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="/realestate/admin/admin.css"/>
</head>
<body>

<div class="admin-login-page">
  <div class="login-card">

    <div class="login-logo">
      <img src="/realestate/assets/logo/logo.jpg" alt="HomeLandBD" style="height:40px;object-fit:contain;" onerror="this.style.display='none'" />
      <span>HomeLandBD</span>
    </div>

    <h2 style="text-align:center;margin-bottom:6px;font-size:1.3rem;">Admin Panel</h2>
    <p style="text-align:center;font-size:0.85rem;color:var(--gray-500);margin-bottom:24px;">
      Sign in to manage the platform
    </p>

    <?php foreach ($errors as $err): ?>
      <div class="alert alert-error">❌ <?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="POST" action="login.php">
      <div class="form-group-admin">
        <label class="form-label-admin">Email Address</label>
        <input type="email" name="email" class="form-input-admin"
               placeholder="admin@realestate.com"
               value="<?= e($_POST['email'] ?? 'admin@realestate.com') ?>" required autofocus />
      </div>
      <div class="form-group-admin">
        <label class="form-label-admin">Password</label>
        <input type="password" name="password" class="form-input-admin"
               placeholder="••••••••" value="admin123" required />
      </div>
      <button type="submit" class="btn-admin btn-primary-admin"
              style="width:100%;justify-content:center;padding:11px;font-size:0.92rem;margin-top:8px;">
        Sign In to Admin Panel
      </button>
    </form>

    <div style="text-align:center;margin-top:20px;font-size:0.78rem;color:var(--gray-400);">
      Default: admin@realestate.com / admin123<br>
      <a href="../index.php" style="color:var(--primary);font-weight:600;">← Back to Website</a>
    </div>
  </div>
</div>

</body>
</html>
