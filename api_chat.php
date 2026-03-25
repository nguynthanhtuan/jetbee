<?php
// File: api_chat.php
session_start();
include_once "config/db.php";
$response = ['status' => 'error', 'total' => 0];

if (isset($_SESSION['user_id'])) {
    $uid = $_SESSION['user_id'];
    if (isset($_GET['action']) && $_GET['action'] == 'count_unread') {
        // Đếm tin nhắn gửi đến mình mà chưa xem
        $sql = "SELECT COUNT(*) as total FROM messages WHERE incoming_msg_id = {$uid} AND status = 0";
        $query = mysqli_query($conn, $sql);
        if ($query) {
            $response['status'] = 'success';
            $response['total'] = mysqli_fetch_assoc($query)['total'];
        }
    }
}
header('Content-Type: application/json');
echo json_encode($response);
?>