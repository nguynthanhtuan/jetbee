<?php
session_start();
include '../config/db.php';

// 1. Kiểm tra quyền Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// 2. Xử lý thêm đơn vị vận chuyển
if (isset($_POST['add_shipping'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $cost = $_POST['cost'];
    $time = mysqli_real_escape_string($conn, $_POST['estimated_time']);
    
    mysqli_query($conn, "INSERT INTO shipping_methods (name, cost, estimated_time) VALUES ('$name', '$cost', '$time')");
    header("Location: manage_shipping.php?msg=added");
}

// 3. Xử lý xóa
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM shipping_methods WHERE id = $id");
    header("Location: manage_shipping.php?msg=deleted");
}

$shipping = mysqli_query($conn, "SELECT * FROM shipping_methods ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Vận chuyển | JETBEE ADMIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root { --admin-dark: #191c1eff; }
        body { background-color: #f8f9fa; font-family: 'Inter', sans-serif; }
        .sidebar { width: 260px; height: 100vh; position: fixed; background: var(--admin-dark); color: white; }
        .main-content { margin-left: 260px; padding: 30px; }
        .nav-link { color: #bdc3c7; padding: 15px 20px; text-decoration: none; display: block; }
        .nav-link.active { color: white; background: #34495e; border-left: 4px solid #3498db; }
        .card { border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); }
    </style>
</head>
<body>

    <div class="sidebar shadow">
        <div class="p-4 text-center border-bottom border-secondary">
            <h4 class="fw-bold mb-0 text-white">JETBEE ADMIN</h4>
        </div>
        <div class="nav flex-column mt-3">
    <?php
        // 1. Lấy tên file đang chạy (Ví dụ: manage_orders.php)
        $current_page = basename($_SERVER['PHP_SELF']);
    ?>
    
    <a href="dashboard.php" class="nav-link <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
        <i class="bi bi-speedometer2 me-2"></i> Tổng quan
    </a>
    
    <a href="manage_categories.php" class="nav-link <?php echo ($current_page == 'manage_categories.php') ? 'active' : ''; ?>">
        <i class="bi bi-tag me-2"></i> Quản lý danh mục
    </a>
    
    <a href="manage_stores.php" class="nav-link <?php echo ($current_page == 'manage_stores.php') ? 'active' : ''; ?>">
        <i class="bi bi-shop me-2"></i> Quản lý cửa hàng
    </a>
    
    <a href="manage_users.php" class="nav-link <?php echo ($current_page == 'manage_users.php') ? 'active' : ''; ?>">
        <i class="bi bi-people me-2"></i> Quản lý người dùng
    </a>
    
    <a href="manage_orders.php" class="nav-link <?php echo ($current_page == 'manage_orders.php') ? 'active' : ''; ?>">
        <i class="bi bi-receipt me-2"></i> Quản lý đơn hàng
    </a>
    
    <a href="manage_vouchers.php" class="nav-link <?php echo ($current_page == 'manage_vouchers.php') ? 'active' : ''; ?>">
        <i class="bi bi-ticket-perforated me-2"></i> Quản lý Voucher
    </a>
    
    <a href="manage_shipping.php" class="nav-link <?php echo ($current_page == 'manage_shipping.php') ? 'active' : ''; ?>">
        <i class="bi bi-truck me-2"></i> Quản lý vận chuyển
    </a>
    
    <hr class="mx-3 border-secondary text-white">
    <a href="../index.php" class="nav-link"><i class="bi bi-arrow-left-circle me-2"></i> Về trang chủ</a>
</div>
    </div>

    <div class="main-content">
        <h3 class="fw-bold mb-4">Quản lý Đơn vị Vận chuyển</h3>

        <div class="row">
            <div class="col-md-4">
                <div class="card p-4">
                    <h5 class="fw-bold mb-3">Thêm Đơn vị Mới</h5>
                    <form action="" method="POST">
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Tên đơn vị</label>
                            <input type="text" name="name" class="form-control" placeholder="VD: Giao hàng nhanh" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Phí vận chuyển (VNĐ)</label>
                            <input type="number" name="cost" class="form-control" placeholder="30000" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Thời gian ước tính</label>
                            <input type="text" name="estimated_time" class="form-control" placeholder="2-3 ngày">
                        </div>
                        <button type="submit" name="add_shipping" class="btn btn-primary w-100 fw-bold">LƯU ĐƠN VỊ</button>
                    </form>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card overflow-hidden">
                    <table class="table table-hover align-middle mb-0 text-center">
                        <thead class="bg-light">
                            <tr>
                                <th class="py-3">Tên đơn vị</th>
                                <th>Phí vận chuyển</th>
                                <th>Thời gian</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = mysqli_fetch_assoc($shipping)): ?>
                            <tr>
                                <td class="fw-bold text-start ps-4"><?php echo $row['name']; ?></td>
                                <td class="text-danger fw-bold"><?php echo number_format($row['cost'], 0, ',', '.'); ?>đ</td>
                                <td><?php echo $row['estimated_time']; ?></td>
                                <td>
                                    <a href="?delete=<?php echo $row['id']; ?>" class="text-danger shadow-none" onclick="return confirm('Xóa đơn vị này?')">
                                        <i class="bi bi-trash3-fill"></i>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</body>
</html>