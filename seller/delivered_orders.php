<?php
session_start();
include '../config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'seller') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$store_res = mysqli_query($conn, "SELECT id FROM stores WHERE user_id = '$user_id'");
$store = mysqli_fetch_assoc($store_res);
$store_id = $store['id'];

// TRUY VẤN MỚI: Lấy thêm tên sản phẩm và gom nhóm theo đơn hàng
$sql = "SELECT o.*, u.username, 
        GROUP_CONCAT(CONCAT(p.name, ' (x', oi.quantity, ')') SEPARATOR '<br>') as product_list
        FROM orders o 
        JOIN users u ON o.buyer_id = u.id 
        JOIN order_items oi ON o.id = oi.order_id 
        JOIN products p ON oi.product_id = p.id 
        WHERE p.store_id = '$store_id' 
        AND o.status IN ('shipping', 'completed') 
        GROUP BY o.id 
        ORDER BY o.id DESC";
$res = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Lịch sử đơn hàng | JETBEE SELLER</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #f0f2f5; font-family: 'Inter', sans-serif; }
        .sidebar { width: 260px; height: 100vh; position: fixed; background: white; border-right: 1px solid #ddd; }
        .main-content { margin-left: 260px; padding: 25px; }
        .nav-link { color: #444; padding: 12px 20px; display: block; text-decoration: none; border-radius: 8px; margin: 5px 15px; }
        .nav-link.active { background: #e7f3ff; color: #1877f2; font-weight: bold; }
        .card { border: none; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        /* Định dạng chung cho các nhãn trạng thái để chúng bằng nhau */
.status-label {
    display: inline-block;
    width: 140px; /* Độ rộng cố định giúp các cột bằng nhau */
    padding: 8px 0;
    font-size: 0.8rem;
    font-weight: 600;
    border-radius: 50px;
    text-align: center;
    border: none;
}

/* Màu sắc riêng cho từng loại */
.st-shipping { background-color: #0d6efd; color: white; } /* Đang vận chuyển - Xanh dương */
.st-completed { background-color: #198754; color: white; } /* Hoàn thành - Xanh lá */
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
        <div class="p-4 text-center">
            <h4 class="fw-bold" style="color: var(--seller-blue);">JETBEE SELLER</h4>
            
        </div>
        <div class="nav flex-column">
            <a href="dashboard.php" class="nav-link"><i class="bi bi-house-door me-2"></i> Tổng quan</a>
            <a href="delivered_orders.php" class="nav-link active"><i class="bi bi-receipt me-2"></i> Đơn hàng đã giao</a>
            <a href="manage_products.php" class="nav-link"><i class="bi bi-box me-2"></i> Quản lý sản phẩm</a>
            <a href="vouchers.php" class="nav-link"><i class="bi bi-ticket-perforated-fill me-2"></i> Quản lý Voucher</a>
            <a href="shop_profile.php" class="nav-link"><i class="bi bi-gear me-2"></i> Chỉnh sửa Shop</a>
            
            <hr class="mx-3">
            <a href="../index.php" class="nav-link text-dark fw-bold"><i class="bi bi-arrow-left-circle me-2 text-primary"></i> Trang chủ</a>
            <a href="../auth/logout.php" class="nav-link text-danger"><i class="bi bi-power me-2"></i> Đăng xuất</a>
            
        </div>
    </div>

    <div class="main-content">
        <h4 class="fw-bold mb-4">Lịch sử đơn hàng đã hoàn thành</h4>
        <div class="card shadow-sm">
            <table class="table table-hover mb-0 text-center align-middle">
                <thead class="table-light">
                    <tr>
                        <th class="py-3">Mã đơn</th>
                        <th class="text-start">Tên hàng</th> <th>Khách hàng</th>
                        <th>Tổng tiền</th>
                        <th>Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($res) > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($res)): ?>
                        <tr>
                            <td class="fw-bold text-primary">#<?php echo $row['id']; ?></td>
                            <td class="text-start small" style="max-width: 300px;">
                                <?php echo $row['product_list']; ?>
                            </td>
                            <td><?php echo htmlspecialchars($row['username']); ?></td>
                            <td class="text-danger fw-bold"><?php echo number_format($row['total_amount'], 0, ',', '.'); ?>đ</td>
                            <td>
    <?php if($row['status'] == 'shipping'): ?>
        <span class="status-label st-shipping">
            <i class="bi bi-truck me-1"></i> Đang vận chuyển
        </span>
    <?php else: ?>
        <span class="status-label st-completed">
            <i class="bi bi-check-lg me-1"></i> Hoàn thành
        </span>
    <?php endif; ?>
</td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="py-5 text-muted">Chưa có dữ liệu đơn hàng.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>