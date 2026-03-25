<?php
include 'config/db.php';

// 1. Lấy và làm sạch dữ liệu đầu vào
$offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;
$limit = 12; 
$cat_id = isset($_GET['cat']) ? intval($_GET['cat']) : 0;
$search_term = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : '';
// 2. Xây dựng câu lệnh điều kiện SQL chặt chẽ
$where_clauses = ["1=1"];

if ($cat_id > 0) {
    $where_clauses[] = "category_id = $cat_id";
}

if (!empty($search_term)) {
    $where_clauses[] = "name LIKE '%$search_term%'";
}
// XỬ LÝ SẮP XẾP ĐỘNG
$order_by = "id DESC"; // Mặc định mới nhất
if ($sort == 'price_asc') $order_by = "price ASC";
elseif ($sort == 'price_desc') $order_by = "price DESC";
elseif ($sort == 'sales') $order_by = "id ASC";
$where_sql = "WHERE " . implode(" AND ", $where_clauses);

// 3. Thực thi truy vấn
$sql = "SELECT * FROM products $where_sql ORDER BY $order_by LIMIT $offset, $limit";
$result = mysqli_query($conn, $sql);



// 4. Kiểm tra và hiển thị kết quả
if (mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        // Xử lý ảnh sản phẩm
        $img_path = 'uploads/' . $row['image'];
        $img_display = (!empty($row['image']) && file_exists($img_path)) ? $img_path : 'https://via.placeholder.com/200';
        
        // Xuất HTML Card sản phẩm
        ?>
        <div class="col-lg-2 col-md-3 col-6 mb-3"> 
            <div class="card h-100 product-card border-0 shadow-sm">
                <a href="product_detail.php?id=<?php echo $row['id']; ?>" class="text-decoration-none text-dark">
                    <div style="height: 160px; overflow: hidden;">
                        <img src="<?php echo $img_display; ?>" class="card-img-top w-100 h-100 object-fit-cover" alt="<?php echo htmlspecialchars($row['name']); ?>">
                    </div>
                    <div class="card-body p-2 text-center">
                        <p class="card-title mb-1 text-truncate-2 small" style="height: 2.5rem;">
                            <?php echo htmlspecialchars($row['name']); ?>
                        </p>
                        <p class="text-danger fw-bold mb-0">
                            <?php echo number_format($row['price'], 0, ',', '.'); ?>đ
                        </p>
                    </div>
                </a>
            </div>
        </div>
        <?php
    }
} else {
    // 5. Trường hợp KHÔNG có sản phẩm (Khắc phục lỗi hiện sản phẩm tự động)
    if ($offset == 0) {
        echo '<div class="col-12 text-center py-5">
                <img src="https://salt.tikicdn.com/desktop/img/mascot@2x.png" width="100" class="mb-3 opacity-50">
                <p class="text-muted">Không tìm thấy sản phẩm nào trong danh mục này.</p>
              </div>';
    }
}
?>