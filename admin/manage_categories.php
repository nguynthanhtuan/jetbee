<?php
session_start();
include '../config/db.php';

// Kiểm tra quyền Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// 1. Xử lý thêm danh mục
if (isset($_POST['add_category'])) {
    $name = mysqli_real_escape_string($conn, $_POST['category_name']);
    $icon = 'logo.png';

    if (!empty($_FILES['category_icon']['name'])) {
        $icon = time() . '_' . $_FILES['category_icon']['name'];
        move_uploaded_file($_FILES['category_icon']['tmp_name'], '../uploads/' . $icon);
    }

    mysqli_query($conn, "INSERT INTO categories (category_name, category_icon) VALUES ('$name', '$icon')");
    header("Location: manage_categories.php");
}

// 2. Xử lý xóa danh mục
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM categories WHERE id = $id");
    header("Location: manage_categories.php");
}

$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Danh mục | JETBEE ADMIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #f4f7f6; }
        .sidebar { width: 260px; height: 100vh; position: fixed; background: #191c1eff; color: white; }
        .main-content { margin-left: 260px; padding: 30px; }
        .nav-link { color: #bdc3c7; padding: 15px 20px; border-left: 4px solid transparent; }
        .nav-link:hover, .nav-link.active { color: white; background: #34495e; border-left-color: #3498db; }
        .table-card { border: none; border-radius: 10px; overflow: hidden; }
        .cat-icon { width: 45px; height: 45px; object-fit: contain; background: #eee; padding: 5px; border-radius: 8px; }
    </style>
</head>
<body>
    <div class="sidebar shadow">
        <div class="p-4 text-center border-bottom border-secondary">
            <h4 class="fw-bold mb-0">JETBEE ADMIN</h4>
        </div>
        <div class="nav flex-column mt-3">
    <?php
        // 1. Lấy tên file đang chạy (Ví dụ: manage_orders.php)
        $current_page = basename($_SERVER['PHP_SELF']);
    ?>
    
    <a href="dashboard.php" class="nav-link <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
        <i class="bi bi-speedometer2 me-2"></i> Tổng quan
    </a>
    
    <a href="manage_categories.php" class="nav-link <?php echo ($current_page == 'manage_categories.php') ? 'active' : ''; ?>">
        <i class="bi bi-tag me-2"></i> Quản lý danh mục
    </a>
    
    <a href="manage_stores.php" class="nav-link <?php echo ($current_page == 'manage_stores.php') ? 'active' : ''; ?>">
        <i class="bi bi-shop me-2"></i> Quản lý cửa hàng
    </a>
    
    <a href="manage_users.php" class="nav-link <?php echo ($current_page == 'manage_users.php') ? 'active' : ''; ?>">
        <i class="bi bi-people me-2"></i> Quản lý người dùng
    </a>
    
    <a href="manage_orders.php" class="nav-link <?php echo ($current_page == 'manage_orders.php') ? 'active' : ''; ?>">
        <i class="bi bi-receipt me-2"></i> Quản lý đơn hàng
    </a>
    
    <a href="manage_vouchers.php" class="nav-link <?php echo ($current_page == 'manage_vouchers.php') ? 'active' : ''; ?>">
        <i class="bi bi-ticket-perforated me-2"></i> Quản lý Voucher
    </a>

    <a href="manage_shipping.php" class="nav-link <?php echo ($current_page == 'manage_shipping.php') ? 'active' : ''; ?>">
        <i class="bi bi-truck me-2"></i> Quản lý vận chuyển
    </a>
    
    <hr class="mx-3 border-secondary text-white">
    <a href="../index.php" class="nav-link"><i class="bi bi-arrow-left-circle me-2"></i> Về trang chủ</a>
</div>
    </div>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold text-dark">Danh sách Danh mục</h3>
            <button class="btn btn-primary px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalAdd">
                <i class="bi bi-plus-circle me-2"></i> THÊM DANH MỤC
            </button>
        </div>

        <div class="card table-card shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th class="ps-4">ID</th>
                                <th>Icon</th>
                                <th>Tên danh mục</th>
                                <th class="text-center">Hành động</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = mysqli_fetch_assoc($categories)): ?>
                            <tr>
                                <td class="ps-4 text-muted fw-bold"><?php echo $row['id']; ?></td>
                                <td>
                                    <img src="../uploads/<?php echo $row['category_icon']; ?>" class="cat-icon shadow-sm">
                                </td>
                                <td class="fw-bold text-dark"><?php echo $row['category_name']; ?></td>
                                <td class="text-center">
                                    <a href="manage_categories.php?delete=<?php echo $row['id']; ?>" 
                                       class="btn btn-sm btn-outline-danger px-3" 
                                       onclick="return confirm('Bạn có chắc muốn xóa danh mục này?')">
                                        <i class="bi bi-trash3"></i> Xóa
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalAdd" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content border-0 shadow" method="POST" enctype="multipart/form-data">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold">THÊM DANH MỤC MỚI</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold text-muted small">TÊN DANH MỤC</label>
                        <input type="text" name="category_name" class="form-control form-control-lg" placeholder="Nhập tên..." required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-bold text-muted small">ICON DANH MỤC</label>
                        <input type="file" name="category_icon" class="form-control" accept="image/*">
                        <div class="form-text mt-2 small">Gợi ý: Sử dụng ảnh PNG nền trong suốt để đẹp hơn.</div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">ĐÓNG</button>
                    <button type="submit" name="add_category" class="btn btn-primary px-4 fw-bold shadow-sm">LƯU LẠI</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>