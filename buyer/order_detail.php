<?php
session_start();
include '../config/db.php'; 

if (!isset($_SESSION['user_id']) || !isset($_GET['id'])) { 
    header("Location: my_orders.php"); 
    exit(); 
}

$order_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

// Lấy thông tin đơn hàng
$order_query = "SELECT o.*, s.bank_name, s.bank_account_no, s.bank_account_name 
                FROM orders o 
                LEFT JOIN stores s ON o.store_id = s.id 
                WHERE o.id = $order_id AND o.buyer_id = $user_id";

$order_res = mysqli_query($conn, $order_query);
if ($order_res) {
    $order = mysqli_fetch_assoc($order_res);
} else {
    die("Lỗi truy vấn: " . mysqli_error($conn));
}



if (!$order) {
    die("<div class='container mt-5 alert alert-danger'>Đơn hàng không tồn tại!</div>");
}

// Lấy danh sách sản phẩm
$items_query = mysqli_query($conn, "SELECT oi.*, p.name, p.image 
                                    FROM order_items oi 
                                    LEFT JOIN products p ON oi.product_id = p.id 
                                    WHERE oi.order_id = $order_id");?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chi tiết đơn hàng #<?php echo $order_id; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #f5f5f5; }
        .navbar-custom { background-color: #00abff; padding: 10px 0; }
        .detail-card { background: white; padding: 30px; box-shadow: 0 1px 1px rgba(0,0,0,.05); border-radius: 2px; }
        .product-img { width: 80px; height: 80px; object-fit: cover; border: 1px solid #eee; }
    </style>
</head>
<body>

<nav class="navbar-custom shadow-sm mb-4">
    <div class="container d-flex align-items-center">
        <a class="navbar-brand text-white fw-bold fs-3 text-decoration-none" href="../index.php">JETBEE</a>
        <span class="ms-3 ps-3 border-start text-white">Chi tiết đơn hàng</span>
    </div>
</nav>

<div class="container" style="max-width: 900px;">
    <div class="mb-3">
        <button onclick="history.back()" class="btn btn-sm btn-outline-secondary"><i class="bi bi-chevron-left"></i> QUAY LẠI</button>
    </div>

    <div class="detail-card">
    <div class="d-flex justify-content-between border-bottom pb-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">MÃ ĐƠN HÀNG: #<?php echo $order_id; ?></h4>
            <div class="text-muted small mb-2">Ngày đặt: <?php echo date('d-m-Y H:i', strtotime($order['created_at'])); ?></div>
            
            <div class="mt-2">
                <span class="badge bg-light text-dark border">
                    <i class="bi bi-wallet2 me-1"></i> Thanh toán: <b><?php echo $order['payment_method']; ?></b>
                </span>
                
                <?php if ($order['payment_method'] != 'COD'): ?>
                    <div class="mt-2 p-2 bg-light rounded small border-start border-primary border-4">
                        <div class="fw-bold text-primary"><i class="bi bi-info-circle me-1"></i> Thông tin chuyển khoản của Shop:</div>
                        <div>Ngân hàng: <?php echo htmlspecialchars($order['bank_name'] ?? 'Chưa cập nhật'); ?></div>
                        <div>STK: <b><?php echo htmlspecialchars($order['bank_account_no'] ?? 'Chưa cập nhật'); ?></b></div>
                        <div>Chủ TK: <?php echo htmlspecialchars($order['bank_account_name'] ?? 'Chưa cập nhật'); ?></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="text-end">
            <h5 class="text-danger fw-bold text-uppercase"><?php echo $order['status']; ?></h5>
        </div>
    </div>

        <?php while ($item = mysqli_fetch_assoc($items_query)): ?>
        <div class="d-flex align-items-center mb-3">
            <img src="../uploads/<?php echo $item['image']; ?>" class="product-img me-3">
            <div class="flex-grow-1">
                <div class="fw-bold"><?php echo htmlspecialchars($item['name']); ?></div>
                <div class="text-muted small">Phân loại: <?php echo htmlspecialchars($item['variant'] ?? 'Mặc định'); ?></div>
                <div class="small">x<?php echo $item['quantity']; ?></div>
            </div>
            <div class="text-danger fw-bold">₫<?php echo number_format($item['price'], 0, ',', '.'); ?></div>
        </div>
        <?php endwhile; ?>

        <div class="border-top pt-4 mt-2 text-end">
            <div class="mb-2 text-muted">Tổng tiền hàng: <span class="ms-4 text-dark fw-bold">₫<?php echo number_format($order['total_amount'], 0, ',', '.'); ?></span></div>
            <div class="mb-2 text-muted">Phí vận chuyển: <span class="ms-4 text-dark fw-bold">₫0</span></div>
            <div class="fs-3 fw-bold mt-3">Tổng số tiền: <span class="ms-4 text-danger">₫<?php echo number_format($order['total_amount'], 0, ',', '.'); ?></span></div>
        </div>
    </div>
</div>
</body>
</html>