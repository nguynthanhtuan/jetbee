<?php
session_start();
unset($_SESSION['user']);
// session_destroy(); // Xóa tất cả dữ liệu phiên làm việc
header("Location: ../auth/login.php"); // Quay lại trang đăng nhập
exit(); 