<?php 
session_start();
// Lưu ý: Không cần include db.php hay logic đếm thông báo ở đây nữa
// vì file header.php sẽ tự động thực hiện việc đó.
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JETBEE - Mua sắm online tiện lợi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <style>
        :root { 
            --tiki-blue: #00abff; 
            --shopee-bg: #f5f5fa;
        }

        body { 
            background-color: var(--shopee-bg); 
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
        }

        /* Container chính */
        .main-container {
            max-width: 1200px;
            margin: 0 auto;
            padding-top: 20px;
        }

        /* Banner & Category */
        #bannerCarousel, .category-section {
            background: white;
            border-radius: 4px;
            overflow: hidden;
        }

        /* Tiêu đề section */
        .suggestion-header {
            background: white;
            padding: 15px 20px;
            border-bottom: 4px solid var(--tiki-blue);
            margin-bottom: 10px;
            position: sticky;
            top: 70px; /* Dính khi cuộn */
            z-index: 90;
            border-radius: 4px 4px 0 0;
        }

        /* Card Sản phẩm */
        .product-card { 
            background: white;
            transition: transform 0.2s, box-shadow 0.2s; 
            border: 1px solid transparent; 
            border-radius: 2px;
        }
        .product-card:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 2px 12px rgba(0,0,0,0.1); 
            border: 1px solid var(--tiki-blue); 
            z-index: 1;
        }

        /* Nút Xem Thêm */
        .btn-see-more {
            background: white;
            color: #555;
            border: 1px solid #ddd;
            padding: 10px 60px;
            font-size: 1rem;
            transition: all 0.3s;
            border-radius: 4px;
        }
        .btn-see-more:hover {
            background: #f8f9fa;
            color: var(--tiki-blue);
            border-color: var(--tiki-blue);
        }

        /* Style cho danh mục */
        .category-item { text-align: center; text-decoration: none; color: #333; display: block; padding: 5px; }
        .category-img-wrapper { 
            width: 50px; height: 50px; margin: 0 auto 5px; border-radius: 50%; background: #f8f9fa; 
            display: flex; align-items: center; justify-content: center; border: 1px solid #eee; transition: 0.3s; 
        }
        .category-item:hover .category-img-wrapper { border-color: var(--tiki-blue); transform: scale(1.05); }
        .category-img-wrapper img { width: 60%; height: 60%; object-fit: contain; }
        .category-name { font-size: 0.75rem; font-weight: 500; height: 2.4em; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
        
        /* Style Slider */
        .swiper-button-next, .swiper-button-prev { width: 35px; height: 35px; background: white; border-radius: 50%; box-shadow: 0 2px 8px rgba(0,0,0,0.1); color: #333; }
        .swiper-button-next:after, .swiper-button-prev:after { font-size: 14px; font-weight: bold; }
        .carousel-control-prev, .carousel-control-next { width: 5%; }
    </style>
</head>
<body>

<?php include 'header.php'; ?>

<div class="container main-container">
    
    <div id="bannerCarousel" class="carousel slide shadow-sm mb-3" data-bs-ride="carousel" data-bs-interval="3000">
        <div class="carousel-indicators">
            <button type="button" data-bs-target="#bannerCarousel" data-bs-slide-to="0" class="active"></button>
            <button type="button" data-bs-target="#bannerCarousel" data-bs-slide-to="1"></button>
            <button type="button" data-bs-target="#bannerCarousel" data-bs-slide-to="2"></button>
            <button type="button" data-bs-target="#bannerCarousel" data-bs-slide-to="3"></button>
        </div>
        <div class="carousel-inner">
            <div class="carousel-item"><img src="uploads/banner3.png" class="d-block w-100" alt="Banner 2"></div>
            <div class="carousel-item"><img src="uploads/banner.png" class="d-block w-100" alt="Banner 3"></div>
            <div class="carousel-item active"><img src="uploads/banner5.png" class="d-block w-100" alt="Banner 4"></div>
            <div class="carousel-item "><img src="uploads/banner4.png" class="d-block w-100" alt="Banner 1"></div>
            
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#bannerCarousel" data-bs-slide="prev"><span class="carousel-control-prev-icon"></span></button>
        <button class="carousel-control-next" type="button" data-bs-target="#bannerCarousel" data-bs-slide="next"><span class="carousel-control-next-icon"></span></button>
    </div>

    <div class="category-section shadow-sm mb-4">
        <h6 class="fw-bold mb-3 text-muted text-uppercase small" style="padding: 15px 15px 0;">Danh Mục</h6>
        <div class="swiper swiper-category p-3 pt-0">
            <div class="swiper-wrapper">
                <div class="swiper-slide">
                    <a href="index.php" class="category-item <?php echo !isset($_GET['cat']) ? 'text-info fw-bold' : ''; ?>">
                        <div class="category-img-wrapper"><img src="uploads/logo.png" alt="Tất cả"></div>
                        <div class="category-name">Tất cả</div>
                    </a>
                </div>
                <?php
                // Header đã include db.php nên biến $conn đã có sẵn để dùng
                $cat_res = mysqli_query($conn, "SELECT * FROM categories");
                while($cat = mysqli_fetch_assoc($cat_res)){
                    $active = (isset($_GET['cat']) && $_GET['cat'] == $cat['id']) ? 'text-info fw-bold' : '';
                    $icon = !empty($cat['category_icon']) ? 'uploads/'.$cat['category_icon'] : 'uploads/logo.png';
                    echo '<div class="swiper-slide">
                            <a href="#" class="category-item '.$active.'" onclick="filterCategory(event, '.$cat['id'].')">
                                <div class="category-img-wrapper"><img src="'.$icon.'" alt="'.$cat['category_name'].'"></div>
                                <div class="category-name">'.$cat['category_name'].'</div>
                            </a>
                        </div>';
                }
                ?>
            </div>
            <div class="swiper-button-next"></div>
            <div class="swiper-button-prev"></div>
        </div>
    </div>

<div class="bg-white rounded shadow-sm mb-4 p-3 position-relative">
        <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
            <h5 class="fw-bold m-0" style="color: var(--tiki-blue);">
                <i class="bi bi-ticket-perforated-fill me-2"></i> MÃ GIẢM GIÁ HOT
            </h5>
            <a href="all_vouchers.php" class="text-decoration-none small fw-bold hover-link" style="color: var(--tiki-blue);">
                Xem tất cả <i class="bi bi-chevron-right"></i>
            </a>
        </div>
        
        <div class="swiper swiper-voucher" style="padding: 5px;">
            <div class="swiper-wrapper">
                <?php
                // SỬA: Dùng LEFT JOIN để lấy cả voucher Admin (store_id=0)
                $v_sql = "SELECT v.*, s.store_name, c.category_name as cat_name 
                          FROM vouchers v
                          LEFT JOIN stores s ON v.store_id = s.id
                          LEFT JOIN categories c ON v.category_id = c.id
                          WHERE v.expiry_date >= CURDATE() 
                          AND v.used_count < v.usage_limit 
                          ORDER BY v.discount_value DESC LIMIT 6";
                
                $v_res = mysqli_query($conn, $v_sql);
                
                if($v_res && mysqli_num_rows($v_res) > 0): 
                    while($vc = mysqli_fetch_assoc($v_res)):
                        // Check đã lưu
                        $is_saved = false;
                        if(isset($_SESSION['user_id'])) {
                            $uid_check = $_SESSION['user_id']; $vid_check = $vc['id'];
                            $check_save = mysqli_query($conn, "SELECT id FROM user_vouchers WHERE user_id='$uid_check' AND voucher_id='$vid_check'");
                            if(mysqli_num_rows($check_save) > 0) $is_saved = true;
                        }
                        
                        // Xử lý tên Shop (Nếu là Admin thì hiện JETBEE)
                        $store_name = ($vc['store_id'] == 0) ? "JETBEE VOUCHER" : $vc['store_name'];
                        
                        $desc = "Giảm " . number_format($vc['discount_value']) . "đ đơn từ " . number_format($vc['min_order_value']);
                ?>
                <div class="swiper-slide">
                    <div class="voucher-ticket-home shadow-sm"
                         onclick="showVoucherDetail('<?php echo $vc['code']; ?>', '<?php echo $vc['discount_value']; ?>', '<?php echo $vc['min_order_value']; ?>', '<?php echo $vc['expiry_date']; ?>', '<?php echo htmlspecialchars($store_name); ?>', '<?php echo htmlspecialchars($desc); ?>')">
                        
                        <div class="ticket-left">
                            <div class="shop-icon"><i class="bi bi-shop"></i></div>
                            <div class="shop-name text-truncate"><?php echo htmlspecialchars($store_name); ?></div>
                        </div>
                        
                        <div class="ticket-right">
                            <div class="d-flex flex-column h-100 justify-content-center">
                                <div class="discount-text" style="color: var(--tiki-blue);">Giảm <?php echo number_format($vc['discount_value']/1000); ?>k</div>
                                <div class="min-order text-muted">Đơn từ <?php echo number_format($vc['min_order_value']/1000); ?>k</div>
                                <div class="expiry text-muted">HSD: <?php echo date('d/m', strtotime($vc['expiry_date'])); ?></div>
                                
                                <div class="mt-2" onclick="event.stopPropagation();">
                                    <?php if($is_saved): ?>
                                        <button class="btn btn-secondary btn-sm w-100 disabled py-0" style="font-size: 11px;">Đã Lưu</button>
                                    <?php else: ?>
                                        <button class="btn btn-sm w-100 py-0 fw-bold btn-save-voucher text-white" 
                                                style="font-size: 11px; background-color: var(--tiki-blue); border: none;"
                                                onclick="saveVoucherIndex(this, '<?php echo $vc['code']; ?>')">Lưu</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="punch-hole-top"></div>
                        <div class="punch-hole-bottom"></div>
                    </div>
                </div>
                <?php endwhile; else: ?>
                    <div class="col-12 text-center text-muted small py-3">Hiện chưa có mã giảm giá nào hot.</div>
                <?php endif; ?>
            </div>
            
            <div class="swiper-button-next small-nav" style="color: var(--tiki-blue);"></div>
            <div class="swiper-button-prev small-nav" style="color: var(--tiki-blue);"></div>
        </div>
    </div>
    
    <style>
        /* Thu nhỏ nút điều hướng Swiper */
        .swiper-button-next.small-nav, .swiper-button-prev.small-nav {
            width: 25px; height: 25px;
            background: rgba(255,255,255,0.9);
            border-radius: 50%;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        .swiper-button-next.small-nav:after, .swiper-button-prev.small-nav:after {
            font-size: 12px; font-weight: bold;
        }
    </style>

    
    <div class="suggestion-header shadow-sm d-flex justify-content-between align-items-center rounded">
        <h5 class="fw-bold mb-0 text-danger text-uppercase">Gợi ý hôm nay</h5>
        <div class="dropdown">
            <button class="btn btn-outline-secondary dropdown-toggle btn-sm shadow-sm" type="button" data-bs-toggle="dropdown">
                <i class="bi bi-filter-left me-1"></i> Sắp xếp
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                <li><a class="dropdown-item" href="#" onclick="filterSort(event, 'newest')">Mới nhất</a></li>
                <li><a class="dropdown-item" href="#" onclick="filterSort(event, 'price_asc')">Giá: Thấp đến Cao</a></li>
                <li><a class="dropdown-item" href="#" onclick="filterSort(event, 'price_desc')">Giá: Cao đến Thấp</a></li>
                <li><a class="dropdown-item" href="#" onclick="filterSort(event, 'sales')">Bán chạy nhất</a></li>
            </ul>
        </div>
    </div>
    
    <div class="row g-2 mb-4" id="product-list">
        <?php
        $where = "WHERE 1=1"; 
        if(isset($_GET['cat']) && !empty($_GET['cat'])) { $where .= " AND category_id = " . intval($_GET['cat']); }
        if(isset($_GET['search']) && !empty($_GET['search'])) { $where .= " AND name LIKE '%".mysqli_real_escape_string($conn, $_GET['search'])."%'"; }
        
        $limit = 18; 
        $sql = "SELECT * FROM products $where ORDER BY RAND() LIMIT $limit";
        $result = mysqli_query($conn, $sql);

        if(mysqli_num_rows($result) > 0) {
            while($row = mysqli_fetch_assoc($result)) {
                $img = (!empty($row['image']) && file_exists('uploads/'.$row['image'])) ? 'uploads/'.$row['image'] : 'https://via.placeholder.com/200';
                ?>
                <div class="col-lg-2 col-md-3 col-6"> 
                    <div class="card h-100 product-card">
                        <a href="product_detail.php?id=<?php echo $row['id']; ?>" class="text-decoration-none text-dark">
                            <div style="height: 180px; overflow: hidden; position: relative;">
                                <img src="<?php echo $img; ?>" class="card-img-top w-100 h-100 object-fit-cover">
                                <?php if($row['stock_quantity'] == 0): ?>
                                    <div class="position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center bg-dark bg-opacity-50 text-white fw-bold">HẾT HÀNG</div>
                                <?php endif; ?>
                            </div>
                            <div class="card-body p-2">
                                <p class="card-title mb-1 text-truncate-2 small" style="height: 2.4rem; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;"><?php echo $row['name']; ?></p>
                                <div class="d-flex justify-content-between align-items-center mt-2">
                                    <span class="text-danger fw-bold"><?php echo number_format($row['price'], 0, ',', '.'); ?>đ</span>
                                    <span class="small text-muted" style="font-size: 0.7rem;">Đã bán <?php echo rand(10, 10000); ?></span>
                                </div>
                            </div>
                        </a>
                    </div>
                </div>
                <?php
            }
        } else {
            echo '<div class="col-12 text-center py-5 text-muted">Không tìm thấy sản phẩm nào.</div>';
        }
        ?>
    </div> 

    <div class="text-center mb-5">
        <button id="btn-load-more" class="btn-see-more shadow-sm" onclick="loadMore()">
            Xem thêm
        </button>
        <div id="load-more-indicator" class="spinner-border text-info spinner-border-sm mt-2" style="display: none;"></div>
        <p id="no-more-text" class="text-muted small mt-2" style="display: none;">Đã hiển thị tất cả sản phẩm</p>
    </div>

</div> 

<?php include 'footer.php'; ?>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>

<script>
    // Slider Danh mục
    const swiper = new Swiper('.swiper-category', {
        slidesPerView: 4, grid: { rows: 2, fill: 'row' }, spaceBetween: 10,
        navigation: { nextEl: '.swiper-button-next', prevEl: '.swiper-button-prev' },
        breakpoints: {
            768: { slidesPerView: 7, grid: { rows: 2 } },
            1024: { slidesPerView: 10, grid: { rows: 2 } }
        }
    });

    let offset = 18;
    let currentSort = '';
    let isLoading = false;

    // Hàm tải thêm sản phẩm
    function loadMore() {
        if (isLoading) return;
        isLoading = true;
        $('#btn-load-more').hide();
        $('#load-more-indicator').show();

        const urlParams = new URLSearchParams(window.location.search);
        let catId = urlParams.get('cat') || 0;

        $.get('load_more.php', {
            offset: offset,
            cat: catId,
            sort: currentSort,
            search: '<?php echo $_GET['search'] ?? ""; ?>'
        }, function(data) {
            $('#load-more-indicator').hide();
            if (data.trim() === "" || data.includes("Không tìm thấy")) {
                $('#no-more-text').show();
            } else {
                $('#product-list').append(data);
                offset += 18;
                $('#btn-load-more').show();
            }
            isLoading = false;
        });
    }

    // Hàm lọc danh mục (cần header.php cho jQuery)
    function filterCategory(event, catId) {
        event.preventDefault();
        $('.category-item').removeClass('text-info fw-bold');
        $(event.currentTarget).addClass('text-info fw-bold');
        $('#product-list').html('<div class="col-12 text-center py-5"><div class="spinner-border text-info"></div></div>');
        
        offset = 0;
        $('#btn-load-more').hide();
        $('#no-more-text').hide();

        const url = new URL(window.location);
        url.searchParams.set('cat', catId);
        window.history.pushState({}, '', url);

        $.get('load_more.php', {
            offset: 0,
            cat: catId,
            sort: currentSort,
            search: '<?php echo $_GET['search'] ?? ""; ?>'
        }, function(data) {
            $('#product-list').html(data);
            offset = 18;
            $('#btn-load-more').show();
        });
    }

    // Hàm sắp xếp
    function filterSort(event, sortType) {
        event.preventDefault();
        currentSort = sortType;
        let sortText = $(event.target).text();
        $('.dropdown-toggle').html('<i class="bi bi-filter-left me-1"></i> ' + sortText);

        $('#product-list').html('<div class="col-12 text-center py-5"><div class="spinner-border text-info"></div></div>');
        
        offset = 0;
        const urlParams = new URLSearchParams(window.location.search);
        let catId = urlParams.get('cat') || 0;

        $.get('load_more.php', {
            offset: 0,
            cat: catId,
            sort: currentSort,
            search: '<?php echo $_GET['search'] ?? ""; ?>'
        }, function(data) {
            $('#product-list').html(data);
            offset = 18;
            $('#btn-load-more').show();
        });
    }

    // (Đã xóa đoạn script thông báo cũ vì header.php đã xử lý)
</script>
<?php include 'seller_chat_widget.php'; ?>




<div class="modal fade" id="voucherDetailModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 text-white" style="background: linear-gradient(135deg, #00abff, #0083c2);">
                <h5 class="modal-title fw-bold"><i class="bi bi-ticket-perforated-fill me-2"></i> Chi Tiết Voucher</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            
            <div class="modal-body text-center p-4">
                <div class="bg-light p-3 rounded mb-3 border border-dashed" style="border-color: var(--tiki-blue) !important; border-style: dashed;">
                    <h2 class="fw-bold mb-0" id="v_amount" style="color: var(--tiki-blue);"></h2>
                    <p class="text-muted small mb-0">Giảm giá trực tiếp</p>
                </div>

                <h5 class="fw-bold" id="v_store"></h5>
                <p class="text-muted mb-3" id="v_desc"></p>
                
                <div class="d-flex justify-content-between align-items-center bg-white border rounded p-2 mb-3">
                    <span class="text-muted small">Mã Code:</span>
                    <span class="fw-bold fs-5" id="v_code" style="color: var(--tiki-blue);"></span>
                </div>

                <div class="d-flex justify-content-between small text-muted">
                    <span>Đơn tối thiểu:</span>
                    <span class="fw-bold text-dark" id="v_min"></span>
                </div>
                <div class="d-flex justify-content-between small text-muted mb-3">
                    <span>Hạn sử dụng:</span>
                    <span class="fw-bold text-dark" id="v_expiry"></span>
                </div>

                <button class="btn w-100 fw-bold text-white shadow-sm" 
                        style="background-color: var(--tiki-blue); border: none;" 
                        data-bs-dismiss="modal">Đã Hiểu</button>
            </div>
        </div>
    </div>
</div>

<script>
    // Hàm hiển thị Modal chi tiết
    function showVoucherDetail(code, discount, min, expiry, store, desc) {
        // Format tiền tệ
        let discountFmt = new Intl.NumberFormat('vi-VN').format(discount) + 'đ';
        let minFmt = new Intl.NumberFormat('vi-VN').format(min) + 'đ';
        
        // Gán dữ liệu vào Modal
        document.getElementById('v_code').innerText = code;
        document.getElementById('v_amount').innerText = discountFmt;
        document.getElementById('v_min').innerText = minFmt;
        document.getElementById('v_expiry').innerText = expiry;
        document.getElementById('v_store').innerText = store;
        document.getElementById('v_desc').innerText = desc;

        // Hiện Modal
        var myModal = new bootstrap.Modal(document.getElementById('voucherDetailModal'));
        myModal.show();
    }
const swiperVoucher = new Swiper('.swiper-voucher', {
        slidesPerView: 1.2, // Mobile thấy 1 cái rưỡi
        spaceBetween: 10,   // Khoảng cách giữa các thẻ
        navigation: {
            nextEl: '.swiper-button-next',
            prevEl: '.swiper-button-prev',
        },
        breakpoints: {
            576: { slidesPerView: 2, spaceBetween: 15 },
            768: { slidesPerView: 3, spaceBetween: 15 }, // Tablet hiện 3
            1024: { slidesPerView: 4, spaceBetween: 20 } // PC hiện 4
        }
    });
    // Hàm xử lý khi bấm nút LƯU
    function saveVoucherIndex(btn, code) {
        // 1. Hiệu ứng khi bấm (đổi chữ đang xử lý)
        let originalText = btn.innerText;
        btn.innerText = "Đang lưu...";
        btn.disabled = true; // Khóa nút lại để không bấm liên tục

        // 2. Gọi AJAX gửi yêu cầu lưu
        $.post('buyer/save_voucher.php', { code: code }, function(response) {
            
            if (response.status === 'success') {
                // Thành công: Đổi nút thành màu xám "Đã Lưu"
                btn.innerText = "Đã Lưu";
                // Xóa style màu xanh cũ đi
                btn.style.background = '#6c757d'; 
                btn.style.color = '#fff';
                btn.style.cursor = 'not-allowed';
                // alert("✅ Đã lưu mã giảm giá vào ví của bạn!");
                
            } else if (response.status === 'login_required') {
                // Chưa đăng nhập
                alert("⚠️ Bạn cần đăng nhập để lưu mã!");
                window.location.href = 'auth/login.php';
                
            } else if (response.status === 'exists') {
                // Đã lưu rồi
                btn.innerText = "Đã Lưu";
                btn.style.background = '#6c757d';
                btn.style.color = '#fff';
                // alert("ℹ️ Bạn đã lưu mã này rồi!");
                
            } else {
                // Lỗi khác
                alert("❌ " + response.message);
                btn.innerText = originalText; // Trả lại chữ cũ
                btn.disabled = false; // Mở lại nút
            }
            
        }, 'json').fail(function() {
            // Lỗi mạng
            // alert("Lỗi kết nối! Vui lòng thử lại.");
            btn.innerText = originalText;
            btn.disabled = false;
        });
    }

    // --- KẾT THÚC ĐOẠN CODE BỔ SUNG ---
</script>

<style>
    .hover-link:hover { text-decoration: underline !important; color: #00abff !important; }
    .border-dashed { border-style: dashed !important; }
</style>
  <!-- Voucher Ticket Styles  -->
<style>
    /* CSS VOUCHER JETBEE BLUE */
    .voucher-ticket-home {
        display: flex; height: 100px; background: #fff; border: 1px solid #e8e8e8; border-radius: 4px; position: relative; overflow: hidden; transition: 0.2s; cursor: pointer;
    }
    /* Hover viền xanh */
    .voucher-ticket-home:hover { border-color: var(--tiki-blue); transform: translateY(-2px); box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
    
    /* Phần bên trái: Gradient Xanh JetBee */
    .ticket-left {
        width: 35%; 
        background: linear-gradient(135deg, #00abff, #00abff); /* XANH DƯƠNG */
        color: white;
        display: flex; flex-direction: column; align-items: center; justify-content: center;
        border-right: 2px dashed #e8e8e8; padding: 5px;
    }
    .shop-icon { font-size: 1.2rem; margin-bottom: 2px; }
    .shop-name { font-size: 0.65rem; width: 100%; text-align: center; }
    
    .ticket-right { width: 65%; padding: 8px 10px; font-size: 0.8rem; }
    /* Màu chữ giảm giá: Xanh */
    .discount-text { font-weight: bold; font-size: 0.95rem; line-height: 1.2; color: var(--tiki-blue); }
    .min-order { font-size: 0.7rem; }
    .expiry { font-size: 0.65rem; }
    
    /* Lỗ đục màu trắng */
    .punch-hole-top, .punch-hole-bottom {
        position: absolute; left: 35%; width: 12px; height: 12px; 
        background: #ffffff; 
        border-radius: 50%; transform: translateX(-50%); border: 1px solid #e8e8e8; z-index: 10;
    }
    .punch-hole-top { top: -7px; border-bottom-color: transparent; }
    .punch-hole-bottom { bottom: -7px; border-top-color: transparent; }

    /* Nút next/prev nhỏ */
    .swiper-button-next.small-nav, .swiper-button-prev.small-nav {
        width: 25px; height: 25px; background: rgba(255,255,255,0.9); border-radius: 50%; box-shadow: 0 2px 5px rgba(0,0,0,0.2);
    }
    .swiper-button-next.small-nav:after, .swiper-button-prev.small-nav:after { font-size: 10px; font-weight: bold; }
</style>
</body>
</html>