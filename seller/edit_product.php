<?php
session_start();
include '../config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'seller') {
    header("Location: ../login.php");
    exit();
}

$id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

// 1. Kiểm tra quyền sở hữu sản phẩm
$res = mysqli_query($conn, "SELECT p.* FROM products p JOIN stores s ON p.store_id = s.id WHERE p.id = $id AND s.user_id = $user_id");
$product = mysqli_fetch_assoc($res);
if (!$product) { exit("Sản phẩm không tồn tại hoặc bạn không có quyền sửa."); }

// 2. Giải mã dữ liệu phân loại JSON từ database
$existing_variants = json_decode($product['variants'], true) ?: [];

// 3. Xử lý cập nhật khi nhấn nút Lưu
if (isset($_POST['btnUpdate'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $price = $_POST['price'];
    $stock = intval($_POST['stock_quantity']); 
    $category_id = $_POST['category_id'];
    $description = mysqli_real_escape_string($conn, $_POST['description']);

    // --- XỬ LÝ PHÂN LOẠI LINH HOẠT (JSON) ---
    $variant_data = [];
    if (isset($_POST['variant_names'])) {
        foreach ($_POST['variant_names'] as $index => $v_name) {
            if (!empty($v_name)) {
                $group_values = [];
                // Lấy các giá trị label và price tương ứng với nhóm này
                if (isset($_POST['variant_values'][$index])) {
                    foreach ($_POST['variant_values'][$index] as $v_idx => $v_label) {
                        if (!empty($v_label)) {
                            
                            // 1. Lấy tên ảnh cũ (nếu có) từ input hidden
                            $v_image_name = $_POST['existing_variant_images'][$index][$v_idx] ?? '';

                            // 2. Kiểm tra nếu có file ảnh MỚI được upload
                            if (isset($_FILES['variant_images']['name'][$index][$v_idx]) && 
                                $_FILES['variant_images']['error'][$index][$v_idx] == 0) {
                                
                                $file_tmp = $_FILES['variant_images']['tmp_name'][$index][$v_idx];
                                $file_name = time() . "_" . $v_idx . "_" . $_FILES['variant_images']['name'][$index][$v_idx];
                                
                                if (move_uploaded_file($file_tmp, "../uploads/" . $file_name)) {
                                    $v_image_name = $file_name; // Cập nhật tên ảnh mới
                                }
                            }

                            $group_values[] = [
                                'label' => mysqli_real_escape_string($conn, $v_label),
                                'price' => floatval($_POST['variant_prices'][$index][$v_idx] ?? $price),
                                'image' => $v_image_name // Lưu ảnh (cũ hoặc mới)
                            ];
                        }
                    }
                }
                if (!empty($group_values)) {
                    $variant_data[] = [
                        'name' => mysqli_real_escape_string($conn, $v_name),
                        'values' => $group_values
                    ];
                }
            }
        }
    }
    $variants_json = mysqli_real_escape_string($conn, json_encode($variant_data, JSON_UNESCAPED_UNICODE));

    // Cập nhật thông tin cơ bản kèm theo cột variants mới
    $sql = "UPDATE products SET name='$name', price='$price', stock_quantity='$stock', 
            category_id='$category_id', description='$description', variants='$variants_json' WHERE id=$id";
    
    // Xử lý ảnh CHÍNH của sản phẩm (nếu thay đổi)
    if (!empty($_FILES['image']['name'])) {
        $image_name = time() . "_" . $_FILES['image']['name'];
        if (move_uploaded_file($_FILES['image']['tmp_name'], "../uploads/" . $image_name)) {
            mysqli_query($conn, "UPDATE products SET image='$image_name' WHERE id=$id");
        }
    }

    if (mysqli_query($conn, $sql)) {
        echo "<script>alert('Cập nhật thành công!'); window.location='manage_products.php';</script>";
        exit();
    } else {
        echo "Lỗi: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Sửa sản phẩm - JETBEE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .variant-box { background: #fff; border: 1px solid #dee2e6; border-radius: 8px; padding: 15px; margin-bottom: 15px; }
        .img-preview { width: 40px; height: 40px; object-fit: cover; border: 1px solid #ddd; border-radius: 4px; margin-left: 5px; }
    </style>
</head>
<body>
    <div class="container mt-5 mb-5">
        <div class="row justify-content-center">
            <div class="col-md-10">
                <div class="card shadow border-0">
                    <div class="card-header bg-primary text-white p-3">
                        <h4 class="mb-0">Cập Nhật Sản Phẩm</h4>
                    </div>
                    <div class="card-body p-4">
                        <form action="" method="POST" enctype="multipart/form-data">
                            <div class="row mb-3">
                                <div class="col-md-8">
                                    <label class="form-label fw-bold">Tên sản phẩm</label>
                                    <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($product['name']); ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">Số lượng kho hàng</label>
                                    <input type="number" name="stock_quantity" class="form-control" min="0" value="<?php echo $product['stock_quantity']; ?>" required>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Giá bán (đ)</label>
                                    <input type="number" name="price" class="form-control" value="<?php echo $product['price']; ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Danh mục</label>
                                    <select name="category_id" class="form-select">
                                        <?php 
                                        $cats = mysqli_query($conn, "SELECT * FROM categories");
                                        while($c = mysqli_fetch_assoc($cats)) {
                                            $selected = ($c['id'] == $product['category_id']) ? "selected" : "";
                                            echo "<option value='".$c['id']."' $selected>".$c['category_name']."</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-4 p-3 border rounded bg-light">
                                <label class="form-label fw-bold text-primary"><i class="bi bi-layers me-2"></i>Phân loại sản phẩm</label>
                                <div id="variant-container">
                                <?php foreach ($existing_variants as $index => $group): ?>
                                    <div class="variant-box shadow-sm p-3 mb-3 border rounded bg-white" id="group-<?php echo $index; ?>">
                                        <div class="d-flex justify-content-between mb-3">
                                            <input type="text" name="variant_names[]" class="form-control form-control-sm w-50 fw-bold border-primary" value="<?php echo htmlspecialchars($group['name']); ?>" placeholder="Tên nhóm (VD: Màu sắc)">
                                            <button type="button" class="btn-close" onclick="this.parentElement.parentElement.remove()"></button>
                                        </div>
                                        <div id="options-<?php echo $index; ?>">
                                            <?php foreach ($group['values'] as $v_idx => $v_data): 
                                                $label = is_array($v_data) ? $v_data['label'] : $v_data;
                                                $v_price = is_array($v_data) ? ($v_data['price'] ?? $product['price']) : $product['price'];
                                                $v_image = is_array($v_data) ? ($v_data['image'] ?? '') : '';
                                            ?>
                                                <div class="input-group input-group-sm mb-2 align-items-center">
                                                    <input type="text" name="variant_values[<?php echo $index; ?>][]" class="form-control" value="<?php echo htmlspecialchars($label); ?>" placeholder="Giá trị" style="flex: 2;">
                                                    
                                                    <input type="number" name="variant_prices[<?php echo $index; ?>][]" class="form-control" value="<?php echo $v_price; ?>" placeholder="Giá riêng" style="flex: 1;">
                                                    
                                                    <input type="file" name="variant_images[<?php echo $index; ?>][]" class="form-control" accept="image/*" style="flex: 2;">
                                                    
                                                    <input type="hidden" name="existing_variant_images[<?php echo $index; ?>][]" value="<?php echo htmlspecialchars($v_image); ?>">
                                                    
                                                    <?php if(!empty($v_image)): ?>
                                                        <img src="../uploads/<?php echo $v_image; ?>" class="img-preview" title="Ảnh hiện tại">
                                                    <?php endif; ?>

                                                    <?php if ($v_idx === 0): ?>
                                                        <button type="button" class="btn btn-secondary ms-1" onclick="addOption(<?php echo $index; ?>)">+</button>
                                                    <?php else: ?>
                                                        <button type="button" class="btn btn-outline-danger ms-1" onclick="this.parentElement.remove()">-</button>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary mt-2" onclick="addVariantGroup()">
                                    <i class="bi bi-plus-circle"></i> Thêm nhóm phân loại mới
                                </button>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Hình ảnh chính</label>
                                <input type="file" name="image" class="form-control" accept="image/*">
                                <div class="mt-2">
                                    <small class="text-muted d-block mb-1">Ảnh chính hiện tại:</small>
                                    <img src="../uploads/<?php echo $product['image']; ?>" class="border rounded" style="width: 100px;">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Mô tả sản phẩm</label>
                                <textarea name="description" class="form-control" rows="5"><?php echo htmlspecialchars($product['description']); ?></textarea>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" name="btnUpdate" class="btn btn-primary btn-lg fw-bold">LƯU THAY ĐỔI</button>
                                <a href="manage_products.php" class="btn btn-outline-secondary">Hủy bỏ</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
let groupIdx = <?php echo count($existing_variants); ?>;

function addVariantGroup() {
    const container = document.getElementById('variant-container');
    const html = `
        <div class="variant-box shadow-sm p-3 mb-3 border rounded bg-white" id="group-${groupIdx}">
            <div class="d-flex justify-content-between mb-3">
                <input type="text" name="variant_names[]" class="form-control form-control-sm w-50 fw-bold border-primary" placeholder="Tên nhóm (VD: Màu sắc)">
                <button type="button" class="btn-close" onclick="this.parentElement.parentElement.remove()"></button>
            </div>
            <div id="options-${groupIdx}">
                <div class="input-group input-group-sm mb-2 align-items-center">
                    <input type="text" name="variant_values[${groupIdx}][]" class="form-control" placeholder="Giá trị (VD: Trắng)" style="flex: 2;">
                    <input type="number" name="variant_prices[${groupIdx}][]" class="form-control" placeholder="Giá (đ)" style="flex: 1;">
                    <input type="file" name="variant_images[${groupIdx}][]" class="form-control" accept="image/*" style="flex: 2;">
                    <button type="button" class="btn btn-secondary ms-1" onclick="addOption(${groupIdx})">+</button>
                </div>
            </div>
        </div>`;
    container.insertAdjacentHTML('beforeend', html);
    groupIdx++;
}

function addOption(id) {
    const optContainer = document.getElementById(`options-${id}`);
    const html = `
        <div class="input-group input-group-sm mb-2 align-items-center">
            <input type="text" name="variant_values[${id}][]" class="form-control" placeholder="Giá trị tiếp theo" style="flex: 2;">
            <input type="number" name="variant_prices[${id}][]" class="form-control" placeholder="Giá (đ)" style="flex: 1;">
            <input type="file" name="variant_images[${id}][]" class="form-control" accept="image/*" style="flex: 2;">
            <button type="button" class="btn btn-outline-danger ms-1" onclick="this.parentElement.remove()">-</button>
        </div>`;
    optContainer.insertAdjacentHTML('beforeend', html);
}
    </script>
</body>
</html>