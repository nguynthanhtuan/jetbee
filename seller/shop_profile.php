<?php
session_start();
include '../config/db.php';

// Check quyền Seller
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'seller') {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$msg = "";

// XỬ LÝ CẬP NHẬT
if (isset($_POST['save_shop'])) {
    $name = mysqli_real_escape_string($conn, $_POST['store_name']);
    $address = mysqli_real_escape_string($conn, $_POST['store_address']);
    $phone = mysqli_real_escape_string($conn, $_POST['contact_phone']);
    $desc = mysqli_real_escape_string($conn, $_POST['description']);

    // Xử lý upload Logo
    $logo_sql = "";
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] == 0) {
        $target_dir = "../uploads/"; // Lưu ý đường dẫn
        $filename = time() . "_shop_" . basename($_FILES["logo"]["name"]);
        $target_file = $target_dir . $filename;
        
        if (move_uploaded_file($_FILES["logo"]["tmp_name"], $target_file)) {
            $logo_sql = ", logo = '$filename'";
        }
    }

    $sql_update = "UPDATE stores SET 
                   store_name = '$name',
                   store_address = '$address',
                   contact_phone = '$phone',
                   description = '$desc'
                   $logo_sql
                   WHERE user_id = '$user_id'";

    if (mysqli_query($conn, $sql_update)) {
        $msg = "success";
    } else {
        $msg = "error";
    }
}

// LẤY THÔNG TIN SHOP
$store_res = mysqli_query($conn, "SELECT * FROM stores WHERE user_id = '$user_id'");
$store = mysqli_fetch_assoc($store_res);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Cấu hình Shop | JETBEE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body class="bg-light">
<?php include 'sidebar.php'; ?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="fw-bold text-primary"><i class="bi bi-shop"></i> THÔNG TIN CỬA HÀNG</h4>
                <a href="dashboard.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Quay lại Dashboard</a>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    
                    <?php if($msg == 'success'): ?>
                        <div class="alert alert-success"><i class="bi bi-check-circle"></i> Đã lưu thông tin shop thành công!</div>
                    <?php elseif($msg == 'error'): ?>
                        <div class="alert alert-danger">Có lỗi xảy ra, vui lòng thử lại.</div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data">
                        
                        <div class="row">
                            <div class="col-md-4 text-center mb-3">
                                <label class="form-label fw-bold">Logo Shop</label>
                                <div class="mb-2">
                                    <?php 
                                        $logo_src = !empty($store['logo']) ? '../uploads/'.$store['logo'] : 'https://placehold.co/150x150?text=No+Logo';
                                    ?>
                                    <img src="<?php echo $logo_src; ?>" id="preview" class="img-thumbnail rounded-circle" style="width: 150px; height: 150px; object-fit: cover;">
                                </div>
                                <input type="file" name="logo" class="form-control form-control-sm" onchange="document.getElementById('preview').src = window.URL.createObjectURL(this.files[0])">
                            </div>

                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Tên Cửa Hàng <span class="text-danger">*</span></label>
                                    <input type="text" name="store_name" class="form-control" value="<?php echo htmlspecialchars($store['store_name']); ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold">Số điện thoại liên hệ</label>
                                    <input type="text" name="contact_phone" class="form-control" value="<?php echo htmlspecialchars($store['contact_phone'] ?? ''); ?>" placeholder="SĐT in trên phiếu gửi...">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold">Địa chỉ kho hàng (Quan trọng)</label>
                                    <textarea name="store_address" class="form-control" rows="2" placeholder="Nhập địa chỉ chính xác để shipper đến lấy hàng..."><?php echo htmlspecialchars($store['store_address'] ?? ''); ?></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Giới thiệu ngắn</label>
                            <textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($store['description']); ?></textarea>
                        </div>

                        <div class="text-end">
                            <button type="submit" name="save_shop" class="btn btn-primary px-4 fw-bold">
                                <i class="bi bi-save"></i> LƯU THAY ĐỔI
                            </button>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>