<?php
session_start();
include 'config/db.php';

if (isset($_SESSION['user_id'])) {
    $uid = $_SESSION['user_id'];
    // Cập nhật TOÀN BỘ thông báo của user này thành "Đã đọc" (is_read = 1)
    $sql = "UPDATE notifications SET is_read = 1 WHERE user_id = $uid";
    mysqli_query($conn, $sql);
}
?>