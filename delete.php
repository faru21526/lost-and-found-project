<?php
include 'db.php';
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }
$id = intval($_GET['id'] ?? 0);
if ($id > 0) {
    $conn->query("DELETE FROM items WHERE id=$id AND user_id={$_SESSION['user_id']}");
}
$conn->close();
header("Location: home.php");
exit;
?>
