<?php
session_start();
include '../config/db.php';

// Kiểm tra quyền người bán
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'seller') {
    header("Location: ../login.php");
    exit();
}

if (isset($_POST['btnUpload'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $price = $_POST['price'];
    $category_id = $_POST['category_id'];
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $user_id = $_SESSION['user_id'];
    $stock = intval($_POST['stock_quantity']); 

    // --- XỬ LÝ PHÂN LOẠI LINH HOẠT CÓ ẢNH & GIÁ (JSON) ---
    $variant_data = [];
    if (isset($_POST['variant_names'])) {
        foreach ($_POST['variant_names'] as $index => $v_name) {
            if (!empty($v_name)) {
                $group_values = [];
                // Duyệt qua từng giá trị trong nhóm này
                if (isset($_POST['variant_values'][$index])) {
                    foreach ($_POST['variant_values'][$index] as $v_idx => $v_label) {
                        if (!empty($v_label)) {
                            $v_image_name = '';

                            // XỬ LÝ UPLOAD ẢNH CHO BIẾN THỂ
                            // Kiểm tra xem có file ảnh được upload ở vị trí tương ứng không
                            if (isset($_FILES['variant_images']['name'][$index][$v_idx]) && 
                                $_FILES['variant_images']['error'][$index][$v_idx] == 0) {
                                
                                $file_tmp = $_FILES['variant_images']['tmp_name'][$index][$v_idx];
                                $file_name = time() . "_" . $v_idx . "_" . $_FILES['variant_images']['name'][$index][$v_idx];
                                
                                if (move_uploaded_file($file_tmp, "../uploads/" . $file_name)) {
                                    $v_image_name = $file_name;
                                }
                            }

                            // Tạo cấu trúc dữ liệu chuẩn JSON
                            $group_values[] = [
                                'label' => mysqli_real_escape_string($conn, $v_label),
                                'price' => floatval($_POST['variant_prices'][$index][$v_idx] ?? $price),
                                'image' => $v_image_name // Lưu tên ảnh vào JSON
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
    // Mã hóa thành JSON (Đảm bảo tiếng Việt không bị lỗi font)
    $variants_json = mysqli_real_escape_string($conn, json_encode($variant_data, JSON_UNESCAPED_UNICODE));

    // Lấy ID cửa hàng
    $store_query = mysqli_query($conn, "SELECT id FROM stores WHERE user_id = '$user_id'");
    $store = mysqli_fetch_assoc($store_query);
    $store_id = $store['id'];

    // Xử lý Upload ảnh chính của sản phẩm
    $image_name = "";
    if (!empty($_FILES['image']['name'])) {
        $image_name = time() . "_main_" . $_FILES['image']['name'];
        move_uploaded_file($_FILES['image']['tmp_name'], "../uploads/" . $image_name);
    }

    $sql = "INSERT INTO products (store_id, category_id, name, price, description, image, stock_quantity, variants) 
            VALUES ('$store_id', '$category_id', '$name', '$price', '$description', '$image_name', '$stock', '$variants_json')";
    
    if (mysqli_query($conn, $sql)) {
        echo "<script>alert('Đăng sản phẩm thành công!'); window.location='manage_products.php';</script>";
    } else {
        echo "Lỗi: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thêm Sản Phẩm - JETBEE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .card { border-radius: 12px; }
        .variant-box { background: #fdfdfd; border: 1px solid #edf2f7; }
    </style>
</head>
<body>
<div class="container mt-5 mb-5">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-primary text-white p-3">
                    <h4 class="mb-0"><i class="bi bi-plus-circle me-2"></i>Thêm Sản Phẩm Mới</h4>
                </div>
                <div class="card-body p-4">
                    <form action="" method="POST" enctype="multipart/form-data">
                        <div class="row mb-3">
                            <div class="col-md-8">
                                <label class="form-label fw-bold">Tên sản phẩm</label>
                                <input type="text" name="name" class="form-control" placeholder="Ví dụ: Bàn phím cơ JETBEE K1" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Số lượng kho hàng</label>
                                <input type="number" name="stock_quantity" class="form-control" min="0" value="1" required>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Giá bán (đ)</label>
                                <input type="number" name="price" class="form-control" placeholder="Ví dụ: 500000" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Danh mục</label>
                                <select name="category_id" class="form-select" required>
                                    <option value="">-- Chọn danh mục --</option>
                                    <?php 
                                    $cats = mysqli_query($conn, "SELECT * FROM categories");
                                    while($c = mysqli_fetch_assoc($cats)) {
                                        echo "<option value='".$c['id']."'>".$c['category_name']."</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>

                        <div class="mb-4 p-3 border rounded bg-light">
                            <label class="form-label fw-bold text-primary"><i class="bi bi-layers me-2"></i>Phân loại sản phẩm (Có ảnh & giá riêng)</label>
                            <div id="variant-container"></div>
                            <button type="button" class="btn btn-sm btn-outline-primary mt-2" onclick="addVariantGroup()">
                                <i class="bi bi-plus-circle"></i> Thêm nhóm phân loại mới
                            </button>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Hình ảnh chính</label>
                            <input type="file" name="image" class="form-control" accept="image/*" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Mô tả chi tiết</label>
                            <textarea name="description" class="form-control" rows="5" placeholder="Nhập thông tin chi tiết sản phẩm..."></textarea>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" name="btnUpload" class="btn btn-primary btn-lg fw-bold">ĐĂNG SẢN PHẨM</button>
                            <a href="manage_products.php" class="btn btn-link text-secondary">Hủy bỏ</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let groupIdx = 0;

// Thêm nhóm mới (VD: Màu sắc)
function addVariantGroup() {
    const container = document.getElementById('variant-container');
    const html = `
        <div class="variant-box p-3 mb-3 border rounded shadow-sm bg-white" id="group-${groupIdx}">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <input type="text" name="variant_names[]" class="form-control form-control-sm w-50 fw-bold border-primary" placeholder="Tên nhóm (VD: Màu sắc)">
                <button type="button" class="btn-close" onclick="this.parentElement.parentElement.remove()"></button>
            </div>
            <div id="options-${groupIdx}">
                <div class="input-group input-group-sm mb-2 align-items-center">
                    <input type="text" name="variant_values[${groupIdx}][]" class="form-control" placeholder="Giá trị (VD: Trắng)" style="flex: 2;">
                    <input type="number" name="variant_prices[${groupIdx}][]" class="form-control" placeholder="Giá (đ)" style="flex: 1;">
                    <input type="file" name="variant_images[${groupIdx}][]" class="form-control" accept="image/*" style="flex: 2;">
                    <button type="button" class="btn btn-secondary" onclick="addOption(${groupIdx})">+</button>
                </div>
            </div>
        </div>`;
    container.insertAdjacentHTML('beforeend', html);
    groupIdx++;
}

// Thêm tùy chọn mới vào nhóm (VD: Đen, Đỏ...)
function addOption(id) {
    const optContainer = document.getElementById(`options-${id}`);
    const html = `
        <div class="input-group input-group-sm mb-2 align-items-center">
            <input type="text" name="variant_values[${id}][]" class="form-control" placeholder="Giá trị tiếp theo" style="flex: 2;">
            <input type="number" name="variant_prices[${id}][]" class="form-control" placeholder="Giá (đ)" style="flex: 1;">
            <input type="file" name="variant_images[${id}][]" class="form-control" accept="image/*" style="flex: 2;">
            <button type="button" class="btn btn-outline-danger" onclick="this.parentElement.remove()">-</button>
        </div>`;
    optContainer.insertAdjacentHTML('beforeend', html);
}
</script>
</body>
</html>