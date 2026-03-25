<?php
session_start();
include '../config/db.php';

// 1. Kiểm tra quyền Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// 2. Kiểm tra ID đơn hàng
if (!isset($_GET['order_id'])) {
    echo "<script>alert('Không tìm thấy mã đơn hàng!'); window.location.href='manage_orders.php';</script>";
    exit();
}

$order_id = intval($_GET['order_id']);

// 3. Lấy thông tin CHUNG của đơn hàng (Join với bảng Users để lấy tên người mua)
$sql_order = "SELECT o.*, u.username, u.email, u.phone AS user_phone, u.address AS user_address 
              FROM orders o 
              LEFT JOIN users u ON o.buyer_id = u.id 
              WHERE o.id = $order_id";
$res_order = mysqli_query($conn, $sql_order);
$order = mysqli_fetch_assoc($res_order);

if (!$order) {
    echo "<script>alert('Đơn hàng không tồn tại!'); window.location.href='manage_orders.php';</script>";
    exit();
}

// 4. Lấy danh sách SẢN PHẨM trong đơn (Join với bảng Products)
$sql_items = "SELECT oi.*, p.name AS product_name, p.image, s.store_name
              FROM order_items oi 
              LEFT JOIN products p ON oi.product_id = p.id 
              LEFT JOIN stores s ON p.store_id = s.id
              WHERE oi.order_id = $order_id";
$res_items = mysqli_query($conn, $sql_items);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chi tiết đơn hàng #<?php echo $order_id; ?> | Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #f4f6f9; font-family: 'Inter', sans-serif; }
        .sidebar { width: 250px; min-height: 100vh; background: #343a40; color: white; position: fixed; }
        .sidebar a { color: #c2c7d0; text-decoration: none; padding: 12px 20px; display: block; }
        .sidebar a:hover, .sidebar a.active { background: #007bff; color: white; }
        .main-content { margin-left: 250px; padding: 30px; }
        .card-custom { border: none; box-shadow: 0 0 15px rgba(0,0,0,0.05); border-radius: 8px; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="p-3 text-center fw-bold fs-5 border-bottom border-secondary">JETBEE ADMIN</div>
        <div class="py-3">
            <a href="dashboard.php"><i class="bi bi-speedometer2 me-2"></i> Tổng quan</a>
            <a href="manage_categories.php"><i class="bi bi-tags me-2"></i> Quản lý danh mục</a>
            <a href="manage_stores.php"><i class="bi bi-shop me-2"></i> Quản lý cửa hàng</a>
            <a href="manage_users.php"><i class="bi bi-people me-2"></i> Quản lý người dùng</a>
            <a href="manage_orders.php" class="active"><i class="bi bi-receipt me-2"></i> Quản lý đơn hàng</a>
        </div>
        <div class="mt-auto p-3 border-top border-secondary">
            <a href="../index.php"><i class="bi bi-box-arrow-left me-2"></i> Về trang chủ</a>
        </div>
    </div>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4><i class="bi bi-file-text me-2"></i>Chi tiết đơn hàng #<?php echo $order_id; ?></h4>
            <a href="manage_orders.php" class="btn btn-secondary btn-sm"><i class="bi bi-arrow-left"></i> Quay lại</a>
        </div>

        <div class="row">
            <div class="col-md-4">
                <div class="card card-custom mb-4">
                    <div class="card-header bg-white fw-bold">Thông tin khách hàng</div>
                    <div class="card-body">
                        <p class="mb-2"><strong>Họ tên:</strong> <?php echo htmlspecialchars($order['username']); ?></p>
                        <p class="mb-2"><strong>Email:</strong> <?php echo htmlspecialchars($order['email']); ?></p>
                        <p class="mb-2"><strong>SĐT:</strong> <?php echo htmlspecialchars($order['user_phone'] ?? 'Chưa cập nhật'); ?></p>
                        <p class="mb-0"><strong>Địa chỉ:</strong> <?php echo htmlspecialchars($order['address']); ?></p>
                    </div>
                </div>

                <div class="card card-custom">
                    <div class="card-header bg-white fw-bold">Trạng thái đơn hàng</div>
                    <div class="card-body">
                        <p class="mb-2"><strong>Ngày đặt:</strong> <?php echo date('H:i d/m/Y', strtotime($order['created_at'])); ?></p>
                        <p class="mb-2"><strong>Phương thức:</strong> <?php echo strtoupper($order['payment_method']); ?></p>
                        <p class="mb-0"><strong>Trạng thái:</strong> 
                            <?php 
                                $s = $order['status'];
                                if($s == 'pending') echo '<span class="badge bg-warning text-dark">Chờ xử lý</span>';
                                elseif($s == 'processing') echo '<span class="badge bg-info text-dark">Đã xác nhận</span>';
                                elseif($s == 'shipping') echo '<span class="badge bg-primary">Đang giao</span>';
                                elseif($s == 'delivered' || $s == 'completed' || $s == 'success') echo '<span class="badge bg-success">Hoàn thành</span>';
                                elseif($s == 'cancelled') echo '<span class="badge bg-danger">Đã hủy</span>';
                                else echo '<span class="badge bg-secondary">'.$s.'</span>';
                            ?>
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card card-custom">
                    <div class="card-header bg-white fw-bold">Danh sách sản phẩm</div>
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Sản phẩm</th>
                                    <th>Shop bán</th>
                                    <th class="text-center">Phân loại</th>
                                    <th class="text-center">Đơn giá</th>
                                    <th class="text-center">SL</th>
                                    <th class="text-end">Thành tiền</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $total_calc = 0;
                                while($item = mysqli_fetch_assoc($res_items)): 
                                    $subtotal = $item['price'] * $item['quantity'];
                                    $total_calc += $subtotal;
                                    $img_src = !empty($item['image']) ? '../uploads/'.$item['image'] : 'https://via.placeholder.com/50';
                                ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?php echo $img_src; ?>" width="50" height="50" class="rounded border me-2" style="object-fit: cover;">
                                            <div class="small fw-bold text-truncate" style="max-width: 200px;">
                                                <?php echo htmlspecialchars($item['product_name']); ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="small text-muted"><?php echo htmlspecialchars($item['store_name']); ?></td>
                                    <td class="text-center small"><?php echo htmlspecialchars($item['variant'] ?? 'Mặc định'); ?></td>
                                    <td class="text-center small"><?php echo number_format($item['price'], 0, ',', '.'); ?>đ</td>
                                    <td class="text-center fw-bold">x<?php echo $item['quantity']; ?></td>
                                    <td class="text-end fw-bold text-primary"><?php echo number_format($subtotal, 0, ',', '.'); ?>đ</td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <td colspan="5" class="text-end fw-bold text-uppercase">Tổng tiền thanh toán:</td>
                                    <td class="text-end fs-5 fw-bold text-danger"><?php echo number_format($order['total_amount'], 0, ',', '.'); ?>đ</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>