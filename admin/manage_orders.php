<?php
session_start();
include '../config/db.php';

// 1. Kiểm tra quyền Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// 2. Xử lý Duyệt đơn nhanh (Chuyển từ Chờ xử lý -> Đang đóng gói)
// if (isset($_POST['quick_approve'])) {
//     $order_id = intval($_POST['order_id']);
//     $update_query = "UPDATE orders SET status = 'processing' WHERE id = $order_id";
//     if (mysqli_query($conn, $update_query)) {
//         header("Location: manage_orders.php?msg=approved");
//         exit();
//     }
// }

// 3. Lấy dữ liệu: Sắp xếp đơn mới nhất + Gộp tên các sản phẩm trong đơn
$sql = "SELECT o.*, u.username as buyer_name, 
               IFNULL(GROUP_CONCAT(p.name SEPARATOR '<br>'), '<span class=\"text-danger italic\">Dữ liệu sản phẩm trống</span>') as product_names
        FROM orders o 
        JOIN users u ON o.buyer_id = u.id 
        LEFT JOIN order_items oi ON o.id = oi.order_id
        LEFT JOIN products p ON oi.product_id = p.id
        GROUP BY o.id
        ORDER BY o.id DESC";
$orders = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Đơn hàng | JETBEE ADMIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root { --admin-dark: #191c1eff; }
        body { background-color: #f8f9fa; font-family: 'Inter', sans-serif; }
        .sidebar { width: 260px; height: 100vh; position: fixed; background: var(--admin-dark); color: white; z-index: 1000; }
        .main-content { margin-left: 260px; padding: 30px; }
        
        /* Sidebar Active Logic */
        .nav-link { color: #bdc3c7; padding: 15px 20px; text-decoration: none; display: block; border-left: 4px solid transparent; }
        .nav-link:hover { color: white; background: rgba(255,255,255,0.05); }
        .nav-link.active { color: white; background: #34495e; border-left: 4px solid #3498db; }
        
        .card-table { border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); background: white; }
        .table th { font-weight: 600; color: #495057; background: #f1f3f5; border: none; }
        
        /* Badge Trạng thái chuẩn */
        .status-badge { font-size: 0.75rem; padding: 6px 12px; border-radius: 50px; font-weight: 600; display: inline-block; }
        .st-pending { background-color: #fff3cd; color: #856404; }
        .st-processing { background-color: #cff4fc; color: #055160; }
        .st-shipping { background-color: #cfe2ff; color: #084298; }
        .st-completed { background-color: #d1e7dd; color: #0f5132; }
    </style>
</head>
<body>

    <div class="sidebar shadow">
        <div class="p-4 text-center border-bottom border-secondary">
            <h4 class="fw-bold mb-0 text-white">JETBEE ADMIN</h4>
        </div>
        <div class="nav flex-column mt-3">
            <?php $current_page = basename($_SERVER['PHP_SELF']); ?>
            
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold text-dark">Danh sách Đơn hàng</h3>
            <?php if(isset($_GET['msg'])) ?>
        </div>

        <div class="card card-table overflow-hidden">
            <div class="card-body p-0">
                <table class="table table-hover align-middle mb-0 text-center">
                    <thead>
                        <tr>
                            <th class="py-3" style="width: 80px;">Mã Đơn</th>
                            <th style="width: 150px;">Khách hàng</th>
                            <th class="text-start">Tên hàng</th> <th style="width: 130px;">Tổng tiền</th>
                            <th style="width: 150px;">Ngày đặt</th>
                            <th style="width: 150px;">Trạng thái</th>
                            <th style="width: 130px;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($orders)): 
                            $s = $row['status'];
                        ?>
                        <tr>
                            <td class="fw-bold text-primary">#<?php echo $row['id']; ?></td>
                            <td class="text-muted"><i class="bi bi-person me-1"></i><?php echo $row['buyer_name']; ?></td>
                            
                            <td class="text-start small" style="max-width: 300px; line-height: 1.4;">
                                <div class="text-dark fw-normal"><?php echo $row['product_names'] ?: '<span class="text-muted italic">Không có dữ liệu</span>'; ?></div>
                            </td>

                            <td class="text-danger fw-bold"><?php echo number_format($row['total_amount'], 0, ',', '.'); ?>đ</td>
                            <td class="text-muted small"><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                            
                            <td>
                                <?php 
                                    if($s == 'pending') echo '<span class="status-badge st-pending">Chờ xử lý</span>';
                                    elseif($s == 'processing') echo '<span class="status-badge st-processing">Đang đóng gói</span>';
                                    elseif($s == 'shipping') echo '<span class="status-badge st-shipping">Đang giao hàng</span>';
                                    elseif($s == 'completed') echo '<span class="status-badge st-completed">Hoàn thành</span>';
                                    else echo '<span class="status-badge bg-secondary text-white">Đã hủy</span>';
                                ?>
                            </td>

                            <td>
                                <?php if($s == 'pending'): ?>
                                <?php if($s == 'pending'): ?>
                                    <span class="text-warning small fst-italic">Chờ shop xác nhận</span>
                                <?php else: ?>
                                    <span class="text-success small"><i class="bi bi-check-all"></i> Đã xử lý</span>
                                <?php endif; ?>
                                <?php else: ?>
                                    <a href="order_detail.php?order_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye me-1"></i> Xem chi tiết
                                    </a>
                                <?php endif; ?>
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