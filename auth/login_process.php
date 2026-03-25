<?php
session_start();
include '../config/db.php'; // Kết nối Database của bạn

if (isset($_POST['username']) && isset($_POST['password'])) {
    $user = mysqli_real_escape_string($conn, $_POST['username']);
    $pass = $_POST['password']; // Nên dùng password_hash nếu mật khẩu đã mã hóa

    // Truy vấn kiểm tra tài khoản và lấy cột role
    $sql = "SELECT * FROM users WHERE username = '$user' AND password = '$pass'";
    $result = mysqli_query($conn, $sql);

    if (mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        
        // Lưu thông tin vào Session để dùng cho việc phân quyền hiển thị
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['username'] = $row['username'];
        $_SESSION['role'] = $row['role'];
        $_SESSION['avatar'] = $row['avatar']; // Chứa giá trị 'seller' hoặc 'buyer'

        // Chuyển hướng về trang chủ sau khi đăng nhập thành công
        header("Location: index.php");
        exit();
    } else {
        // Sai tài khoản hoặc mật khẩu
        header("Location: ../login.php");
        exit();
    }
}
?>