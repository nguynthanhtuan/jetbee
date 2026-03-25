<?php
session_start();
include '../config/db.php';

// Bảo mật: Nếu chưa qua bước nhập mã OTP thì không cho vào
if (!isset($_SESSION['otp_verified']) || !isset($_SESSION['reset_email'])) {
    header("Location: forgot_password.php");
    exit();
}

if (isset($_POST['btnChange'])) {
    $email = $_SESSION['reset_email'];
    $new_pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    // Cập nhật mật khẩu mới và xóa token
    $sql = "UPDATE users SET password = '$new_pass', reset_token = NULL WHERE email = '$email'";
    
    if (mysqli_query($conn, $sql)) {
        // Xóa hết session khôi phục mật khẩu để bảo mật
        unset($_SESSION['reset_email']);
        unset($_SESSION['otp_verified']);
        echo "<script>alert('Mật khẩu của bạn đã được cập nhật thành công!'); window.location='login.php';</script>";
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đặt mật khẩu mới | JETBEE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background: #f4f7f6; height: 100vh; display: flex; align-items: center; justify-content: center; }
        .reset-card { background: white; padding: 2.5rem; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.05); width: 100%; max-width: 400px; }
    </style>
</head>
<body>
    <div class="reset-card text-center">
        <div class="text-success display-5 mb-3"><i class="bi bi-shield-check"></i></div>
        <h4 class="fw-bold mb-1">Mật khẩu mới</h4>
        <p class="text-muted small mb-4">Vui lòng thiết lập mật khẩu mới cho tài khoản của bạn.</p>
        
        <form action="" method="POST">
            <div class="mb-4 text-start">
                <label class="form-label small fw-bold text-secondary ps-1">Mật khẩu mới</label>
                <input type="password" name="password" class="form-control form-control-lg border-0 bg-light" placeholder="Ít nhất 6 ký tự" minlength="6" required autofocus>
            </div>
            <button type="submit" name="btnChange" class="btn btn-success w-100 shadow-sm fw-bold py-2">CẬP NHẬT MẬT KHẨU</button>
        </form>
    </div>
</body>
</html>