<?php
session_start();
include '../config/db.php';

// Kiểm tra quyền Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// 1. Xử lý đổi vai trò (Role)
if (isset($_GET['change_role']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $new_role = ($_GET['change_role'] === 'buyer') ? 'seller' : 'buyer';
    mysqli_query($conn, "UPDATE users SET role = '$new_role' WHERE id = $id");
    header("Location: manage_users.php");
}

// 2. Xử lý xóa người dùng
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    // Không cho phép Admin tự xóa chính mình
    if ($id != $_SESSION['user_id']) {
        mysqli_query($conn, "DELETE FROM users WHERE id = $id");
    }
    header("Location: manage_users.php");
}

$users = mysqli_query($conn, "SELECT * FROM users ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Người dùng | JETBEE ADMIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #f4f7f6; }
        .sidebar { width: 260px; height: 100vh; position: fixed; background: #191c1eff; color: white; }
        .main-content { margin-left: 260px; padding: 30px; }
        .nav-link { color: #bdc3c7; padding: 15px 20px; border-left: 4px solid transparent; }
        .nav-link:hover, .nav-link.active { color: white; background: #34495e; border-left-color: #3498db; }
        .badge-role { font-size: 0.75rem; padding: 5px 10px; }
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
        <h3 class="fw-bold text-dark mb-4">Danh sách Người dùng</h3>

        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body p-0">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th class="ps-4">ID</th>
                            <th>Tên đăng nhập</th>
                            <th>Email</th>
                            <th>Vai trò</th>
                            <th class="text-center">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($users)): ?>
                        <tr>
                            <td class="ps-4 text-muted"><?php echo $row['id']; ?></td>
                            <td class="fw-bold"><?php echo $row['username']; ?></td>
                            <td><?php echo $row['email'] ?? 'Chưa cập nhật'; ?></td>
                            <td>
                                <?php if($row['role'] === 'admin'): ?>
                                    <span class="badge bg-danger badge-role">Quản trị viên</span>
                                <?php elseif($row['role'] === 'seller'): ?>
                                    <span class="badge bg-info badge-role text-dark">Người bán</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary badge-role">Người mua</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if($row['role'] !== 'admin'): ?>
                                    <a href="manage_users.php?id=<?php echo $row['id']; ?>&change_role=<?php echo $row['role']; ?>" 
                                       class="btn btn-sm btn-outline-primary me-2" 
                                       title="Đổi vai trò">
                                        <i class="bi bi-arrow-left-right"></i>
                                    </a>
                                    <a href="manage_users.php?delete=<?php echo $row['id']; ?>" 
                                       class="btn btn-sm btn-outline-danger" 
                                       onclick="return confirm('Xóa người dùng này?')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                <?php else: ?>
                                    <small class="text-muted italic">Mặc định</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>