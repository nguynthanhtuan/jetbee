<?php
// Tắt báo lỗi để tránh làm hỏng dữ liệu trả về
error_reporting(0);
ini_set('display_errors', 0);

session_start();
// Kết nối DB
if (file_exists('config/db.php')) include 'config/db.php';
elseif (file_exists('../config/db.php')) include '../config/db.php';
else { echo 0; exit; }

if (!isset($_SESSION['user_id'])) {
    echo 0; 
    exit;
}

$uid = $_SESSION['user_id'];

// Đếm số thông báo chưa đọc
$sql = "SELECT COUNT(*) as total FROM notifications WHERE user_id = $uid AND is_read = 0";
$result = mysqli_query($conn, $sql);
$row = mysqli_fetch_assoc($result);

// Trả về kết quả (Đảm bảo là số nguyên)
echo intval($row['total']);
?>