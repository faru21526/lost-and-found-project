<?php
include 'db.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
$search      = isset($_GET['search'])   ? $conn->real_escape_string($_GET['search'])   : '';
$filter_type = isset($_GET['type'])     ? $conn->real_escape_string($_GET['type'])     : '';
$filter_cat  = isset($_GET['category']) ? $conn->real_escape_string($_GET['category']) : '';

$where = "WHERE 1=1";
if ($filter_type == 'lost' || $filter_type == 'found') $where .= " AND type='$filter_type'";
if ($filter_cat  != '')  $where .= " AND category='$filter_cat'";
if ($search      != '')  $where .= " AND (title LIKE '%$search%' OR description LIKE '%$search%' OR location LIKE '%$search%')";
$items       = $conn->query("SELECT i.*, u.name as user_name FROM items i JOIN users u ON i.user_id = u.id $where ORDER BY i.posted_at DESC");
$total_lost  = $conn->query("SELECT COUNT(*) as c FROM items WHERE type='lost'")->fetch_assoc()['c'];
$total_found = $conn->query("SELECT COUNT(*) as c FROM items WHERE type='found'")->fetch_assoc()['c'];
$resolved    = $conn->query("SELECT COUNT(*) as c FROM items WHERE status='resolved'")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Lost & Found System</title>
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="style.css"/>
</head>
<body>

<nav class="navbar">
  <div class="nav-inner">
    <a href="home.php" class="logo">🔍 Lost & Found</a>
    <div class="nav-links">
      <span class="nav-user">👤 <?= htmlspecialchars($_SESSION['user_name']) ?></span>
      <a href="report.php" class="nav-btn btn-green">+ Add Report</a>
      <a href="logout.php" class="nav-btn btn-outline">Logout</a>
    </div>
  </div>
</nav>

<section class="hero">
  <h1>Lost Something? <span>Found Something?</span></h1>
  <p>Search below or add a new report to help reunite items with their owners.</p>
  <form method="GET" action="home.php" class="search-form">
    <input type="text" name="search" placeholder="Search item, location..."
           value="<?= htmlspecialchars($search) ?>"/>
    <?php if ($filter_type): ?><input type="hidden" name="type"     value="<?= htmlspecialchars($filter_type) ?>"/><?php endif; ?>
    <?php if ($filter_cat):  ?><input type="hidden" name="category" value="<?= htmlspecialchars($filter_cat) ?>"/><?php endif; ?>
    <button type="submit">🔍 Search</button>
    <?php if ($search || $filter_type || $filter_cat): ?>
      <a href="home.php" class="clear-btn">✕ Clear</a>
    <?php endif; ?>
  </form>
</section>

<div class="container">

  <div class="stats-row">
    <div class="stat-box">
      <div class="stat-num red"><?= $total_lost ?></div>
      <div class="stat-lbl">😢 Lost Items</div>
    </div>
    <div class="stat-box">
      <div class="stat-num green"><?= $total_found ?></div>
      <div class="stat-lbl">✅ Found Items</div>
    </div>
    <div class="stat-box">
      <div class="stat-num orange"><?= $resolved ?></div>
      <div class="stat-lbl">🎉 Resolved</div>
    </div>
  </div>

  <div class="filters">
    <a href="home.php"                class="fbtn <?= !$filter_type && !$filter_cat ? 'factive' : '' ?>">All</a>
    <a href="home.php?type=lost"      class="fbtn flost  <?= $filter_type=='lost'  ? 'factive' : '' ?>">😢 Lost</a>
    <a href="home.php?type=found"     class="fbtn ffound <?= $filter_type=='found' ? 'factive' : '' ?>">✅ Found</a>
    <span class="fsep">|</span>
    <?php foreach(['Watch','Mobile Phone','Bags','Water Bottle','Accessories','Keys','Other'] as $cat): ?>
      <a href="home.php?category=<?= urlencode($cat) ?><?= $filter_type ? '&type='.$filter_type : '' ?>"
         class="fbtn <?= $filter_cat==$cat ? 'factive' : '' ?>"><?= $cat ?></a>
    <?php endforeach; ?>
  </div>

  <h2 class="sec-title">
    📋 All Reports
    <span class="sec-count">(<?= $items->num_rows ?> items)</span>
    <?php if ($search): ?>
      <span class="sec-search">— "<?= htmlspecialchars($search) ?>"</span>
    <?php endif; ?>
  </h2>
  <?php if ($items->num_rows == 0): ?>
    <div class="empty-msg">😕 No items found. <a href="home.php">Show all</a> or <a href="report.php">add one</a>.</div>
  <?php else: ?>
    <div class="grid">
      <?php while ($item = $items->fetch_assoc()): ?>
        <div class="card <?= $item['type']=='lost' ? 'card-lost' : 'card-found' ?> <?= $item['status']=='resolved' ? 'card-done' : '' ?>">
          <div class="card-badges">
            <span class="badge <?= $item['type']=='lost' ? 'badge-lost' : 'badge-found' ?>">
              <?= $item['type']=='lost' ? '😢 LOST' : '✅ FOUND' ?>
            </span>
            <?php if ($item['status']=='resolved'): ?>
              <span class="badge badge-done">🎉 Resolved</span>
            <?php endif; ?>
            <span class="badge badge-cat"><?= htmlspecialchars($item['category']) ?></span>
          </div>

          <div class="card-title"><?= htmlspecialchars($item['title']) ?></div>
          <div class="card-desc"><?= htmlspecialchars($item['description']) ?></div>

          <div class="card-info">
            <span>📍 <?= htmlspecialchars($item['location']) ?></span>
            <span>📞 <?= htmlspecialchars($item['contact']) ?></span>
            <span>👤 <?= htmlspecialchars($item['user_name']) ?></span>
            <span>🕐 <?= date('d M Y', strtotime($item['posted_at'])) ?></span>
          </div>
          <?php if ($item['user_id'] == $_SESSION['user_id']): ?>
            <div class="card-actions">
              <a href="delete.php?id=<?= $item['id'] ?>"
                 class="act-del"
                 onclick="return confirm('Delete this report?')">🗑 Delete</a>
            </div>
          <?php endif; ?>

        </div>
      <?php endwhile; ?>
    </div>
  <?php endif; ?>

</div>

<footer class="footer">
  <p>🔍 Lost & Found System &nbsp;|&nbsp; © 2026</p>
</footer>
<script>
document.querySelectorAll('.act-del').forEach(btn => {
  btn.addEventListener('click', function(e) {
    e.preventDefault();
    if (confirm('🗑 Are you sure you want to delete this report?')) {
      window.location.href = this.href;
    }
  });
});
const searchInput = document.querySelector('.search-form input[name="search"]');
if (searchInput) {
  searchInput.addEventListener('input', function() {
    const query = this.value.toLowerCase();
    document.querySelectorAll('.card').forEach(card => {
      const text = card.innerText.toLowerCase();
      card.closest('.card').style.display = text.includes(query) ? '' : 'none';
    });
  });
}
document.querySelectorAll('.card').forEach((card, i) => {
  card.style.opacity = '0';
  card.style.transform = 'translateY(20px)';
  card.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
  setTimeout(() => {
    card.style.opacity = '1';
    card.style.transform = 'translateY(0)';
  }, i * 80);
});
const alert = document.querySelector('.alert-success');
if (alert) {
  setTimeout(() => {
    alert.style.transition = 'opacity 0.5s';
    alert.style.opacity = '0';
    setTimeout(() => alert.remove(), 500);
  }, 3000);
}
</script>

</body>
</html>
<?php $conn->close(); ?>
