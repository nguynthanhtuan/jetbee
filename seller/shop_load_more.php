<?php
include '../config/db.php';

$store_id = isset($_GET['store_id']) ? intval($_GET['store_id']) : 0;
$offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;
$limit = 12; // Số lượng tải thêm mỗi lần

// Query lấy sản phẩm tiếp theo
$sql = "SELECT * FROM products 
        WHERE store_id = $store_id AND status = 'active' 
        ORDER BY id DESC 
        LIMIT $offset, $limit";

$result = mysqli_query($conn, $sql);

if(mysqli_num_rows($result) > 0) {
    while($row = mysqli_fetch_assoc($result)) {
        // Lưu ý đường dẫn ảnh: Đang ở trong thư mục pages/ nên phải ra ngoài 1 cấp (../)
        $img = !empty($row['image']) ? '../uploads/'.$row['image'] : 'https://via.placeholder.com/200';
        ?>
        <div class="col-lg-2 col-md-3 col-6">
            <a href="../product_detail.php?id=<?php echo $row['id']; ?>" class="text-decoration-none card h-100 product-card">
                <div style="height: 180px; overflow: hidden; position: relative;">
                    <img src="<?php echo $img; ?>" class="card-img-top w-100 h-100 object-fit-cover" alt="product">
                    <div class="position-absolute top-0 start-0 bg-danger text-white px-1" style="font-size: 0.6rem; border-bottom-right-radius: 4px;">Mall</div>
                </div>
                <div class="card-body p-2">
                    <p class="text-dark mb-1 text-truncate-2 small" style="height: 2.4rem; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;">
                        <?php echo $row['name']; ?>
                    </p>
                    <div class="mb-1"><span class="badge border border-danger text-danger bg-white small" style="font-size: 0.6rem;">Mua kèm deal sốc</span></div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-danger"><?php echo number_format($row['price'], 0, ',', '.'); ?>đ</span>
                        <span class="small text-muted" style="font-size: 0.7rem;">Đã bán 10k+</span>
                    </div>
                </div>
            </a>
        </div>
        <?php
    }
}
?>