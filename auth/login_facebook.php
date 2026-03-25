<?php
session_start();
include '../config/db.php';

if (isset($_GET['access_token'])) {
    $access_token = $_GET['access_token'];
    // Lấy thông tin từ Facebook Graph API
    $url = "https://graph.facebook.com/me?fields=id,name,email&access_token=" . $access_token;
    $user_data = json_decode(file_get_contents($url), true);

    if (isset($user_data['email'])) {
        $email = mysqli_real_escape_string($conn, $user_data['email']);
        $name = mysqli_real_escape_string($conn, $user_data['name']);

        $res = mysqli_query($conn, "SELECT * FROM users WHERE email = '$email'");
        if (mysqli_num_rows($res) > 0) {
            $user = mysqli_fetch_assoc($res);
        } else {
            // SỬA TẠI ĐÂY: Dùng biến $name thay vì cắt email
            $username = $name; 
            mysqli_query($conn, "INSERT INTO users (username, email, role) VALUES ('$username', '$email', 'buyer')");
            $user = ['id' => mysqli_insert_id($conn), 'username' => $username, 'role' => 'buyer'];
        }

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['avatar'] = $row['avatar'];
        header("Location: ../index.php");
        exit();
    }
}
header("Location: ../login.php?error=fb_failed");
?>