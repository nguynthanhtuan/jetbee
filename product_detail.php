
<?php
session_start();
include 'config/db.php';
// --- [BẮT ĐẦU] XỬ LÝ GỬI ĐÁNH GIÁ ---
if (isset($_POST['submit_review'])) {
    if (!isset($_SESSION['user_id'])) {
        echo "<script>alert('Vui lòng đăng nhập để đánh giá!');</script>";
    } else {
        $r_product_id = intval($_POST['product_id']);
        $r_user_id = $_SESSION['user_id'];
        $r_rating = intval($_POST['rating']);
        $r_comment = mysqli_real_escape_string($conn, $_POST['comment']);
        
        // Xử lý Upload ảnh
        $r_images = NULL;
        if (isset($_FILES['review_images']) && !empty($_FILES['review_images']['name'][0])) {
            $image_paths = [];
            foreach ($_FILES['review_images']['tmp_name'] as $key => $tmp_name) {
                if (!empty($tmp_name)) {
                    $file_ext = pathinfo($_FILES['review_images']['name'][$key], PATHINFO_EXTENSION);
                    $file_name = time() . '_' . $key . '.' . $file_ext;
                    if(move_uploaded_file($tmp_name, "uploads/" . $file_name)) {
                        $image_paths[] = $file_name;
                    }
                }
            }
            $r_images = !empty($image_paths) ? implode(',', $image_paths) : NULL;
        }

        // Chống gửi trùng lặp (nội dung y hệt trong 10 giây)
        $check_duplicate = mysqli_query($conn, "SELECT id FROM reviews 
            WHERE user_id = '$r_user_id' AND product_id = '$r_product_id' 
            AND comment = '$r_comment' AND created_at > (NOW() - INTERVAL 10 SECOND)");

        if (mysqli_num_rows($check_duplicate) == 0) {
            $ins_sql = "INSERT INTO reviews (product_id, user_id, rating, comment, images) 
                        VALUES ('$r_product_id', '$r_user_id', '$r_rating', '$r_comment', '$r_images')";
            mysqli_query($conn, $ins_sql);
        }

        // CHUYỂN HƯỚNG: Giúp trang không nhảy lên đầu và tránh lỗi lặp bình luận khi F5
        header("Location: product_detail.php?id=$r_product_id#danh-gia");
        exit(); 
    }
}
// --- [KẾT THÚC] XỬ LÝ GỬI ĐÁNH GIÁ ---
// Biến kiểm tra để hiển thị popup đăng nhập (nếu cần dùng ở dưới HTML)
$show_login_modal = false;

// --- PHẦN 1: XỬ LÝ LOGIC GIỎ HÀNG & MUA NGAY ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 1. KIỂM TRA ĐĂNG NHẬP
    if (!isset($_SESSION['user_id'])) {
        $show_login_modal = true; // Bật cờ để hiện popup login
    } 
    else {
        // 2. NGƯỜI DÙNG ĐÃ ĐĂNG NHẬP -> XỬ LÝ MUA HÀNG
        $u_id = $_SESSION['user_id'];
        $product_id = intval($_POST['product_id']);
        $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
        
        // --- BƯỚC QUAN TRỌNG: LẤY LẠI THÔNG TIN TỪ DB ĐỂ TÍNH GIÁ ---
        $sql_check = "SELECT price, variants FROM products WHERE id = $product_id";
        $res_check = mysqli_query($conn, $sql_check);
        $prod_data = mysqli_fetch_assoc($res_check);
        
        $final_price = $prod_data['price']; // Mặc định lấy giá gốc
        $variant_parts = [];
        
        // Xử lý tìm giá của biến thể
        if (isset($_POST['selected_variants']) && is_array($_POST['selected_variants'])) {
            $db_variants = json_decode($prod_data['variants'], true) ?: [];
            
            foreach ($_POST['selected_variants'] as $group_name => $user_val) {
                $variant_parts[] = $user_val;
                if (!empty($db_variants)) {
                    foreach ($db_variants as $db_group) {
                        if ($db_group['name'] == $group_name) {
                            foreach ($db_group['values'] as $db_option) {
                                if (is_array($db_option) && $db_option['label'] == $user_val) {
                                    if (isset($db_option['price']) && $db_option['price'] > 0) {
                                        $final_price = $db_option['price'];
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
        
        $variant_str = !empty($variant_parts) ? implode(', ', $variant_parts) : "Mặc định";

        $item = [
            'id' => $product_id,
            'product_id' => $product_id,
            'quantity' => $quantity,
            'variant' => $variant_str,
            'price' => $final_price
        ];

        // TRƯỜNG HỢP A: BẤM MUA NGAY
        if (isset($_POST['buy_now'])) {
            $_SESSION['checkout_items'] = [$item]; 
            $_SESSION['checkout_source'] = 'direct';
            header("Location: checkout.php");
            exit();
        }
        
        // TRƯỜNG HỢP B: THÊM VÀO GIỎ
        // TRƯỜNG HỢP B: THÊM VÀO GIỎ (LƯU VÀO DATABASE)
        // TRƯỜNG HỢP B: THÊM VÀO GIỎ HÀNG
        if (isset($_POST['add_to_cart'])) {
            $variant_safe = mysqli_real_escape_string($conn, $variant_str);
            
            // 1. LƯU VÀO DATABASE (Bảng cart)
            $check_cart_sql = "SELECT id, quantity FROM cart 
                               WHERE user_id = $u_id AND product_id = $product_id AND variant = '$variant_safe'";
            $check_cart_res = mysqli_query($conn, $check_cart_sql);

            if ($check_cart_res && mysqli_num_rows($check_cart_res) > 0) {
                // Nếu ĐÃ CÓ -> Cộng dồn số lượng
                $cart_row = mysqli_fetch_assoc($check_cart_res);
                $new_qty = $cart_row['quantity'] + $quantity;
                $cart_id = $cart_row['id'];
                mysqli_query($conn, "UPDATE cart SET quantity = $new_qty WHERE id = $cart_id");
            } else {
                // Nếu CHƯA CÓ -> Thêm mới
                mysqli_query($conn, "INSERT INTO cart (user_id, product_id, variant, quantity) 
                                     VALUES ($u_id, $product_id, '$variant_safe', $quantity)");
            }

            // 2. ĐỒNG BỘ VÀO SESSION (Để Icon Giỏ hàng trên Header cập nhật tức thì)
            if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
            if (!isset($_SESSION['cart'][$u_id])) $_SESSION['cart'][$u_id] = [];
            
            $found_in_session = false;
            foreach ($_SESSION['cart'][$u_id] as &$sess_item) {
                if ($sess_item['product_id'] == $product_id && $sess_item['variant'] == $variant_str) {
                    $sess_item['quantity'] += $quantity;
                    $found_in_session = true;
                    break;
                }
            }
            if (!$found_in_session) {
                $_SESSION['cart'][$u_id][] = $item; // $item đã được định nghĩa ở trên
            }

            // 3. CHUYỂN HƯỚNG AN TOÀN VÀ BÁO THÀNH CÔNG
            header("Location: product_detail.php?id=$product_id&msg=cart_added");
            exit();
        }
    }
}

// 3. Lấy thông tin sản phẩm
if(isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $sql = "SELECT p.*, s.store_name, s.store_logo, s.user_id AS shop_owner_id, s.created_at AS shop_created, s.id AS sid,
            (SELECT COUNT(*) FROM products WHERE store_id = s.id) AS total_products,
            (SELECT COUNT(*) FROM follows WHERE store_id = s.id) AS total_followers
            FROM products p JOIN stores s ON p.store_id = s.id WHERE p.id = $id";
    $result = mysqli_query($conn, $sql);
    $product = mysqli_fetch_assoc($result);
    if(!$product) die("<div class='container mt-5 alert alert-danger'>Sản phẩm không tồn tại!</div>");
}

$variants = json_decode($product['variants'], true) ?: [];

function time_elapsed_string($datetime) {
    if(!$datetime) return "Mới tham gia";
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);
    if ($diff->y > 0) return $diff->y . ' năm trước';
    if ($diff->m > 0) return $diff->m . ' tháng trước';
    return $diff->d . ' ngày trước';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($product['name']); ?> - JETBEE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <style>
        /* Đã đổi màu cam Shopee thành màu Xanh JetBee (#00abff) */
        :root { --tiki-blue: #00abff; --tiki-price: #ff424e; --jb-blue: #00abff; }
        body { background-color: #f5f5fa; }
        
        .breadcrumb-item a { color: var(--tiki-blue); text-decoration: none; font-size: 0.9rem; }
        .breadcrumb-item.active { font-size: 0.9rem; color: #333; }
        .product-container { background: white; padding: 25px; border-radius: 8px; border: 1px solid #ebebf0; }
        .price-box { background: #fafafa; padding: 15px 20px; color: var(--tiki-price); font-size: 2rem; font-weight: 500; border-radius: 4px; margin: 20px 0; }
        .variant-label { width: 110px; color: #757575; font-size: 0.9rem; flex-shrink: 0; }
        
        /* Nút phân loại khi chọn cũng màu xanh */
        .btn-variant { border: 1px solid rgba(0,0,0,.09); background: #fff; padding: 6px 15px; min-width: 80px; text-align: center; cursor: pointer; border-radius: 2px; font-size: 0.9rem; }
        .btn-variant:hover { border-color: var(--jb-blue); color: var(--jb-blue); }
        .btn-variant.active { border-color: var(--jb-blue) !important; color: var(--jb-blue) !important; position: relative; }
        .btn-variant.active::after { content: '✓'; position: absolute; bottom: 0; right: 0; background: var(--jb-blue); color: white; font-size: 8px; width: 12px; height: 12px; display: flex; align-items: center; justify-content: center; }
        
        /* Nút Thêm Giỏ Hàng (Viền xanh, nền xanh nhạt) */
        .btn-add-cart { background: rgba(0, 171, 255, 0.1); color: var(--jb-blue); border: 1px solid var(--jb-blue); padding: 12px 20px; width: 220px; transition: 0.2s; }
        .btn-add-cart:hover { background: rgba(0, 171, 255, 0.2); }

        /* Nút Mua Ngay (Nền xanh đậm) */
        .btn-buy-now { background: var(--jb-blue); color: white; border: none; padding: 12px 50px; width: 200px; transition: 0.2s; }
        .btn-buy-now:hover { background: #0088cc; }

        .shop-info-bar { background: white; padding: 25px; border-radius: 8px; margin-top: 20px; border: 1px solid #ebebf0; }
        .shop-avatar-circle { width: 80px; height: 80px; border-radius: 50%; overflow: hidden; border: 1px solid #eee; position: relative; }
        .label-yêu-thích { background: var(--tiki-blue); color: white; font-size: 0.65rem; padding: 1px 4px; position: absolute; bottom: 0; width: 100%; text-align: center; }
        .shop-stats-value { color: var(--tiki-blue); font-weight: 500; margin-left: 5px; }
        
        /* Album ảnh */
        .thumbnail-container { display: flex; gap: 10px; margin-top: 15px; overflow-x: auto; padding-bottom: 5px; }
        .thumbnail-img { width: 60px; height: 60px; object-fit: cover; border: 2px solid transparent; cursor: pointer; border-radius: 4px; opacity: 0.6; transition: 0.2s; }
        .thumbnail-img:hover, .thumbnail-img.active { border-color: var(--jb-blue); opacity: 1; }
        .thumbnail-img.active { border-width: 2px; }
        .img-nav-btn { position: absolute; top: 50%; transform: translateY(-50%); background-color: rgba(0, 0, 0, 0.2); color: white; border: none; font-size: 24px; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; z-index: 10; transition: all 0.2s; }
        .img-nav-btn:hover { background-color: rgba(0, 0, 0, 0.6); }
        .prev-btn { left: 10px; }
        .next-btn { right: 10px; }
        #main-image { transition: opacity 0.4s ease-in-out; opacity: 1; }
    </style>
</head>
<body>

<?php include 'header.php'; ?>

<div class="container pb-5 mt-3">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php">Trang chủ</a></li>
        <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($product['name']); ?></li>
      </ol>
    </nav>

    <div class="product-container shadow-sm row g-0">
        <div class="col-md-5 border-end p-3">
            <div class="d-flex align-items-center justify-content-center mb-3 position-relative" style="height: 450px; overflow: hidden; background: #fff;">
                <button class="img-nav-btn prev-btn" onclick="prevImage(event)">&#10094;</button>
                <img id="main-image" src="uploads/<?php echo $product['image']; ?>" class="img-fluid" style="max-height: 100%; object-fit: contain;">
                <button class="img-nav-btn next-btn" onclick="nextImage(event)">&#10095;</button>
            </div>

            <?php
            $gallery_images = [];
            $gallery_images[] = $product['image'];
            if (!empty($variants)) {
                foreach ($variants as $group) {
                    foreach ($group['values'] as $val) {
                        if (is_array($val) && !empty($val['image'])) {
                            $gallery_images[] = $val['image'];
                        }
                    }
                }
            }
            $gallery_images = array_unique($gallery_images);
            ?>

            <?php if (count($gallery_images) > 0): ?>
            <div class="thumbnail-container">
                <?php foreach ($gallery_images as $idx => $img_name): ?>
                    <img src="uploads/<?php echo $img_name; ?>" 
                         class="thumbnail-img <?php echo ($idx == 0) ? 'active' : ''; ?>" 
                         onclick="changeImage(this, 'uploads/<?php echo $img_name; ?>')">
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <div class="col-md-7 ps-md-5 p-3">
            <h1 class="fs-4 fw-normal"><?php echo htmlspecialchars($product['name']); ?></h1>
            <div class="d-flex align-items-center gap-3 mt-2">
                <span class="text-warning small"><i class="bi bi-star-fill"></i> 5.0</span>
                <span class="text-muted border-start ps-3 small">Đã bán 1.234</span>
            </div>

            <div class="price-box">₫<?php echo number_format($product['price'], 0, ',', '.'); ?></div>

            <form method="POST" id="main-product-form">
                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">

                <?php if (!empty($variants)): ?>
                    <?php foreach ($variants as $g_idx => $group): ?>
                        <div class="d-flex align-items-center mb-3">
                            <div class="variant-label"><?php echo htmlspecialchars($group['name']); ?></div>
                            <div class="d-flex flex-wrap gap-2">
                                <?php foreach ($group['values'] as $val): 
                                    $label = is_array($val) ? $val['label'] : $val;
                                    $v_price = is_array($val) ? ($val['price'] ?? 0) : $product['price'];
                                    $v_image = (is_array($val) && !empty($val['image'])) ? $val['image'] : ''; 
                                ?>
                                    <button type="button" class="btn-variant" 
                                            data-group="<?php echo $g_idx; ?>" 
                                            data-value="<?php echo htmlspecialchars($label); ?>"
                                            data-price="<?php echo $v_price; ?>"
                                            data-image="<?php echo $v_image; ?>"> <?php echo htmlspecialchars($label); ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                            <input type="hidden" name="selected_variants[<?php echo htmlspecialchars($group['name']); ?>]" 
                                   id="input-group-<?php echo $g_idx; ?>" required>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <div class="d-flex align-items-center mt-4">
                    <div class="variant-label">Số Lượng</div>
                    <div class="d-flex align-items-center border rounded">
                        <button type="button" class="btn btn-light border-0 px-3" onclick="updateQty(-1)">-</button>
                        <input type="text" name="quantity" id="qty-input" class="form-control border-0 text-center bg-white shadow-none" style="width: 50px;" value="1" readonly>
                        <button type="button" class="btn btn-light border-0 px-3" onclick="updateQty(1)">+</button>
                    </div>
                    <span class="ms-3 text-muted small"><?php echo $product['stock_quantity']; ?> sản phẩm có sẵn</span>
                </div>

                <div class="d-flex gap-3 mt-5">
                    <button type="submit" name="add_to_cart" class="btn btn-add-cart fw-bold">
                        <i class="bi bi-cart-plus me-2"></i> Thêm Vào Giỏ Hàng
                    </button>
                    <button type="submit" name="buy_now" class="btn btn-buy-now fw-bold">Mua Ngay</button>
                </div>
            </form>
        </div>
    </div>

    <div class="shop-info-bar shadow-sm row align-items-center g-0">
        <div class="col-md-4 d-flex align-items-center border-end py-2">
            <div class="shop-avatar-circle me-3">
                <img src="uploads/<?php echo $product['store_logo']; ?>" alt="Logo Shop" style="width:100%; height:100%; object-fit:cover;">
                <div class="label-yêu-thích">Yêu thích</div>
            </div>
            <div>
                <h5 class="mb-1 fw-bold"><?php echo $product['store_name']; ?></h5>
                <p class="small text-muted mb-2">Vừa mới online</p>
                <div class="d-flex gap-2">
                    <?php if(isset($_SESSION['user_id'])): ?>
    <button type="button" onclick="toggleChat()" class="btn btn-sm btn-outline-info px-3">
        <i class="bi bi-chat-dots"></i> Chat Ngay
    </button>
<?php else: ?>
    <a href="auth/login.php" class="btn btn-sm btn-outline-info px-3">
        <i class="bi bi-chat-dots"></i> Chat Ngay
    </a>
<?php endif; ?>
                    <a href="seller/shop.php?id=<?php echo $product['sid']; ?>" class="btn btn-sm btn-outline-secondary px-3">
                        <i class="bi bi-shop"></i> Xem Shop
                    </a>
                </div>
            </div>
        </div>
        <div class="col-md-8 ps-md-5 py-2">
            <div class="row text-muted small">
                <div class="col-6 col-md-4 mb-2">Đánh giá <span class="shop-stats-value">2,3k</span></div>
                <div class="col-6 col-md-4 mb-2">Sản phẩm <span class="shop-stats-value"><?php echo $product['total_products']; ?></span></div>
                <div class="col-6 col-md-4 mb-2">Phản hồi <span class="shop-stats-value">99%</span></div>
                <div class="col-6 col-md-4">Theo dõi <span class="shop-stats-value"><?php echo $product['total_followers']; ?></span></div>
                <div class="col-6 col-md-4">Tham gia <span class="shop-stats-value"><?php echo time_elapsed_string($product['shop_created']); ?></span></div>
            </div>
        </div>
    </div>

    <div class="product-container shadow-sm mt-4">
        <div class="bg-light p-3 fw-bold border-bottom">MÔ TẢ SẢN PHẨM</div>
        <div class="p-3 lh-lg" style="white-space: pre-wrap; color: #444;">
            <?php echo htmlspecialchars($product['description']); ?>
        </div>
    </div>
</div>
<div class="container mt-4 mb-5">
        <div class="product-container shadow-sm p-4" id="danh-gia">
            <h5 class="fw-bold mb-4 text-uppercase border-bottom pb-2">ĐÁNH GIÁ SẢN PHẨM</h5>
            
            <?php
            $curr_pid = intval($_GET['id']);
            // Tính toán thống kê
            $stat_res = mysqli_query($conn, "SELECT AVG(rating) as avg_r, COUNT(*) as total FROM reviews WHERE product_id = $curr_pid");
            $stat = mysqli_fetch_assoc($stat_res);
            $avg_p = round($stat['avg_r'], 1) ?: 0;
            $total_r = $stat['total'];
            ?>

            <div class="row mb-4 bg-light p-4 rounded mx-0 border align-items-center">
                <div class="col-md-3 text-center border-end">
                    <div class="text-danger">
                        <span class="display-4 fw-bold"><?php echo $avg_p; ?></span><span class="fs-4"> trên 5</span>
                    </div>
                    <div class="text-warning fs-4 mb-2">
                        <?php for($i=1;$i<=5;$i++) echo ($i<=$avg_p)?'<i class="bi bi-star-fill"></i>':'<i class="bi bi-star"></i>'; ?>
                    </div>
                    <p class="text-muted small mb-0">(<?php echo $total_r; ?> đánh giá)</p>
                </div>
                <div class="col-md-9 px-4">
                    <div class="d-flex flex-wrap gap-2">
                        <?php $f = $_GET['filter'] ?? 'all'; ?>
                        <a href="?id=<?php echo $curr_pid; ?>&filter=all#danh-gia" class="btn-f <?php echo ($f=='all')?'active':''; ?>">Tất cả</a>
                        <?php for($i=5;$i>=1;$i--): 
                            $c_sql = mysqli_query($conn, "SELECT COUNT(*) as c FROM reviews WHERE product_id = $curr_pid AND rating = $i");
                            $c_row = mysqli_fetch_assoc($c_sql);
                        ?>
                            <a href="?id=<?php echo $curr_pid; ?>&filter=<?php echo $i; ?>#danh-gia" class="btn-f <?php echo ($f=="$i")?'active':''; ?>"><?php echo $i; ?> Sao (<?php echo $c_row['c']; ?>)</a>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>

            <div class="review-list">
                <?php
                $sql_ext = ($f != 'all') ? " AND r.rating = " . intval($f) : "";
                $rv_sql = "SELECT r.*, u.full_name, u.username, u.avatar 
                           FROM reviews r JOIN users u ON r.user_id = u.id 
                           WHERE r.product_id = $curr_pid $sql_ext ORDER BY r.created_at DESC";
                $rv_res = mysqli_query($conn, $rv_sql);
                
                $limit = 4; $idx = 0;
                if(mysqli_num_rows($rv_res) > 0):
                    while($rv = mysqli_fetch_assoc($rv_res)):
                        $idx++;
                        $is_hidden = ($idx > $limit);
                        $name = $rv['full_name'] ?: $rv['username'] ?: "Khách hàng";
                        $avt = $rv['avatar'] ? 'uploads/'.$rv['avatar'] : 'https://ui-avatars.com/api/?name='.urlencode($name).'&background=random&color=fff';
                ?>
                <div class="d-flex mb-4 border-bottom pb-3 review-item <?php echo $is_hidden?'hidden-rv':''; ?>" <?php echo $is_hidden?'style="display:none !important;"':''; ?>>
                    <img src="<?php echo $avt; ?>" class="rounded-circle me-3 border" width="48" height="48" style="object-fit:cover;">
                    <div class="w-100">
                        <div class="fw-bold small"><?php echo htmlspecialchars($name); ?></div>
                        <div class="text-warning small mb-1">
                            <?php for($k=1;$k<=5;$k++) echo ($k<=$rv['rating'])?'<i class="bi bi-star-fill"></i>':'<i class="bi bi-star text-secondary opacity-25"></i>'; ?>
                        </div>
                        <div class="text-muted" style="font-size:11px;"><?php echo date('d/m/Y H:i', strtotime($rv['created_at'])); ?></div>
                        <p class="mt-2 mb-2 small text-dark"><?php echo nl2br(htmlspecialchars($rv['comment'])); ?></p>
                        
                        <?php if(!empty($rv['images'])): $imgs = explode(',',$rv['images']); ?>
                            <div class="d-flex gap-2 mt-2">
                                <?php foreach($imgs as $img): ?>
                                    <img src="uploads/<?php echo trim($img); ?>" class="border rounded" width="80" height="80" style="object-fit:cover; cursor:pointer;" onclick="window.open(this.src)">
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endwhile; ?>

                <?php if(mysqli_num_rows($rv_res) > $limit): ?>
                    <div class="text-center mt-3">
                        <button id="btnMoreReview" class="btn btn-outline-primary btn-sm px-5 rounded-pill shadow-sm">
                            Xem thêm <?php echo mysqli_num_rows($rv_res) - $limit; ?> bình luận <i class="bi bi-chevron-down ms-1"></i>
                        </button>
                    </div>
                <?php endif; ?>

                <?php else: ?>
                    <div class="text-center text-muted py-5 small">Chưa có bình luận nào cho mục này.</div>
                <?php endif; ?>
            </div>

            <div class="mt-5 p-4 border rounded bg-light mx-auto shadow-sm" style="max-width: 700px;">
                <?php if(isset($_SESSION['user_id'])): ?>
                    <h6 class="fw-bold mb-4 text-center">Viết đánh giá của bạn</h6>
                    <form method="POST" enctype="multipart/form-data" onsubmit="setTimeout(() => { document.getElementById('sendRv').disabled=true; }, 10);">
                        <input type="hidden" name="product_id" value="<?php echo $curr_pid; ?>">
                        <input type="hidden" name="submit_review" value="1">
                        <div class="mb-3 d-flex gap-3 align-items-center justify-content-center">
                            <span class="small fw-bold">Chọn sao:</span>
                            <div class="stars-in">
                                <?php for($i=5;$i>=1;$i--): ?>
                                    <input type="radio" name="rating" value="<?php echo $i; ?>" id="st<?php echo $i; ?>" <?php echo $i==5?'checked':''; ?>>
                                    <label for="st<?php echo $i; ?>">☆</label>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <textarea name="comment" class="form-control form-control-sm mb-3" rows="3" placeholder="Sản phẩm thế nào? Chia sẻ cảm nhận ngay..." required></textarea>
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted"><i class="bi bi-camera-fill me-1"></i> Thêm hình ảnh</label>
                            <input type="file" name="review_images[]" class="form-control form-control-sm" multiple accept="image/*">
                        </div>
                        <div class="text-center">
                            <button type="submit" name="submit_review" id="sendRv" class="btn btn-primary px-5 fw-bold">GỬI ĐÁNH GIÁ</button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="text-center py-3">Vui lòng <a href="auth/login.php" class="fw-bold">đăng nhập</a> để đánh giá.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <style>
        .stars-in { direction: rtl; display: inline-flex; }
        .stars-in input { display: none; }
        .stars-in label { font-size: 2rem; color: #ddd; cursor: pointer; transition: 0.2s; padding: 0 2px; }
        .stars-in label:hover, .stars-in label:hover ~ label, .stars-in input:checked ~ label { color: #ffc107; }
        .btn-f { border: 1px solid #ddd; padding: 6px 16px; border-radius: 4px; color: #555; text-decoration: none; font-size: 14px; background: #fff; }
        .btn-f.active, .btn-f:hover { border-color: #00abff; color: #00abff; background: #f0faff; font-weight: 500; }
    </style>

    <script>
    document.getElementById('btnMoreReview')?.addEventListener('click', function() {
        document.querySelectorAll('.hidden-rv').forEach(el => {
            el.style.setProperty('display', 'flex', 'important');
        });
        this.parentElement.style.display = 'none';
    });
    </script>



<script>
function changeImage(element, src) {
    const mainImg = document.getElementById('main-image');
    if (mainImg.getAttribute('src').includes(src) && mainImg.style.opacity == '1') return;
    mainImg.style.opacity = '0';
    setTimeout(function() {
        mainImg.src = src;
        mainImg.onload = function() { mainImg.style.opacity = '1'; };
        setTimeout(function() { mainImg.style.opacity = '1'; }, 50);
    }, 400);
    document.querySelectorAll('.thumbnail-img').forEach(img => img.classList.remove('active'));
    if(element) element.classList.add('active');
}

function prevImage(e) {
    e.preventDefault(); 
    const activeThumb = document.querySelector('.thumbnail-img.active');
    if (activeThumb && activeThumb.previousElementSibling) activeThumb.previousElementSibling.click();
    else {
        const thumbs = document.querySelectorAll('.thumbnail-img');
        if(thumbs.length > 0) thumbs[thumbs.length - 1].click();
    }
}

function nextImage(e) {
    e.preventDefault(); 
    const activeThumb = document.querySelector('.thumbnail-img.active');
    if (activeThumb && activeThumb.nextElementSibling) activeThumb.nextElementSibling.click();
    else {
        const thumbs = document.querySelectorAll('.thumbnail-img');
        if(thumbs.length > 0) thumbs[0].click();
    }
}

document.querySelectorAll('.btn-variant').forEach(btn => {
    btn.addEventListener('click', function() {
        const groupIdx = this.dataset.group;
        const val = this.dataset.value;
        const price = this.dataset.price;
        const img = this.dataset.image;

        document.querySelectorAll(`.btn-variant[data-group="${groupIdx}"]`).forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        document.getElementById(`input-group-${groupIdx}`).value = val;

        if (price && price > 0) {
            const formattedPrice = new Intl.NumberFormat('vi-VN').format(price);
            document.querySelector('.price-box').innerText = '₫' + formattedPrice;
        }

        if (img && img !== '') {
            const newSrc = 'uploads/' + img;
            const mainImg = document.getElementById('main-image');
            if (!mainImg.getAttribute('src').includes(newSrc)) {
                mainImg.style.opacity = '0';
                setTimeout(function() {
                    mainImg.src = newSrc;
                    mainImg.onload = function() { mainImg.style.opacity = '1'; };
                    setTimeout(function() { mainImg.style.opacity = '1'; }, 50);
                }, 400);
                document.querySelectorAll('.thumbnail-img').forEach(thumb => {
                    if(thumb.getAttribute('src').includes(img)) {
                        thumb.classList.add('active');
                        thumb.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
                    } else {
                        thumb.classList.remove('active');
                    }
                });
            }
        }
    });
});

function updateQty(step) {
    const input = document.getElementById('qty-input');
    let val = parseInt(input.value) + step;
    if (val >= 1) input.value = val;
}

// Xử lý khi bấm nút Mua Hàng / Thêm Giỏ Hàng
document.getElementById('main-product-form').addEventListener('submit', function(e) {
    const hiddenInputs = document.querySelectorAll('input[name^="selected_variants"]');
    let isValid = true;

    for (let input of hiddenInputs) {
        if (!input.value) {
            isValid = false;
            break; 
        }
    }

    if (!isValid) {
        e.preventDefault(); // Ngăn không cho gửi form
        
        // Hiện thông báo đẹp bằng SweetAlert2
        Swal.fire({
            title: 'Chưa chọn phân loại!',
            text: 'Vui lòng chọn đầy đủ Màu sắc / Size trước khi thêm vào giỏ.',
            icon: 'warning',
            confirmButtonText: 'Đã hiểu',
            confirmButtonColor: '#00abff', // Màu xanh thương hiệu
            width: '400px',
            padding: '1em',
            backdrop: `
                rgba(0,0,123,0.1)
                left top
                no-repeat
            `
        });
        return false;
    }
    return true;
});
</script>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php if(isset($_SESSION['user_id'])): ?>
    
    <div class="chat-popup shadow-lg" id="chat-popup">
        <div class="chat-header d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2">
    <div class="position-relative" style="cursor: pointer;" onclick="window.location.href='seller/shop.php?id=<?php echo $product['sid']; ?>'">
        <?php 
            // Kiểm tra logo, nếu không có thì dùng ảnh tạm
            $popup_logo = !empty($product['store_logo']) ? 'uploads/'.$product['store_logo'] : 'https://via.placeholder.com/40'; 
        ?>
        <img src="<?php echo $popup_logo; ?>" class="rounded-circle border border-white" width="38" height="38" style="object-fit:cover;">
        <span class="position-absolute bottom-0 end-0 bg-success border border-white rounded-circle" style="width:10px; height:10px;"></span>
    </div>
    
    <div class="d-flex flex-column justify-content-center">
        <div class="fw-bold text-white lh-1" style="font-size: 0.9rem;">
            <?php echo htmlspecialchars($product['store_name']); ?>
        </div>
        <small class="text-white-50 fst-italic" style="font-size: 0.7rem;">Thường trả lời trong vài phút</small>
    </div>
</div>
            <div class="d-flex gap-2">
                <button type="button" onclick="toggleChat()" class="btn-icon text-white"><i class="bi bi-dash-lg"></i></button>
                <button type="button" onclick="toggleChat()" class="btn-icon text-white"><i class="bi bi-x-lg"></i></button>
            </div>
        </div>

        <div class="product-context-bar d-flex align-items-center bg-white">
            <img src="uploads/<?php echo $product['image']; ?>" class="product-thumb border">
            <div class="ms-2 flex-grow-1 overflow-hidden">
                <div class="product-title text-truncate"><?php echo htmlspecialchars($product['name']); ?></div>
                <div class="product-price">₫<?php echo number_format($product['price'], 0, ',', '.'); ?></div>
            </div>
        </div>

        <div class="chat-body" id="chat-box">
            <div class="text-center mt-5 text-muted small">
                <div class="spinner-border text-primary spinner-border-sm mb-2"></div>
                <div>Đang kết nối...</div>
            </div>
        </div>

        <form class="chat-footer d-flex align-items-center gap-2" id="form-chat-popup" autocomplete="off">
            <input type="text" name="outgoing_id" value="<?php echo $_SESSION['user_id']; ?>" hidden>
            <input type="text" name="incoming_id" value="<?php echo $product['shop_owner_id']; ?>" hidden>
            
            <div class="input-wrapper flex-grow-1">
                <input type="text" name="message" class="chat-input" placeholder="Nhập tin nhắn..." id="input-msg-popup">
            </div>
            <button class="btn-send-icon"><i class="bi bi-send-fill"></i></button>
        </form>
    </div>

    <style>
        .chat-popup {
            position: fixed; bottom: 0; right: 20px;
            width: 340px; height: 450px;
            background: white; border-radius: 10px 10px 0 0;
            z-index: 10000; display: none; /* Mặc định ẩn */
            flex-direction: column; overflow: hidden;
            border: 1px solid #ddd; box-shadow: 0 -4px 20px rgba(0,0,0,0.15);
            font-family: Helvetica, Arial, sans-serif;
        }

        .chat-header { height: 50px; padding: 0 15px; border-bottom: 1px solid #f0f0f0; background: #00abff; }
        .btn-icon { border: none; background: none; color: white; padding: 0 5px; }
        
        .product-context-bar { padding: 10px; border-bottom: 5px solid #f5f5f5; }
        .product-thumb { width: 40px; height: 40px; object-fit: cover; border-radius: 4px; }
        .product-title { font-size: 12px; color: #333; margin-bottom: 2px; }
        .product-price { font-size: 13px; color: #ff424e; font-weight: 500; }

        .chat-body { flex: 1; padding: 10px; overflow-y: auto; background: #fff; display: flex; flex-direction: column; gap: 10px; }
        
        /* Tin nhắn */
        .chat-popup .chat { display: flex; width: 100%; margin-bottom: 5px; flex-direction: column; }
        .chat-popup .details { max-width: 85%; display: flex; flex-direction: column; }
        
        .chat-popup .details p { padding: 8px 12px; font-size: 14px; border-radius: 15px; margin: 0; word-wrap: break-word; line-height: 1.4; }
        
        /* Tin nhắn mình gửi (Xanh) */
        .chat-popup .chat.outgoing { align-items: flex-end; }
        .chat-popup .chat.outgoing .details { align-items: flex-end; }
        .chat-popup .chat.outgoing .details p { background: #00abff; color: white; border-bottom-right-radius: 2px; }
        
        /* Tin nhắn shop (Xám) */
        .chat-popup .chat.incoming { align-items: flex-start; }
        .chat-popup .chat.incoming .details { align-items: flex-start; }
        .chat-popup .chat.incoming .details p { background: #f5f5f5; color: #333; border: 1px solid #eee; border-bottom-left-radius: 2px; }

        .chat-footer { padding: 10px; border-top: 1px solid #f0f0f0; background: white; }
        .chat-input { width: 100%; border: none; outline: none; font-size: 14px; padding: 5px; background: transparent; }
        .input-wrapper { background: #f5f5f5; border-radius: 20px; padding: 2px 10px; }
        .btn-send-icon { border: none; background: none; color: #00abff; font-size: 18px; display: flex; align-items: center; }
        
        /* Ẩn hiện status */
        .msg-status { font-size: 10px; color: #aaa; margin-top: 2px; }
    </style>

    <script>
        const chatPopup = document.getElementById('chat-popup');
        const msgContainer = document.getElementById('chat-box');
        const formPopup = document.getElementById('form-chat-popup');
        const inputPopup = document.getElementById('input-msg-popup');
        let chatInterval = null;

        // Hàm bật/tắt popup
        function toggleChat() {
            if (chatPopup.style.display === 'flex') {
                chatPopup.style.display = 'none';
                clearInterval(chatInterval);
            } else {
                chatPopup.style.display = 'flex';
                loadChatData();
                chatInterval = setInterval(loadChatData, 2000); 
                setTimeout(() => { 
                    inputPopup.focus(); 
                    scrollToBottomPopup();
                }, 100);
            }
        }

        // Xử lý gửi tin
        formPopup.onsubmit = (e) => { 
            e.preventDefault(); 
            if(!inputPopup.value.trim()) return;
            
            let xhr = new XMLHttpRequest();
            xhr.open("POST", "chat_process.php", true);
            xhr.onload = ()=>{
                if(xhr.readyState === XMLHttpRequest.DONE && xhr.status === 200){
                    inputPopup.value = "";
                    loadChatData();
                    setTimeout(scrollToBottomPopup, 200);
                }
            }
            let formData = new FormData(formPopup);
            xhr.send(formData);
        }

        // Tải tin nhắn
        function loadChatData() {
            let xhr = new XMLHttpRequest();
            xhr.open("POST", "chat_process.php", true);
            xhr.onload = ()=>{
                if(xhr.readyState === XMLHttpRequest.DONE && xhr.status === 200){
                    if(msgContainer.innerHTML !== xhr.response) {
                        msgContainer.innerHTML = xhr.response;
                        // Tự cuộn nếu đang ở dưới cùng
                        // scrollToBottomPopup(); 
                    }
                }
            }
            let formData = new FormData();
            formData.append('outgoing_id', '<?php echo $_SESSION['user_id']; ?>');
            formData.append('incoming_id', '<?php echo $product['shop_owner_id']; ?>');
            formData.append('get_chat', 'true');
            xhr.send(formData);
        }

        function scrollToBottomPopup(){
            msgContainer.scrollTop = msgContainer.scrollHeight;
        }
    </script>
<?php endif; ?>
<?php include 'footer.php'; ?>
<?php if(isset($_GET['msg']) && $_GET['msg'] == 'cart_added'): ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        Swal.fire({
            title: 'Thành công!',
            text: 'Đã thêm sản phẩm vào giỏ hàng',
            icon: 'success',
            timer: 1000, // Tự động tắt sau 2 giây
            showConfirmButton: false
        });
    });
</script>
<?php endif; ?>
</body>
</html>

