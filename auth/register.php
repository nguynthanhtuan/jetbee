<?php
session_start();
include '../config/db.php';

$error = "";
if (isset($_POST['btnRegister'])) {
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = mysqli_real_escape_string($conn, $_POST['role']); 

    // Kiểm tra trùng lặp
    $check = mysqli_query($conn, "SELECT id FROM users WHERE username = '$username' OR email = '$email'");
    
    if (mysqli_num_rows($check) > 0) {
        $error = "Tên đăng nhập hoặc Email đã tồn tại trong hệ thống!";
    } else {
        // Thực hiện chèn dữ liệu
        $sql = "INSERT INTO users (username, email, password, role) VALUES ('$username', '$email', '$password', '$role')";
        
        if (mysqli_query($conn, $sql)) {
            // QUAN TRỌNG: Phải có exit() sau header để dừng script ngay lập tức
            header("Location: login.php?register=success");
            exit(); 
        } else {
            $error = "Lỗi SQL: " . mysqli_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký | JETBEE</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        :root { --jetbee-blue: #00abff; }
        body { font-family: 'Inter', sans-serif; background: #f5f5fa; margin: 0; }

        /* HEADER */
        .tiki-header { background: white; padding: 10px 0; border-bottom: 1px solid #eee; }
        .brand-name { color: var(--jetbee-blue); font-size: 1.8rem; font-weight: 800; text-decoration: none; }

        /* AUTH SECTION - BANNER TRÀN VIỀN */
        .auth-section {
            /* Dùng ảnh làm background để tự động trải đầy khung */
            background-image: url("../uploads/banner_login.png");
            background-size: cover; /* Ảnh phủ kín diện tích */
            background-position: center; /* Căn giữa ảnh */
            background-repeat: no-repeat;
            background-color: var(--jetbee-blue); /* Màu nền dự phòng */
            
            min-height: 600px; /* Độ cao cố định cho vùng banner */
            display: flex;
            align-items: center;
        }

        /* Container này giới hạn độ rộng của Form để nó không bị dạt quá xa lề phải */
        .form-container-limit {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: flex-end; /* Đẩy form về bên phải */
            padding: 0 20px;
        }

        .auth-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
        }

        /* FORM ELEMENTS */
        .form-control { background: #f0f2f5; border: none; padding: 12px; border-radius: 10px; font-size: 0.95rem; margin-bottom: 12px; }
        .form-control:focus { background: white; border: 1px solid var(--jetbee-blue); box-shadow: none; }
        .btn-jetbee { background: var(--jetbee-blue); color: white; font-weight: 700; padding: 12px; border-radius: 10px; border: none; transition: 0.3s; margin-top: 10px; }
        .btn-jetbee:hover { background: #0088cc; transform: translateY(-1px); }
        
        /* ROLE SELECTION */
        .role-selection { display: flex; gap: 10px; margin-bottom: 15px; }
        .role-item { flex: 1; }
        .role-item input { display: none; }
        .role-label { 
            display: block; text-align: center; padding: 10px; border: 1px solid #ddd; 
            border-radius: 10px; cursor: pointer; font-size: 0.9rem; transition: 0.3s;
        }
        .role-item input:checked + .role-label { 
            border-color: var(--jetbee-blue); background: rgba(0, 171, 255, 0.1); color: var(--jetbee-blue); font-weight: 600; 
        }

        .error-space { min-height: 45px; margin-bottom: 5px; }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .auth-section { background-image: none; background-color: #f5f5fa; min-height: auto; padding: 40px 0; }
            .form-container-limit { justify-content: center; }
            .auth-card { box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        }
    </style>
</head>
<body>

<header class="tiki-header">
    <div class="container d-flex align-items-center">
        <a href="index.php" class="brand-name">JETBEE</a>
        <span class="ms-3 ps-3 border-start fs-5 fw-bold">Đăng ký</span>
    </div>
</header>

<main class="auth-section">
    <div class="form-container-limit">
        <div class="auth-card">
            <h3 class="fw-bold mb-1">Xin chào,</h3>
            <p class="text-muted small mb-3">Tạo tài khoản mới tại JETBEE</p>

            <div class="error-space">
                <?php if($error): ?>
                <div class="alert alert-danger py-2 px-3 small border-0 m-0">
                    <i class="bi bi-exclamation-circle me-2"></i><?= $error ?>
                </div>
                <?php endif; ?>
            </div>

            <form method="POST">
                <input type="text" name="username" class="form-control" placeholder="Tên đăng nhập" required>
                <input type="email" name="email" class="form-control" placeholder="Email" required>
                <input type="password" name="password" class="form-control" placeholder="Mật khẩu" required>
                
                <p class="small fw-bold mb-2">Bạn đăng ký với tư cách:</p>
                <div class="role-selection">
                    <div class="role-item">
                        <input type="radio" name="role" value="buyer" id="buyer" checked>
                        <label for="buyer" class="role-label">Người Mua</label>
                    </div>
                    <div class="role-item">
                        <input type="radio" name="role" value="seller" id="seller">
                        <label for="seller" class="role-label">Người Bán</label>
                    </div>
                </div>

                <button type="submit" name="btnRegister" class="btn btn-jetbee w-100">ĐĂNG KÝ NGAY</button>
            </form>

            <div class="text-center mt-4 pt-3 border-top">
                <span class="small text-muted">Đã có tài khoản?</span>
                <a href="login.php" class="fw-bold ms-1 text-decoration-none" style="color: var(--jetbee-blue)">Đăng nhập</a>
            </div>
        </div>
    </div>
</main>
<?php include '../footer.php'; ?>
</body>
</html>