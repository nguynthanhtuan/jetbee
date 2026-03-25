<?php
session_start();
// Lưu ý đường dẫn config: vì file này nằm trong buyer/ nên phải ra ngoài 1 cấp (../)
include '../config/db.php';

header('Content-Type: application/json');

// 1. Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'login_required', 'message' => 'Bạn cần đăng nhập để lưu mã!']);
    exit();
}

$user_id = $_SESSION['user_id'];
$code = isset($_POST['code']) ? mysqli_real_escape_string($conn, $_POST['code']) : '';

if (empty($code)) {
    echo json_encode(['status' => 'error', 'message' => 'Mã không hợp lệ!']);
    exit();
}

// 2. Tìm ID voucher từ mã code (Chỉ lấy mã còn hạn)
$v_sql = "SELECT id FROM vouchers WHERE code = '$code' AND expiry_date >= CURDATE()";
$v_res = mysqli_query($conn, $v_sql);

if (mysqli_num_rows($v_res) == 0) {
    echo json_encode(['status' => 'error', 'message' => 'Mã không tồn tại hoặc đã hết hạn!']);
    exit();
}

$voucher = mysqli_fetch_assoc($v_res);
$voucher_id = $voucher['id'];

// 3. Kiểm tra xem user đã lưu mã này chưa
$check = mysqli_query($conn, "SELECT id FROM user_vouchers WHERE user_id = '$user_id' AND voucher_id = '$voucher_id'");

if (mysqli_num_rows($check) > 0) {
    echo json_encode(['status' => 'exists', 'message' => 'Bạn đã có mã này trong Kho Voucher rồi!']);
} else {
    // 4. Lưu vào bảng user_vouchers
    $sql = "INSERT INTO user_vouchers (user_id, voucher_id, is_used) VALUES ('$user_id', '$voucher_id', 0)";
    if (mysqli_query($conn, $sql)) {
        echo json_encode(['status' => 'success', 'message' => 'Đã lưu thành công!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Lỗi hệ thống, thử lại sau.']);
    }
}
?>