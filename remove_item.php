<?php
session_start();

if (isset($_GET['index']) && isset($_SESSION['user_id'])) {
    $u_id = $_SESSION['user_id'];
    $index = intval($_GET['index']);

    // Kiểm tra xem món đồ có tồn tại trong giỏ hàng của user này không
    if (isset($_SESSION['cart'][$u_id][$index])) {
        // Xóa phần tử tại vị trí index
        unset($_SESSION['cart'][$u_id][$index]);
        
        // Sắp xếp lại mảng để tránh lỗi hổng index
        $_SESSION['cart'][$u_id] = array_values($_SESSION['cart'][$u_id]);
    }
}

// Quay trở lại trang giỏ hàng
header("Location: cart.php");
exit();
?>