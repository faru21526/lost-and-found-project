<?php
include 'db.php';
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }
$success = '';
$error   = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $type        = $conn->real_escape_string($_POST['type']);
    $title       = trim($conn->real_escape_string($_POST['title']));
    $category    = $conn->real_escape_string($_POST['category']);
    $description = trim($conn->real_escape_string($_POST['description']));
    $location    = trim($conn->real_escape_string($_POST['location']));
    $contact     = trim($conn->real_escape_string($_POST['contact']));
    $user_id     = $_SESSION['user_id'];
    if (!$title || !$location || !$contact) {
        $error = "Title, location and contact are required!";
    } else {
        $conn->query("INSERT INTO items (user_id, type, title, category, description, location, contact)
                      VALUES ($user_id, '$type', '$title', '$category', '$description', '$location', '$contact')");
        $success = "Your report has been submitted successfully!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Add Report – Lost & Found</title>
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="style.css"/>
</head>
<body>
<nav class="navbar">
  <div class="nav-inner">
    <a href="home.php" class="logo">🔍 Lost & Found</a>
    <div class="nav-links">
      <span class="nav-user">👤 <?= htmlspecialchars($_SESSION['user_name']) ?></span>
      <a href="home.php"  class="nav-btn btn-outline">← Back</a>
      <a href="logout.php" class="nav-btn btn-outline">Logout</a>
    </div>
  </div>
</nav>
<div class="container">
  <div class="form-card">
    <h2>📋 Add New Report</h2>
    <p class="form-sub">Fill in the details of your lost or found item.</p>

    <?php if ($success): ?>
      <div class="alert alert-success">
        ✅ <?= $success ?>
        &nbsp; <a href="home.php">View all items →</a>
        &nbsp; <a href="report.php">Add another</a>
      </div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="POST" action="report.php">
      <div class="field">
        <label>Type *</label>
        <div class="type-row">
          <label class="type-opt">
            <input type="radio" name="type" value="lost"
                   <?= (!isset($_POST['type']) || $_POST['type']=='lost') ? 'checked' : '' ?> />
            <span class="type-lost">😢 Lost Item</span>
          </label>
          <label class="type-opt">
            <input type="radio" name="type" value="found"
                   <?= (isset($_POST['type']) && $_POST['type']=='found') ? 'checked' : '' ?> />
            <span class="type-found">✅ Found Item</span>
          </label>
        </div>
      </div>
      <div class="field">
        <label>Item Title *</label>
        <input type="text" name="title" placeholder="e.g. Black iPhone 14, Blue Backpack"
               value="<?= isset($_POST['title']) ? htmlspecialchars($_POST['title']) : '' ?>" required/>
      </div>
      <div class="field">
        <label>Category</label>
        <select name="category">
          <?php foreach(['Electronics','Documents','Bags','Accessories','Phone','Keys','Other'] as $cat): ?>
            <option value="<?= $cat ?>" <?= (isset($_POST['category']) && $_POST['category']==$cat) ? 'selected':'' ?>><?= $cat ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label>Description</label>
        <textarea name="description" rows="3" placeholder="Describe color, brand, any unique marks..."><?= isset($_POST['description']) ? htmlspecialchars($_POST['description']) : '' ?></textarea>
      </div>
      <div class="field">
        <label>Location *</label>
        <input type="text" name="location" placeholder="e.g. Dhanmondi, Gulshan-1, ULAB Campus"
               value="<?= isset($_POST['location']) ? htmlspecialchars($_POST['location']) : '' ?>" required/>
      </div>
      <div class="field">
        <label>Contact Number *</label>
        <input type="tel" name="contact" placeholder="e.g. 01700000000"
               value="<?= isset($_POST['contact']) ? htmlspecialchars($_POST['contact']) : '' ?>" required/>
      </div>
      <button type="submit" class="btn-primary">✅ Submit Report</button>

    </form>
  </div>
</div>
<footer class="footer">
  <p>🔍 Lost & Found System &nbsp;|&nbsp; © 2026</p>
</footer>

<script>

const textarea = document.querySelector('textarea[name="description"]');
if (textarea) {
  const counter = document.createElement('p');
  counter.style.cssText = 'font-size:12px;color:#aaa;text-align:right;margin-top:4px;';
  counter.textContent = '0 / 200 characters';
  textarea.parentNode.appendChild(counter);
  textarea.addEventListener('input', function() {
    counter.textContent = this.value.length + ' / 200 characters';
    counter.style.color = this.value.length > 180 ? '#e74c3c' : '#aaa';
  });
}
</script>

</body>
</html>
<?php $conn->close(); ?>
