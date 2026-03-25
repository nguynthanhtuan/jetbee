<?php
session_start();
include 'config/db.php';

// 1. Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$msg = "";

// 2. Xử lý khi bấm nút LƯU
if (isset($_POST['save_profile'])) {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    
    $allow_update = true; // Cờ cho phép update
    $password_sql = "";   // SQL update mật khẩu

    // --- LOGIC ĐỔI MẬT KHẨU (NÂNG CAO) ---
    // Chỉ xử lý khi người dùng có nhập vào ô "Mật khẩu mới"
    if (!empty($_POST['new_password'])) {
        $current_pass = $_POST['current_password'];
        $new_pass = $_POST['new_password'];
        $confirm_pass = $_POST['confirm_password'];

        // BƯỚC 1: Lấy mật khẩu hiện tại trong DB ra để so sánh
        $sql_check = "SELECT password FROM users WHERE id = '$user_id'";
        $res_check = mysqli_query($conn, $sql_check);
        $row_check = mysqli_fetch_assoc($res_check);
        $db_pass_hash = $row_check['password'];

        // BƯỚC 2: Kiểm tra mật khẩu cũ
        // (Lưu ý: Nếu hệ thống cũ của bạn dùng md5 thì thay password_verify bằng: if(md5($current_pass) !== $db_pass_hash))
        if (!password_verify($current_pass, $db_pass_hash)) {
            $msg = "wrong_curr_pass"; // Lỗi: Sai mật khẩu cũ
            $allow_update = false;
        }
        // BƯỚC 3: Kiểm tra khớp mật khẩu mới
        elseif ($new_pass !== $confirm_pass) {
            $msg = "pass_mismatch";   // Lỗi: Mật khẩu xác nhận không khớp
            $allow_update = false;
        } 
        else {
            // OK hết -> Mã hóa mật khẩu mới
            $hashed_pass = password_hash($new_pass, PASSWORD_DEFAULT);
            $password_sql = ", password = '$hashed_pass'";
        }
    }

    // --- XỬ LÝ AVATAR ---
    $avatar_sql = "";
    if ($allow_update && isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
        $target_dir = "uploads/";
        $filename = time() . "_" . basename($_FILES["avatar"]["name"]);
        $target_file = $target_dir . $filename;
        
        if (move_uploaded_file($_FILES["avatar"]["tmp_name"], $target_file)) {
            $avatar_sql = ", avatar = '$filename'";
            $_SESSION['avatar'] = $filename; 
        }
    }

    // --- THỰC HIỆN UPDATE (Nếu không có lỗi gì) ---
    if ($allow_update) {
        $sql_update = "UPDATE users SET 
                       full_name = '$full_name', 
                       email = '$email', 
                       phone = '$phone', 
                       address = '$address' 
                       $avatar_sql
                       $password_sql
                       WHERE id = '$user_id'";

        if (mysqli_query($conn, $sql_update)) {
            $msg = "success";
            $_SESSION['username'] = $full_name; 
        } else {
            $msg = "error";
        }
    }
}

// 3. Lấy thông tin User hiện tại (để hiển thị ra form)
$sql_user = "SELECT * FROM users WHERE id = '$user_id'";
$res_user = mysqli_query($conn, $sql_user);
$user = mysqli_fetch_assoc($res_user);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Hồ sơ của tôi | JETBEE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #f5f5fa; }
        .sidebar-item { padding: 10px 15px; display: block; color: #333; text-decoration: none; }
        .sidebar-item:hover { color: #ee4d2d; }
        .sidebar-item.active { color: #ee4d2d; font-weight: bold; }
        .avatar-upload { width: 100px; height: 100px; object-fit: cover; border-radius: 50%; border: 2px solid #ddd; }
        .pass-section { background-color: #f8f9fa; border: 1px dashed #ced4da; }
        /* Tạo khoảng cách nhẹ giữa mục Giỏ hàng và Trở về */
        .list-group-item.text-primary {
            border-top: 1px solid #f0f0f0 !important;
            margin-top: 10px;
        }
    </style>
</head>
<body>



<div class="container py-4">
    <div class="row">
        <div class="col-md-3">
            <div class="d-flex align-items-center mb-4 ps-2">
                <?php 
                    $avt = !empty($user['avatar']) ? 'uploads/'.$user['avatar'] : 'https://ui-avatars.com/api/?name='.$user['username'];
                ?>
                <img src="<?php echo $avt; ?>" class="rounded-circle border" width="50" height="50">
                <div class="ms-3">
                    <div class="fw-bold text-truncate" style="max-width: 150px;"><?php echo htmlspecialchars($user['username']); ?></div>
                    <small class="text-muted"><i class="bi bi-pencil-square"></i> Sửa hồ sơ</small>
                </div>
            </div>
            
            <div class="bg-white rounded shadow-sm py-2">
                <a href="profile.php" class="sidebar-item active"><i class="bi bi-person me-2 text-primary"></i> Tài khoản của tôi</a>
                <a href="buyer/my_orders.php" class="sidebar-item"><i class="bi bi-receipt me-2 text-primary"></i> Đơn mua</a>
                <a href="cart.php" class="sidebar-item"><i class="bi bi-cart me-2 text-primary"></i> Giỏ hàng</a>
                <a href="index.php" class="sidebar-item border-top mt-2 pt-2 text-primary fw-bold">
        <i class="bi bi-arrow-left-circle me-2"></i> Trở về trang chủ
    </a>
                <a href="auth/logout.php" class="sidebar-item text-danger"><i class="bi bi-box-arrow-right me-2"></i> Đăng xuất</a>
            </div>
        </div>

        <div class="col-md-9">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="m-0 fw-bold">Hồ sơ của tôi</h5>
                    <small class="text-muted">Quản lý thông tin hồ sơ để bảo mật tài khoản</small>
                </div>
                <div class="card-body p-4">
                    
                    <?php if($msg == 'success'): ?>
                        <div class="alert alert-success"><i class="bi bi-check-circle"></i> Cập nhật thông tin thành công!</div>
                    <?php elseif($msg == 'wrong_curr_pass'): ?>
                        <div class="alert alert-danger"><i class="bi bi-x-circle"></i> Mật khẩu hiện tại không đúng!</div>
                    <?php elseif($msg == 'pass_mismatch'): ?>
                        <div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> Mật khẩu xác nhận không khớp!</div>
                    <?php elseif($msg == 'error'): ?>
                        <div class="alert alert-danger">Có lỗi xảy ra, vui lòng thử lại.</div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data" class="row">
                        <div class="col-md-8 pe-md-5 border-end">
                            <div class="mb-3 row align-items-center">
                                <label class="col-sm-3 col-form-label text-end text-muted">Tên đăng nhập</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control-plaintext" value="<?php echo htmlspecialchars($user['username']); ?>" readonly>
                                </div>
                            </div>

                            <div class="mb-3 row align-items-center">
                                <label class="col-sm-3 col-form-label text-end text-muted">Họ và tên</label>
                                <div class="col-sm-9">
                                    <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" placeholder="Nhập họ tên thật...">
                                </div>
                            </div>

                            <div class="mb-3 row align-items-center">
                                <label class="col-sm-3 col-form-label text-end text-muted">Email</label>
                                <div class="col-sm-9">
                                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>">
                                </div>
                            </div>

                            <div class="mb-3 row align-items-center">
                                <label class="col-sm-3 col-form-label text-end text-muted">Số điện thoại</label>
                                <div class="col-sm-9">
                                    <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="Thêm số điện thoại...">
                                </div>
                            </div>
                            
                            <div class="pass-section p-3 rounded mb-3 mt-2">
                                <div class="mb-1 text-primary fw-bold small"><i class="bi bi-shield-lock"></i> Đổi mật khẩu</div>
                                <hr class="mt-1 mb-3">
                                
                                <div class="mb-3 row align-items-center">
                                    <label class="col-sm-4 col-form-label text-end text-muted">Mật khẩu cũ</label>
                                    <div class="col-sm-8">
                                        <input type="password" name="current_password" class="form-control" placeholder="Bắt buộc nếu muốn đổi pass">
                                    </div>
                                </div>

                                <div class="mb-3 row align-items-center">
                                    <label class="col-sm-4 col-form-label text-end text-muted fw-bold">Mật khẩu mới</label>
                                    <div class="col-sm-8">
                                        <input type="password" name="new_password" class="form-control border-primary" placeholder="Nhập mật khẩu mới...">
                                    </div>
                                </div>
                                <div class="row align-items-center">
                                    <label class="col-sm-4 col-form-label text-end text-muted fw-bold">Nhập lại</label>
                                    <div class="col-sm-8">
                                        <input type="password" name="confirm_password" class="form-control border-primary" placeholder="Xác nhận mật khẩu mới...">
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3 row align-items-center">
                                <label class="col-sm-3 col-form-label text-end text-muted">Địa chỉ</label>
                                <div class="col-sm-9">
                                    <textarea name="address" class="form-control" rows="2" placeholder="Ví dụ: 123 Đường 3/2, Quận Ninh Kiều, Cần Thơ"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                                </div>
                            </div>
                            
                            <div class="mb-3 row">
                                <div class="col-sm-9 offset-sm-3">
                                    <button type="submit" name="save_profile" class="btn btn-primary px-4">Lưu Thay Đổi</button>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4 text-center d-flex flex-column align-items-center justify-content-center">
                            <img src="<?php echo $avt; ?>" id="previewAvatar" class="avatar-upload mb-3">
                            <label class="btn btn-outline-secondary btn-sm">
                                Chọn Ảnh
                                <input type="file" name="avatar" hidden onchange="document.getElementById('previewAvatar').src = window.URL.createObjectURL(this.files[0])">
                            </label>
                            <div class="text-muted small mt-2">Dụng lượng file tối đa 1 MB<br>Định dạng: .JPEG, .PNG</div>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
</body>
</html>