<?php
session_start();
include '../config/db.php';

// 1. Kiểm tra quyền Seller
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'seller') {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$store_res = mysqli_query($conn, "SELECT * FROM stores WHERE user_id = '$user_id'");
$store = mysqli_fetch_assoc($store_res);

if (!$store) { 
    header("Location: ../seller/create_store.php"); 
    exit();
}

$store_id = $store['id'];
?>
<!DOCTYPE html>
<html lang="vi">
<head>

<?php
// --- [LOGIC TÍNH TOÁN SỐ LIỆU] ---
// A. TÍNH DOANH THU (Đang giao + Đã xong)
$cond_revenue = "AND o.status IN ('delivered', 'completed', 'success', 'shipping', 'shipped')";
$sql_revenue = "SELECT SUM(p.price * oi.quantity) as total_revenue
                FROM order_items oi
                JOIN orders o ON oi.order_id = o.id
                JOIN products p ON oi.product_id = p.id
                WHERE p.store_id = '$store_id' 
                $cond_revenue";

$res_rev = mysqli_query($conn, $sql_revenue);
$row_rev = mysqli_fetch_assoc($res_rev);
$total_revenue = $row_rev['total_revenue'] ? $row_rev['total_revenue'] : 0;
// Thực nhận (Trừ 8%)
$net_revenue = $total_revenue * (1 - 0.08); 


// B. TÍNH SỐ ĐƠN HÀNG (CHỈ TÍNH HOÀN THÀNH)
$cond_count = "AND o.status IN ('delivered', 'completed', 'success')";
$sql_count = "SELECT COUNT(DISTINCT o.id) as total_orders
              FROM order_items oi
              JOIN orders o ON oi.order_id = o.id
              JOIN products p ON oi.product_id = p.id
              WHERE p.store_id = '$store_id' 
              $cond_count";

$res_count = mysqli_query($conn, $sql_count);
$row_count = mysqli_fetch_assoc($res_count);
$total_orders = $row_count['total_orders'] ? $row_count['total_orders'] : 0;


// --- XỬ LÝ KHI BẤM GIAO HÀNG ---
if (isset($_POST['seller_confirm'])) {
    $order_id = intval($_POST['order_id']);
    
    // Cập nhật trạng thái
    $update_ship = "UPDATE orders SET status = 'shipping' WHERE id = $order_id";
    
    if (mysqli_query($conn, $update_ship)) {
        // Trừ kho
        $items_query = mysqli_query($conn, "SELECT product_id, quantity FROM order_items WHERE order_id = $order_id");
        while ($item = mysqli_fetch_assoc($items_query)) {
            $pid = $item['product_id'];
            $qty = $item['quantity'];
            mysqli_query($conn, "UPDATE products SET stock_quantity = stock_quantity - $qty WHERE id = $pid");
        }

        // Gửi thông báo
        $info_query = mysqli_query($conn, "
            SELECT o.buyer_id, GROUP_CONCAT(p.name SEPARATOR ', ') as product_names 
            FROM orders o
            JOIN order_items oi ON o.id = oi.order_id
            JOIN products p ON oi.product_id = p.id
            WHERE o.id = $order_id
            GROUP BY o.id
        ");

        if ($info = mysqli_fetch_assoc($info_query)) {
            $buyer_id = $info['buyer_id'];
            $prod_names = $info['product_names'];
            if (mb_strlen($prod_names) > 40) $prod_names = mb_substr($prod_names, 0, 40) . '...';

            $shop_name = mysqli_real_escape_string($conn, $store['store_name']);
            $notif_title = "Đơn hàng đang giao: " . $prod_names;
            $notif_msg = "Shop $shop_name đã gửi đi kiện hàng chứa: $prod_names. Vui lòng chú ý điện thoại.";
            $notif_link = "buyer/my_orders.php";
            
            $sql_notif = "INSERT INTO notifications (user_id, title, message, is_read, link, created_at) 
                          VALUES ('$buyer_id', '$notif_title', '$notif_msg', 0, '$notif_link', NOW())";
            mysqli_query($conn, $sql_notif);
        }

        header("Location: dashboard.php?msg=shipped");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Kênh Người Bán - Dashboard | JETBEE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root { --seller-blue: #00bee1; }
        body { background-color: #f8f9fa; font-family: 'Inter', sans-serif; }
        .sidebar { width: 260px; height: 100vh; position: fixed; background: white; border-right: 1px solid #e4e6eb; z-index: 1000; }
        .main-content { margin-left: 260px; padding: 30px; }
        .nav-link { color: #444; padding: 12px 20px; border-radius: 8px; margin: 4px 15px; text-decoration: none; display: block; transition: 0.3s; }
        .nav-link:hover, .nav-link.active { background: #e7f3ff; color: #1877f2; font-weight: 600; }
        .card-custom { border: none; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); background: white; }
        
        .stat-card { border-radius: 12px; color: white; padding: 20px; position: relative; overflow: hidden; height: 100%; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .bg-gradient-primary { background: linear-gradient(45deg, #4e73df, #224abe); }
        .bg-gradient-success { background: linear-gradient(45deg, #1cc88a, #13855c); }
        .bg-gradient-info { background: linear-gradient(45deg, #36b9cc, #258391); }
        .stat-icon { position: absolute; right: 15px; top: 50%; transform: translateY(-50%); font-size: 3rem; opacity: 0.2; }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        
        <div class="row mb-4">
            <div class="col-md-4 mb-3 mb-md-0">
                <div class="stat-card bg-gradient-info">
                    <div class="d-flex flex-column">
                        <span class="fw-bold text-uppercase small" style="opacity: 0.8;">Đơn hàng hoàn thành</span>
                        <span class="fs-2 fw-bold"><?php echo $total_orders; ?> đơn</span>
                        <small style="opacity: 0.7;">Đã giao thành công</small>
                    </div>
                    <i class="bi bi-check-circle stat-icon"></i>
                </div>
            </div>

            <div class="col-md-4 mb-3 mb-md-0">
                <div class="stat-card bg-gradient-primary">
                    <div class="d-flex flex-column">
                        <span class="fw-bold text-uppercase small" style="opacity: 0.8;">Tổng doanh thu</span>
                        <span class="fs-2 fw-bold"><?php echo number_format($total_revenue, 0, ',', '.'); ?>đ</span>
                        <small style="opacity: 0.7;">Tạm tính (Gồm cả ship)</small>
                    </div>
                    <i class="bi bi-coin stat-icon"></i>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card bg-gradient-success">
                    <div class="d-flex flex-column">
                        <span class="fw-bold text-uppercase small" style="opacity: 0.8;">Thực nhận (Sau phí 8%)</span>
                        <span class="fs-2 fw-bold"><?php echo number_format($net_revenue, 0, ',', '.'); ?>đ</span>
                        <small style="opacity: 0.7;">Đã trừ phí sàn JetBee</small>
                    </div>
                    <i class="bi bi-wallet2 stat-icon"></i>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="fw-bold m-0 text-secondary"><i class="bi bi-list-check me-2"></i>ĐƠN HÀNG CẦN XỬ LÝ</h5>
            <?php if(isset($_GET['msg'])) echo '<span id="success-alert" class="badge bg-success px-3 py-2 shadow-sm border-0">Vận chuyển thành công!</span>'; ?>
        </div>

        <div class="card card-custom overflow-hidden">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle text-center">
                        <thead class="table-light">
                            <tr>
                                <th class="py-3" style="width: 80px;">Mã đơn</th>
                                <th class="text-start">Tên sản phẩm</th>
                                <th style="width: 180px;">Phân loại</th>
                                <th style="width: 80px;">SL</th>
                                <th style="width: 150px;">Khách hàng</th>
                                <th style="width: 150px;">Trạng thái</th>
                                <th class="text-end pe-4" style="min-width: 220px;">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql_orders = "SELECT o.id AS order_id, o.status, u.username AS buyer_name, 
                                           p.name AS product_name, p.id AS product_id,
                                           oi.variant AS chosen_variant, oi.quantity
                                           FROM orders o 
                                           JOIN users u ON o.buyer_id = u.id 
                                           JOIN order_items oi ON o.id = oi.order_id 
                                           LEFT JOIN products p ON oi.product_id = p.id 
                                           WHERE p.store_id = '$store_id' 
                                           AND o.status IN ('pending', 'processing', 'shipping') 
                                           ORDER BY o.id DESC";
                            
                            $res_orders = mysqli_query($conn, $sql_orders);
                            
                            if($res_orders && mysqli_num_rows($res_orders) > 0) {
                                while($order = mysqli_fetch_assoc($res_orders)):
                                    $s = $order['status'];
                                    $oid = $order['order_id'];
                            ?>
                                <tr style="cursor: pointer;" onclick="window.location.href='order_detail.php?id=<?php echo $oid; ?>'">
                                    
                                    <td class="fw-bold text-primary">#<?php echo $oid; ?></td>
                                    
                                    <td class="text-start">
                                        <div class="fw-bold text-truncate" style="max-width: 250px;">
                                            <?php echo htmlspecialchars($order['product_name'] ?: 'Sản phẩm đã xóa'); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="text-dark">
                                            <?php echo htmlspecialchars($order['chosen_variant'] ?: 'Mặc định'); ?>
                                        </span>
                                    </td>
                                    <td class="fw-bold">x<?php echo $order['quantity']; ?></td>
                                    <td><i class="bi bi-person me-1"></i><?php echo htmlspecialchars($order['buyer_name']); ?></td>
                                    <td>
                                        <?php if($s == 'pending'): ?>
                                            <span class="text-warning fw-bold bg-light px-2 py-1 rounded">Chờ duyệt</span>
                                        <?php elseif($s == 'processing'): ?>
                                            <span class="text-primary fw-bold">Đã duyệt</span>
                                        <?php elseif($s == 'shipping'): ?>
                                            <span class="text-info fw-bold">Đang giao</span>
                                        <?php endif; ?>
                                    </td>
                                    
<td onclick="event.stopPropagation();" class="align-middle">
    <div class="d-flex align-items-center justify-content-end gap-2">
        
        <?php if($s == 'pending' || $s == 'processing'): ?>
            
            <form method="POST" onsubmit="confirmShip(event, this);" style="margin:0;">
                <input type="hidden" name="order_id" value="<?php echo $oid; ?>">
                <input type="hidden" name="seller_confirm" value="1">
                <button type="submit" class="btn btn-primary btn-sm px-3 shadow-sm d-flex align-items-center text-nowrap">
                    <i class="bi bi-send-fill me-2"></i>GIAO HÀNG
                </button>
            </form>

        <?php elseif($s == 'shipping'): ?>
            
            <div class="d-flex align-items-center text-muted fw-bold small pe-2 text-nowrap" style="height: 31px; cursor: default;">
                <i class="bi bi-check2-all text-success me-1 fs-5"></i> Đã gửi
            </div>

        <?php endif; ?>

        <a href="print_label.php?id=<?php echo $oid; ?>" target="_blank" 
           class="btn btn-white border btn-sm px-2 shadow-sm text-dark bg-white"
           style="height: 31px; width: 31px; display: flex; align-items: center; justify-content: center;"
           data-bs-toggle="tooltip" title="In phiếu">
            <i class="bi bi-printer-fill"></i>
        </a>

    </div>
</td>
                                </tr>
                            <?php 
                                endwhile;
                            } else {
                                echo '<tr><td colspan="7" class="py-5 text-muted">Hiện chưa có đơn hàng nào cần xử lý.</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
    const alertBox = document.getElementById('success-alert');
    if (alertBox) {
        setTimeout(() => {
            alertBox.style.transition = "opacity 0.5s ease";
            alertBox.style.opacity = "0";
            setTimeout(() => {
                alertBox.remove();
                window.history.replaceState({}, document.title, window.location.pathname);
            }, 500);
        }, 2000);
    }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    function confirmShip(e, form) {
        e.preventDefault(); 
        Swal.fire({
            title: 'Xác nhận giao hàng?',
            text: "Đơn hàng sẽ chuyển trạng thái Đang Giao.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#198754', 
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Đồng ý',
            cancelButtonText: 'Hủy'
        }).then((result) => {
            if (result.isConfirmed) { form.submit(); }
        });
    }
    </script>
</body>
</html>