<?php
session_start();
include 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (isset($_POST['buy_now'])) {
    $user_id = $_SESSION['user_id'];
    $product_id = intval($_POST['product_id']);
    $price = floatval($_POST['price']);
    $quantity = 1; 
    $total_amount = $price * $quantity;

    // QUAN TRỌNG: Gán cứng trạng thái 'pending' để không bị lỗi nhảy sang hoàn thành
    $sql_order = "INSERT INTO orders (buyer_id, total_amount, status, created_at) 
                  VALUES ('$user_id', '$total_amount', 'pending', NOW())";

    if (mysqli_query($conn, $sql_order)) {
        $order_id = mysqli_insert_id($conn);

        // Lưu chi tiết đơn hàng
        $sql_item = "INSERT INTO order_items (order_id, product_id, quantity, price) 
                     VALUES ('$order_id', '$product_id', '$quantity', '$price')";
        
        if (mysqli_query($conn, $sql_item)) {
            echo "<script>alert('Đặt hàng thành công!'); window.location='index.php';</script>";
        }
    } else {
        echo "Lỗi: " . mysqli_error($conn);
    }
}
?>