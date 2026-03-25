<?php
session_start();
include '../config/db.php';

if (!isset($_GET['id_token'])) {
    header("Location: login.php");
    exit();
}

$id_token = $_GET['id_token'];

// Gọi API Google để xác thực và lấy thông tin người dùng
$url = "https://oauth2.googleapis.com/tokeninfo?id_token=" . $id_token;
$response = file_get_contents($url);
$user_data = json_decode($response, true);

if (isset($user_data['email'])) {
    $email = mysqli_real_escape_string($conn, $user_data['email']);
    $name = mysqli_real_escape_string($conn, $user_data['name']);

    // 1. Kiểm tra Email trong bảng users
    $sql = "SELECT * FROM users WHERE email = '$email'";
    $res = mysqli_query($conn, $sql);
    
    if (mysqli_num_rows($res) > 0) {
        // Nếu đã có tài khoản: Lấy thông tin để đăng nhập
        $user = mysqli_fetch_assoc($res);
    } else {
        // Nếu chưa có: Tự động tạo tài khoản mới (mặc định là buyer)
        $username = explode('@', $email)[0]; // Lấy phần trước @ làm tên
        $insert = "INSERT INTO users (username, email, role) VALUES ('$username', '$email', 'buyer')";
        mysqli_query($conn, $insert);
        
        $new_id = mysqli_insert_id($conn);
        $user = ['id' => $new_id, 'username' => $username, 'role' => 'buyer'];
    }

    // 2. Thiết lập Session đăng nhập
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['avatar'] = $row['avatar'];

    // 3. Chuyển hướng theo vai trò
    if ($user['role'] == 'seller') {
        header("Location: ../seller/dashboard.php");
    } else {
        header("Location: ../index.php");
    }
    exit();
} else {
    die("Xác thực Google thất bại. Vui lòng thử lại!");
}
?>