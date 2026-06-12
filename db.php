<?php

$conn = new mysqli("localhost", "root", "", "lostfound");
if ($conn->connect_error) {
    die("<div style='font-family:Arial;padding:40px;color:red;'>
        ❌ Database not connected! Please visit <a href='setup.php'>setup.php</a> first.
    </div>");
}
$conn->set_charset("utf8mb4");
session_start();
?>
