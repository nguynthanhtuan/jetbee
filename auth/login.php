<?php
session_start();
include '../config/db.php';

$error = "";
// Sửa đoạn này ở đầu file login.php
if (isset($_POST['btnLogin']) || isset($_POST['username'])) { // Kiểm tra cả 2 trường hợp tên nút hoặc dữ liệu post
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE username = '$username'";
    $res = mysqli_query($conn, $sql);

    if (mysqli_num_rows($res) > 0) {
        $user = mysqli_fetch_assoc($res);
        
        // KIỂM TRA MẬT KHẨU: 
        // Nếu bạn đang lưu mật khẩu THÔ trong DB (không mã hóa), hãy dùng: if ($password == $user['password'])
        // Nếu bạn lưu mật khẩu MÃ HÓA, giữ nguyên password_verify bên dưới:
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role']; // Quan trọng để phân quyền
            $_SESSION['avatar'] = $user['avatar'];
            header("Location: ../index.php");
            exit();
        } else {
            $error = "Mật khẩu không chính xác!";
        }
    } else {
        $error = "Tên đăng nhập không tồn tại!";
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Đăng nhập | JETBEE</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

<style>
:root { --jetbee-blue:#00abff; }

body {
    font-family: 'Inter', sans-serif;
    background:#f5f5fa;
    margin:0;
}

/* ===== HEADER ===== */
.tiki-header {
    background:white;
    padding:0px 0;
    border-bottom:1px solid #eee;
}
.brand-name {
    color:var(--jetbee-blue);
    font-size:2rem;
    font-weight:800;
    text-decoration:none;
}

/* ===== AUTH WRAPPER ===== */
.auth-wrapper {
    position: relative;
    min-height: 600px; /* Tăng chiều cao để banner hiển thị đầy đủ hơn */
    display: flex;
    align-items: center;
    /* background: #00abff; */
    overflow: hidden;
}

/* ===== BANNER NỀN ===== */
.banner-bg {
    position: absolute;
    inset: 0;
    background: url("../uploads/banner_login.png") center/cover no-repeat; /* Đổi contain thành cover để lấp đầy */
    opacity: 1;
}

/* ===== LOGIN CARD (FORM) ===== */
.auth-card {
    position: relative;
    z-index: 10;
    background: white;
    border-radius: 16px;
    padding: 25px; 
    max-width: 400px; /* Tăng nhẹ chiều rộng để form không bị quá dài */
    width: 100%;
    box-shadow: 0 15px 35px rgba(0,0,0,0.2);
    /* Căn chỉnh vị trí để khớp với khoảng trắng bên phải của banner */
    margin-right: 50px; 
}

/* Thu nhỏ khoảng cách các thành phần bên trong để form ngắn lại */
.auth-card h2 { font-size: 1.5rem; margin-bottom: 5px; }
.auth-card .form-control { margin-bottom: 10px !important; }
.auth-card .divider { margin: 15px 0; }
.error-space { height: auto; min-height: 20px; margin-bottom: 10px; }

/* ===== FORM ===== */
.form-control {
    background:#f0f2f5;
    border:none;
    padding:12px;
    border-radius:8px;
}
.form-control:focus {
    background:white;
    box-shadow:none;
    border:1px solid var(--jetbee-blue);
}

.btn-jetbee {
    background:var(--jetbee-blue);
    color:white;
    font-weight:700;
    padding:12px;
    border-radius:8px;
    border:none;
}
.btn-jetbee:hover {
    background:#0088cc;
}

/* ===== ERROR ===== */
.error-space {
    height:45px;
    margin-bottom:10px;
}

/* ===== DIVIDER ===== */
.divider {
    display:flex;
    align-items:center;
    margin:25px 0;
    color:#999;
    font-size:.8rem;
}
.divider::before,
.divider::after {
    content:"";
    flex:1;
    height:1px;
    background:#eee;
}
.divider span { padding:0 10px; }
</style>
</head>

<body>

<header class="tiki-header">
    <div class="container d-flex align-items-center">
        <a href="#" class="brand-name">JETBEE</a>
        <span class="ms-3 ps-3 border-start fs-5 fw-bold">Đăng nhập</span>
    </div>
</header>

<main class="auth-wrapper">
    <div class="banner-bg"></div>

    <div class="container position-relative">
        <div class="row align-items-center">

            <!-- TEXT BÊN TRÁI -->
            <div class="col-lg-7 d-none d-lg-block text-white">
                <h1 class="display-3 fw-bold mb-4"></h1>
                <p class="fs-4">
                    <!-- Tiếp tục hành trình mua sắm <br>
                    với hàng ngàn ưu đãi tại JETBEE -->
                </p>
            </div>

            <!-- FORM -->
            <div class="col-lg-5 d-flex justify-content-center justify-content-lg-end">
                <div class="auth-card">

                    <h2 class="fw-bold mb-1">Mừng bạn trở lại,</h2>
                    <p class="text-muted small">Đăng nhập tài khoản của bạn</p>

                    <div class="error-space">
                        <?php if($error): ?>
                        <div class="alert alert-danger py-2 px-3 small border-0 m-0">
                            <i class="bi bi-exclamation-circle me-2"></i><?= $error ?>
                        </div>
                        <?php endif; ?>
                    </div>

                    <form method="POST">
                        <label>Tên đăng nhập</label>
                        <input type="text" name="username" class="form-control mb-3" required>

                        <label>Mật khẩu</label>
                        <input type="password" name="password" class="form-control mb-3" required>

                        <button name="btnLogin" class="btn btn-jetbee w-100">
                            ĐĂNG NHẬP
                        </button>
                    </form>

                    <div class="text-end mt-2">
                        <a href="forgot_password.php" class="small text-muted">Quên mật khẩu?</a>
                    </div>

                    <div class="divider"><span>Hoặc</span></div>

                    <button id="google-login-btn" class="btn btn-outline-secondary w-100 mb-2">
                        <img src="https://upload.wikimedia.org/wikipedia/commons/c/c1/Google_%22G%22_logo.svg" width="18"> Google
                    </button>

                    <button id="facebook-login-btn" class="btn btn-outline-secondary w-100">
                        <img src="https://upload.wikimedia.org/wikipedia/commons/0/05/Facebook_Logo_(2019).png" width="18"> Facebook
                    </button>

                    <div class="text-center mt-4 pt-3 border-top">
                        <span class="small text-muted">Chưa có tài khoản?</span>
                        <a href="register.php" class="fw-bold ms-1">Đăng ký ngay</a>
                    </div>

                </div>
            </div>

        </div>
    </div>
</main>

<?php include '../footer.php'; ?>

<script src="https://accounts.google.com/gsi/client" async defer></script>
<script async defer crossorigin="anonymous" src="https://connect.facebook.net/vi_VN/sdk.js"></script>

<script>
    // 1. XỬ LÝ GOOGLE
    function handleCredentialResponse(response) {
        window.location.href = "login_google.php?id_token=" + response.credential;
    }

    // 2. XỬ LÝ FACEBOOK
    window.fbAsyncInit = function() {
        FB.init({
            appId      : '862281633113728', // App ID của bạn
            cookie     : true,
            xfbml      : true,
            version    : 'v18.0'
        });
    };

    function loginWithFacebook() {
        FB.login(function(response) {
            if (response.status === 'connected') {
                window.location.href = "login_facebook.php?access_token=" + response.authResponse.accessToken;
            }
        }, {scope: 'public_profile,email'});
    }

    // 3. GẮN SỰ KIỆN KHI TRANG LOAD XONG
    window.onload = function () {
        // Khởi tạo Google
        google.accounts.id.initialize({
            client_id: "301220575316-vk12dc2devc7kc0eth88n3s445948nud.apps.googleusercontent.com",
            callback: handleCredentialResponse,
            ux_mode: 'popup' // Đảm bảo luôn hiện popup khi click
        });

        // SỬA LẠI ĐOẠN NÀY ĐỂ BẬT GOOGLE CHẮC CHẮN HƠN
        const gBtn = document.getElementById('google-login-btn');
        if(gBtn) {
            gBtn.onclick = (e) => {
                e.preventDefault();
                // Thay vì dùng .prompt(), dùng renderButton ẩn để kích hoạt bảng chọn
                google.accounts.id.prompt((notification) => {
                    if (notification.isNotDisplayed() || notification.isSkippedMoment()) {
                        // Nếu One Tap bị chặn, ép buộc hiện bảng chọn tài khoản
                        google.accounts.id.renderButton(
                            document.getElementById("google-login-btn"),
                            { theme: "outline", size: "large" } 
                        );
                        // Click lại lần nữa vào nút ẩn vừa tạo
                        document.querySelector('div[role="button"]').click();
                    }
                });
            };
        }

        // Nút Facebook giữ nguyên vì bạn đã bật được popup thành công
        const fbBtn = document.getElementById('facebook-login-btn');
        if(fbBtn) {
            fbBtn.onclick = (e) => {
                e.preventDefault();
                loginWithFacebook();
            };
        }
    }
</script>
</body>
</html>