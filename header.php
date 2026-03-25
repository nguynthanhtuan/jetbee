<?php
// Kiểm tra session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kết nối DB
if (file_exists('config/db.php')) {
    include_once 'config/db.php';
} elseif (file_exists('../config/db.php')) {
    include_once '../config/db.php';
}

// --- LOGIC 1: ĐẾM THÔNG BÁO HỆ THỐNG ---
$total_notif = 0;
if (isset($_SESSION['user_id'])) {
    $uid = $_SESSION['user_id'];
    $q_notif = mysqli_query($conn, "SELECT COUNT(*) as total FROM notifications WHERE user_id = $uid AND is_read = 0");
    if ($q_notif) {
        $total_notif = mysqli_fetch_assoc($q_notif)['total'];
    }
}

// --- LOGIC 2: ĐẾM GIỎ HÀNG ---
$cart_count = 0;
$uid_cart = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'guest';
if (!empty($_SESSION['cart'][$uid_cart])) {
    foreach ($_SESSION['cart'][$uid_cart] as $item) {
        $cart_count += $item['quantity'];
    }
}

// Đường dẫn gốc
$base_url = '/shopee_project/'; 
?>

<style>
    :root { --jb-blue: #00abff; }
    .navbar-custom { background: linear-gradient(-180deg, #00abff, #0099e6); padding: 10px 0; }
    
    /* Search Bar */
    .search-wrapper { background: white; border-radius: 50px; padding: 3px; display: flex; align-items: center; width: 100%; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
    .search-input { border: none; flex-grow: 1; padding: 8px 20px; outline: none; background: transparent; border-radius: 50px 0 0 50px; }
    .search-btn { background: var(--jb-blue); color: white; border: none; padding: 8px 25px; border-radius: 50px; margin-right: 2px; transition: 0.2s; }
    .search-btn:hover { background: #0088cc; }
    
    /* Icons */
    .icon-wrapper { position: relative; cursor: pointer; color: white; margin-left: 20px; font-size: 1.4rem; }
    .icon-wrapper:hover { color: #f0f0f0; }
    .custom-badge { position: absolute; top: -5px; right: -8px; background-color: #ff424f; color: white; border: 2px solid white; border-radius: 10px; font-size: 0.7rem; font-weight: bold; padding: 1px 5px; min-width: 18px; text-align: center; }

    /* Avatar Badge (Chấm đỏ tin nhắn) */
    .avatar-badge {
        position: absolute;
        width: 12px; height: 12px;
        background-color: #ff424f;
        border: 2px solid #fff;
        border-radius: 50%;
        top: 0; left: 22px; /* Căn chỉnh đè lên góc phải avatar */
        z-index: 10;
        display: none; /* Mặc định ẩn */
    }

    /* Rung chuông */
    @keyframes bell-ring { 0% { transform: rotate(0); } 10% { transform: rotate(30deg); } 30% { transform: rotate(-28deg); } 50% { transform: rotate(34deg); } 70% { transform: rotate(-32deg); } 90% { transform: rotate(30deg); } 100% { transform: rotate(0); } }
    .bell-active i { animation: bell-ring 2s ease-in-out infinite; display: inline-block; transform-origin: top center; }
</style>

<nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold fs-3 d-flex align-items-center me-4" href="<?php echo $base_url; ?>index.php">
            <i class="bi bi-bag-heart-fill me-2"></i>JETBEE
        </a>

        <form class="d-flex flex-grow-1 mx-4" action="<?php echo $base_url; ?>index.php" method="GET">
            <div class="search-wrapper">
                <input class="search-input" type="search" name="search" placeholder="Săn sale hàng hiệu..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                <button class="search-btn" type="submit"><i class="bi bi-search"></i></button>
            </div>
        </form>

        <div class="d-flex align-items-center">
            <div class="dropdown">
                <a href="#" class="icon-wrapper <?php echo ($total_notif > 0) ? 'bell-active' : ''; ?>" id="notifDropdown" data-bs-toggle="dropdown">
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

            <a href="<?php echo $base_url; ?>cart.php" class="icon-wrapper">
                <i class="bi bi-cart3"></i>
                <?php if($cart_count > 0): ?>
                    <span class="custom-badge"><?php echo $cart_count; ?></span>
                <?php endif; ?>
            </a>

            <?php if(isset($_SESSION['username'])): ?>
                <div class="dropdown ms-3 position-relative">
                    <a class="text-white text-decoration-none dropdown-toggle fw-bold d-flex align-items-center" href="#" data-bs-toggle="dropdown" style="position: relative;">
                        <span id="header-msg-dot" class="avatar-badge"></span>
                        
                        <?php 
                            // Mặc định là ảnh chữ cái
                            $avatar_src = "https://ui-avatars.com/api/?name=" . $_SESSION['username'] . "&background=random";
                            
                            // Nếu có avatar trong session và file đó tồn tại thì dùng
                            if (isset($_SESSION['avatar']) && !empty($_SESSION['avatar'])) {
                                // Kiểm tra đường dẫn tương đối để hiển thị đúng dù ở thư mục con
                                $img_path = 'uploads/' . $_SESSION['avatar'];
                                
                                // Xử lý đường dẫn nếu đang ở thư mục con (admin/seller/buyer)
                                // Nếu file hiện tại nằm trong thư mục con, phải thêm ../ vào trước
                                if (file_exists('uploads/' . $_SESSION['avatar'])) {
                                     $avatar_src = 'uploads/' . $_SESSION['avatar'];
                                } elseif (file_exists('../uploads/' . $_SESSION['avatar'])) {
                                     $avatar_src = '../uploads/' . $_SESSION['avatar'];
                                }
                            }
                        ?>
                        
                        <img src="<?php echo $avatar_src; ?>" class="rounded-circle border border-white" width="30" height="30" style="object-fit: cover;">
                        <span class="ms-1"><?php echo $_SESSION['username']; ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                            <li>
                                <a class="dropdown-item py-2 fw-bold" href="<?php echo $base_url; ?>admin/dashboard.php" style="color: #00abff;">
                                    <i class="bi bi-shield-lock-fill me-2"></i> Quản trị Admin
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                        <?php endif; ?>
                        
                        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'seller'): ?>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item fw-bold text-primary" href="<?php echo $base_url; ?>seller/dashboard.php">
                                    <i class="bi bi-shop me-1"></i> Kênh người bán
                                </a>
                            </li>
                        <?php endif; ?>
                        <li>
                            <a class="dropdown-item py-2" href="<?php echo $base_url; ?>profile.php">
                                <i class="bi bi-person-circle me-2 text-primary"></i> Hồ sơ cá nhân
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item py-2" href="<?php echo $base_url; ?>buyer/my_vouchers.php">
                                <i class="bi bi-ticket-perforated me-2 text-success"></i> Voucher của tôi
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item py-2" href="<?php echo $base_url; ?>buyer/my_orders.php">
                                <i class="bi bi-bag-check me-2 text-info"></i> Đơn hàng của bạn
                            </a>
                        </li>
                    <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item py-2 text-danger" href="<?php echo $base_url; ?>auth/logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i> Đăng xuất
                            </a>
                        </li>
                    </ul>
                </div>
            <?php else: ?>
                <div class="ms-4 d-flex gap-2 text-white small fw-bold">
                    <a href="<?php echo $base_url; ?>auth/register.php" class="text-white text-decoration-none">Đăng ký</a>
                    <span>|</span>
                    <a href="<?php echo $base_url; ?>auth/login.php" class="text-white text-decoration-none">Đăng nhập</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</nav>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const notifBtn = document.getElementById('notifDropdown');
        const notifContent = document.getElementById('header-notif-content');
        let notifBadge = notifBtn ? notifBtn.querySelector('.custom-badge') : null;

        if(notifBtn) {
            notifBtn.addEventListener('show.bs.dropdown', function () {
                // 1. Khi bấm vào: Tắt rung
                notifBtn.classList.remove('bell-active');
                
                // --- QUAN TRỌNG: ĐÃ XÓA DÒNG mark_all_read.php Ở ĐÂY ---
                // Để tin chưa đọc vẫn hiện màu xanh, tin nào click vào rồi mới đổi màu.

                // 2. Tải nội dung
                $.get('<?php echo $base_url; ?>get_notifications.php?t=' + new Date().getTime(), function(data) {
                    $(notifContent).html(data);
                });
            });
        }

        // --- TỰ ĐỘNG CẬP NHẬT (REAL-TIME) ---
        setInterval(function() {
            $.get('<?php echo $base_url; ?>api_check_notif.php?t=' + new Date().getTime(), function(data) {
                let count = parseInt(data);

                if (!notifBadge && notifBtn) {
                    notifBadge = notifBtn.querySelector('.custom-badge');
                }

                if (count > 0) {
                    // CÓ THÔNG BÁO
                    if (notifBadge) {
                        notifBadge.innerText = count > 99 ? '99+' : count;
                        notifBadge.style.display = 'inline-block';
                    } else {
                        if(notifBtn) {
                            let newBadge = document.createElement('span');
                            newBadge.className = 'custom-badge notif-count';
                            newBadge.innerText = count;
                            notifBtn.appendChild(newBadge);
                            notifBadge = newBadge; 
                        }
                    }
                    
                    if (!notifBtn.classList.contains('show')) {
                        notifBtn.classList.add('bell-active');
                    }
                } else {
                    // KHÔNG CÓ
                    if (notifBadge) notifBadge.style.display = 'none';
                    if (notifBtn) notifBtn.classList.remove('bell-active');
                }
            });
        }, 1000); 
    });
</script>