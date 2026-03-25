<?php
session_start();
include 'config/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = intval($_POST['product_id']);
    $qty_to_add = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
    
    // --- BẮT ĐẦU PHẦN SỬA ĐỔI ---
    // Xác định User ID hiện tại (nếu chưa đăng nhập có thể dùng 'guest' hoặc yêu cầu đăng nhập)
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'guest'; 
    // --- KẾT THÚC PHẦN SỬA ĐỔI ---

    // 1. Lấy mảng phân loại hàng đã chọn từ Form
    $selected_variants = isset($_POST['selected_variants']) ? $_POST['selected_variants'] : [];
    
    // 2. Chuyển mảng phân loại thành chuỗi
    if (!empty($selected_variants)) {
        $variant_string = implode(", ", $selected_variants);
    } else {
        $variant_string = "Mặc định";
    }

    // 3. Tính tổng số lượng sản phẩm TRONG GIỎ HÀNG CỦA USER NÀY
    $current_total_qty = 0;
    if (isset($_SESSION['cart'][$user_id]) && !empty($_SESSION['cart'][$user_id])) {
        foreach ($_SESSION['cart'][$user_id] as $item) {
            $current_total_qty += $item['quantity'];
        }
    }

    // 4. Kiểm tra giới hạn 99 sản phẩm
    if (($current_total_qty + $qty_to_add) > 99) {
        echo "<script>
                alert('Giỏ hàng đã đạt giới hạn tối đa (99 sản phẩm).');
                window.history.back();
              </script>";
        exit();
    }

    // 5. Truy vấn thông tin sản phẩm (Dùng Prepared Statement để bảo mật)
    $stmt = $conn->prepare("SELECT name, price, image, stock_quantity FROM products WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();

    if ($product) {
        // Kiểm tra tồn kho thực tế
        if ($product['stock_quantity'] < $qty_to_add) {
            echo "<script>alert('Sản phẩm không đủ số lượng trong kho!'); window.history.back();</script>";
            exit();
        }

        // Tạo Key duy nhất cho giỏ hàng
        $cart_key = $id . "_" . md5($variant_string);

        // --- BẮT ĐẦU PHẦN SỬA ĐỔI LƯU TRỮ ---
        // Lưu vào mảng con theo ID người dùng để tránh trùng lặp giỏ hàng
        if (isset($_SESSION['cart'][$user_id][$cart_key])) {
            $_SESSION['cart'][$user_id][$cart_key]['quantity'] += $qty_to_add;
        } else {
            $_SESSION['cart'][$user_id][$cart_key] = [
                'id' => $id,
                'name' => $product['name'],
                'price' => $product['price'],
                'image' => $product['image'],
                'variant' => $variant_string,
                'quantity' => $qty_to_add
            ];
        }
        // --- KẾT THÚC PHẦN SỬA ĐỔI LƯU TRỮ ---
    }

    // 6. Chuyển hướng
    if (isset($_POST['buy_now'])) {
        header("Location: cart.php");
    } else {
        header("Location: " . $_SERVER['HTTP_REFERER']);
    }
    exit();
}
?>