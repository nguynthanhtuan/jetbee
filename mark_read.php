<?php
session_start();
include 'config/db.php';

if (isset($_POST['notif_id']) && isset($_SESSION['user_id'])) {
    $id = intval($_POST['notif_id']);
    $uid = $_SESSION['user_id'];
    
    // Cập nhật thông báo cụ thể này thành đã đọc
    $sql = "UPDATE notifications SET is_read = 1 WHERE id = $id AND user_id = $uid";
    mysqli_query($conn, $sql);
}
?>