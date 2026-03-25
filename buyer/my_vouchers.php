<?php
session_start();
include '../config/db.php';

// Bắt buộc đăng nhập
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}
$user_id = $_SESSION['user_id'];

// Lấy tab hiện tại (mặc định là 'valid')
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'valid';
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Ví Voucher | JETBEE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root { --tiki-blue: #00abff; }
        body { background: #f5f5fa; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; }
        
        /* Sidebar đơn giản */
        .sidebar-simple .btn-link {
            text-decoration: none; color: #555; font-weight: 500; display: block; padding: 10px 0; text-align: left;
            transition: 0.2s;
        }
        .sidebar-simple .btn-link:hover { color: var(--tiki-blue); transform: translateX(5px); }
        .sidebar-simple .btn-logout { color: #dc3545 !important; }

        /* Voucher Card Style (Blue Theme) */
        .voucher-item {
            background: #fff; border: 1px solid #e8e8e8; border-radius: 4px; 
            display: flex; height: 110px; position: relative; overflow: hidden; transition: 0.2s;
        }
        .voucher-item:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 4px 12px rgba(0,171,255,0.15); 
            border-color: var(--tiki-blue); 
        }
        
        /* Phần trái (Gradient Xanh) */
        .v-left {
            width: 30%; 
            background: linear-gradient(135deg, #00abff, #0083c2); /* MÀU XANH */
            color: white; display: flex; flex-direction: column; align-items: center; justify-content: center;
            border-right: 2px dashed #e8e8e8; position: relative;
        }
        
        /* Phần phải */
        .v-right { width: 70%; padding: 12px 15px; display: flex; flex-direction: column; justify-content: center; }

        /* Lỗ đục trang trí */
        .hole-top, .hole-bottom {
            position: absolute; right: -6px; width: 12px; height: 12px; background: #f5f5fa; border-radius: 50%;
        }
        .hole-top { top: -6px; }
        .hole-bottom { bottom: -6px; }

        /* Tab Navigation (Blue) */
        .nav-tabs { border-bottom: 2px solid #e8e8e8; }
        .nav-tabs .nav-link { color: #666; border: none; border-bottom: 3px solid transparent; font-weight: 600; padding: 10px 20px; }
        .nav-tabs .nav-link:hover { color: var(--tiki-blue); }
        .nav-tabs .nav-link.active { color: var(--tiki-blue); border-bottom: 3px solid var(--tiki-blue); background: none; }
        
        /* Trạng thái mờ cho voucher cũ */
        .voucher-disabled { filter: grayscale(100%); opacity: 0.6; }
        .voucher-disabled .v-left { background: #6c757d; }
    </style>
</head>
<body>

<?php include '../header.php'; ?>

<div class="container py-4">
    <div class="row">
        <div class="col-md-3 mb-4">
            <div class="bg-white rounded shadow-sm p-4 sidebar-simple">
                

                <a href="../index.php" class="btn-link">
                    <i class="bi bi-arrow-left-circle me-2"></i> Trở về Trang chủ
                </a>
                
                <a href="../auth/logout.php" class="btn-link btn-logout mt-2">
                    <i class="bi bi-box-arrow-right me-2"></i> Đăng xuất
                </a>
            </div>
        </div>

        <div class="col-md-9">
            <div class="bg-white rounded shadow-sm p-4 min-vh-100">
                <h5 class="fw-bold mb-4 text-uppercase" style="color: var(--tiki-blue);">
                    <i class="bi bi-wallet2 me-2"></i> Ví Voucher Của Tôi
                </h5>

                <ul class="nav nav-tabs mb-4">
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($tab == 'valid') ? 'active' : ''; ?>" href="my_vouchers.php?tab=valid">Có hiệu lực</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($tab == 'history') ? 'active' : ''; ?>" href="my_vouchers.php?tab=history">Lịch sử / Hết hạn</a>
                    </li>
                </ul>

                <div class="row g-3">
                    <?php
                    // SQL lấy voucher
                    if ($tab == 'valid') {
                        $sql = "SELECT uv.*, v.code, v.discount_value, v.min_order_value, v.expiry_date, s.store_name, v.store_id 
                                FROM user_vouchers uv
                                JOIN vouchers v ON uv.voucher_id = v.id
                                LEFT JOIN stores s ON v.store_id = s.id
                                WHERE uv.user_id = '$user_id' 
                                AND uv.is_used = 0 
                                AND v.expiry_date >= CURDATE()
                                ORDER BY v.discount_value DESC";
                    } else {
                        $sql = "SELECT uv.*, v.code, v.discount_value, v.min_order_value, v.expiry_date, s.store_name, v.store_id 
                                FROM user_vouchers uv
                                JOIN vouchers v ON uv.voucher_id = v.id
                                LEFT JOIN stores s ON v.store_id = s.id
                                WHERE uv.user_id = '$user_id' 
                                AND (uv.is_used = 1 OR v.expiry_date < CURDATE())
                                ORDER BY uv.saved_at DESC";
                    }

                    $res = mysqli_query($conn, $sql);

                    if ($res && mysqli_num_rows($res) > 0):
                        while ($row = mysqli_fetch_assoc($res)):
                            $is_history = ($tab == 'history');
                            $cls_disabled = $is_history ? 'voucher-disabled' : '';
                            $shop_name = ($row['store_id'] == 0) ? "JETBEE TOÀN SÀN" : $row['store_name'];
                            
                            $btn_label = $is_history ? ($row['is_used'] == 1 ? "Đã dùng" : "Hết hạn") : "Dùng ngay";
                            $btn_link = $is_history ? "#" : "../index.php"; 
                            $btn_cls = $is_history ? "btn-secondary disabled" : "btn-primary";
                            
                            // Style nút xanh
                            $btn_style_inline = $is_history ? "" : "background-color: var(--tiki-blue); border: none;";
                    ?>
                    <div class="col-md-6">
                        <div class="voucher-item <?php echo $cls_disabled; ?>">
                            <div class="v-left">
                                <strong class="fs-5">JETBEE</strong>
                                <small style="font-size: 10px;">VOUCHER</small>
                                <div class="hole-top"></div>
                                <div class="hole-bottom"></div>
                            </div>
                            <div class="v-right">
                                <div class="d-flex justify-content-between">
                                    <span class="badge bg-light text-primary border border-primary mb-1 text-truncate" style="max-width: 150px;">
                                        <?php echo $shop_name; ?>
                                    </span>
                                    <small class="text-secondary fw-bold">x1</small>
                                </div>
                                
                                <h5 class="fw-bold mb-0" style="color: var(--tiki-blue);">Giảm <?php echo number_format($row['discount_value']/1000); ?>k</h5>
                                <div class="small text-muted mb-2">Đơn tối thiểu <?php echo number_format($row['min_order_value']/1000); ?>k</div>
                                
                                <div class="d-flex justify-content-between align-items-end mt-auto">
                                    <small class="text-secondary" style="font-size: 11px;">HSD: <?php echo date('d/m/Y', strtotime($row['expiry_date'])); ?></small>
                                    <a href="<?php echo $btn_link; ?>" class="btn btn-sm text-white fw-bold py-1 px-3 rounded-pill <?php echo $btn_cls; ?>" 
                                       style="font-size: 11px; <?php echo $btn_style_inline; ?>">
                                       <?php echo $btn_label; ?>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; else: ?>
                        <div class="col-12 text-center py-5">
                            <i class="bi bi-ticket-perforated display-1 text-muted opacity-25"></i>
                            <p class="text-muted mt-3">Chưa có voucher nào trong mục này.</p>
                            <?php if($tab == 'valid'): ?>
                                <a href="../all_vouchers.php" class="btn btn-outline-primary rounded-pill px-4">Săn Voucher Ngay</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>