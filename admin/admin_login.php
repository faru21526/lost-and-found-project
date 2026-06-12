<?php
session_start();

define('ADMIN_USERNAME', 'Jim');
define('ADMIN_PASSWORD', 'jim@123');

if (isset($_SESSION['admin_id'])) {
    header("Location: admin.php");
    exit;
}
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $pass     = $_POST['password'];

    if (!$username || !$pass) {
        $error = "Please enter username and password.";
    } elseif ($username === ADMIN_USERNAME && $pass === ADMIN_PASSWORD) {
        $_SESSION['admin_id']   = 1;
        $_SESSION['admin_user'] = ADMIN_USERNAME;
        header("Location: admin.php");
        exit;
    } else {
        $error = "Wrong username or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Login – Lost & Found</title>
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="../style.css"/>
  <style>
    body.auth-page { background: linear-gradient(135deg, #1e293b, #334155); }
    .auth-card h2  { color: #1e293b; }
    .auth-logo     { font-size: 48px; }
    .btn-primary   { background: #1e293b; }
    .btn-primary:hover { background: #0f172a; }
    .auth-switch a { color: #1e293b; }
    .field input:focus { border-color: #1e293b; }
    .admin-badge {
      display: inline-block;
      background: #fef3c7;
      color: #92400e;
      font-size: 11px;
      font-weight: 800;
      padding: 3px 10px;
      border-radius: 20px;
      margin-bottom: 10px;
      letter-spacing: .5px;
      text-transform: uppercase;
    }
  </style>
</head>
<body class="auth-page">

<div class="auth-wrapper">
  <div class="auth-card">

    
    <h2>Admin Panel</h2>
    <p class="auth-sub">Lost & Found Management</p>

    <?php if ($error): ?>
      <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="POST">
      <div class="field">
        <label>Username</label>
        <input type="text" name="username" placeholder="admin"
               value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>" autofocus/>
      </div>
      <div class="field">
        <label>Password</label>
        <input type="password" name="password" placeholder="••••••••"/>
      </div>
      <button type="submit" class="btn-primary">Login to Admin →</button>
    </form>

    <p class="auth-switch" style="margin-top:16px;">
      <a href="../index.php">← Back to User Site</a>
    </p>
  </div>
</div>

</body>
</html>
