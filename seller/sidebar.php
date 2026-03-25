<?php
// seller/sidebar.php
if (session_status() === PHP_SESSION_NONE) session_start();
$store = $store ?? null;
if (!$store && isset($_SESSION['user_id'])) {
    include_once '../config/db.php';
    $user_id = $_SESSION['user_id'];
    $store_res = mysqli_query($conn, "SELECT * FROM stores WHERE user_id = '$user_id'");
    $store = mysqli_fetch_assoc($store_res);
}
$cp = basename($_SERVER['PHP_SELF']);
?>
<div class="sidebar shadow-sm">
    <div class="p-4 text-center">
        <h4 class="fw-bold" style="color: var(--seller-blue, #00bee1);">JETBEE SELLER</h4>
        <div class="small text-muted">Cửa hàng: <?php echo htmlspecialchars($store['store_name'] ?? ''); ?></div>
    </div>
    <div class="nav flex-column mt-2">
        <a href="dashboard.php" class="nav-link <?php echo ($cp == 'dashboard.php') ? 'active' : ''; ?>">
            <i class="bi bi-grid-1x2-fill me-2"></i> Tổng quan
        </a>
        <a href="delivered_orders.php" class="nav-link <?php echo ($cp == 'delivered_orders.php') ? 'active' : ''; ?>">
            <i class="bi bi-receipt me-2"></i> Đơn hàng đã giao
        </a>
        <a href="manage_products.php" class="nav-link <?php echo ($cp == 'manage_products.php') ? 'active' : ''; ?>">
            <i class="bi bi-box-seam me-2"></i> Quản lý sản phẩm
        </a>
        <a href="vouchers.php" class="nav-link <?php echo ($cp == 'vouchers.php') ? 'active' : ''; ?>">
            <i class="bi bi-ticket-perforated me-2"></i> Quản lý Voucher</a>
        <a href="shop_profile.php" class="nav-link <?php echo ($cp == 'shop_profile.php') ? 'active' : ''; ?>">
            <i class="bi bi-gear me-2"></i> Chỉnh sửa Shop
        </a>
        <hr class="mx-3 text-muted">
        <a href="../index.php" class="nav-link text-dark fw-bold"><i class="bi bi-arrow-left-circle me-2 text-primary"></i> Trang chủ</a>
        <a href="../auth/logout.php" class="nav-link text-danger"><i class="bi bi-power me-2"></i> Đăng xuất</a>
    </div>
</div>
<style>
    .sidebar { width: 260px; height: 100vh; position: fixed; background: white; border-right: 1px solid #e4e6eb; z-index: 1000; }
    .main-content { margin-left: 260px; padding: 30px; }
    .nav-link { color: #444; padding: 12px 20px; border-radius: 8px; margin: 4px 15px; text-decoration: none; display: block; transition: 0.3s; }
    .nav-link:hover, .nav-link.active { background: #e7f3ff; color: #1877f2; font-weight: 600; }
</style>
