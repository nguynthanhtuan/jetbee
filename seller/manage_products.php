<?php
session_start();
include '../config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'seller') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$store_res = mysqli_query($conn, "SELECT id FROM stores WHERE user_id = '$user_id'");
$store = mysqli_fetch_assoc($store_res);
$store_id = $store['id'];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý sản phẩm | JETBEE SELLER</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; font-family: 'Inter', sans-serif; }
        .sidebar { width: 260px; height: 100vh; position: fixed; background: white; border-right: 1px solid #ddd; z-index: 1000; }
        .main-content { margin-left: 260px; padding: 25px; }
        .nav-link { color: #444; padding: 12px 20px; display: block; text-decoration: none; border-radius: 8px; margin: 5px 15px; }
        .nav-link.active { background: #e7f3ff; color: #1877f2; font-weight: bold; }
        .product-img { width: 55px; height: 55px; object-fit: cover; border-radius: 8px; shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .card { border: none; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .btn-action { padding: 5px 10px; font-size: 0.85rem; border-radius: 8px; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
            <div class="p-4 text-center"><!-- Đã chuyển tiêu đề vào sidebar --></div>
        
        <div class="nav flex-column">
            <a href="dashboard.php" class="nav-link"><i class="bi bi-grid-1x2-fill me-2"></i> Tổng quan</a>
            <a href="delivered_orders.php" class="nav-link"><i class="bi bi-receipt me-2"></i> Đơn hàng đã giao</a>
            <a href="manage_products.php" class="nav-link active"><i class="bi bi-box-seam me-2"></i> Quản lý sản phẩm</a>
            <a href="vouchers.php" class="nav-link"><i class="bi bi-ticket-perforated-fill me-2"></i> Quản lý Voucher</a>
            <a href="shop_profile.php" class="nav-link"><i class="bi bi-gear me-2"></i> Chỉnh sửa Shop</a>
            
            <hr class="mx-3">
            <a href="../index.php" class="nav-link text-dark fw-bold"><i class="bi bi-arrow-left-circle me-2 text-primary"></i> Trang chủ</a>
           <a href="../auth/logout.php" class="nav-link text-danger"><i class="bi bi-power me-2"></i> Đăng xuất</a>
        </div>
    </div>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold">Danh sách sản phẩm của Shop</h4>
            <a href="add_product.php" class="btn btn-primary rounded-pill px-4 shadow-sm"><i class="bi bi-plus-lg me-1"></i>Thêm sản phẩm</a>
        </div>

        <?php if(isset($_GET['msg'])): ?>
            <div id="success-alert" class="alert alert-success alert-dismissible fade show rounded-3" role="alert">
                <?php 
                    if($_GET['msg'] == 'deleted') echo "Đã xóa sản phẩm thành công!";
                    if($_GET['msg'] == 'updated') echo "Đã cập nhật sản phẩm thành công!";
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="card overflow-hidden">
            <table class="table table-hover align-middle mb-0 text-center">
                <thead class="table-light">
                    <tr>
                        <th class="py-3">Ảnh</th>
                        <th class="text-start">Tên sản phẩm</th>
                        <th>Giá bán</th>
                        <th>Tồn kho</th>
                        <th>Thao tác</th> </tr>
                </thead>
                <tbody>
                    <?php
                    $sql_p = "SELECT * FROM products WHERE store_id = '$store_id' ORDER BY id DESC";
                    $res_p = mysqli_query($conn, $sql_p);
                    while($row = mysqli_fetch_assoc($res_p)):
                        $p_img = !empty($row['image']) ? '../uploads/'.$row['image'] : '../uploads/logo.png';
                    ?>
                    <tr>
                        <td><img src='<?php echo $p_img; ?>' class='product-img border'></td>
                        <td class='text-start fw-bold'><?php echo htmlspecialchars($row['name']); ?></td>
                        <td class='text-danger fw-bold'><?php echo number_format($row['price'], 0, ',', '.'); ?>đ</td>
                        <td>
                            <span class='badge <?php echo ($row['stock_quantity'] > 0) ? 'bg-light text-dark' : 'bg-danger-subtle text-danger'; ?> border px-3'>
                                <?php echo $row['stock_quantity']; ?>
                            </span>
                        </td>
                        <td>
                            <a href="edit_product.php?id=<?php echo $row['id']; ?>" class="btn btn-outline-primary btn-action me-1 shadow-sm">
                                <i class="bi bi-pencil-square"></i> Sửa
                            </a>
                            <a href="delete_product.php?id=<?php echo $row['id']; ?>" 
                               class="btn btn-outline-danger btn-action shadow-sm"
                               onclick="return confirm('Bạn có chắc chắn muốn xóa sản phẩm này? Thao tác này không thể hoàn tác.')">
                                <i class="bi bi-trash"></i> Xóa
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Chờ 3000ms (3 giây) rồi thực hiện lệnh ẩn
    setTimeout(function() {
        var alertElement = document.getElementById('success-alert');
        if (alertElement) {
            // Tạo hiệu ứng mờ dần (fade) bằng Bootstrap
            var alert = new bootstrap.Alert(alertElement);
            alert.close();
        }
    }, 1000); 
</script>
</body>
</html>