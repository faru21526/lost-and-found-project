<?php
include 'db.php';
if (isset($_SESSION['user_id'])) {
    header("Location: home.php");
    exit;
}
$error   = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name  = trim($conn->real_escape_string($_POST['name']));
    $email = trim($conn->real_escape_string($_POST['email']));
    $pass  = $_POST['password'];

    if (!$name || !$email || !$pass) {
        $error = "All fields are required.";
    } elseif (strlen($pass) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        $check = $conn->query("SELECT id FROM users WHERE email = '$email'");
        if ($check->num_rows > 0) {
            $error = "This email is already registered.";
        } else {
            $hashed = password_hash($pass, PASSWORD_DEFAULT);
            $conn->query("INSERT INTO users (name, email, password) VALUES ('$name', '$email', '$hashed')");
            $success = "Account created! You can now <a href='index.php'>login</a>.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Register – Lost & Found</title>
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="style.css"/>
</head>
<body class="auth-page">
<div class="auth-wrapper">
  <div class="auth-card">
    <div class="auth-logo">📝</div>
    <h2>Create Account</h2>
    <p class="auth-sub">Join the Lost & Found System</p>
    <?php if ($error): ?>
      <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
      <div class="alert alert-success">✅ <?= $success ?></div>
    <?php endif; ?>
    <form method="POST" action="register.php">
      <div class="field">
        <label>Full Name</label>
        <input type="text" name="name" 
               value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '' ?>"/>
      </div>
      <div class="field">
        <label>Email Address</label>
        <input type="email" name="email" 
               value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>"/>
      </div>
      <div class="field">
        <label>Password (min 6 characters)</label>
        <input type="password" name="password" />   
      </div>
      <button type="submit" class="btn-primary">Create Account →</button>
    </form>
    <p class="auth-switch">Already have an account? <a href="index.php">Login here</a></p>
  </div>
</div>
</body>
</html>
<?php $conn->close(); ?>
