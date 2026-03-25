<?php
session_start();
include 'config/db.php';

// 1. Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$user_id = $_SESSION['user_id'];

// --- [1. TÍNH TỔNG TIỀN & LẤY DANH MỤC GIỎ HÀNG] ---
// 1a. Lấy dữ liệu sản phẩm sẽ thanh toán
$checkout_list = [];
if (isset($_SESSION['checkout_source']) && !empty($_SESSION['checkout_items'])) {
    $checkout_list = $_SESSION['checkout_items'];
} elseif (isset($_SESSION['cart'][$user_id]) && !empty($_SESSION['cart'][$user_id])) {
    $checkout_list = $_SESSION['cart'][$user_id];
}

// 1b. Tính trước tổng tiền (Subtotal) và lấy danh sách Category ID
$subtotal = 0;
$cart_cat_ids = []; 

foreach ($checkout_list as $item) {
    $pid = $item['product_id'] ?? $item['id'] ?? 0;
    // Lấy giá và danh mục từ DB để đảm bảo chính xác
    $p_query = mysqli_query($conn, "SELECT price, category_id FROM products WHERE id = $pid");
    if ($prod = mysqli_fetch_assoc($p_query)) {
        $real_price = (isset($item['price']) && $item['price'] > 0) ? $item['price'] : $prod['price'];
        $subtotal += $real_price * $item['quantity'];
        $cart_cat_ids[] = $prod['category_id'];
    }
}
$cart_cat_ids = array_unique($cart_cat_ids); // Xóa trùng lặp

// --- [2. XỬ LÝ VOUCHER KHI KHÁCH CHỌN] ---
$discount = 0;
$voucher_code = "";
$voucher_msg = "";

if (isset($_POST['apply_voucher']) && !empty($_POST['voucher_code'])) {
    $input_code = strtoupper(mysqli_real_escape_string($conn, $_POST['voucher_code']));
    
    // Tìm voucher trong DB
    $v_sql = "SELECT * FROM vouchers WHERE code = '$input_code' AND expiry_date >= CURDATE() AND used_count < usage_limit LIMIT 1";
    $v_res = mysqli_query($conn, $v_sql);

    if (mysqli_num_rows($v_res) > 0) {
        $voucher = mysqli_fetch_assoc($v_res);
        $req_cat = intval($voucher['category_id']);
        
        // Kiểm tra điều kiện
        $is_valid = true;
        if ($subtotal < $voucher['min_order_value']) {
            $is_valid = false;
            $voucher_msg = "<small class='text-danger'>Đơn hàng chưa đạt tối thiểu " . number_format($voucher['min_order_value']) . "đ</small>";
        } elseif ($req_cat > 0 && !in_array($req_cat, $cart_cat_ids)) {
            $is_valid = false;
            $voucher_msg = "<small class='text-danger'>Mã này không áp dụng cho sản phẩm trong giỏ.</small>";
        }

        if ($is_valid) {
            $discount = $voucher['discount_value'];
            $voucher_code = $input_code;
            $voucher_msg = "<small class='text-success fw-bold'><i class='bi bi-check-circle'></i> Đã giảm " . number_format($discount) . "đ</small>";
        }
    } else {
        $voucher_msg = "<small class='text-danger'>Mã không hợp lệ hoặc đã hết hạn.</small>";
    }
}

// Tính tổng thanh toán cuối cùng
$final_total = $subtotal - $discount;
if ($final_total < 0) $final_total = 0;


if (empty($checkout_list)) {
    echo "<script>alert('Không có sản phẩm nào để thanh toán!'); window.location.href='index.php';</script>";
    exit();
}

// 3. Lấy thông tin người mua (để điền sẵn vào form)
$user_sql = "SELECT * FROM users WHERE id = $user_id";
$user_res = mysqli_query($conn, $user_sql);
$user = mysqli_fetch_assoc($user_res);

// 4. XỬ LÝ ĐẶT HÀNG
if (isset($_POST['place_order'])) {
    $fullname = $_POST['fullname'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $payment_method = $_POST['payment_method'];
    
    // Gom nhóm theo Shop
    $orders_by_shop = [];
    
    foreach ($checkout_list as $item) {
        $pid = $item['product_id'] ?? $item['id'] ?? 0;
        
        if ($pid > 0) {
            $p_res = mysqli_query($conn, "SELECT name, price, store_id FROM products WHERE id = $pid");
            if ($p_data = mysqli_fetch_assoc($p_res)) {
                 $sid = $p_data['store_id'];
                 $price = $p_data['price'];
                 $item['final_price'] = $price;
                 $item['real_id'] = $pid;
                 $item['product_name'] = $p_data['name'];
                 
                 $orders_by_shop[$sid][] = $item;
            }
        }
    }

    $success_count = 0;
    
    foreach ($orders_by_shop as $sid => $items) {
        $total_amount_shop = 0;
        foreach ($items as $i) {
            $total_amount_shop += $i['final_price'] * $i['quantity'];
        }

        // TÍNH LẠI GIẢM GIÁ CHO TỪNG ĐƠN (Chia đều hoặc ưu tiên đơn lớn - ở đây tạm thời trừ vào đơn đầu tiên hoặc logic đơn giản)
        // Lưu ý: Logic chuẩn là phải chia voucher theo tỉ lệ. Ở đây mình làm đơn giản: 
        // Trừ discount vào tổng tiền hiển thị, còn lưu DB thì lưu discount_amount vào đơn hàng.
        // Nếu muốn chia voucher cho nhiều shop thì cần logic phức tạp hơn.
        // Tạm thời: Lưu discount vào đơn hàng đầu tiên hoặc chia đều. 
        // Code dưới đây lưu discount vào đơn hàng hiện tại (chấp nhận logic đơn giản cho project)
        $current_discount = ($success_count == 0) ? $discount : 0; 
        
        $sql_order = "INSERT INTO orders (buyer_id, store_id, total_amount, discount_amount, payment_method, status, address, receiver_name, phone, created_at) 
                      VALUES ($user_id, $sid, $total_amount_shop - $current_discount, $current_discount, '$payment_method', 'pending', '$address', '$fullname', '$phone', NOW())";
        
        if (mysqli_query($conn, $sql_order)) {
            $order_id = mysqli_insert_id($conn);
            $success_count++;

            foreach ($items as $i) {
                $pid = $i['real_id'];
                $qty = $i['quantity'];
                $variant = $i['variant'];
                $price = $i['final_price'];

                $sql_item = "INSERT INTO order_items (order_id, product_id, quantity, variant, price) 
                             VALUES ($order_id, $pid, $qty, '$variant', $price)";
                mysqli_query($conn, $sql_item);
            }

            // Tạo thông báo
            $shop_owner_res = mysqli_query($conn, "SELECT user_id FROM stores WHERE id = $sid");
            if ($shop_owner = mysqli_fetch_assoc($shop_owner_res)) {
                $seller_id = $shop_owner['user_id'];
                $prod_names = array_column($items, 'product_name');
                $display_title = (count($prod_names) > 1) ? $prod_names[0] . " và " . (count($prod_names) - 1) . " sản phẩm khác" : $prod_names[0];
                
                $notif_title = "Đơn hàng mới: " . $display_title;
                $notif_msg = "Khách hàng $fullname vừa đặt đơn hàng.";
                $notif_link = "seller/order_detail.php?id=" . $order_id;

                $sql_notif = "INSERT INTO notifications (user_id, title, message, is_read, link) VALUES ($seller_id, '$notif_title', '$notif_msg', 0, '$notif_link')";
                mysqli_query($conn, $sql_notif);
            }
        }
    }
    
// Cập nhật lượt dùng Voucher
if ($success_count > 0 && !empty($voucher_code)) {
    // 1. Trừ số lượng tổng
    mysqli_query($conn, "UPDATE vouchers SET used_count = used_count + 1 WHERE code = '$voucher_code'");
    
    // 2. Đánh dấu đã dùng trong ví người dùng (user_vouchers)
    // Lấy ID của voucher từ mã code
    $get_vid = mysqli_query($conn, "SELECT id FROM vouchers WHERE code = '$voucher_code'");
    if($r = mysqli_fetch_assoc($get_vid)){
        $vid_used = $r['id'];
        mysqli_query($conn, "UPDATE user_vouchers SET is_used = 1 WHERE user_id = '$user_id' AND voucher_id = '$vid_used'");
    }
}

    if ($success_count > 0) {
        // Dọn session
        if (isset($_SESSION['checkout_source']) && $_SESSION['checkout_source'] === 'direct') {
            unset($_SESSION['checkout_items']);
            unset($_SESSION['checkout_source']);
        } 
        elseif (isset($_SESSION['checkout_source']) && $_SESSION['checkout_source'] === 'cart') {
            foreach ($checkout_list as $bought_item) {
                if (isset($bought_item['cart_key'])) {
                    $key_to_remove = $bought_item['cart_key'];
                    unset($_SESSION['cart'][$user_id][$key_to_remove]);
                }
            }
            unset($_SESSION['checkout_items']);
            unset($_SESSION['checkout_source']);
        }

        ?>
        <!DOCTYPE html>
        <html lang="vi">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Đặt hàng thành công</title>
            <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
            <style>body { background-color: #f5f5fa; }</style>
        </head>
        <body>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        title: 'Đặt hàng thành công!',
                        text: 'Cảm ơn bạn đã mua sắm. Shop sẽ sớm liên hệ với bạn.',
                        icon: 'success',
                        confirmButtonText: 'Xem đơn hàng',
                        confirmButtonColor: '#00abff',
                        allowOutsideClick: false
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = 'buyer/my_orders.php';
                        }
                    });
                });
            </script>
        </body>
        </html>
        <?php
        exit();
    } else {
        echo "<script>alert('Lỗi khi tạo đơn hàng. Vui lòng thử lại.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thanh Toán | JETBEE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root { --shopee-orange: #00abff; --jetbee-blue: #00abff; }
        body { background-color: #f5f5fa; font-family: 'Inter', sans-serif; }
        .checkout-nav { background: white; border-bottom: 1px solid #ddd; padding: 15px 0; }
        .brand-text { color: var(--shopee-orange); font-size: 1.5rem; font-weight: bold; }
        .page-title { border-left: 2px solid #ddd; padding-left: 15px; margin-left: 15px; font-size: 1.2rem; color: #555; }
        .checkout-card { background: white; border-radius: 4px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); margin-bottom: 15px; overflow: hidden; }
        .card-header-custom { padding: 20px; border-bottom: 1px solid #f1f1f1; display: flex; align-items: center; font-size: 1.1rem; color: var(--shopee-orange); font-weight: 500; }
        .card-body-custom { padding: 20px; }
        .product-table { width: 100%; margin-bottom: 0; }
        .product-table th { font-weight: 500; color: #888; border-bottom: 1px solid #eee; padding-bottom: 10px; font-size: 0.9rem; }
        .product-table td { padding: 15px 0; vertical-align: middle; border-bottom: 1px dashed #eee; }
        .product-table tr:last-child td { border-bottom: none; }
        .img-thumb { width: 60px; height: 60px; object-fit: cover; border: 1px solid #e0e0e0; border-radius: 4px; }
        .variant-text { font-size: 0.85rem; color: #888; margin-top: 4px; }
        .btn-order { background: var(--shopee-orange); color: white; width: 100%; padding: 14px; font-weight: bold; border: none; border-radius: 4px; font-size: 1rem; transition: 0.2s; }
        .btn-order:hover { background: #0094de; color: white; box-shadow: 0 4px 10px rgba(238, 77, 45, 0.3); }
        .form-control:focus { border-color: #aaa; box-shadow: none; }
    </style>
</head>
<body>

<nav class="checkout-nav shadow-sm mb-4">
    <div class="container d-flex align-items-center">
        <a href="index.php" class="text-decoration-none d-flex align-items-center">
            <span class="brand-text">JETBEE</span>
            <span class="page-title">Thanh Toán</span>
        </a>
    </div>
</nav>

<div class="container pb-5">
    <form method="POST" action="">
        <div class="row">
            <div class="col-lg-8">
                <div class="checkout-card">
                    <div class="card-header-custom bg-white">
                        <i class="bi bi-geo-alt-fill me-2"></i> Địa chỉ nhận hàng
                    </div>
                    <div class="card-body-custom">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small text-muted">Họ và tên</label>
                                <input type="text" name="fullname" class="form-control" value="<?php echo htmlspecialchars($user['full_name'] ?? $user['username']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small text-muted">Số điện thoại</label>
                                <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone']); ?>" required placeholder="Nhập SĐT nhận hàng">
                            </div>
                            <div class="col-12">
                                <label class="form-label small text-muted">Địa chỉ chi tiết</label>
                                <textarea name="address" class="form-control" rows="2" required placeholder="Tỉnh/Thành phố, Quận/Huyện, Phường/Xã, Số nhà..."><?php echo htmlspecialchars($user['address']); ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="checkout-card">
                    <div class="card-header-custom bg-white text-dark">
                        <i class="bi bi-bag-check me-2"></i> Sản phẩm
                    </div>
                    <div class="card-body-custom pt-0">
                        <table class="product-table">
                            <thead>
                                <tr>
                                    <th width="50%">Sản phẩm</th>
                                    <th width="15%" class="text-center">Đơn giá</th>
                                    <th width="15%" class="text-center">Số lượng</th>
                                    <th width="20%" class="text-end">Thành tiền</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $subtotal_display = 0;
                                foreach($checkout_list as $item): 
                                    $pid = $item['product_id'] ?? $item['id'] ?? 0;
                                    $res_p = mysqli_query($conn, "SELECT name, price, image FROM products WHERE id=$pid");
                                    if(mysqli_num_rows($res_p) == 0) continue; 
                                    $prod = mysqli_fetch_assoc($res_p);
                                    $real_price = (isset($item['price']) && $item['price'] > 0) ? $item['price'] : $prod['price'];
                                    $line_total = $real_price * $item['quantity'];
                                    $subtotal_display += $line_total;
                                ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="uploads/<?php echo $prod['image']; ?>" class="img-thumb flex-shrink-0">
                                            <div class="ms-3">
                                                <div class="fw-semibold text-dark" style="font-size: 0.95rem; line-height: 1.3;">
                                                    <?php echo $prod['name']; ?>
                                                </div>
                                                <div class="variant-text">Phân loại: <?php echo $item['variant']; ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center text-muted">₫<?php echo number_format($prod['price'], 0, ',', '.'); ?>đ</td>
                                    <td class="text-center">x<?php echo $item['quantity']; ?></td>
                                    <td class="text-end fw-bold text-dark">₫<?php echo number_format($line_total, 0, ',', '.'); ?>đ</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="checkout-card">
                    <div class="card-header-custom text-dark" style="font-size: 1rem;">
                        <i class="bi bi-credit-card me-2"></i> Phương thức thanh toán
                    </div>
                    <div class="card-body-custom pt-0">
                        <div class="form-check py-2 border-bottom">
                            <input class="form-check-input" type="radio" name="payment_method" id="cod" value="COD" checked>
                            <label class="form-check-label w-100" for="cod" style="cursor: pointer;">
                                <div class="d-flex align-items-center justify-content-between">
                                    <span>Thanh toán khi nhận hàng (COD)</span>
                                    <i class="bi bi-cash-coin text-success fs-5"></i>
                                </div>
                            </label>
                        </div>
                        <div class="form-check py-2">
                            <input class="form-check-input" type="radio" name="payment_method" id="vnpay" value="VNPAY">
                            <label class="form-check-label w-100" for="vnpay" style="cursor: pointer;">
                                <div class="d-flex align-items-center justify-content-between">
                                    <span>Ví VNPAY / Ngân hàng</span>
                                    <i class="bi bi-qr-code-scan text-primary fs-5"></i>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="checkout-card">
                    <div class="card-body-custom">
                        <div class="mb-3 border-bottom pb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="fw-bold text-dark"><i class="bi bi-ticket-perforated-fill text-danger"></i> Voucher</label>
                                <button type="button" class="btn btn-sm text-primary fw-bold p-0 border-0" data-bs-toggle="modal" data-bs-target="#voucherModal">
                                    Chọn hoặc nhập mã <i class="bi bi-chevron-right"></i>
                                </button>
                            </div>
                            
                            <input type="hidden" name="voucher_code" id="realVoucherInput" value="<?php echo htmlspecialchars($voucher_code); ?>">
                            
                            <div class="d-flex justify-content-between align-items-center bg-light p-2 rounded border">
                                <span class="text-muted small">Mã đang dùng:</span>
                                <span class="fw-bold text-success"><?php echo $voucher_code ? $voucher_code : 'Chưa có'; ?></span>
                            </div>
                            <div class="mt-1 text-end"><?php echo $voucher_msg; ?></div>
                        </div>

                        <div class="d-flex justify-content-between mb-2 small text-muted">
                            <span>Tổng tiền hàng:</span>
                            <span>₫<?php echo number_format($subtotal, 0, ',', '.'); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small text-success">
                            <span>Voucher giảm giá:</span>
                            <span>-₫<?php echo number_format($discount, 0, ',', '.'); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-3 pb-3 border-bottom small text-muted">
                            <span>Phí vận chuyển:</span>
                            <span>Miễn phí</span>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <span class="fw-bold fs-6">Tổng thanh toán:</span>
                            <span class="fs-4 fw-bold" style="color: var(--shopee-orange);">
                                ₫<?php echo number_format($final_total, 0, ',', '.'); ?>
                            </span>
                        </div>

                        <input type="hidden" name="discount_amount" value="<?php echo $discount; ?>">
                        <input type="hidden" name="applied_voucher_code" value="<?php echo $voucher_code; ?>">
                        
                        <button type="submit" name="place_order" class="btn btn-order shadow">
                            ĐẶT HÀNG
                        </button>
                        
                        <button type="submit" name="apply_voucher" id="btnApplyVoucher" formnovalidate hidden></button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<div class="modal fade" id="voucherModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="background-color: #f8f9fa;">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Chọn JetBee Voucher</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="input-group mb-3 shadow-sm">
                    <input type="text" id="manualCode" class="form-control text-uppercase" placeholder="Nhập mã voucher">
                    <button class="btn btn-secondary" type="button" onclick="applyManual()">ÁP DỤNG</button>
                </div>

                <p class="small text-muted fw-bold mb-2">Mã giảm giá có sẵn</p>
                <div class="d-flex flex-column gap-2">
                    <?php
// SỬA: Chỉ lấy voucher đã lưu trong bảng user_vouchers
$v_sql = "SELECT v.*, c.category_name as cat_name 
          FROM user_vouchers uv
          JOIN vouchers v ON uv.voucher_id = v.id
          LEFT JOIN categories c ON v.category_id = c.id
          WHERE uv.user_id = '$user_id'       -- Chỉ lấy của user này
          AND uv.is_used = 0                  -- Chưa sử dụng
          AND v.expiry_date >= CURDATE()      -- Còn hạn
          AND v.used_count < v.usage_limit    -- Còn lượt dùng toàn hệ thống
          ORDER BY v.discount_value DESC";

$v_query = mysqli_query($conn, $v_sql);

if(mysqli_num_rows($v_query) > 0):
    while($v = mysqli_fetch_assoc($v_query)):
        // ... (Giữ nguyên phần logic check điều kiện bên dưới) ...
        $is_eligible = true;
        $reason = "";
        
        // 1. Check tiền
        if($subtotal < $v['min_order_value']){
            $is_eligible = false;
            $diff = $v['min_order_value'] - $subtotal;
            $reason = "Mua thêm " . number_format($diff) . "đ để dùng";
        }
        // 2. Check danh mục
        if($is_eligible && $v['category_id'] > 0){
            if(!in_array($v['category_id'], $cart_cat_ids)){
                $is_eligible = false;
                $reason = "Chỉ dành cho sản phẩm: " . $v['cat_name'];
            }
        }

        $card_style = $is_eligible ? "border-left: 4px solid #ee4d2d;" : "background: #e9ecef; filter: grayscale(100%); opacity: 0.7;";
        $btn_state = $is_eligible ? "" : "disabled";
?>
    <div class="card border-0 shadow-sm p-2" style="<?php echo $card_style; ?>">
        <div class="d-flex align-items-center">
            <div class="bg-danger text-white rounded d-flex align-items-center justify-content-center flex-shrink-0" 
                 style="width: 60px; height: 60px;">
                <span class="fw-bold">VOUCHER</span>
            </div>
            <div class="ms-3 flex-grow-1">
                <div class="fw-bold text-dark">Giảm <?php echo number_format($v['discount_value']); ?>đ</div>
                <div class="small text-muted">Đơn tối thiểu <?php echo number_format($v['min_order_value']); ?>đ</div>
                <?php if(!$is_eligible): ?>
                    <div class="text-danger" style="font-size: 11px;">* <?php echo $reason; ?></div>
                <?php endif; ?>
            </div>
            <div>
                <input class="form-check-input fs-4" type="radio" name="select_voucher" 
                       onclick="selectVoucher('<?php echo $v['code']; ?>')" 
                       <?php echo $btn_state; ?> 
                       <?php echo ($voucher_code == $v['code']) ? 'checked' : ''; ?>>
            </div>
        </div>
    </div>
<?php endwhile; else: ?>
    <div class="text-center text-muted py-5">
        <i class="bi bi-ticket-perforated display-1 text-muted opacity-25"></i>
        <p class="mt-3">Bạn chưa lưu mã giảm giá nào.</p>
        <a href="index.php" class="btn btn-outline-primary btn-sm">Săn Voucher Ngay</a>
    </div>
<?php endif; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary w-100" data-bs-dismiss="modal">Đóng lại</button>
            </div>
        </div>
    </div>
</div>

<script>
    function selectVoucher(code) {
        document.getElementById('realVoucherInput').value = code;
        document.getElementById('btnApplyVoucher').click(); 
    }
    function applyManual() {
        var code = document.getElementById('manualCode').value;
        if(code.trim() !== "") {
            selectVoucher(code);
        } else {
            alert("Vui lòng nhập mã!");
        }
    }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>