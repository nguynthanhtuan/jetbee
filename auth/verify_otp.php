<?php
session_start();
include '../config/db.php';
if(!isset($_SESSION['reset_email'])) header("Location: forgot_password.php");

$error = "";
if (isset($_POST['btnVerify'])) {
    $otp_input = $_POST['otp'];
    $email = $_SESSION['reset_email'];
    
    // Kiểm tra mã trong database
    $check = mysqli_query($conn, "SELECT id FROM users WHERE email = '$email' AND reset_token = '$otp_input'");
    if (mysqli_num_rows($check) > 0) {
        $_SESSION['otp_verified'] = true;
        header("Location: reset_password.php");
        exit();
    } else {
        $error = "Mã xác nhận không chính xác!";
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Xác nhận mã OTP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f4f7f6; height: 100vh; display: flex; align-items: center; justify-content: center; }
        .otp-card { background: white; padding: 40px; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.05); width: 100%; max-width: 400px; text-align: center; }
        .otp-input { letter-spacing: 10px; font-size: 2rem; font-weight: bold; text-align: center; }
    </style>
</head>
<body>
    <div class="otp-card">
        <h4 class="fw-bold mb-3">Xác thực mã OTP</h4>
        <p class="text-muted small">Vui lòng nhập mã 6 số đã được gửi đến email của bạn.</p>
        <?php if($error!="") echo "<div class='alert alert-danger small'>$error</div>"; ?>
        <form action="" method="POST">
            <input type="text" name="otp" class="form-control otp-input mb-4" maxlength="6" placeholder="000000" required autofocus>
            <button type="submit" name="btnVerify" class="btn btn-primary w-100 p-3 fw-bold rounded-3">XÁC NHẬN MÃ</button>
        </form>
    </div>
</body>
</html>