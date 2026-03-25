<?php
session_start();
include '../config/db.php';

// 1. Kiểm tra quyền
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'seller') {
    die("Không có quyền truy cập.");
}

if (!isset($_GET['id'])) {
    die("Thiếu mã đơn hàng.");
}

$order_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

// 2. Lấy thông tin Shop
$store_res = mysqli_query($conn, "SELECT * FROM stores WHERE user_id = '$user_id'");
$store = mysqli_fetch_assoc($store_res);
$store_id = $store['id'];

// 3. Lấy thông tin Đơn hàng
$sql = "SELECT o.*, u.username 
        FROM orders o
        LEFT JOIN users u ON o.buyer_id = u.id
        WHERE o.id = $order_id";
$res = mysqli_query($conn, $sql);
$order = mysqli_fetch_assoc($res);

if (!$order) {
    die("Không tìm thấy đơn hàng.");
}

// Xử lý thông tin người nhận
$receiver_name = !empty($order['receiver_name']) ? $order['receiver_name'] : $order['username'];
$receiver_phone = !empty($order['phone']) ? $order['phone'] : '...';
$receiver_address = !empty($order['address']) ? $order['address'] : 'Địa chỉ chưa cập nhật';

// 4. Lấy danh sách sản phẩm
$items_sql = "SELECT oi.*, p.name AS product_name
              FROM order_items oi
              LEFT JOIN products p ON oi.product_id = p.id
              WHERE oi.order_id = $order_id 
              AND (p.store_id = $store_id OR p.store_id IS NULL)"; 
$items_res = mysqli_query($conn, $items_sql);

$items = [];
$total_qty = 0;
$item_names_for_qr = ""; 

if ($items_res) {
    while ($row = mysqli_fetch_assoc($items_res)) {
        if(empty($row['product_name'])) {
            $row['product_name'] = "SP";
        }
        $items[] = $row;
        $total_qty += $row['quantity'];
        
        $short_name = mb_substr($row['product_name'], 0, 30, 'UTF-8');
        $item_names_for_qr .= $short_name . " (x" . $row['quantity'] . "); ";
    }
}
if (mb_strlen($item_names_for_qr) > 250) {
    $item_names_for_qr = mb_substr($item_names_for_qr, 0, 250) . "...";
}

// --- DỮ LIỆU QR ---
$money_str = ($order['payment_method'] == 'cod') ? number_format($order['total_amount']) . 'd' : '0d';
$qr_content = "DH:$order_id\nKH:$receiver_name - $receiver_phone\nDC:$receiver_address\nTHU:$money_str\nSP:$item_names_for_qr";
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>In Phiếu Gửi - #<?php echo $order_id; ?></title>
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.0/dist/JsBarcode.all.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/qrious@4.0.2/dist/qrious.min.js"></script>
    <style>
        @page { size: 100mm 150mm; margin: 0; }
        body { 
            font-family: 'Arial', sans-serif; margin: 0; padding: 5px; 
            width: 100mm; height: 148mm; box-sizing: border-box; background: white;
            color: #000; line-height: 1.2;
        }
        .container { border: 2px solid #000; height: 98%; display: flex; flex-direction: column; }
        
        /* Header */
        .header { display: flex; border-bottom: 1px dashed #000; padding: 5px; height: 60px; align-items: center; }
        .logo { width: 35%; font-size: 32px; font-weight: 900; letter-spacing: -2px; font-style: italic; }
        .barcode-area { width: 65%; text-align: right; }
        .barcode-area svg { height: 45px; width: 95%; }

        /* Địa chỉ */
        .address-row { display: flex; border-bottom: 1px dashed #000; height: 115px; }
        .col-from { width: 40%; border-right: 1px dashed #000; padding: 5px; font-size: 10px; overflow: hidden; }
        .col-to { width: 60%; padding: 5px; font-size: 11px; overflow: hidden; }
        .label { font-weight: bold; font-size: 10px; margin-bottom: 2px; text-transform: uppercase; color: #333; }
        .info-name { font-weight: bold; font-size: 13px; text-transform: uppercase; margin-bottom: 2px; }
        .info-addr { word-wrap: break-word; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }

        /* Sorting */
        .sorting { display: flex; border-bottom: 1px dashed #000; height: 50px; align-items: center; justify-content: space-between; padding: 0 10px; background: #f0f0f0; }
        .main-sort { font-size: 28px; font-weight: 900; letter-spacing: 1px; }
        .sub-sort { font-size: 16px; font-weight: bold; border: 2px solid #000; padding: 2px 5px; background: white; }

        /* Nội dung hàng */
        .content { flex-grow: 1; border-bottom: 1px dashed #000; padding: 5px; font-size: 10px; position: relative; }
        
        /* CỘT QR CODE & NGÀY ĐẶT HÀNG */
        .qr-column { float: right; margin-left: 5px; width: 85px; text-align: center; }
        .qr-area { width: 85px; height: 85px; border: 1px solid #ddd; padding: 2px; background: #fff; margin-bottom: 3px; }
        .order-date-box { font-size: 9px; font-weight: bold; line-height: 1.2; border: 1px dashed #999; padding: 2px; }

        /* Footer */
        .footer { display: flex; height: 100px; }
        .col-money { width: 45%; border-right: 1px dashed #000; padding: 5px; text-align: center; display: flex; flex-direction: column; justify-content: center; }
        .money-label { font-size: 10px; font-weight: bold; }
        .money-val { font-size: 22px; font-weight: 900; margin-top: 5px; }
        .col-sign { width: 55%; padding: 5px; font-size: 10px; text-align: center; display: flex; flex-direction: column; justify-content: space-between; }
        
        .footer-note { border-top: 2px solid #000; font-size: 10px; padding: 4px; text-align: center; font-weight: bold; background: #fff; }

        @media print { .btn-print { display: none; } }
        .btn-print { position: fixed; bottom: 20px; right: 20px; padding: 12px 24px; background: #0d6efd; color: white; cursor: pointer; border: none; font-weight: bold; border-radius: 50px; box-shadow: 0 4px 10px rgba(0,0,0,0.2); }
    </style>
</head>
<body>
    <button class="btn-print" onclick="window.print()">🖨️ IN PHIẾU NGAY</button>

    <div class="container">
        <div class="header">
            <div class="logo">SPX</div>
            <div class="barcode-area">
                <svg id="barcode"></svg>
                <div style="font-size: 9px; text-align: center; font-weight: bold; margin-top: -5px;">
                    Mã đơn: <?php echo $order_id; ?> | SPXVN<?php echo time(); ?>
                </div>
            </div>
        </div>

        <div class="address-row">
            <div class="col-from">
                <div class="label">Từ (Người gửi):</div>
                <div class="info-name" style="font-size: 11px;"><?php echo htmlspecialchars($store['store_name']); ?></div>
                <div style="margin-bottom: 2px;">SĐT: <?php echo htmlspecialchars($store['contact_phone'] ?? '...'); ?></div>
                <div class="info-addr" style="-webkit-line-clamp: 2;">
                    <?php echo htmlspecialchars($store['store_address'] ?? 'Kho JetBee, Cần Thơ'); ?>
                </div>
            </div>
            <div class="col-to">
                <div class="label">Đến (Người nhận):</div>
                <div class="info-name"><?php echo htmlspecialchars($receiver_name); ?></div>
                <div class="info-addr"><?php echo htmlspecialchars($receiver_address); ?></div>
                <div style="font-weight:bold; margin-top: 4px;">SĐT: <?php echo htmlspecialchars($receiver_phone); ?></div>
            </div>
        </div>

        <div class="sorting">
            <div class="main-sort">CT-78-NK</div>
            <div class="sub-sort">NVC-06</div>
        </div>

        <div class="content">
            <div class="qr-column">
                <div class="qr-area">
                    <canvas id="qr-canvas"></canvas>
                </div>
                <div class="order-date-box">
                    Ngày đặt hàng:<br>
                    <?php echo date('d-m-Y', strtotime($order['created_at'])); ?><br>
                    <?php echo date('H:i', strtotime($order['created_at'])); ?>
                </div>
            </div>

            <div style="font-weight: bold; border-bottom: 1px dotted #999; padding-bottom: 2px; margin-bottom: 5px;">
                Nội dung hàng (Tổng SL: <?php echo $total_qty; ?>)
            </div>
            <?php 
                if (count($items) > 0) {
                    $i = 1;
                    foreach($items as $item) {
                        $v = !empty($item['variant']) ? ' [' . $item['variant'] . ']' : '';
                        echo "<div style='margin-bottom:3px;'>$i. " . htmlspecialchars($item['product_name']) . "$v, <b>x" . $item['quantity'] . "</b></div>";
                        $i++;
                    }
                } else {
                    echo "<div><i>Không tìm thấy sản phẩm.</i></div>";
                }
            ?>
        </div>

        <div class="footer">
            <div class="col-money">
                <div class="money-label">Tiền thu người nhận:</div>
                <div class="money-val">
                    <?php 
                        if (strtolower($order['payment_method']) === 'cod') {
                            echo number_format($order['total_amount'], 0, ',', '.') . ' VNĐ';
                        } else {
                            echo '0 VNĐ';
                        }
                    ?>
                </div>
                <div style="font-size: 8px; margin-top: 2px;">
                    (<?php echo strtoupper($order['payment_method']); ?>)
                </div>
            </div>
            <div class="col-sign">
                <div style="font-weight:bold;">Khối lượng tối đa: 1kg</div>
                <div style="font-weight:bold; margin-top: 5px;">Chữ ký người nhận</div>
                <div style="font-size: 8px; color: #666; margin-top: auto;">Xác nhận hàng nguyên vẹn, không móp méo</div>
            </div>
        </div>
        
        <div class="footer-note">
            Chỉ dẫn giao hàng: Được đồng kiểm - Chuyển hoàn sau 3 lần phát
        </div>
    </div>

    <script>
        // 1. Tạo Barcode
        JsBarcode("#barcode", "<?php echo $order_id; ?>", {
            format: "CODE128",
            width: 2.2,
            height: 40,
            displayValue: false,
            margin: 0
        });

        // 2. Tạo QR Code
        (function() {
            var qr = new QRious({
                element: document.getElementById('qr-canvas'),
                value: <?php echo json_encode($qr_content); ?>,
                size: 85,
                level: 'M'
            });
        })();
    </script>
</body>
</html>