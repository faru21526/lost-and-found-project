<?php
require_once __DIR__ . '/../db.php'; 

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}
$tab = $_GET['tab'] ?? 'dashboard';
$msg = '';

if (isset($_GET['del_item'])) {
    $id = intval($_GET['del_item']);
    $conn->query("DELETE FROM items WHERE id=$id");
    header("Location: admin.php?tab=items&msg=deleted"); exit;
}
if (isset($_GET['del_user'])) {
    $id = intval($_GET['del_user']);
    $conn->query("DELETE FROM users WHERE id=$id");
    header("Location: admin.php?tab=users&msg=deleted"); exit;
}
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_item'])) {
    $id          = intval($_POST['item_id']);
    $type        = $conn->real_escape_string($_POST['type']);
    $title       = $conn->real_escape_string(trim($_POST['title']));
    $category    = $conn->real_escape_string($_POST['category']);
    $description = $conn->real_escape_string(trim($_POST['description']));
    $location    = $conn->real_escape_string(trim($_POST['location']));
    $contact     = $conn->real_escape_string(trim($_POST['contact']));
    $status      = $conn->real_escape_string($_POST['status']);

    $conn->query("UPDATE items SET
        type='$type', title='$title', category='$category',
        description='$description', location='$location',
        contact='$contact', status='$status'
        WHERE id=$id");

    header("Location: admin.php?tab=items&msg=saved"); exit;
}

if (isset($_GET['toggle'])) {
    $id   = intval($_GET['toggle']);
    $row  = $conn->query("SELECT status FROM items WHERE id=$id")->fetch_assoc();
    $new  = ($row['status'] == 'open') ? 'resolved' : 'open';
    $conn->query("UPDATE items SET status='$new' WHERE id=$id");
    header("Location: admin.php?tab=items"); exit;
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] == 'saved')   $msg = ['t'=>'s','x'=>'✅ Report updated successfully!'];
    if ($_GET['msg'] == 'deleted') $msg = ['t'=>'e','x'=>'🗑 Deleted successfully.'];
}

$s_lost     = $conn->query("SELECT COUNT(*) c FROM items WHERE type='lost'")->fetch_assoc()['c'];
$s_found    = $conn->query("SELECT COUNT(*) c FROM items WHERE type='found'")->fetch_assoc()['c'];
$s_open     = $conn->query("SELECT COUNT(*) c FROM items WHERE status='open'")->fetch_assoc()['c'];
$s_resolved = $conn->query("SELECT COUNT(*) c FROM items WHERE status='resolved'")->fetch_assoc()['c'];
$s_users    = $conn->query("SELECT COUNT(*) c FROM users")->fetch_assoc()['c'];

$cats = ['Watch','Documents','Bags','Accessories','Keys','Electronics','Mobile Phone','Water Bottle','Other'];

$f_type   = $_GET['ft'] ?? 'all';
$f_status = $_GET['fs'] ?? 'all';
$f_search = trim($_GET['fq'] ?? '');

$where = ["1=1"];
if ($f_type   !== 'all') { $where[] = "i.type='".$conn->real_escape_string($f_type)."'"; }
if ($f_status !== 'all') { $where[] = "i.status='".$conn->real_escape_string($f_status)."'"; }
if ($f_search)           { $s="%".$conn->real_escape_string($f_search)."%"; $where[] = "(i.title LIKE '$s' OR i.location LIKE '$s' OR i.description LIKE '$s')"; }
$w = implode(' AND ', $where);

$all_items = $conn->query("SELECT i.*, u.name as reporter, u.email as rep_email FROM items i JOIN users u ON i.user_id=u.id WHERE $w ORDER BY i.posted_at DESC");

$edit_item = null;
if (isset($_GET['edit'])) {
    $eid = intval($_GET['edit']);
    $edit_item = $conn->query("SELECT * FROM items WHERE id=$eid")->fetch_assoc();
}

$u_search = trim($_GET['uq'] ?? '');
$uw = $u_search ? "WHERE u.name LIKE '%".$conn->real_escape_string($u_search)."%' OR u.email LIKE '%".$conn->real_escape_string($u_search)."%'" : "";
$all_users = $conn->query("SELECT u.*, (SELECT COUNT(*) FROM items WHERE user_id=u.id) as item_count FROM users u $uw ORDER BY u.created_at DESC");

$recent = $conn->query("SELECT i.*, u.name as reporter FROM items i JOIN users u ON i.user_id=u.id ORDER BY i.posted_at DESC LIMIT 8");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Panel – Lost & Found</title>
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet"/>
  <style>
  *{margin:0;padding:0;box-sizing:border-box;}
  :root{
    --teal:#0f766e; --teal-d:#0d6460; --slate:#1e293b; --slate-d:#0f172a;
    --lost:#dc2626; --found:#16a34a; --warn:#d97706;
    --bg:#f0faf8; --card:#fff;
    --bd:#e2e8f0; --mu:#64748b; --text:#1a1a1a;
    --sh:0 2px 10px rgba(0,0,0,0.07);
  }
  body{font-family:'Nunito',sans-serif;background:var(--bg);color:var(--text);display:flex;min-height:100vh;}

  .side{width:200px;background:var(--slate);flex-shrink:0;display:flex;flex-direction:column;padding:18px 12px;}
  .side-logo{color:#fff;font-size:1.1rem;font-weight:800;padding:4px 6px;margin-bottom:22px;display:flex;align-items:center;gap:6px;}
  .side-logo span{font-size:.7rem;background:var(--warn);color:#fff;padding:2px 7px;border-radius:20px;font-weight:800;text-transform:uppercase;}
  .side a{display:block;color:#94a3b8;text-decoration:none;padding:8px 10px;border-radius:8px;font-size:.87rem;font-weight:700;margin-bottom:2px;transition:.15s;}
  .side a:hover,.side a.on{background:var(--teal);color:#fff;}
  .side-sep{font-size:.68rem;text-transform:uppercase;color:#475569;font-weight:700;margin:14px 0 5px 6px;}
  .side-bot{margin-top:auto;}

  .main{flex:1;padding:24px;overflow:auto;max-width:calc(100vw - 200px);}
  .ptitle{font-size:1.3rem;font-weight:800;margin-bottom:3px;}
  .psub{font-size:.83rem;color:var(--mu);margin-bottom:18px;}

  .scards{display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:10px;margin-bottom:22px;}
  .sc{background:var(--card);border-radius:10px;padding:14px 10px;text-align:center;box-shadow:var(--sh);border-top:3px solid var(--teal);}
  .sc .n{font-size:1.8rem;font-weight:800;color:var(--teal);}
  .sc .l{font-size:.7rem;color:var(--mu);font-weight:700;margin-top:2px;}


  .btn{display:inline-block;padding:6px 13px;border-radius:7px;font-family:'Nunito',sans-serif;font-size:.82rem;font-weight:700;cursor:pointer;border:none;text-decoration:none;transition:.15s;}
  .btn-teal{background:var(--teal);color:#fff;} .btn-teal:hover{background:var(--teal-d);}
  .btn-slate{background:var(--slate);color:#fff;} .btn-slate:hover{background:var(--slate-d);}
  .btn-red{background:var(--lost);color:#fff;} .btn-red:hover{background:#b91c1c;}
  .btn-green{background:var(--found);color:#fff;} .btn-green:hover{background:#15803d;}
  .btn-warn{background:var(--warn);color:#fff;} .btn-warn:hover{background:#b45309;}
  .btn-ghost{background:transparent;border:1.5px solid var(--bd);color:var(--mu);} .btn-ghost:hover{border-color:var(--teal);color:var(--teal);}
  .btn-sm{padding:3px 9px;font-size:.76rem;}

  .tbl{width:100%;border-collapse:collapse;background:var(--card);border-radius:10px;overflow:hidden;box-shadow:var(--sh);}
  .tbl th{background:#f8fafc;padding:9px 11px;text-align:left;font-size:.74rem;font-weight:700;color:var(--mu);text-transform:uppercase;border-bottom:1px solid var(--bd);}
  .tbl td{padding:9px 11px;border-top:1px solid #f0f0f0;font-size:.84rem;vertical-align:middle;}
  .tbl tr:hover td{background:#fafffe;}

  .badge{display:inline-block;padding:2px 9px;border-radius:20px;font-size:.69rem;font-weight:800;text-transform:uppercase;}
  .bl{background:#fee2e2;color:var(--lost);}
  .bf{background:#dcfce7;color:var(--found);}
  .bo{background:#fff7ed;color:var(--warn);}
  .br{background:#dcfce7;color:var(--found);}


  .filters{background:var(--card);border-radius:9px;padding:10px 13px;box-shadow:var(--sh);display:flex;gap:7px;flex-wrap:wrap;align-items:center;margin-bottom:12px;}
  .filters select,.filters input{padding:5px 9px;border:1.5px solid var(--bd);border-radius:7px;font-family:'Nunito',sans-serif;font-size:.82rem;outline:none;}
  .filters select:focus,.filters input:focus{border-color:var(--teal);}

  .alert{padding:9px 13px;border-radius:8px;margin-bottom:14px;font-size:.84rem;font-weight:600;}
  .alert-s{background:#f0fdf4;color:#166534;border:1px solid #86efac;}
  .alert-e{background:#fef2f2;color:var(--lost);border:1px solid #fca5a5;}

  .modal-bg{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:200;align-items:center;justify-content:center;}
  .modal-bg.open{display:flex;}
  .modal{background:#fff;border-radius:14px;padding:28px;width:100%;max-width:540px;max-height:90vh;overflow-y:auto;box-shadow:0 8px 40px rgba(0,0,0,.2);}
  .modal h3{font-size:1.1rem;font-weight:800;margin-bottom:16px;color:var(--slate);}
  .fg{margin-bottom:12px;}
  .fg label{display:block;font-size:.8rem;font-weight:700;margin-bottom:4px;color:#444;}
  .fg input,.fg select,.fg textarea{width:100%;padding:8px 11px;border:1.5px solid var(--bd);border-radius:8px;font-family:'Nunito',sans-serif;font-size:.85rem;outline:none;transition:.15s;}
  .fg input:focus,.fg select:focus,.fg textarea:focus{border-color:var(--teal);}
  .fg textarea{resize:vertical;min-height:70px;}
  .frow{display:grid;grid-template-columns:1fr 1fr;gap:10px;}
  .type-row{display:flex;gap:10px;}
  .type-opt{flex:1;cursor:pointer;}
  .type-opt input[type="radio"]{display:none;}
  .type-opt span{display:block;padding:8px;border-radius:8px;text-align:center;font-weight:700;font-size:.83rem;border:1.5px solid var(--bd);transition:all .2s;cursor:pointer;}
  .type-opt input:checked + .type-lost{background:#fee2e2;color:#b91c1c;border-color:#f87171;}
  .type-opt input:checked + .type-found{background:#dcfce7;color:#166534;border-color:#4ade80;}
  .modal-foot{display:flex;gap:8px;justify-content:flex-end;margin-top:14px;}

  .empty{text-align:center;padding:40px;color:var(--mu);}

  @media(max-width:640px){.side{width:100%;flex-direction:row;flex-wrap:wrap;padding:10px;}.main{max-width:100%;padding:14px;}.frow{grid-template-columns:1fr;}}
  </style>
</head>
<body>

<div class="side">
  <div class="side-logo">⚙️ Admin <span>Panel</span></div>
  <a href="admin.php?tab=dashboard" class="<?= $tab=='dashboard'?'on':'' ?>">📊 Dashboard</a>
  <a href="admin.php?tab=items"     class="<?= $tab=='items'?'on':'' ?>">📋 Reports</a>
  <a href="admin.php?tab=users"     class="<?= $tab=='users'?'on':'' ?>">👥 Users</a>
  <div class="side-sep">Site</div>
  <a href="../index.php" target="_blank">🌐 User Site</a>
  <div class="side-bot">
    <a href="admin_logout.php">🚪 Logout</a>
  </div>
</div>

<!-- MAIN -->
<div class="main">

<?php if ($msg): ?>
<div class="alert alert-<?= $msg['t'] ?>"><?= $msg['x'] ?></div>
<?php endif; ?>


<?php if ($tab === 'dashboard'): ?>

<div class="ptitle">Dashboard</div>
<div class="psub">Logged in as <strong><?= htmlspecialchars($_SESSION['admin_user']) ?></strong></div>

<div class="scards">
  <div class="sc"><div class="n" style="color:var(--lost);"><?= $s_lost ?></div><div class="l">😢 Lost</div></div>
  <div class="sc"><div class="n" style="color:var(--found);"><?= $s_found ?></div><div class="l">✅ Found</div></div>
  <div class="sc"><div class="n" style="color:var(--warn);"><?= $s_open ?></div><div class="l">🔓 Open</div></div>
  <div class="sc"><div class="n" style="color:var(--found);"><?= $s_resolved ?></div><div class="l">🎉 Resolved</div></div>
  <div class="sc"><div class="n"><?= $s_users ?></div><div class="l">👥 Users</div></div>
</div>

<div class="ptitle" style="font-size:1rem;margin-bottom:10px;">Recent Reports</div>
<table class="tbl">
  <thead><tr><th>Title</th><th>Type</th><th>Category</th><th>Status</th><th>Reporter</th><th>Date</th><th>Actions</th></tr></thead>
  <tbody>
  <?php while ($r = $recent->fetch_assoc()): ?>
  <tr>
    <td style="font-weight:700;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($r['title']) ?></td>
    <td><span class="badge <?= $r['type']=='lost'?'bl':'bf' ?>"><?= $r['type'] ?></span></td>
    <td style="font-size:.8rem;"><?= htmlspecialchars($r['category']) ?></td>
    <td>
      <a href="admin.php?toggle=<?= $r['id'] ?>&tab=dashboard"
         class="badge <?= $r['status']=='open'?'bo':'br' ?>"
         style="cursor:pointer;text-decoration:none;">
        <?= $r['status']=='open' ? '🔓 Open' : '🎉 Resolved' ?>
      </a>
    </td>
    <td style="font-size:.8rem;"><?= htmlspecialchars($r['reporter']) ?></td>
    <td style="font-size:.78rem;"><?= date('d M Y', strtotime($r['posted_at'])) ?></td>
    <td style="white-space:nowrap;">
      <a href="admin.php?tab=items&edit=<?= $r['id'] ?>" class="btn btn-teal btn-sm">✏️ Edit</a>
      <a href="admin.php?del_item=<?= $r['id'] ?>&tab=dashboard" class="btn btn-red btn-sm" onclick="return confirm('Delete this report?')">🗑</a>
    </td>
  </tr>
  <?php endwhile; ?>
  </tbody>
</table>


<?php elseif ($tab === 'items'): ?>

<div class="ptitle">All Reports</div>
<div class="psub">Edit, change status, or delete any report</div>

<form method="GET" class="filters">
  <input type="hidden" name="tab" value="items">
  <select name="ft" onchange="this.form.submit()">
    <option value="all"   <?= $f_type=='all'  ?'selected':'' ?>>All Types</option>
    <option value="lost"  <?= $f_type=='lost' ?'selected':'' ?>>😢 Lost</option>
    <option value="found" <?= $f_type=='found'?'selected':'' ?>>✅ Found</option>
  </select>
  <select name="fs" onchange="this.form.submit()">
    <option value="all"      <?= $f_status=='all'     ?'selected':'' ?>>All Status</option>
    <option value="open"     <?= $f_status=='open'    ?'selected':'' ?>>Open</option>
    <option value="resolved" <?= $f_status=='resolved'?'selected':'' ?>>Resolved</option>
  </select>
  <input type="text" name="fq" placeholder="Search title, location..." value="<?= htmlspecialchars($f_search) ?>">
  <button type="submit" class="btn btn-teal btn-sm">Search</button>
  <a href="admin.php?tab=items" class="btn btn-ghost btn-sm">Reset</a>
</form>

<p style="font-size:.8rem;color:var(--mu);margin-bottom:8px;"><?= $all_items->num_rows ?> report(s)</p>

<table class="tbl">
  <thead>
    <tr><th>#</th><th>Title</th><th>Type</th><th>Category</th><th>Location</th><th>Reporter</th><th>Status</th><th>Date</th><th>Actions</th></tr>
  </thead>
  <tbody>
  <?php if ($all_items->num_rows == 0): ?>
    <tr><td colspan="9" class="empty">No reports found.</td></tr>
  <?php endif; ?>
  <?php while ($r = $all_items->fetch_assoc()): ?>
  <tr>
    <td style="color:var(--mu);font-size:.77rem;"><?= $r['id'] ?></td>
    <td style="font-weight:700;max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= htmlspecialchars($r['title']) ?>"><?= htmlspecialchars($r['title']) ?></td>
    <td><span class="badge <?= $r['type']=='lost'?'bl':'bf' ?>"><?= $r['type'] ?></span></td>
    <td style="font-size:.8rem;"><?= htmlspecialchars($r['category']) ?></td>
    <td style="font-size:.8rem;max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($r['location']) ?></td>
    <td style="font-size:.8rem;"><?= htmlspecialchars($r['reporter']) ?><br><span style="color:var(--mu);font-size:.71rem;"><?= htmlspecialchars($r['rep_email']) ?></span></td>
    <td>
      <a href="admin.php?toggle=<?= $r['id'] ?>&tab=items&ft=<?= $f_type ?>&fs=<?= $f_status ?>&fq=<?= urlencode($f_search) ?>"
         class="badge <?= $r['status']=='open'?'bo':'br' ?>" style="cursor:pointer;text-decoration:none;">
        <?= $r['status']=='open' ? '🔓 Open' : '🎉 Resolved' ?>
      </a>
    </td>
    <td style="font-size:.77rem;white-space:nowrap;"><?= date('d M Y', strtotime($r['posted_at'])) ?></td>
    <td style="white-space:nowrap;">
      <a href="admin.php?tab=items&edit=<?= $r['id'] ?>&ft=<?= $f_type ?>&fs=<?= $f_status ?>&fq=<?= urlencode($f_search) ?>" class="btn btn-teal btn-sm">✏️ Edit</a>
      <a href="admin.php?del_item=<?= $r['id'] ?>&tab=items" class="btn btn-red btn-sm" onclick="return confirm('Delete this report?')">🗑</a>
    </td>
  </tr>
  <?php endwhile; ?>
  </tbody>
</table>


<?php elseif ($tab === 'users'): ?>

<div class="ptitle">Users</div>
<div class="psub">All registered users</div>

<form method="GET" class="filters">
  <input type="hidden" name="tab" value="users">
  <input type="text" name="uq" placeholder="Search name or email..." value="<?= htmlspecialchars($u_search) ?>">
  <button type="submit" class="btn btn-teal btn-sm">Search</button>
  <?php if ($u_search): ?><a href="admin.php?tab=users" class="btn btn-ghost btn-sm">Clear</a><?php endif; ?>
</form>

<table class="tbl">
  <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Reports</th><th>Joined</th><th>Action</th></tr></thead>
  <tbody>
  <?php if ($all_users->num_rows == 0): ?>
    <tr><td colspan="6" class="empty">No users found.</td></tr>
  <?php endif; ?>
  <?php while ($u = $all_users->fetch_assoc()): ?>
  <tr>
    <td style="color:var(--mu);font-size:.77rem;"><?= $u['id'] ?></td>
    <td style="font-weight:700;"><?= htmlspecialchars($u['name']) ?></td>
    <td style="font-size:.83rem;"><?= htmlspecialchars($u['email']) ?></td>
    <td style="text-align:center;font-weight:700;color:var(--teal);"><?= $u['item_count'] ?></td>
    <td style="font-size:.8rem;"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
    <td>
      <a href="admin.php?del_user=<?= $u['id'] ?>&tab=users"
         class="btn btn-red btn-sm"
         onclick="return confirm('Delete user and ALL their reports?')">🗑 Delete</a>
    </td>
  </tr>
  <?php endwhile; ?>
  </tbody>
</table>

<?php endif; ?>
</div><!-- /main -->


<?php if ($edit_item): ?>
<div class="modal-bg open" id="editModal">
  <div class="modal">
    <h3>✏️ Edit Report — #<?= $edit_item['id'] ?></h3>
    <form method="POST" action="admin.php?tab=items&ft=<?= $f_type ?>&fs=<?= $f_status ?>&fq=<?= urlencode($f_search) ?>">
      <input type="hidden" name="save_item" value="1">
      <input type="hidden" name="item_id" value="<?= $edit_item['id'] ?>">

      <!-- Type -->
      <div class="fg">
        <label>Type *</label>
        <div class="type-row">
          <label class="type-opt">
            <input type="radio" name="type" value="lost"  <?= $edit_item['type']=='lost' ?'checked':'' ?>>
            <span class="type-lost">😢 Lost</span>
          </label>
          <label class="type-opt">
            <input type="radio" name="type" value="found" <?= $edit_item['type']=='found'?'checked':'' ?>>
            <span class="type-found">✅ Found</span>
          </label>
        </div>
      </div>

      <div class="fg">
        <label>Item Title *</label>
        <input type="text" name="title" value="<?= htmlspecialchars($edit_item['title']) ?>" required>
      </div>

      <div class="frow">
        <div class="fg">
          <label>Category</label>
          <select name="category">
            <?php foreach ($cats as $c): ?>
            <option value="<?= $c ?>" <?= $edit_item['category']==$c?'selected':'' ?>><?= $c ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="fg">
          <label>Status</label>
          <select name="status">
            <option value="open"     <?= $edit_item['status']=='open'    ?'selected':'' ?>>🔓 Open</option>
            <option value="resolved" <?= $edit_item['status']=='resolved'?'selected':'' ?>>🎉 Resolved</option>
          </select>
        </div>
      </div>

      <div class="fg">
        <label>Description</label>
        <textarea name="description"><?= htmlspecialchars($edit_item['description']) ?></textarea>
      </div>


      <div class="frow">
        <div class="fg">
          <label>Location *</label>
          <input type="text" name="location" value="<?= htmlspecialchars($edit_item['location']) ?>" required>
        </div>
        <div class="fg">
          <label>Contact *</label>
          <input type="text" name="contact" value="<?= htmlspecialchars($edit_item['contact']) ?>" required>
        </div>
      </div>

      <div class="modal-foot">
        <a href="admin.php?tab=items&ft=<?= $f_type ?>&fs=<?= $f_status ?>&fq=<?= urlencode($f_search) ?>" class="btn btn-ghost">Cancel</a>
        <button type="submit" class="btn btn-teal">💾 Save Changes</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

</body>
</html>
<?php $conn->close(); ?>
