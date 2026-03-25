<?php
session_start();
include 'config/db.php';

$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'guest';

// --- 1. XỬ LÝ AJAX CẬP NHẬT SỐ LƯỢNG ---
if (isset($_POST['action']) && $_POST['action'] == 'update_qty') {
    $key = $_POST['key'];
    $new_qty = intval($_POST['qty']);
    $uid = $user_id;

    if (isset($_SESSION['cart'][$uid][$key])) {
        if ($new_qty < 1) $new_qty = 1;
        $_SESSION['cart'][$uid][$key]['quantity'] = $new_qty;
    }
    echo 'success';
    exit();
}

// --- 2. XỬ LÝ ĐẶT HÀNG ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['buy_now'])) {
    if (isset($_POST['selected_items']) && $_POST['selected_items'] !== '' && isset($_SESSION['user_id'])) {
        $selected_keys = explode(',', $_POST['selected_items']);
        $buyer_id = $_SESSION['user_id'];
        $checkout_list = [];

        foreach ($selected_keys as $key) {
            if (isset($_SESSION['cart'][$buyer_id][$key])) {
                $item = $_SESSION['cart'][$buyer_id][$key];
                $item['cart_key'] = $key;
                $checkout_list[] = $item;
            }
        }

        if (!empty($checkout_list)) {
            $_SESSION['checkout_items'] = $checkout_list;
            $_SESSION['checkout_source'] = 'cart';
            header("Location: checkout.php");
            exit();
        }
    }
}

// 3. Gom nhóm sản phẩm hiển thị theo Shop
$grouped_cart = [];
if (!empty($_SESSION['cart'][$user_id])) {
    foreach ($_SESSION['cart'][$user_id] as $key => $item) {
        $pid = $item['product_id'] ?? $item['id'] ?? null;
        if ($pid) {
            $shop_res = mysqli_query($conn, "SELECT s.id, s.store_name FROM products p JOIN stores s ON p.store_id = s.id WHERE p.id = $pid");
            if ($shop_res && mysqli_num_rows($shop_res) > 0) {
                $shop = mysqli_fetch_assoc($shop_res);
                $sid = $shop['id'];
                $grouped_cart[$sid]['info'] = $shop;
                $grouped_cart[$sid]['items'][$key] = $item;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Giỏ hàng | JETBEE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --jb-blue: #00abff; --price-red: #ff424e; }
        body { background-color: #f5f5f5; font-family: -apple-system, system-ui, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        .cart-header { background: white; padding: 15px 0; border-bottom: 2px solid var(--jb-blue); margin-bottom: 20px; }
        .shop-group { background: white; border-radius: 8px; margin-bottom: 15px; box-shadow: 0 1px 3px rgba(0,0,0,.1); overflow: hidden; }
        .shop-name-header { padding: 12px 20px; border-bottom: 1px solid #f2f2f2; display: flex; align-items: center; gap: 10px; font-weight: 600; background: #fafafa; }
        .label-yeu-thich { background: var(--jb-blue); color: white; font-size: 0.65rem; padding: 1px 5px; border-radius: 2px; }
        .product-row { padding: 20px; display: flex; align-items: center; border-bottom: 1px solid #f9f9f9; }
        .product-img { width: 80px; height: 80px; object-fit: cover; border: 1px solid #eee; border-radius: 4px; }
        .price-text { color: #333; font-weight: 500; }
        .variant-tag { font-size: 0.75rem; color: #757575; background: #f1f1f1; padding: 2px 8px; border-radius: 2px; display: inline-block; }
        .summary-sticky { position: sticky; bottom: 0; background: white; padding: 15px 25px; box-shadow: 0 -4px 12px rgba(0,0,0,.1); display: flex; justify-content: space-between; align-items: center; z-index: 1000; border-top: 1px solid #eee; }
        .btn-checkout { background-color: var(--jb-blue); color: white; border: none; padding: 12px 45px; border-radius: 4px; font-weight: 600; transition: 0.3s; }
        .btn-checkout:hover { background-color: #0088cc; }
        .btn-checkout:disabled { background-color: #ccc; cursor: not-allowed; }
        .qty-btn { width: 28px; height: 28px; display: flex; align-items: center; justify-content: center; border: 1px solid #ddd; background: white; cursor: pointer; }
        .qty-input { width: 45px; height: 28px; text-align: center; border: 1px solid #ddd; border-left: none; border-right: none; outline: none; font-size: 14px; }
        .btn-delete-single { color: #999; transition: 0.2s; border: none; background: none; }
        .btn-delete-single:hover { color: var(--price-red); }
    </style>
</head>
<body>

<header class="cart-header shadow-sm">
    <div class="container d-flex align-items-center">
        <a href="index.php" class="text-decoration-none fw-bold fs-2" style="color: var(--jb-blue);">JETBEE</a>
        <div class="vr mx-3 text-secondary opacity-25" style="height: 30px;"></div>
        <span class="fs-4 text-dark ms-2">Giỏ hàng</span>
    </div>
</header>

<div class="container pb-5">
    <?php if (!empty($grouped_cart)): ?>
    <form method="POST" id="checkout-form">
        <div class="row">
            <div class="col-lg-12">
                <?php foreach ($grouped_cart as $sid => $data): ?>
                    <div class="shop-group">
                        <div class="shop-name-header">
                            <input type="checkbox" class="form-check-input shop-checkbox" data-shop="<?php echo $sid; ?>">
                            <span class="label-yeu-thich">Yêu thích</span>
                            <i class="bi bi-shop"></i>
                            <span><?php echo htmlspecialchars($data['info']['store_name']); ?></span>
                        </div>

                        <?php foreach ($data['items'] as $key => $item): ?>
                            <?php 
                                $pid = $item['product_id'] ?? $item['id'];
                                $q = mysqli_query($conn, "SELECT price, image, name FROM products WHERE id = $pid");
                                $p_db = mysqli_fetch_assoc($q);
                                
                                $price = (isset($item['price']) && $item['price'] > 0) ? $item['price'] : ($p_db['price'] ?? 0);
                                $qty = intval($item['quantity']);
                                $subtotal = $price * $qty;
                            ?>
                            <div class="product-row">
                                <div class="me-3">
                                    <input type="checkbox" class="form-check-input item-checkbox shop-item-<?php echo $sid; ?>" 
                                           name="cart_item_checkbox[]" 
                                           value="<?php echo $key; ?>" 
                                           data-key="<?php echo $key; ?>" 
                                           data-price="<?php echo $subtotal; ?>">
                                </div>
                                
                                <img src="uploads/<?php echo $p_db['image'] ?? 'default.png'; ?>" class="product-img me-3">
                                
                                <div class="flex-grow-1">
                                    <h6 class="mb-1 text-truncate" style="max-width: 450px;"><?php echo htmlspecialchars($p_db['name'] ?? 'Sản phẩm'); ?></h6>
                                    <div class="variant-tag mb-1">Phân loại: <?php echo htmlspecialchars($item['variant'] ?? 'Mặc định'); ?></div>
                                    <div><span class="price-text"><?php echo number_format($price, 0, ',', '.'); ?>đ</span></div>
                                </div>
                                
                                <div class="mx-5 d-flex align-items-center">
                                    <button type="button" class="qty-btn" onclick="updateCartQty('<?php echo $key; ?>', <?php echo $qty; ?>, -1)">-</button>
                                    <input type="text" value="<?php echo $qty; ?>" class="qty-input" readonly>
                                    <button type="button" class="qty-btn" onclick="updateCartQty('<?php echo $key; ?>', <?php echo $qty; ?>, 1)">+</button>
                                </div>
                                
                                <div class="text-end me-5" style="min-width: 130px;">
                                    <div class="small text-muted mb-1">Thành tiền</div>
                                    <span class="fw-bold text-danger"><?php echo number_format($subtotal, 0, ',', '.'); ?>đ</span>
                                </div>
                                
                                <button type="button" class="btn-delete-single" onclick="confirmDeleteOne('<?php echo $key; ?>')">
                                    <i class="bi bi-trash3 fs-5"></i>
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div class="summary-sticky container border rounded">
            <div class="d-flex align-items-center gap-3">
                <input type="checkbox" id="check-all" class="form-check-input" style="width: 20px; height: 20px;">
                <label for="check-all" role="button">Chọn tất cả</label>
                <button type="button" onclick="removeSelectedItems()" class="btn btn-link text-danger text-decoration-none p-0 ms-2">Xóa mục đã chọn</button>
            </div>
            
            <div class="d-flex align-items-center gap-4">
                <div class="text-end">
                    <div>Tổng tạm tính (<span id="checkout-count">0</span> sản phẩm): 
                        <span class="fs-4 fw-bold text-danger" id="display-total">0đ</span>
                    </div>
                </div>
                <input type="hidden" name="selected_items" id="selected-items-input">
                <button type="submit" name="buy_now" class="btn-checkout shadow-sm" id="btn-buy" disabled>THANH TOÁN</button>
            </div>
        </div>
    </form>
    <?php else: ?>
        <div class="cart-empty shadow-sm d-flex flex-column align-items-center justify-content-center py-5 bg-white rounded">
            <img src="https://salt.tikicdn.com/desktop/img/mascot@2x.png" width="120" class="mb-3">
            <h5 class="text-muted">Giỏ hàng của bạn đang trống</h5>
            <a href="index.php" class="btn btn-primary mt-3 px-5 border-0" style="background: var(--jb-blue);">Tiếp tục mua sắm</a>
        </div>
    <?php endif; ?>
</div>

<script>
// --- CẬP NHẬT SỐ LƯỢNG ---
function updateCartQty(key, currentQty, delta) {
    let newQty = currentQty + delta;
    if (newQty < 1) return;

    let formData = new FormData();
    formData.append('action', 'update_qty');
    formData.append('key', key);
    formData.append('qty', newQty);

    fetch('cart.php', { method: 'POST', body: formData })
    .then(res => res.text())
    .then(data => {
        if (data.trim() === 'success') location.reload();
    });
}

// --- LOGIC CHỌN VÀ TÍNH TIỀN ---
const itemChecks = document.querySelectorAll('.item-checkbox');
const shopChecks = document.querySelectorAll('.shop-checkbox');
const checkAll = document.getElementById('check-all');

function updateSummary() {
    let total = 0;
    let count = 0;
    let keys = [];

    document.querySelectorAll('.item-checkbox:checked').forEach(box => {
        total += parseInt(box.getAttribute('data-price'));
        keys.push(box.getAttribute('data-key'));
        count++;
    });

    document.getElementById('display-total').innerText = new Intl.NumberFormat('vi-VN').format(total) + 'đ';
    document.getElementById('checkout-count').innerText = count;
    document.getElementById('selected-items-input').value = keys.join(',');
    document.getElementById('btn-buy').disabled = (count === 0);
}

// Sự kiện Check-all
checkAll?.addEventListener('change', function() {
    const isChecked = this.checked;
    itemChecks.forEach(ic => ic.checked = isChecked);
    shopChecks.forEach(sc => sc.checked = isChecked);
    updateSummary();
});

// Sự kiện Check theo Shop
shopChecks.forEach(sc => {
    sc.addEventListener('change', function() {
        const sid = this.dataset.shop;
        document.querySelectorAll('.shop-item-' + sid).forEach(ic => ic.checked = this.checked);
        updateSummary();
    });
});

// Sự kiện Check từng món
itemChecks.forEach(box => box.addEventListener('change', updateSummary));

// --- XỬ LÝ XÓA ---
function confirmDeleteOne(key) {
    Swal.fire({
        title: 'Xóa sản phẩm?',
        text: "Món đồ này sẽ bị xóa khỏi giỏ hàng của bạn.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ff424e',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Xóa ngay',
        cancelButtonText: 'Hủy',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = `remove_cart.php?key=${key}`;
        }
    });
}

function removeSelectedItems() {
    const selected = document.querySelectorAll('.item-checkbox:checked');
    if (selected.length === 0) {
        Swal.fire('Thông báo', 'Vui lòng chọn sản phẩm cần xóa!', 'info');
        return;
    }

    Swal.fire({
        title: `Xóa ${selected.length} sản phẩm đã chọn?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ff424e',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Đồng ý xóa',
        cancelButtonText: 'Thoát',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            const keys = Array.from(selected).map(cb => cb.value);
            window.location.href = `remove_cart.php?multi_keys=${keys.join(',')}`;
        }
    });
}
</script>

</body>
</html>