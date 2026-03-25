<?php
session_start();
include '../config/db.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $user_id = $_SESSION['user_id'];

    // Bảo mật: Chỉ được xóa sản phẩm thuộc store của mình
    $sql = "DELETE p FROM products p 
            JOIN stores s ON p.store_id = s.id 
            WHERE p.id = $id AND s.user_id = $user_id";

    if (mysqli_query($conn, $sql)) {
        header("Location: dashboard.php?msg=deleted");
    } else {
        echo "Lỗi: " . mysqli_error($conn);
    }
}
?>