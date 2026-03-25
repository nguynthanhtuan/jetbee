<?php
session_start();

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header("Location: cart.php");
    exit();
}

$u_id = $_SESSION['user_id'];

// TRƯỜNG HỢP 1: Xóa hàng loạt (từ nút "Xóa mục đã chọn")
if (isset($_GET['multi_keys'])) {
    $keys_to_remove = explode(',', $_GET['multi_keys']);
    
    // Sắp xếp giảm dần để xóa từ dưới lên, tránh bị lệch index của mảng
    rsort($keys_to_remove);

    foreach ($keys_to_remove as $key) {
        $k = intval($key);
        if (isset($_SESSION['cart'][$u_id][$k])) {
            unset($_SESSION['cart'][$u_id][$k]);
        }
    }
    // Làm mới lại chỉ số mảng (0, 1, 2...) để tránh lỗi hổng index
    $_SESSION['cart'][$u_id] = array_values($_SESSION['cart'][$u_id]);
}

// TRƯỜNG HỢP 2: Xóa từng cái (nút thùng rác)
elseif (isset($_GET['key'])) {
    $key = intval($_GET['key']);
    if (isset($_SESSION['cart'][$u_id][$key])) {
        unset($_SESSION['cart'][$u_id][$key]);
        $_SESSION['cart'][$u_id] = array_values($_SESSION['cart'][$u_id]);
    }
}

// Chuyển hướng về trang giỏ hàng để cập nhật giao diện
header("Location: cart.php");
exit();
?>