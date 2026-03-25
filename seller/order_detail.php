<?php
session_start();
include '../config/db.php';

// 1. Kiểm tra quyền Seller
if (!isset($_SESSION['role']) || ($_SESSION['role'] !== 'seller' && $_SESSION['role'] !== 'admin')) {
    header("Location: ../auth/login.php");
    exit();
}

// 2. Kiểm tra ID đơn hàng
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Lỗi: Không tìm thấy mã đơn hàng.");
}

$order_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

// 3. Lấy Store ID
$store_res = mysqli_query($conn, "SELECT id FROM stores WHERE user_id = $user_id");
$store = mysqli_fetch_assoc($store_res);

if (!$store) {
    die("Tài khoản chưa có cửa hàng.");
}

$store_id = $store['id'];

// 4. Lấy thông tin đơn hàng
// Code mới: Bỏ 'u.address' đi để hệ thống lấy 'o.address'
$sql_order = "SELECT o.*, u.username, u.email
              FROM orders o 
              JOIN users u ON o.buyer_id = u.id 
              WHERE o.id = $order_id AND o.store_id = $store_id";
$res_order = mysqli_query($conn, $sql_order);
$order = mysqli_fetch_assoc($res_order);

if (!$order) {
    die("Đơn hàng không tồn tại hoặc không thuộc quyền quản lý của bạn.");
}

// --- 5. XỬ LÝ NÚT GIAO HÀNG (Logic đồng bộ với Dashboard) ---
if (isset($_POST['ship_now'])) {
    // Chỉ xử lý nếu trạng thái đang là 'processing' (Đã duyệt)
    if ($order['status'] === 'processing' || $order['status'] === 'pending') {
        
        // Cập nhật trạng thái thành shipping
        $update = mysqli_query($conn, "UPDATE orders SET status = 'shipping' WHERE id = $order_id");
        
        if ($update) {
            // TRỪ TỒN KHO (Quan trọng: Phải có đoạn này mới đồng bộ với Dashboard)
            $items_query = mysqli_query($conn, "SELECT product_id, quantity FROM order_items WHERE order_id = $order_id");
            while ($item = mysqli_fetch_assoc($items_query)) {
                $pid = $item['product_id'];
                $qty = $item['quantity'];
                mysqli_query($conn, "UPDATE products SET stock_quantity = stock_quantity - $qty WHERE id = $pid");
            }

            // Load lại trang để thấy kết quả
            header("Location: order_detail.php?id=$order_id&msg=shipped");
            exit();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chi tiết đơn hàng #<?php echo $order_id; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body class="bg-light">

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="../index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Quay lại trang chủ</a>
        <h4 class="fw-bold">Chi tiết đơn hàng #<?php echo $order_id; ?></h4>
    </div>

    <?php if(isset($_GET['msg']) && $_GET['msg'] == 'shipped'): ?>
        <div class="alert alert-success">
            <i class="bi bi-check-circle-fill"></i> Đã xác nhận giao hàng! Tồn kho đã được cập nhật.
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-4">
            
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white fw-bold">Thông tin nhận hàng</div>
                <div class="card-body">
                    <p class="mb-1"><strong>Người nhận:</strong> <?php echo htmlspecialchars($order['receiver_name']); ?></p>
                    <p class="mb-1"><strong>SĐT:</strong> <?php echo htmlspecialchars($order['phone']); ?></p>
                    <p class="mb-1"><strong>Địa chỉ:</strong> <?php echo htmlspecialchars($order['address'] ?? 'Chưa cập nhật'); ?></p>
                    <p class="mb-0 text-muted small">Ngày đặt: <?php echo date('H:i d/m/Y', strtotime($order['created_at'])); ?></p>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-header bg-white fw-bold">Trạng thái đơn hàng</div>
                <div class="card-body text-center">
                    
                    <?php if ($order['status'] == 'pending' || $order['status'] == 'processing'): ?>
                        <div class="alert alert-info mb-3">
                            <i class="bi bi-info-circle"></i> Đơn hàng đã sẵn sàng.
                        </div>
                        
                        <form method="POST">
                            <button type="submit" name="ship_now" class="btn btn-primary w-100 py-2 fw-bold shadow-sm">
                                <i class="bi bi-truck me-2"></i> XÁC NHẬN GIAO HÀNG
                            </button>
                        </form>
                        <div class="text-muted small mt-2 fst-italic">
                            *Thao tác này sẽ cập nhật trạng thái sang "Đang giao" và trừ tồn kho.
                        </div>

                    <?php elseif ($order['status'] == 'shipping'): ?>
                        <div class="alert alert-primary mb-0">
                            <i class="bi bi-truck display-4 d-block mb-2"></i>
                            <strong>Đang giao hàng</strong><br>
                            <span class="small">Đơn vị vận chuyển đang xử lý.</span>
                        </div>

                    <?php elseif ($order['status'] == 'completed'): ?> <div class="alert alert-success mb-0">
                            <i class="bi bi-box2-heart display-4 d-block mb-2"></i>
                            <strong>Giao thành công</strong><br>
                            <span class="small">Khách hàng đã xác nhận lấy hàng thành công</span>
                        </div>

                    <?php elseif ($order['status'] == 'cancelled'): ?> <div class="alert alert-danger mb-0">Đơn hàng đã bị hủy.</div>
                        
                    <?php else: ?>
                        <div class="alert alert-secondary mb-0">Trạng thái không xác định.</div>
                    <?php endif; ?>

                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-white fw-bold">Sản phẩm trong đơn</div>
                <div class="card-body p-0">
                    <table class="table mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Sản phẩm</th>
                                <th>Phân loại</th>
                                <th>Giá</th>
                                <th>SL</th>
                                <th class="text-end">Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql_items = "SELECT oi.*, p.name, p.image 
                                          FROM order_items oi 
                                          LEFT JOIN products p ON oi.product_id = p.id 
                                          WHERE oi.order_id = $order_id";
                            $res_items = mysqli_query($conn, $sql_items);
                            $total_bill = 0;
                            
                            while($item = mysqli_fetch_assoc($res_items)):
                                $subtotal = $item['price'] * $item['quantity'];
                                $total_bill += $subtotal;
                                $img = !empty($item['image']) ? '../uploads/'.$item['image'] : 'https://via.placeholder.com/50';
                            ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="<?php echo $img; ?>" width="50" height="50" class="object-fit-cover rounded me-2 border">
                                        <span class="fw-semibold text-dark"><?php echo htmlspecialchars($item['name']); ?></span>
                                    </div>
                                </td>
                                <td class="text-muted small"><?php echo $item['variant'] ?: 'Mặc định'; ?></td>
                                <td><?php echo number_format($item['price'], 0, ',', '.'); ?>đ</td>
                                <td class="fw-bold">x<?php echo $item['quantity']; ?></td>
                                <td class="text-end fw-bold text-primary"><?php echo number_format($subtotal, 0, ',', '.'); ?>đ</td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="4" class="text-end fw-bold text-muted text-uppercase small">Tổng thanh toán:</td>
                                <td class="text-end fw-bold text-danger fs-5">
                                    <?php echo number_format($total_bill, 0, ',', '.'); ?>đ
                                </td>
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