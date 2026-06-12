<?php
include 'db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: home.php");
    exit;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($conn->real_escape_string($_POST['email']));
    $pass  = $_POST['password'];

    if (!$email || !$pass) {
        $error = "Please enter email and password.";
    } else {
        $result = $conn->query("SELECT * FROM users WHERE email = '$email'");
        if ($result->num_rows == 0) {
            $error = "No account found with this email.";
        } else {
            $user = $result->fetch_assoc();
            if (password_verify($pass, $user['password'])) {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                header("Location: home.php");
                exit;
            } else {
                $error = "Wrong password. Try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Login – Lost & Found</title>
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="style.css"/>
</head>
<body class="auth-page">
<div class="auth-wrapper">
  <div class="auth-card">
    <div class="auth-logo">🔍</div>
    <h2>Lost & Found System</h2>
    <p class="auth-sub">Sign in to your account</p>
    <?php if ($error): ?>
      <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="POST" action="index.php">
      <div class="field">
        <label>Email Address</label>
        <input type="email" name="email"
               value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>"/>
      </div>
      <div class="field">
        <label>Password</label>
        <input type="password" name="password"/>
      </div>
      <button type="submit" class="btn-primary">Login →</button>
    </form>
    <p class="auth-switch">Don't have an account? <a href="register.php">Register here</a></p>
  </div>
</div>
</body>
</html>
<?php $conn->close(); ?>
