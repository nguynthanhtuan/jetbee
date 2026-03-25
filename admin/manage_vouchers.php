<?php
session_start();
include '../config/db.php';

// Check quyền Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

$msg = "";

// 1. XỬ LÝ TẠO VOUCHER HỆ THỐNG
if (isset($_POST['create_system_voucher'])) {
    $code = strtoupper(trim(mysqli_real_escape_string($conn, $_POST['code'])));
    $cat_id = intval($_POST['category_id']);
    $value = floatval($_POST['discount_value']);
    $min_order = floatval($_POST['min_order_value']);
    $limit = intval($_POST['usage_limit']);
    $expiry = $_POST['expiry_date'];
    
    $store_id = 0; // Voucher hệ thống

    $check = mysqli_query($conn, "SELECT id FROM vouchers WHERE code = '$code'");
    
    if (mysqli_num_rows($check) > 0) {
        $msg = "exist";
    } else {
        $sql = "INSERT INTO vouchers (store_id, code, category_id, discount_value, min_order_value, usage_limit, expiry_date) 
                VALUES ('$store_id', '$code', '$cat_id', '$value', '$min_order', '$limit', '$expiry')";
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
    mysqli_query($conn, "DELETE FROM vouchers WHERE id = $vid");
    header("Location: manage_vouchers.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Voucher | JETBEE ADMIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #f4f6f9; font-family: 'Segoe UI', sans-serif; }
        
        /* SIDEBAR STYLE */
        .sidebar { 
            min-height: 100vh; 
            background-color: #212529; 
            color: #c2c7d0; 
            display: flex;
            flex-direction: column;
        }
        .sidebar-brand {
            padding: 20px;
            font-size: 1.25rem;
            font-weight: bold;
            color: white;
            text-transform: uppercase;
            border-bottom: 1px solid #4b545c;
            margin-bottom: 10px;
        }
        .nav-link {
            color: #c2c7d0;
            padding: 12px 20px;
            display: flex;
            align-items: center;
            font-weight: 500;
            transition: 0.2s;
        }
        .nav-link:hover {
            color: #fff;
            background-color: rgba(255,255,255,0.1);
        }
        .nav-link.active {
            background-color: #0d6efd; 
            color: white;
            box-shadow: 0 1px 3px rgba(0,0,0,.12), 0 1px 2px rgba(0,0,0,.24);
            border-radius: 4px;
            margin: 0 10px;
        }
        .nav-link i { margin-right: 10px; font-size: 1.1rem; }
        
        /* Cải tiến: Menu tự động giãn để đẩy mục cuối xuống đáy */
        .nav-flex-grow {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }
        .mt-auto-custom { margin-top: auto; }

        .main-content { padding: 20px; }
        .card-header-admin { background: #0d6efd; color: white; font-weight: bold; }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-2 sidebar p-0">
            <div class="sidebar-brand">
                JETBEE ADMIN
            </div>
            
            <div class="nav flex-column nav-flex-grow">
                <a href="dashboard.php" class="nav-link">
                    <i class="bi bi-speedometer2"></i> Tổng quan
                </a>
                <a href="manage_categories.php" class="nav-link">
                    <i class="bi bi-tags"></i> Quản lý danh mục
                </a>
                <a href="manage_stores.php" class="nav-link">
                    <i class="bi bi-shop"></i> Quản lý cửa hàng
                </a>
                <a href="manage_users.php" class="nav-link">
                    <i class="bi bi-people"></i> Quản lý người dùng
                </a>
                <a href="manage_orders.php" class="nav-link">
                    <i class="bi bi-receipt"></i> Quản lý đơn hàng
                </a>
                
                <a href="manage_vouchers.php" class="nav-link active">
                    <i class="bi bi-ticket-perforated"></i> Quản lý Voucher
                </a>

                <a href="manage_shipping.php" class="nav-link">
                    <i class="bi bi-truck"></i> Quản lý vận chuyển
                </a>

                <div class="mt-auto-custom"></div>
                
                <a href="../index.php" class="nav-link mb-3">
                    <i class="bi bi-arrow-left-circle"></i> Về trang chủ
                </a>
            </div>
        </div>

        <div class="col-md-10 bg-light">
            <div class="main-content">
                <h4 class="fw-bold mb-4">QUẢN LÝ VOUCHER</h4>

                <div class="row">
                    <div class="col-md-4 mb-4">
                        <div class="card shadow-sm border-0">
                            <div class="card-header card-header-admin">
                                <i class="bi bi-plus-circle"></i> Tạo Voucher Hệ Thống
                            </div>
                            <div class="card-body">
                                <?php if($msg == 'success'): ?>
                                    <div class="alert alert-success py-2 small">Đã tạo thành công!</div>
                                <?php elseif($msg == 'exist'): ?>
                                    <div class="alert alert-warning py-2 small">Mã này đã tồn tại!</div>
                                <?php endif; ?>

                                <form method="POST">
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Mã Code</label>
                                        <input type="text" name="code" class="form-control text-uppercase fw-bold" required placeholder="ADMINSALE">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Áp dụng cho</label>
                                        <select name="category_id" class="form-select">
                                            <option value="0">-- Toàn bộ hệ thống --</option>
                                            <?php 
                                                $cat_res = mysqli_query($conn, "SELECT * FROM categories");
                                                while($c = mysqli_fetch_assoc($cat_res)){
                                                    echo "<option value='".$c['id']."'>".$c['category_name']."</option>";
                                                }
                                            ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Giảm giá (VND)</label>
                                        <input type="number" name="discount_value" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Đơn tối thiểu</label>
                                        <input type="number" name="min_order_value" class="form-control" value="0">
                                    </div>
                                    <div class="row mb-3">
                                        <div class="col-6">
                                            <label class="form-label small fw-bold">Số lượng</label>
                                            <input type="number" name="usage_limit" class="form-control" value="100">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small fw-bold">Hạn sử dụng</label>
                                            <input type="date" name="expiry_date" class="form-control" required>
                                        </div>
                                    </div>
                                    <button type="submit" name="create_system_voucher" class="btn btn-primary w-100 fw-bold">Tạo Ngay</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-8">
                        <div class="card shadow-sm border-0">
                            <div class="card-header bg-white fw-bold">
                                <i class="bi bi-list-ul"></i> Danh sách Voucher
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0 align-middle text-center">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Code</th>
                                                <th>Nguồn</th>
                                                <th>Giảm giá</th>
                                                <th>Tiến độ</th>
                                                <th>HSD</th>
                                                <th>Xóa</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $sql = "SELECT v.*, s.store_name 
                                                    FROM vouchers v 
                                                    LEFT JOIN stores s ON v.store_id = s.id 
                                                    ORDER BY v.id DESC";
                                            $res = mysqli_query($conn, $sql);
                                            
                                            if(mysqli_num_rows($res) > 0):
                                                while($v = mysqli_fetch_assoc($res)):
                                                    $is_admin = ($v['store_id'] == 0);
                                                    $owner = $is_admin ? '<span class="badge bg-primary">ADMIN</span>' : '<span class="badge bg-warning text-dark">SHOP: '.$v['store_name'].'</span>';
                                            ?>
                                            <tr>
                                                <td class="fw-bold text-primary"><?php echo $v['code']; ?></td>
                                                <td><?php echo $owner; ?></td>
                                                <td class="text-danger fw-bold">-<?php echo number_format($v['discount_value']); ?>đ</td>
                                                <td>
                                                    <div class="progress" style="height: 5px; width: 80px; margin: 0 auto;">
                                                        <div class="progress-bar bg-success" style="width: <?php echo ($v['used_count']/$v['usage_limit'])*100; ?>%"></div>
                                                    </div>
                                                    <small style="font-size: 10px;"><?php echo $v['used_count'].'/'.$v['usage_limit']; ?></small>
                                                </td>
                                                <td class="small text-muted"><?php echo date('d/m/Y', strtotime($v['expiry_date'])); ?></td>
                                                <td>
                                                    <a href="manage_vouchers.php?del=<?php echo $v['id']; ?>" 
                                                       class="text-secondary" onclick="return confirm('Xóa?')">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endwhile; else: ?>
                                                <tr><td colspan="5" class="text-muted py-4">Chưa có voucher nào.</td></tr>
                                            <?php endif; ?>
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
</div>

</body>
</html>