<?php
session_start();
include '../config/db.php';

// Check quyền Seller
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'seller') {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$store_res = mysqli_query($conn, "SELECT id FROM stores WHERE user_id = '$user_id'");
$store = mysqli_fetch_assoc($store_res);
$store_id = $store['id'];
$msg = "";

// 1. TẠO VOUCHER MỚI
if (isset($_POST['create_voucher'])) {
    $code = strtoupper(trim(mysqli_real_escape_string($conn, $_POST['code'])));
    
    // XỬ LÝ NHIỀU DANH MỤC: Chuyển mảng ID thành chuỗi cách nhau bởi dấu phẩy
    $cat_ids = isset($_POST['category_ids']) ? implode(',', $_POST['category_ids']) : '0';
    
    $value = floatval($_POST['discount_value']);
    $min_order = floatval($_POST['min_order_value']);
    $limit = intval($_POST['usage_limit']);
    $expiry = $_POST['expiry_date'];

    $check = mysqli_query($conn, "SELECT id FROM vouchers WHERE code = '$code' AND store_id = '$store_id'");
    
    if (mysqli_num_rows($check) > 0) {
        $msg = "exist";
    } else {
        // Lưu chuỗi danh mục vào cột category_id
        $sql = "INSERT INTO vouchers (store_id, code, category_id, discount_value, min_order_value, usage_limit, expiry_date) 
                VALUES ('$store_id', '$code', '$cat_ids', '$value', '$min_order', '$limit', '$expiry')";
        if (mysqli_query($conn, $sql)) {
            $msg = "success";
        } else {
            $msg = "error";
        }
    }
}

// 2. XÓA VOUCHER
if (isset($_GET['del'])) {
    $vid = intval($_GET['del']);
    mysqli_query($conn, "DELETE FROM vouchers WHERE id = $vid AND store_id = $store_id");
    header("Location: vouchers.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Voucher | Seller Center</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        body { background-color: #f8f9fa; }
        .sidebar { min-height: 100vh; background-color: white; border-right: 1px solid #eee; }
        .nav-link { color: #555; font-weight: 500; padding: 12px 20px; display: flex; align-items: center; }
        .nav-link:hover, .nav-link.active { background-color: #e3f2fd; color: #0d6efd; }
        .nav-link i { margin-right: 10px; font-size: 1.1rem; }
        .card { border: none; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        /* Tùy chỉnh Select2 phù hợp Bootstrap 5 */
        .select2-container--default .select2-selection--multiple { border: 1px solid #dee2e6; border-radius: 0.375rem; }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-3 col-lg-2 px-0 sidebar d-none d-md-block">
            <div class="d-flex align-items-center justify-content-center py-4 border-bottom">
                <h5 class="fw-bold text-primary m-0">JETBEE SELLER</h5>
            </div>
            <div class="py-3">
                    <?php include 'sidebar.php'; ?>
            </div>
                </div>
                <!-- Đã chuyển tiêu đề shop vào sidebar, chỉ giữ tiêu đề chức năng -->

        <div class="col-md-9 col-lg-10 ms-sm-auto px-md-4 py-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="fw-bold text-primary"><i class="bi bi-ticket-perforated"></i> KHO VOUCHER</h4>
            </div>

            <div class="row">
                <div class="col-lg-4 mb-4">
                    <div class="card h-100">
                        <div class="card-header bg-white fw-bold text-success pt-3">Tạo mã giảm giá mới</div>
                        <div class="card-body">
                            <?php if($msg == 'success'): ?>
                                <div class="alert alert-success py-2 small">Đã tạo mã thành công!</div>
                            <?php endif; ?>

                            <form method="POST">
                                <div class="mb-3">
                                    <label class="form-label small fw-bold">Mã Code</label>
                                    <input type="text" name="code" class="form-control text-uppercase fw-bold" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label small fw-bold">Áp dụng cho danh mục (Có thể chọn nhiều)</label>
                                    <select name="category_ids[]" class="form-select select2-multiple" multiple="multiple">
                                        <option value="0">Tất cả sản phẩm trong Shop</option>
                                        <?php 
                                            // CHỈ LẤY DANH MỤC CỦA SHOP NÀY
                                            $cat_sql = "SELECT DISTINCT c.id, c.category_name 
                                                        FROM categories c 
                                                        INNER JOIN products p ON c.id = p.category_id 
                                                        WHERE p.store_id = '$store_id'"; 
                                            $cat_res = mysqli_query($conn, $cat_sql);
                                            while($c = mysqli_fetch_assoc($cat_res)){
                                                echo "<option value='".$c['id']."'>".$c['category_name']."</option>";
                                            }
                                        ?>
                                    </select>
                                    <small class="text-muted" style="font-size: 11px;">Để trống nếu áp dụng toàn Shop</small>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-secondary">Giảm giá (VND)</label>
                                    <div class="input-group">
                                        <input type="number" name="discount_value" class="form-control" required>
                                        <span class="input-group-text">đ</span>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-secondary">Đơn tối thiểu</label>
                                    <div class="input-group">
                                        <input type="number" name="min_order_value" class="form-control" value="0">
                                        <span class="input-group-text">đ</span>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-6">
                                        <label class="form-label small fw-bold">Số lượng</label>
                                        <input type="number" name="usage_limit" class="form-control" value="50">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-bold">Hết hạn</label>
                                        <input type="date" name="expiry_date" class="form-control" required>
                                    </div>
                                </div>

                                <button type="submit" name="create_voucher" class="btn btn-primary w-100 fw-bold">TẠO NGAY</button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="card h-100">
                        <div class="card-header bg-white fw-bold pt-3">Danh sách mã đang chạy</div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle text-center mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Mã Code</th>
                                            <th>Phạm vi (Danh mục)</th>
                                            <th>Giảm / Đơn min</th>
                                            <th>Hạn dùng</th>
                                            <th>Hành động</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $sql = "SELECT * FROM vouchers WHERE store_id = '$store_id' ORDER BY id DESC";
                                        $res = mysqli_query($conn, $sql);
                                        
                                        while($v = mysqli_fetch_assoc($res)):
                                            // Hiển thị tên các danh mục từ chuỗi ID
                                            $cat_display = "Toàn Shop";
                                            if($v['category_id'] != '0' && !empty($v['category_id'])){
                                                $ids = $v['category_id'];
                                                $c_query = mysqli_query($conn, "SELECT GROUP_CONCAT(category_name SEPARATOR ', ') as names FROM categories WHERE id IN ($ids)");
                                                $c_row = mysqli_fetch_assoc($c_query);
                                                $cat_display = $c_row['names'];
                                            }
                                        ?>
                                        <tr>
                                            <td><span class="badge bg-light text-primary border border-primary"><?php echo $v['code']; ?></span></td>
                                            <td class="small text-muted text-center" style="min-width: 150px; white-space: normal;"><?php echo $cat_display; ?></td>
                                            <td>
                                                <div class="fw-bold text-danger">-<?php echo number_format($v['discount_value']); ?>đ</div>
                                                <div class="small">Min: <?php echo number_format($v['min_order_value']); ?>đ</div>
                                            </td>
                                            <td><?php echo date('d/m/Y', strtotime($v['expiry_date'])); ?></td>
                                            <td>
                                                <a href="vouchers.php?del=<?php echo $v['id']; ?>" class="btn btn-sm btn-outline-danger border-0" onclick="return confirm('Xóa mã?')"><i class="bi bi-trash"></i></a>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        // Kích hoạt chọn nhiều danh mục
        $('.select2-multiple').select2({
            placeholder: "Chọn danh mục áp dụng",
            allowClear: true
        });
    });
</script>
</body>
</html>