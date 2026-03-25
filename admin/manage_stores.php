<?php
session_start();
include '../config/db.php';

// Kiểm tra quyền Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Xử lý xóa cửa hàng (Cẩn thận: Xóa shop sẽ xóa luôn sản phẩm của shop đó)
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    // Xóa sản phẩm thuộc shop trước để tránh lỗi dữ liệu
    mysqli_query($conn, "DELETE FROM products WHERE store_id = $id");
    mysqli_query($conn, "DELETE FROM stores WHERE id = $id");
    header("Location: manage_stores.php");
}

$stores = mysqli_query($conn, "SELECT s.*, u.username FROM stores s JOIN users u ON s.user_id = u.id ORDER BY s.id DESC");
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Cửa hàng | JETBEE ADMIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .sidebar { width: 260px; height: 100vh; position: fixed; background: #191c1eff; color: white; }
        .main-content { margin-left: 250px; padding: 30px; }
        .nav-link { color: #bdc3c7; padding: 15px 20px; border-left: 4px solid transparent; }
        .nav-link:hover, .nav-link.active { color: white; background: #34495e; border-left-color: #3498db; }
        .store-logo { width: 50px; height: 50px; object-fit: cover; border-radius: 50%; }
    </style>
</head>
<body>
    <div class="sidebar p-3">
        <h4 class="fw-bold text-center mb-4">JETBEE ADMIN</h4>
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
        <h3 class="fw-bold mb-4">Danh sách Cửa hàng</h3>
        
        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-center">
                        <tr>
                            <th>ID</th>
                            <th>Logo</th>
                            <th class="text-start">Tên Cửa hàng</th>
                            <th>Chủ sở hữu</th>
                            <th>Số sản phẩm</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="text-center">
                        <?php while($row = mysqli_fetch_assoc($stores)): ?>
                        <tr>
                            <td><?php echo $row['id']; ?></td>
                            <td>
                                <img src="../uploads/<?php echo $row['store_logo'] ?: 'logo.png'; ?>" class="store-logo border">
                            </td>
                            <td class="text-start fw-bold"><?php echo $row['store_name']; ?></td>
                            <td><span class="badge bg-secondary"><?php echo $row['username']; ?></span></td>
                            <td>
                                <?php 
                                $s_id = $row['id'];
                                $p_count = mysqli_query($conn, "SELECT id FROM products WHERE store_id = $s_id");
                                echo mysqli_num_rows($p_count);
                                ?>
                            </td>
                            <td>
                                <div class="btn-group">
                                    <a href="../seller/shop.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-info" title="Xem shop"><i class="bi bi-eye"></i></a>
                                    <a href="manage_stores.php?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Xóa cửa hàng này sẽ xóa tất cả sản phẩm liên quan. Bạn chắc chắn chứ?')" title="Xóa shop"><i class="bi bi-trash"></i></a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>