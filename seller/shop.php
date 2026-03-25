<?php 
session_start();
include '../config/db.php'; 

if (!isset($_GET['id'])) { die("Không tìm thấy cửa hàng."); }
$store_id = intval($_GET['id']);
$current_tab = isset($_GET['tab']) ? $_GET['tab'] : 'home';

// 1. Lấy thông tin Shop
$store_res = mysqli_query($conn, "SELECT s.*, u.username, u.created_at as user_join_date, u.last_activity 
                                  FROM stores s 
                                  JOIN users u ON s.user_id = u.id 
                                  WHERE s.id = $store_id");
$store = mysqli_fetch_assoc($store_res);
if(!$store) { die("<div class='container mt-5 alert alert-danger'>Cửa hàng không tồn tại!</div>"); }

// Thống kê sản phẩm
$prod_count_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM products WHERE store_id = $store_id AND status = 'active'");
$prod_count = mysqli_fetch_assoc($prod_count_res)['total'];

// --- LOGIC MỚI: ĐẾM THÔNG BÁO CHO USER ---
$total_notif = 0;
if (isset($_SESSION['user_id'])) {
    $uid = $_SESSION['user_id'];
    $q_notif = mysqli_query($conn, "SELECT COUNT(*) as total FROM notifications WHERE user_id = $uid AND is_read = 0");
    if ($q_notif) {
        $total_notif = mysqli_fetch_assoc($q_notif)['total'];
    }
}

// --- LOGIC ĐẾM GIỎ HÀNG ---
$cart_count = 0;
$uid_cart = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'guest';
if (!empty($_SESSION['cart'][$uid_cart])) {
    foreach ($_SESSION['cart'][$uid_cart] as $item) {
        $cart_count += $item['quantity'];
    }
}

// Các hàm phụ trợ
function time_joined($datetime) {
    $diff = (new DateTime($datetime))->diff(new DateTime());
    return ($diff->y > 0 ? $diff->y." năm" : ($diff->m > 0 ? $diff->m." tháng" : $diff->d." ngày")) . " trước";
}

function get_online_status($last_activity) {
    if (!$last_activity) return '<span class="badge bg-secondary opacity-75">Ngoại tuyến</span>';
    date_default_timezone_set('Asia/Ho_Chi_Minh');
    $diff = time() - strtotime($last_activity);
    if ($diff < 300) return '<span class="badge bg-success bg-opacity-75"><i class="bi bi-circle-fill" style="font-size: 6px; vertical-align: middle; margin-right: 3px;"></i> Đang hoạt động</span>';
    elseif ($diff < 3600) return '<span class="badge bg-secondary bg-opacity-75">Online '.floor($diff / 60).' phút trước</span>';
    elseif ($diff < 86400) return '<span class="badge bg-secondary bg-opacity-75">Online '.floor($diff / 3600).' giờ trước</span>';
    else return '<span class="badge bg-secondary bg-opacity-75">Online hơn 1 tháng trước</span>';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($store['store_name']); ?> | JETBEE Mall</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        :root { --jb-blue: #00abff; --jb-dark-blue: #0088cc; --bg-gray: #f5f5fa; }
        body { background-color: var(--bg-gray); font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; }

        /* NAVBAR & SEARCH */
        .navbar-custom { background: linear-gradient(-180deg, #00abff, #0099e6); padding: 10px 0; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .search-wrapper { background: white; border-radius: 50px; padding: 3px; display: flex; align-items: center; width: 100%; box-shadow: 0 1px 2px rgba(0,0,0,0.1); }
        .search-input { border: none; flex-grow: 1; padding: 8px 15px; outline: none; font-size: 0.95rem; background: transparent; border-radius: 50px 0 0 50px; }
        .search-btn { background: var(--jb-blue); color: white; border: none; border-radius: 50px; padding: 8px 25px; margin-right: 2px; transition: 0.2s; }
        .search-btn:hover { background: var(--jb-dark-blue); }

        /* ICONS HEADER */
        .header-icon { color: white; font-size: 1.5rem; margin-left: 15px; position: relative; cursor: pointer; }
        .header-icon:hover { color: #f0f0f0; }
        .custom-badge { position: absolute; top: -5px; right: -8px; background-color: #ff424f; color: white; border: 2px solid white; border-radius: 10px; font-size: 0.65rem; font-weight: bold; padding: 1px 5px; min-width: 18px; text-align: center; }
        
        /* HEADER SHOP */
        .shop-header-wrapper { background: white; box-shadow: 0 1px 1px rgba(0,0,0,.05); margin-bottom: 20px; }
        .shop-cover-bg { background: linear-gradient(90deg, #00abff 0%, #044261 100%); padding: 25px 0; color: white; }
        .shop-info-card { background: rgba(255,255,255,0.1); border-radius: 4px; padding: 15px; display: flex; gap: 15px; border: 1px solid rgba(255,255,255,.2); backdrop-filter: blur(5px); }
        .shop-avatar { width: 80px; height: 80px; border-radius: 50%; border: 3px solid rgba(255,255,255,0.8); object-fit: cover; background: white; }
        .mall-badge { position: absolute; bottom: -5px; left: 50%; transform: translateX(-50%); background: #d0011b; color: white; font-size: .6rem; padding: 1px 6px; border-radius: 2px; font-weight: bold; }
        .shop-stats { display: flex; flex-wrap: wrap; align-content: center; height: 100%; padding-left: 20px; font-size: 0.9rem; }
        .stat-item { width: 50%; margin-bottom: 8px; } .stat-value { color: #ffeb3b; font-weight: 500; margin-left: 5px; }
        
        /* NAVIGATION & CONTENT */
        .shop-nav { background: white; border-bottom: 1px solid #e0e0e0; }
        .shop-nav .nav-link { color: #555; padding: 15px 25px; border-bottom: 3px solid transparent; font-weight: 500; }
        .shop-nav .nav-link.active, .shop-nav .nav-link:hover { color: var(--jb-blue); border-bottom-color: var(--jb-blue); }
        .voucher-section { background: white; padding: 20px; margin-top: 15px; border-radius: 2px; box-shadow: 0 1px 1px rgba(0,0,0,.05); }
        .voucher-ticket { border: 1px solid var(--jb-blue); background: #f0f9ff; padding: 10px; border-radius: 4px; position: relative; display: flex; justify-content: space-between; align-items: center; flex-shrink: 0; min-width: 220px;}
        .voucher-ticket::before, .voucher-ticket::after { content: ""; position: absolute; background: white; width: 10px; height: 10px; border-radius: 50%; border: 1px solid var(--jb-blue); top: 50%; transform: translateY(-50%); }
        .voucher-ticket::before { left: -6px; border-right-color: transparent; } .voucher-ticket::after { right: -6px; border-left-color: transparent; }
        .product-card { border: 1px solid transparent; transition: .2s; background: white; border-radius: 2px; }
        .product-card:hover { border-color: var(--jb-blue); box-shadow: 0 2px 8px rgba(0,0,0,.1); transform: translateY(-2px); }
        .btn-see-more { background: white; color: #555; border: 1px solid #ddd; padding: 8px 40px; border-radius: 4px; transition: 0.3s; }
        .btn-see-more:hover { border-color: var(--jb-blue); color: var(--jb-blue); background: #f8faff; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark sticky-top navbar-custom">
    <div class="container">
        <a class="navbar-brand fw-bold fs-3 me-5 d-flex align-items-center" href="../index.php">
            <i class="bi bi-bag-heart-fill me-2"></i>JETBEE
        </a>
        
        <div class="flex-grow-1">
            <form action="../index.php" method="GET">
                <div class="search-wrapper">
                    <input type="text" name="search" class="search-input" placeholder="Tìm sản phẩm trong Shop này...">
                    <button type="submit" class="search-btn"><i class="bi bi-search"></i></button>
                </div>
            </form>
        </div>

        <div class="d-flex align-items-center ms-3">
            <a href="../cart.php" class="header-icon">
                <i class="bi bi-cart3"></i>
                <?php if($cart_count > 0): ?>
                    <span class="custom-badge"><?php echo $cart_count; ?></span>
                <?php endif; ?>
            </a>

            <div class="dropdown">
                <a href="#" class="header-icon" id="notifDropdown" data-bs-toggle="dropdown">
                    <i class="bi bi-bell-fill"></i>
                    <?php if($total_notif > 0): ?>
                        <span class="custom-badge notif-count"><?php echo $total_notif > 99 ? '99+' : $total_notif; ?></span>
                    <?php endif; ?>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-3 p-0" style="width: 350px; max-height: 450px; overflow-y: auto;">
                    <div class="p-2 border-bottom fw-bold bg-light text-muted">Thông báo mới nhận</div>
                    <div id="header-notif-content">
                        <div class="text-center py-4"><div class="spinner-border text-primary spinner-border-sm"></div></div>
                    </div>
                </ul>
            </div>

            <?php if(isset($_SESSION['username'])): ?>
                <div class="dropdown ms-3">
                    <a class="text-white text-decoration-none dropdown-toggle fw-bold" href="#" data-bs-toggle="dropdown">
                        <img src="https://ui-avatars.com/api/?name=<?php echo $_SESSION['username']; ?>&background=random" class="rounded-circle border border-white" width="30">
                        <span class="ms-1"><?php echo $_SESSION['username']; ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <li><a class="dropdown-item" href="../seller/dashboard.php">Kênh người bán</a></li>
                        <li><a class="dropdown-item" href="../buyer/my_orders.php">Đơn mua</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="../auth/logout.php">Đăng xuất</a></li>
                    </ul>
                </div>
            <?php else: ?>
                <div class="ms-3 d-flex gap-2 text-white small fw-bold">
                    <a href="../auth/login.php" class="text-white text-decoration-none">Đăng nhập</a>
                    <span>|</span>
                    <a href="../auth/register.php" class="text-white text-decoration-none">Đăng ký</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div class="shop-header-wrapper">
    <div class="shop-cover-bg">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-4">
                    <div class="shop-info-card">
                        <div class="position-relative" style="width:80px;height:80px">
                            <?php $logo = !empty($store['store_logo']) ? '../uploads/'.$store['store_logo'] : 'https://via.placeholder.com/80'; ?>
                            <img src="<?php echo $logo; ?>" class="shop-avatar">
                            <span class="mall-badge">Jetbee Mall</span>
                        </div>
                        <div class="text-white flex-grow-1 ms-3">
                            <h5 class="mb-1 fw-bold"><?php echo htmlspecialchars($store['store_name']); ?></h5>
                            <div class="small mb-2"><?php echo get_online_status($store['last_activity']); ?></div>
                            <div class="d-flex gap-2">
                                <button class="btn btn-sm btn-outline-light flex-grow-1"><i class="bi bi-plus-lg"></i> THEO DÕI</button>
                                <?php if(isset($_SESSION['user_id'])): ?>
    <button onclick="toggleShopChat()" class="btn btn-sm btn-light text-primary flex-grow-1">
        <i class="bi bi-chat-dots"></i> CHAT
    </button>
<?php else: ?>
    <a href="../auth/login.php" class="btn btn-sm btn-light text-primary flex-grow-1">
        <i class="bi bi-chat-dots"></i> CHAT
    </a>
<?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-8">
                    <div class="shop-stats text-white">
                        <div class="stat-item"><i class="bi bi-box-seam stat-icon"></i>Sản Phẩm: <span class="stat-value"><?php echo $prod_count; ?></span></div>
                        <div class="stat-item"><i class="bi bi-people stat-icon"></i>Người Theo Dõi: <span class="stat-value">187k</span></div>
                        <div class="stat-item"><i class="bi bi-star stat-icon"></i>Đánh Giá: <span class="stat-value">4.9 (53k)</span></div>
                        <div class="stat-item"><i class="bi bi-chat-square-text stat-icon"></i>Phản Hồi Chat: <span class="stat-value">100%</span></div>
                        <div class="stat-item"><i class="bi bi-calendar-check stat-icon"></i>Tham Gia: <span class="stat-value"><?php echo time_joined($store['created_at']); ?></span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="shop-nav sticky-top shadow-sm" style="z-index: 99;">
        <div class="container">
            <ul class="nav">
                <li class="nav-item"><a href="shop.php?id=<?php echo $store_id; ?>" class="nav-link <?php echo ($current_tab == 'home') ? 'active' : ''; ?>">Dạo</a></li>
                <li class="nav-item"><a href="shop.php?id=<?php echo $store_id; ?>&tab=all" class="nav-link <?php echo ($current_tab == 'all') ? 'active' : ''; ?>">TẤT CẢ SẢN PHẨM</a></li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="#">DANH MỤC SHOP</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="#">Điện tử</a></li>
                        <li><a class="dropdown-item" href="#">Thời trang</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</div>

<div class="container pb-5">
    <?php if ($current_tab == 'home'): ?>
    <div class="voucher-section row align-items-center mb-4">
    <div class="col-md-3"><h5 class="fw-bold text-danger mb-0">MÃ GIẢM GIÁ SHOP</h5></div>
    <div class="col-md-9 d-flex gap-3 overflow-auto py-2">
        <?php
        // Truy vấn lấy danh sách Voucher của riêng Shop này, còn hạn và còn lượt dùng
        $v_sql = "SELECT * FROM vouchers 
                  WHERE store_id = $store_id 
                  AND expiry_date >= CURDATE() 
                  AND used_count < usage_limit 
                  ORDER BY discount_value DESC";
        $v_res = mysqli_query($conn, $v_sql);

        if ($v_res && mysqli_num_rows($v_res) > 0):
            while ($vc = mysqli_fetch_assoc($v_res)):
                // Kiểm tra xem user đã lưu mã này chưa
                $is_saved = false;
                if (isset($_SESSION['user_id'])) {
                    $uid_vc = $_SESSION['user_id'];
                    $vid_vc = $vc['id'];
                    $check_vc = mysqli_query($conn, "SELECT id FROM user_vouchers WHERE user_id = $uid_vc AND voucher_id = $vid_vc");
                    if (mysqli_num_rows($check_vc) > 0) $is_saved = true;
                }
        ?>
            <div class="voucher-ticket flex-shrink-0" style="min-width: 250px;">
                <div class="me-3">
                    <div class="fw-bold text-primary">Giảm <?php echo number_format($vc['discount_value'], 0, ',', '.'); ?>đ</div>
                    <div class="small text-muted">Đơn từ <?php echo number_format($vc['min_order_value'], 0, ',', '.'); ?>đ</div>
                    <div class="text-secondary" style="font-size: 10px;">HSD: <?php echo date('d/m/Y', strtotime($vc['expiry_date'])); ?></div>
                </div>
                
                <?php if ($is_saved): ?>
                    <button class="btn btn-sm btn-secondary disabled">Đã lưu</button>
                <?php else: ?>
                    <button class="btn btn-sm btn-primary" onclick="saveShopVoucher(this, '<?php echo $vc['code']; ?>')">Lưu</button>
                <?php endif; ?>
            </div>
        <?php 
            endwhile; 
        else: 
        ?>
            <div class="text-muted small py-2"><i class="bi bi-info-circle me-1"></i> Hiện cửa hàng chưa có mã giảm giá nào.</div>
        <?php endif; ?>
    </div>
</div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center my-4">
        <h5 class="fw-bold text-uppercase text-secondary"><?php echo ($current_tab == 'all') ? 'TẤT CẢ SẢN PHẨM' : 'GỢI Ý CHO BẠN'; ?></h5>
        <?php if ($current_tab == 'home'): ?>
            <a href="shop.php?id=<?php echo $store_id; ?>&tab=all" class="text-decoration-none text-primary small fw-bold">Xem Tất Cả ></a>
        <?php endif; ?>
    </div>

    <div class="row g-2" id="shop-product-list">
        <?php
        $limit_sql = ($current_tab == 'home') ? "LIMIT 12" : "LIMIT 12"; 
        $sql = "SELECT * FROM products WHERE store_id = $store_id AND status = 'active' ORDER BY id DESC $limit_sql";
        $result = mysqli_query($conn, $sql);
        
        if(mysqli_num_rows($result) > 0) {
            while($row = mysqli_fetch_assoc($result)) {
                $img = !empty($row['image']) ? '../uploads/'.$row['image'] : 'https://via.placeholder.com/200';
                ?>
                <div class="col-lg-2 col-md-3 col-6">
                    <a href="../product_detail.php?id=<?php echo $row['id']; ?>" class="text-decoration-none card h-100 product-card">
                        <div style="height: 180px; overflow: hidden; position: relative;">
                            <img src="<?php echo $img; ?>" class="card-img-top w-100 h-100 object-fit-cover">
                            <div class="position-absolute top-0 start-0 bg-danger text-white px-1" style="font-size: 0.6rem; border-bottom-right-radius: 4px;">Mall</div>
                        </div>
                        <div class="card-body p-2">
                            <p class="text-dark mb-1 text-truncate-2 small" style="height: 2.4rem; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;"><?php echo $row['name']; ?></p>
                            <div class="mb-1"><span class="badge border border-danger text-danger bg-white small" style="font-size: 0.6rem;">Mua kèm deal sốc</span></div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-danger"><?php echo number_format($row['price'], 0, ',', '.'); ?>đ</span>
                                <span class="small text-muted" style="font-size: 0.7rem;">Đã bán 10k+</span>
                            </div>
                        </div>
                    </a>
                </div>
                <?php
            }
        } else {
            echo '<div class="col-12 text-center py-5 text-muted bg-white rounded shadow-sm">Shop chưa đăng sản phẩm nào.</div>';
        }
        ?>
    </div>

    <div class="text-center mt-4 pb-5">
        <button id="btn-load-more-shop" class="btn-see-more shadow-sm" onclick="loadMoreShop()">Xem thêm</button>
        <div id="loading-indicator" class="spinner-border text-primary spinner-border-sm mt-2" style="display: none;"></div>
        <p id="no-more-shop" class="text-muted small mt-2" style="display: none;">Đã hiển thị tất cả sản phẩm</p>
    </div>
</div>

<?php include '../footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    let offset = 12; 
    let isLoading = false;
    const storeId = <?php echo $store_id; ?>;

    // Load thêm sản phẩm
    function loadMoreShop() {
        if (isLoading) return;
        isLoading = true;
        $('#btn-load-more-shop').hide();
        $('#loading-indicator').show();

        $.get('shop_load_more.php', { store_id: storeId, offset: offset }, function(data) {
            $('#loading-indicator').hide();
            if (data.trim() === "") {
                $('#no-more-shop').show(); 
            } else {
                $('#shop-product-list').append(data);
                offset += 12; 
                $('#btn-load-more-shop').show();
            }
            isLoading = false;
        });
    }

    // Ajax lấy thông báo
    document.addEventListener("DOMContentLoaded", function() {
        const notifBtn = document.getElementById('notifDropdown');
        if(notifBtn) {
            notifBtn.addEventListener('show.bs.dropdown', function () {
                // Lưu ý: dùng ../ để ra ngoài gọi file
                $.get('../get_notifications.php', function(data) {
                    $('#header-notif-content').html(data);
                });
            });
        }
    });
</script>
<?php if(isset($_SESSION['user_id'])): ?>
    
    <div class="shop-chat-popup shadow-lg" id="shop-chat-popup">
        <div class="chat-header d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2">
                <div class="position-relative">
                    <img src="<?php echo !empty($store['store_logo']) ? '../uploads/'.$store['store_logo'] : 'https://via.placeholder.com/50'; ?>" class="rounded-circle border" width="35" height="35" style="object-fit:cover;">
                    <span class="position-absolute bottom-0 end-0 bg-success border border-white rounded-circle" style="width:8px; height:8px;"></span>
                </div>
                <div>
                    <div class="fw-bold text-white small"><?php echo htmlspecialchars($store['store_name']); ?></div>
                    <div class="text-white-50" style="font-size: 10px;">Thường trả lời trong vài phút</div>
                </div>
            </div>
            <div class="d-flex gap-2">
                <button onclick="toggleShopChat()" class="btn-icon text-white"><i class="bi bi-dash-lg"></i></button>
                <button onclick="toggleShopChat()" class="btn-icon text-white"><i class="bi bi-x-lg"></i></button>
            </div>
        </div>

        <div class="chat-body" id="shop-chat-box">
            <div class="text-center mt-5 text-muted small">
                <div class="spinner-border text-primary spinner-border-sm mb-2"></div>
                <div>Đang tải tin nhắn...</div>
            </div>
        </div>

        <form class="chat-footer d-flex align-items-center gap-2" id="form-shop-chat" autocomplete="off">
            <input type="text" name="outgoing_id" value="<?php echo $_SESSION['user_id']; ?>" hidden>
            <input type="text" name="incoming_id" value="<?php echo $store['user_id']; ?>" hidden>
            
            <i class="bi bi-plus-circle text-muted fs-5" style="cursor: pointer;"></i>
            <div class="input-wrapper flex-grow-1">
                <input type="text" name="message" class="chat-input" placeholder="Nhập tin nhắn..." id="input-shop-msg">
            </div>
            <button class="btn-send-icon"><i class="bi bi-send-fill"></i></button>
        </form>
    </div>

    <style>
        /* CSS Popup Chat (Xanh #00abff) */
        .shop-chat-popup {
            position: fixed; bottom: 0; right: 20px;
            width: 340px; height: 450px;
            background: white; border-radius: 10px 10px 0 0;
            z-index: 10000; display: none; /* Mặc định ẩn */
            flex-direction: column; overflow: hidden;
            border: 1px solid #ddd; font-family: Helvetica, Arial, sans-serif;
            box-shadow: 0 -5px 20px rgba(0,0,0,0.1);
        }

        .chat-header { background: #00abff; padding: 10px 15px; height: 60px; }
        .btn-icon { border: none; background: none; padding: 0 5px; opacity: 0.8; }
        .btn-icon:hover { opacity: 1; }

        .chat-body { flex: 1; padding: 10px; overflow-y: auto; background: #f5f5fa; display: flex; flex-direction: column; gap: 8px; }
        
        /* --- SỬA LỖI HIỂN THỊ TIN NHẮN TẠI ĐÂY --- */
        .shop-chat-popup .chat { display: flex; width: 100%; margin-bottom: 5px; }
        
        /* Đặt max-width vào thẻ bao ngoài (.details) thay vì thẻ p */
        .shop-chat-popup .details { max-width: 80%; } 

        .shop-chat-popup .details p { 
            padding: 8px 12px; 
            font-size: 14px; 
            border-radius: 18px; 
            margin: 0; 
            word-wrap: break-word; 
            line-height: 1.4;
        }
        
        /* Mình gửi (Xanh) - Căn phải */
        .shop-chat-popup .chat.outgoing { justify-content: flex-end; }
        .shop-chat-popup .chat.outgoing .details p { background: #00abff; color: white; border-bottom-right-radius: 2px; }
        
        /* Shop gửi (Trắng) - Căn trái */
        .shop-chat-popup .chat.incoming { justify-content: flex-start; }
        .shop-chat-popup .chat.incoming .details p { background: white; color: #333; border: 1px solid #eee; border-bottom-left-radius: 2px; }

        .chat-footer { padding: 10px; border-top: 1px solid #eee; background: white; }
        .chat-input { width: 100%; border: none; outline: none; font-size: 14px; background: transparent; }
        .input-wrapper { background: #f0f2f5; border-radius: 20px; padding: 6px 12px; }
        .btn-send-icon { border: none; background: none; color: #00abff; font-size: 18px; display: flex; align-items: center; }
    </style>

    <script>
        const shopPopup = document.getElementById('shop-chat-popup');
        const shopMsgBox = document.getElementById('shop-chat-box');
        const shopForm = document.getElementById('form-shop-chat');
        const shopInput = document.getElementById('input-shop-msg');
        let shopInterval = null;

        // Hàm bật/tắt popup
        function toggleShopChat() {
            if (shopPopup.style.display === 'flex') {
                shopPopup.style.display = 'none';
                clearInterval(shopInterval);
            } else {
                shopPopup.style.display = 'flex';
                loadShopChatData(); // Load lần đầu
                shopInterval = setInterval(loadShopChatData, 2000); // Tự động cập nhật mỗi 2s
                setTimeout(() => { shopInput.focus(); scrollToBottom(); }, 100);
            }
        }

        // Gửi tin nhắn
        shopForm.onsubmit = (e) => {
            e.preventDefault();
            if(!shopInput.value.trim()) return;

            let xhr = new XMLHttpRequest();
            xhr.open("POST", "../chat_process.php", true); 
            xhr.onload = ()=>{
                if(xhr.readyState === XMLHttpRequest.DONE && xhr.status === 200){
                    shopInput.value = "";
                    loadShopChatData(); // Load lại ngay
                }
            }
            let formData = new FormData(shopForm);
            xhr.send(formData);
        }

        // Tải tin nhắn (Có fix tự động cuộn)
        function loadShopChatData() {
            let xhr = new XMLHttpRequest();
            xhr.open("POST", "../chat_process.php", true);
            xhr.onload = ()=>{
                if(xhr.readyState === XMLHttpRequest.DONE && xhr.status === 200){
                    // Chỉ cập nhật và cuộn nếu nội dung thay đổi
                    if(shopMsgBox.innerHTML !== xhr.response) {
                        shopMsgBox.innerHTML = xhr.response;
                        scrollToBottom(); // <--- QUAN TRỌNG: Tự cuộn xuống đáy khi có tin mới
                    }
                }
            }
            let formData = new FormData();
            formData.append('outgoing_id', '<?php echo $_SESSION['user_id']; ?>');
            formData.append('incoming_id', '<?php echo $store['user_id']; ?>');
            formData.append('get_chat', 'true');
            xhr.send(formData);
        }

        // Hàm cuộn xuống dưới cùng
        function scrollToBottom() {
            shopMsgBox.scrollTop = shopMsgBox.scrollHeight;
        }
        


        function saveShopVoucher(btn, code) {
    <?php if(!isset($_SESSION['user_id'])): ?>
        window.location.href = '../auth/login.php';
        return;
    <?php endif; ?>

    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
    btn.disabled = true;

    $.post('../buyer/save_voucher.php', { code: code }, function(response) {
        if (response.status === 'success' || response.status === 'exists') {
            btn.className = "btn btn-sm btn-secondary disabled";
            btn.innerHTML = "Đã lưu";
        } else {
            alert(response.message || "Lỗi khi lưu mã");
            btn.innerHTML = "Lưu";
            btn.disabled = false;
        }
    }, 'json').fail(function() {
        alert("Lỗi kết nối máy chủ");
        btn.innerHTML = "Lưu";
        btn.disabled = false;
    });
}
    </script>
<?php endif; ?>
</body>
</html>