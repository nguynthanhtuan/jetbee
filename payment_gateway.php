<?php
session_start();
include 'config/db.php';

$order_id = $_GET['order_id'];
$method = $_GET['method'];

// Lấy thông tin đơn hàng
$query = mysqli_query($conn, "SELECT * FROM orders WHERE id = $order_id");
$order = mysqli_fetch_assoc($query);

if (!$order) { die("Đơn hàng không tồn tại."); }

$amount = $order['total_amount'];
$bank_id = "VCB"; // Thay bằng mã ngân hàng của bạn (ví dụ VCB, MB)
$account_no = "123456789"; // Số tài khoản của bạn
$account_name = "NGUYEN VAN A"; // Tên tài khoản của bạn
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thanh toán đơn hàng #<?php echo $order_id; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; }
        .payment-card { max-width: 500px; margin: 50px auto; background: white; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); padding: 30px; text-align: center; }
        .qr-code { width: 250px; height: 250px; margin: 20px 0; border: 1px solid #eee; padding: 10px; }
        .method-logo { height: 40px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="payment-card">
        <h4 class="mb-4">Thanh toán đơn hàng #<?php echo $order_id; ?></h4>
        
        <?php if($method == 'VNPAY'): ?>
            <img src="https://vnpay.vn/wp-content/uploads/2020/07/Logo-VNPAY.png" class="method-logo">
        <?php else: ?>
            <img src="https://upload.wikimedia.org/wikipedia/vi/f/fe/MoMo_Logo.png" class="method-logo">
        <?php endif; ?>

        <p class="mb-1">Số tiền cần thanh toán:</p>
        <h3 class="text-danger fw-bold"><?php echo number_format($amount, 0, ',', '.'); ?>đ</h3>

        <img src="https://img.vietqr.io/image/<?php echo $bank_id; ?>-<?php echo $account_no; ?>-compact.jpg?amount=<?php echo $amount; ?>&addInfo=Thanh toan don hang <?php echo $order_id; ?>&accountName=<?php echo urlencode($account_name); ?>" 
             class="qr-code" alt="QR Thanh toán">

        <div class="alert alert-info small">
            Vui lòng quét mã QR để thanh toán. Hệ thống sẽ tự động xác nhận sau khi nhận được tiền.
        </div>

        <div class="d-grid gap-2">
            <a href="buyer/my_orders.php" class="btn btn-primary">Tôi đã thanh toán</a>
            <a href="index.php" class="btn btn-outline-secondary">Quay lại trang chủ</a>
        </div>
    </div>
</body>
</html>