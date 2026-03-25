<?php
session_start();
include '../config/db.php';

$msg = "";
$status = "";
// Lấy username từ link gửi sang
$user_get = isset($_GET['user']) ? mysqli_real_escape_string($conn, $_GET['user']) : "";

if (isset($_POST['btnReset'])) {
    $email_input = mysqli_real_escape_string($conn, $_POST['email']);
    
    // KIỂM TRA: Tìm tài khoản có username đó VÀ email đó có khớp không
    $sql = "SELECT * FROM users WHERE username = '$user_get' AND email = '$email_input'";
    $res = mysqli_query($conn, $sql);
    
    if (mysqli_num_rows($res) > 0) {
        // ĐÚNG: Tạo mã OTP và chuyển trang
        $otp = rand(100000, 999999);
        mysqli_query($conn, "UPDATE users SET reset_token = '$otp' WHERE username = '$user_get'");
        
        $_SESSION['reset_email'] = $email_input;
        $_SESSION['reset_user'] = $user_get;
        
        $status = "success";
        $msg = "Xác nhận thành công! Mã OTP của bạn là: <b class='fs-3'>$otp</b>";
        header("refresh:2;url=verify_otp.php");
    } else {
        // SAI: Báo lỗi và không cho đi tiếp
        $status = "danger";
        $msg = "Lỗi: Email không khớp với tài khoản <b>$user_get</b>. Vui lòng kiểm tra lại!";
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Khôi phục mật khẩu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f0f2f5; height: 100vh; display: flex; align-items: center; justify-content: center; }
        .card { width: 400px; padding: 30px; border-radius: 20px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
    <div class="card text-center">
        <h4 class="fw-bold">Quên mật khẩu</h4>
        <p class="text-muted small">Khôi phục cho tài khoản: <b class="text-primary"><?php echo $user_get; ?></b></p>

        <?php if($msg != ""): ?>
            <div class="alert alert-<?php echo $status; ?> small"><?php echo $msg; ?></div>
        <?php endif; ?>

        <?php if($user_get == ""): ?>
            <div class="alert alert-warning small">Vui lòng nhập tên đăng nhập ở trang Login trước!</div>
            <a href="login.php" class="btn btn-secondary w-100">Quay lại</a>
        <?php else: ?>
            <form action="" method="POST">
                <div class="mb-4 text-start">
                    <label class="form-label small fw-bold">Nhập chính xác Gmail của tài khoản này</label>
                    <input type="email" name="email" class="form-control form-control-lg" placeholder="example@gmail.com" required>
                </div>
                <button type="submit" name="btnReset" class="btn btn-primary w-100 py-2">XÁC MINH</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>