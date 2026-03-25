<?php
session_start();
// Cập nhật đường dẫn kết nối DB vì file nằm trong folder buyer
include '../config/db.php'; 

if (!isset($_SESSION['user_id'])) { 
    header("Location: ../login.php"); 
    exit(); 
}

$user_id = $_SESSION['user_id'];
$current_tab = $_GET['tab'] ?? 'all';

// Tính số lượng giỏ hàng
$cart_count = 0;
$u_id_for_cart = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'guest';
if (isset($_SESSION['cart'][$u_id_for_cart]) && is_array($_SESSION['cart'][$u_id_for_cart])) {
    foreach ($_SESSION['cart'][$u_id_for_cart] as $item) {
        if (is_array($item) && isset($item['quantity'])) {
            $cart_count += (int)$item['quantity'];
        }
    }
}

// --- 1. XỬ LÝ KHI KHÁCH BẤM ĐÃ NHẬN HÀNG ---
if (isset($_POST['confirm_received'])) {
    $order_id = intval($_POST['order_id']);
    
    // Chỉ update nếu đơn đó thuộc về người này VÀ đang ở trạng thái shipping
    $sql_update = "UPDATE orders SET status = 'completed', updated_at = NOW() 
                   WHERE id = $order_id AND buyer_id = $user_id AND status = 'shipping'";
                   
    if (mysqli_query($conn, $sql_update)) {
        header("Location: my_orders.php?tab=completed");
        exit();
    } else {
        echo "<script>alert('Lỗi hệ thống, vui lòng thử lại sau.');</script>";
    }
}

// --- 2. XỬ LÝ HỦY ĐƠN HÀNG ---
if (isset($_POST['cancel_order'])) {
    $order_id = intval($_POST['order_id']);
    $check = mysqli_query($conn, "SELECT status FROM orders WHERE id = $order_id AND buyer_id = $user_id");
    $order_data = mysqli_fetch_assoc($check);
    
    // Cho phép hủy cả khi đơn đang 'pending' HOẶC 'processing'
    if ($order_data && ($order_data['status'] == 'pending' || $order_data['status'] == 'processing')) {
        mysqli_query($conn, "UPDATE orders SET status = 'cancelled' WHERE id = $order_id");
        header("Location: my_orders.php?tab=cancelled");
        exit();
    }
}

// --- 3. LOGIC TRUY VẤN (SỬA ĐỔI) ---
$where_clause = "WHERE buyer_id = $user_id";

if ($current_tab == 'pending') {
    // SỬA: Tab 'Chờ xử lý' sẽ lấy cả đơn Chờ duyệt (pending) VÀ Đang đóng gói (processing)
    $where_clause .= " AND (status = 'pending' OR status = 'processing')";
} elseif ($current_tab !== 'all') {
    // Các tab khác lọc bình thường
    $where_clause .= " AND status = '$current_tab'";
}

$sql = "SELECT * FROM orders $where_clause ORDER BY id DESC";
$res = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đơn mua | JETBEE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root { --shopee-orange: #ee4d2d; --jetbee-blue: #00abff; --bg-gray: #f5f5f5; }
        body { background-color: var(--bg-gray); font-family: sans-serif; }

        /* Navbar */
        .navbar-custom { background-color: var(--jetbee-blue); padding: 10px 0; }
        .navbar-brand { font-size: 1.8rem; font-weight: bold; color: white !important; }
        .search-box { background: white; border-radius: 4px; flex-grow: 1; max-width: 600px; }

        /* Tabs Shopee */
        .nav-tabs-shopee { background: white; display: flex; border-bottom: 1px solid rgba(0,0,0,.09); position: sticky; top: 0; z-index: 1000; }
        .nav-tabs-shopee .nav-link { flex: 1; text-align: center; padding: 16px 0; color: rgba(0,0,0,.8); text-decoration: none; position: relative; }
        .nav-tabs-shopee .nav-link.active { color: var(--shopee-orange); }
        .nav-tabs-shopee .nav-link.active::after { content: ""; position: absolute; bottom: 0; left: 0; width: 100%; height: 2px; background: var(--shopee-orange); }

        /* Card */
        .order-card-shopee { background: white; margin-top: 12px; padding: 20px; box-shadow: 0 1px 1px rgba(0,0,0,.05); cursor: pointer; }
        .status-text { color: var(--shopee-orange); text-transform: uppercase; font-size: 0.85rem; font-weight: 500; }
        .product-item { display: flex; gap: 15px; padding: 12px 0; border-bottom: 1px solid #f9f9f9; }
        .product-img { width: 80px; height: 80px; object-fit: cover; border: 1px solid #eee; }
        .total-price { color: var(--shopee-orange); font-size: 1.5rem; }
        .btn-shopee { border-radius: 2px; padding: 8px 20px; min-width: 150px; }
    </style>
</head>
<body>

<nav class="navbar-custom sticky-top shadow-sm">
    <div class="container d-flex align-items-center">
        <a class="navbar-brand me-4" href="../index.php">JETBEE</a>
        <div class="search-box d-flex align-items-center mx-4">
            <input class="form-control border-0 shadow-none" type="text" placeholder="Tìm đơn hàng...">
            <button class="btn border-0"><i class="bi bi-search text-info"></i></button>
        </div>
        <div class="ms-auto d-flex align-items-center">
            <a href="../cart.php" class="text-white fs-4 me-3 position-relative">
                <i class="bi bi-cart3"></i>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem;"><?php echo $cart_count; ?></span>
            </a>
            <span class="text-white small">Chào, <?php echo $_SESSION['username']; ?></span>
        </div>
    </div>
</nav>

<div class="container" style="max-width: 1000px;">
    <div class="nav-tabs-shopee shadow-sm">
        <a href="?tab=all" class="nav-link <?php echo $current_tab == 'all' ? 'active' : ''; ?>">Tất cả</a>
        <a href="?tab=pending" class="nav-link <?php echo $current_tab == 'pending' ? 'active' : ''; ?>">Chờ xử lý</a>
        <a href="?tab=shipping" class="nav-link <?php echo $current_tab == 'shipping' ? 'active' : ''; ?>">Đang giao hàng</a>
        <a href="?tab=completed" class="nav-link <?php echo $current_tab == 'completed' ? 'active' : ''; ?>">Hoàn thành</a>
        <a href="?tab=cancelled" class="nav-link <?php echo $current_tab == 'cancelled' ? 'active' : ''; ?>">Đã hủy</a>
    </div>

<?php if(mysqli_num_rows($res) > 0): ?>
    <?php while($order = mysqli_fetch_assoc($res)): 
        $oid = intval($order['id']);
        $st = $order['status']; 
        
        $items_sql = "SELECT oi.*, p.name, p.image 
                      FROM order_items oi 
                      LEFT JOIN products p ON oi.product_id = p.id 
                      WHERE oi.order_id = $oid";
        $items_res = mysqli_query($conn, $items_sql);
    ?>
    
    <div class="order-card-shopee mb-3">
        <div class="d-flex justify-content-between mb-3 border-bottom pb-2" onclick="location.href='order_detail.php?id=<?php echo $oid; ?>'" style="cursor:pointer;">
            <div class="fw-bold"><i class="bi bi-shop me-2"></i>JetBee Store</div>
            <div class="status-text text-uppercase text-danger">
                <?php 
                    if($st == 'pending') echo 'Chờ xử lý';
                    elseif($st == 'processing') echo 'Đang xử lý'; 
                    elseif($st == 'shipping') echo 'Đang giao hàng';
                    elseif($st == 'completed') echo 'Hoàn thành';
                    elseif($st == 'cancelled') echo 'Đã hủy';
                    else echo $st;
                ?>
            </div>
        </div>

        <?php 
        $target_product_id = 0; // Khởi tạo biến lưu ID sản phẩm cho mỗi đơn hàng
        if ($items_res && mysqli_num_rows($items_res) > 0): 
        ?>
            <?php while($item = mysqli_fetch_assoc($items_res)): 
                // Gán ID sản phẩm đầu tiên để dùng cho link Đánh giá
                if($target_product_id == 0) {
                    $target_product_id = $item['product_id'];
                }
            ?>
                <div class="product-item d-flex align-items-center mb-2" onclick="location.href='order_detail.php?id=<?php echo $oid; ?>'" style="cursor:pointer;">
                    <img src="../uploads/<?php echo $item['image'] ?: 'default.png'; ?>" class="product-img me-3" style="width:80px; height:80px; object-fit:cover; border:1px solid #eee;">
                    <div class="product-info flex-grow-1">
                        <div class="product-name text-truncate" style="max-width: 500px; font-weight:500;">
                            <?php echo htmlspecialchars($item['name'] ?: 'Sản phẩm không tồn tại'); ?>
                        </div>
                        <div class="product-variant small text-muted">Phân loại: <?php echo htmlspecialchars($item['variant'] ?? 'Mặc định'); ?></div>
                        <div class="small">x<?php echo $item['quantity']; ?></div>
                    </div>
                    <div class="text-danger fw-bold">₫<?php echo number_format($item['price'], 0, ',', '.'); ?></div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p class="text-muted small">Không tìm thấy thông tin sản phẩm.</p>
        <?php endif; ?>

        <div class="text-end mt-3 border-top pt-3">
            <div class="mb-3">
                <span class="text-muted small">Thành tiền:</span>
                <span class="total-price ms-2 fs-4 fw-bold text-danger">₫<?php echo number_format($order['total_amount'], 0, ',', '.'); ?></span>
            </div>
            
            <div class="d-flex justify-content-end gap-2 align-items-center">
                
                <?php if($st == 'pending' || $st == 'processing'): ?>
                    <form method="POST" onsubmit="return confirm('Hủy đơn hàng này?');">
                        <input type="hidden" name="order_id" value="<?php echo $oid; ?>">
                        <button type="submit" name="cancel_order" class="btn btn-outline-secondary btn-sm">Hủy Đơn Hàng</button>
                    </form>

                <?php elseif($st == 'shipping'): ?>
                    <form method="POST" onsubmit="return confirm('Bạn xác nhận đã nhận được hàng?');">
                        <input type="hidden" name="order_id" value="<?php echo $oid; ?>">
                        <button type="submit" name="confirm_received" class="btn btn-success text-white btn-sm fw-bold">Đã Nhận Hàng</button>
                    </form>

                <?php elseif($st == 'completed'): ?>
                    <a href="../product_detail.php?id=<?php echo $target_product_id; ?>#danh-gia" class="btn btn-danger btn-sm">Đánh Giá</a>
                    <button class="btn btn-outline-secondary btn-sm">Mua Lại</button>
                    <button class="btn btn-outline-primary btn-sm" onclick="location.href='order_detail.php?id=<?php echo $oid; ?>'">Xem Chi Tiết</button>
                    <button class="btn btn-outline-secondary btn-sm">Liên hệ Người bán</button>
                <?php endif; ?>

            </div>
        </div>
    </div>
    <?php endwhile; ?>

<?php else: ?>
    <div class="text-center py-5 bg-white mt-3 shadow-sm rounded">
        <img src="https://salt.tikicdn.com/desktop/img/mascot@2x.png" width="100">
        <p class="text-muted mt-3">Chưa có đơn hàng nào</p>
        <a href="../index.php" class="btn btn-primary btn-sm">Mua sắm ngay</a>
    </div>
<?php endif; ?>
</div>

<div class="py-5"></div>

</body>
</html>