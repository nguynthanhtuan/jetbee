<?php 
session_start();
include 'config/db.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Kho Mã Giảm Giá | JETBEE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root { --tiki-blue: #00abff; }
        body { background: #f5f5fa; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; }
        
        /* Gradient Xanh cho khối bên trái */
        .bg-jetbee-gradient {
            background: linear-gradient(135deg, #00abff, #0083c2);
        }
        
        /* Màu chữ Xanh */
        .text-jetbee { color: var(--tiki-blue) !important; }
        
        /* Nút bấm Xanh */
        .btn-jetbee {
            background-color: var(--tiki-blue);
            color: white;
            border: none;
            transition: 0.2s;
        }
        .btn-jetbee:hover {
            background-color: #0094de;
            color: white;
            box-shadow: 0 4px 6px rgba(0,171,255, 0.3);
        }
        .btn-jetbee.disabled {
            background-color: #6c757d;
            border-color: #6c757d;
            opacity: 0.65;
        }

        /* Card hiệu ứng */
        .voucher-card-item {
            transition: transform 0.2s;
            border: 1px solid #e0e0e0;
        }
        .voucher-card-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            border-color: var(--tiki-blue);
        }
    </style>
</head>
<body>

<?php include 'header.php'; ?>

<div class="container py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none text-muted">Trang chủ</a></li>
            <li class="breadcrumb-item active" aria-current="page">Tất cả Voucher</li>
        </ol>
    </nav>

    <h4 class="fw-bold mb-4 text-jetbee"><i class="bi bi-ticket-perforated-fill"></i> TỔNG HỢP MÃ GIẢM GIÁ</h4>

    <div class="row g-3">
        <?php
        $sql = "SELECT v.*, s.store_name, c.category_name as cat_name 
                FROM vouchers v
                LEFT JOIN stores s ON v.store_id = s.id
                LEFT JOIN categories c ON v.category_id = c.id
                WHERE v.expiry_date >= CURDATE() AND v.used_count < v.usage_limit
                ORDER BY v.discount_value DESC";
        
        $res = mysqli_query($conn, $sql);

        if($res && mysqli_num_rows($res) > 0):
            while($vc = mysqli_fetch_assoc($res)):
                // Kiểm tra đã lưu
                $btn_text = "Lưu ngay";
                $btn_cls = "btn-jetbee"; // Class nút xanh
                $disabled = "";
                
                if(isset($_SESSION['user_id'])) {
                    $uid = $_SESSION['user_id']; $vid = $vc['id'];
                    $chk = mysqli_query($conn, "SELECT id FROM user_vouchers WHERE user_id='$uid' AND voucher_id='$vid'");
                    if(mysqli_num_rows($chk) > 0) { 
                        $btn_text = "Đã lưu"; 
                        $btn_cls = "btn-secondary"; 
                        $disabled = "disabled"; 
                    }
                }

                // Xử lý tên Shop
                $shop_name = ($vc['store_id'] == 0) ? "JETBEE VOUCHER" : $vc['store_name'];
                $badge = ($vc['store_id'] == 0) ? '<span class="badge bg-primary mb-2">Toàn sàn</span>' : '<span class="badge bg-warning text-dark mb-2">Shop</span>';
                $apply_text = ($vc['category_id'] == 0) ? "Toàn bộ sản phẩm" : "Danh mục: " . $vc['cat_name'];
        ?>
        <div class="col-md-6 col-lg-4">
            <div class="bg-white p-3 rounded shadow-sm d-flex align-items-center h-100 voucher-card-item">
                <div class="bg-jetbee-gradient text-white rounded p-3 text-center me-3 d-flex flex-column justify-content-center shadow-sm" style="min-width: 110px; height: 110px;">
                    <h5 class="fw-bold mb-0"><?php echo number_format($vc['discount_value']/1000); ?>k</h5>
                    <small style="font-size: 10px; opacity: 0.9;">GIẢM</small>
                </div>

                <div class="flex-grow-1 overflow-hidden">
                    <div class="d-flex justify-content-between align-items-start">
                        <?php echo $badge; ?>
                        <small class="fw-bold text-jetbee" style="font-size: 11px;">HSD: <?php echo date('d/m', strtotime($vc['expiry_date'])); ?></small>
                    </div>
                    
                    <h6 class="fw-bold text-dark mb-1 text-truncate"><?php echo htmlspecialchars($shop_name); ?></h6>
                    <div class="text-secondary small text-truncate" style="font-size: 12px;">Đơn tối thiểu: <?php echo number_format($vc['min_order_value']); ?>đ</div>
                    <div class="text-muted small mb-2 text-truncate" style="font-size: 11px;">Áp dụng <?php echo $apply_text; ?></div>
                    
                    <button class="btn <?php echo $btn_cls; ?> btn-sm w-100 fw-bold" 
                            onclick="saveVoucher(this, '<?php echo $vc['code']; ?>')" <?php echo $disabled; ?>>
                        <?php echo $btn_text; ?>
                    </button>
                </div>
            </div>
        </div>
        <?php endwhile; else: ?>
            <div class="col-12 text-center py-5">
                <i class="bi bi-ticket-perforated display-1 text-muted opacity-25"></i>
                <p class="mt-3 text-muted">Hiện không có mã giảm giá nào.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
// Hàm lưu voucher sử dụng SweetAlert2
function saveVoucher(btn, code) {
    let orgText = btn.innerText; 
    btn.innerText = "Đang xử lý...";
    btn.disabled = true; // Khóa nút tạm thời để tránh click nhiều lần
    
    $.post('buyer/save_voucher.php', { code: code }, function(res) {
        if(res.status == 'success' || res.status == 'exists') {
            btn.innerText = "Đã lưu"; 
            btn.className = "btn btn-secondary btn-sm w-100 fw-bold disabled";
            btn.disabled = true;
            
            // Thông báo thành công: Tự động đóng sau 1.5 giây
            Swal.fire({
                icon: 'success',
                title: 'Thành công!',
                text: res.message,
                showConfirmButton: false,
                timer: 1500
            });
            
        } else if(res.status == 'login_required') {
            // Thông báo cảnh báo có nút chuyển hướng
            Swal.fire({
                icon: 'warning',
                title: 'Yêu cầu đăng nhập',
                text: 'Bạn cần đăng nhập để lưu mã giảm giá này!',
                showCancelButton: true,
                confirmButtonColor: '#00abff', // Màu xanh chủ đạo của Jetbee
                cancelButtonColor: '#d33',
                confirmButtonText: 'Đăng nhập ngay',
                cancelButtonText: 'Đóng'
            }).then((result) => {
                if (result.isConfirmed) {
                    location.href = 'auth/login.php';
                } else {
                    btn.innerText = orgText; // Trả lại tên nút nếu hủy
                    btn.disabled = false;
                }
            });
            
        } else { 
            // Thông báo lỗi từ server
            Swal.fire({
                icon: 'error',
                title: 'Oops...',
                text: res.message,
                confirmButtonColor: '#00abff'
            });
            btn.innerText = orgText; 
            btn.disabled = false;
        }
    }, 'json').fail(function() {
        // Thông báo lỗi kết nối mạng
        Swal.fire({
            icon: 'error',
            title: 'Lỗi kết nối!',
            text: 'Không thể kết nối đến máy chủ, vui lòng thử lại.',
            confirmButtonColor: '#00abff'
        });
        btn.innerText = orgText;
        btn.disabled = false;
    });
}
</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</body>
</html>