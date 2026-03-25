<?php
session_start();
include '../config/db.php';

// 1. Kiểm tra quyền Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// 2. Lấy dữ liệu thống kê từ DB
$total_stores = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM stores"));
$total_products = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM products"));
$total_users = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM users"));
$total_cats = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM categories"));

// Tính tổng tiền từ các đơn hàng đã hoàn thành
$revenue_query = mysqli_query($conn, "SELECT SUM(total_amount) as total FROM orders WHERE status = 'completed'");
$revenue_data = mysqli_fetch_assoc($revenue_query);
$total_revenue = $revenue_data['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Dashboard | JETBEE ADMIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background-color: #f4f7f6; }
        .sidebar { width: 260px; height: 100vh; position: fixed; background: #191c1eff; color: white; }
        .main-content { margin-left: 260px; padding: 30px; }
        .card-stat { border: none; border-radius: 12px; transition: 0.3s; color: white; }
        .card-stat:hover { transform: translateY(-5px); }
        .nav-link { color: #bdc3c7; padding: 15px 20px; border-left: 4px solid transparent; text-decoration: none; display: block; }
        .nav-link.active { color: white; background: #34495e; border-left-color: #3498db; }
    </style>
</head>
<body>
    <div class="sidebar shadow">
        <div class="p-4 text-center border-bottom border-secondary text-white"><h4 class="fw-bold mb-0">JETBEE ADMIN</h4></div>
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
        <h3 class="fw-bold mb-4">Bảng điều khiển hệ thống</h3>
        
        <div class="row g-3 mb-5">
            <div class="col-md-3">
                <div class="card card-stat bg-primary p-3 shadow-sm">
                    <small>Doanh thu (VNĐ)</small>
                    <h3 class="fw-bold mb-0"><?php echo number_format($total_revenue, 0, ',', '.'); ?></h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-stat bg-success p-3 shadow-sm">
                    <small>Tổng sản phẩm</small>
                    <h3 class="fw-bold mb-0"><?php echo $total_products; ?></h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-stat bg-warning p-3 shadow-sm text-dark">
                    <small>Người dùng</small>
                    <h3 class="fw-bold mb-0"><?php echo $total_users; ?></h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-stat bg-danger p-3 shadow-sm">
                    <small>Danh mục</small>
                    <h3 class="fw-bold mb-0"><?php echo $total_cats; ?></h3>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="card p-4 shadow-sm border-0">
                    <h5 class="fw-bold mb-4">Biểu đồ tăng trưởng Đơn hàng</h5>
                    <canvas id="orderChart"></canvas>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card p-4 shadow-sm border-0 h-100">
                    <h5 class="fw-bold mb-4 text-center">Tỉ lệ trạng thái</h5>
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Code vẽ biểu đồ mẫu (Bạn có thể kết nối dữ liệu thật từ SQL sau này)
        const ctxOrder = document.getElementById('orderChart').getContext('2d');
        new Chart(ctxOrder, {
            type: 'line',
            data: {
                labels: ['Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7', 'CN'],
                datasets: [{
                    label: 'Số đơn hàng',
                    data: [12, 19, 3, 5, 2, 3, 15],
                    borderColor: '#3498db',
                    tension: 0.3,
                    fill: true,
                    backgroundColor: 'rgba(52, 152, 219, 0.1)'
                }]
            }
        });

        const ctxStatus = document.getElementById('statusChart').getContext('2d');
        new Chart(ctxStatus, {
            type: 'doughnut',
            data: {
                labels: ['Hoàn thành', 'Đang xử lý', 'Đã hủy'],
                datasets: [{
                    data: [60, 25, 15],
                    backgroundColor: ['#27ae60', '#f1c40f', '#e74c3c']
                }]
            }
        });
    </script>
</body>
</html>