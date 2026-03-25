<?php
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "tikitaka";

$conn = mysqli_connect($host, $user, $pass, $dbname);

if (!$conn) {
    die("Kết nối thất bại: " . mysqli_connect_error());
}
// Thiết lập tiếng Việt
mysqli_set_charset($conn, "utf8mb4");
if (isset($_SESSION['user_id'])) {
    $uid_act = $_SESSION['user_id'];
    // Cập nhật last_activity thành thời gian hiện tại
    mysqli_query($conn, "UPDATE users SET last_activity = NOW() WHERE id = $uid_act");
}
?>