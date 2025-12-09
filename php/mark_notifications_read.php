<?php
session_start();
require_once 'connect.php';
if (isset($_SESSION['user_id'])) {
    $uid = $_SESSION['user_id'];
    $conn->query("UPDATE notifications SET IsRead = 1 WHERE UsersID = $uid AND IsRead = 0");
    echo 'ok';
}
?>