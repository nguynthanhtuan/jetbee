<?php
session_start();

// 1. SỬA ĐƯỜNG DẪN: Vì file nằm trong thư mục seller/ nên phải lùi 1 cấp để vào config/
include '../config/db.php'; 

// Kiểm tra quyền truy cập: Phải là seller mới được ở đây
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'seller') {
    header("Location: ../login.php");
    exit();
}

$error = "";

if (isset($_POST['btnCreateStore'])) {
    $user_id = $_SESSION['user_id'];
    $store_name = mysqli_real_escape_string($conn, $_POST['store_name']);
    $description = mysqli_real_escape_string($conn, $_POST['description'] ?? '');
    
    // THÊM: Lấy thông tin ngân hàng
    $bank_name = mysqli_real_escape_string($conn, $_POST['bank_name']);
    $bank_account_no = mysqli_real_escape_string($conn, $_POST['bank_account_no']);
    $bank_account_name = mysqli_real_escape_string($conn, $_POST['bank_account_name']);
    
    // 2. XỬ LÝ UPLOAD ẢNH: Lưu vào thư mục ../uploads/ (ngoài thư mục seller)
    $logo_name = 'default_shop.png'; 
    
    if (!empty($_FILES['store_logo']['name'])) {
        $logo_name = time() . "_" . basename($_FILES['store_logo']['name']);
        $target_dir = "../uploads/"; // Lùi ra ngoài để vào thư mục uploads
        
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        if (!move_uploaded_file($_FILES['store_logo']['tmp_name'], $target_dir . $logo_name)) {
            $error = "Lỗi: Không thể lưu ảnh vào thư mục uploads.";
        }
    }

    if (empty($error)) {
        // 3. SQL: Khớp chính xác các cột 'user_id', 'store_name', 'store_logo', 'logo' trong bảng stores
        $sql = "INSERT INTO stores (user_id, store_name, store_logo, logo, description, bank_name, bank_account_no, bank_account_name) 
                VALUES ('$user_id', '$store_name', '$logo_name', 'default_store.png', '$description', '$bank_name', '$bank_account_no', '$bank_account_name')";
        
        if (mysqli_query($conn, $sql)) {
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Lỗi Database: " . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thiết lập cửa hàng | JETBEE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f5f5fa; }
        .card { border-radius: 15px; border: none; }
        .btn-primary { background-color: #00abff; border: none; }
    </style>
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow-sm p-4">
                    <h3 class="text-center fw-bold mb-4">Thiết lập Shop của bạn</h3>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger py-2 small"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <form action="create_store.php" method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tên cửa hàng</label>
                            <input type="text" name="store_name" class="form-control" placeholder="Ví dụ: Thanh Tuan Store" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Mô tả ngắn</label>
                            <textarea name="description" class="form-control" rows="3" placeholder="Mô tả về shop của bạn..."></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Ảnh đại diện Shop (Logo)</label>
                            <input type="file" name="store_logo" class="form-control" accept="image/*">
                        </div>
                        <div class="mt-4 pt-3 border-top">
                            <!-- <h6 class="fw-bold mb-3 text-primary"><i class="bi bi-bank me-2"></i>Thông tin nhận thanh toán</h6> -->
                            
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Ngân hàng</label>
                                <select name="bank_name" class="form-select form-select-sm" required>
                                    <option value="">-- Chọn ngân hàng --</option>
                                    <option value="Vietcombank">Vietcombank (VCB)</option>
                                    <option value="MBBank">MB Bank (MB)</option>
                                    <option value="VietinBank">VietinBank</option>
                                    <option value="BIDV">BIDV</option>
                                    <option value="Agribank">Agribank</option>
                                    <option value="TPBank">TPBank</option>
                                    <option value="Momo">Ví điện tử MoMo</option>
                                </select>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Số tài khoản</label>
                                    <input type="text" name="bank_account_no" class="form-control form-control-sm" placeholder="Ví dụ: 012345678" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Tên chủ tài khoản</label>
                                    <input type="text" name="bank_account_name" class="form-control form-control-sm" placeholder="VIET HOA KHONG DAU" required>
                                </div>
                            </div>
                        </div>
                        <button type="submit" name="btnCreateStore" class="btn btn-primary w-100 py-2 fw-bold">Kích hoạt cửa hàng ngay</button>
                        <a href="../index.php" class="btn btn-link w-100 text-decoration-none text-muted">
                            Trở về trang chủ
                        </a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>