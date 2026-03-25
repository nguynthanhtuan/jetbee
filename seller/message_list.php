<?php
session_start();
include '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("location: ../auth/login.php");
}

$shop_owner_id = $_SESSION['user_id'];

// Lấy danh sách những người đã nhắn tin cho Shop (Distinct để không trùng)
// Logic: Lấy tất cả tin nhắn mà người nhận là Shop, gom nhóm theo người gửi
$sql = "SELECT DISTINCT users.id, users.username, users.email 
        FROM messages 
        JOIN users ON messages.outgoing_msg_id = users.id 
        WHERE messages.incoming_msg_id = {$shop_owner_id}
        ORDER BY messages.id DESC";

$query = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Hộp thư của Shop | JetBee Seller</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background: #f5f5fa; }
        .user-row { transition: 0.2s; cursor: pointer; background: white; border-bottom: 1px solid #eee; }
        .user-row:hover { background: #f0f9ff; }
        .avatar { width: 50px; height: 50px; border-radius: 50%; object-fit: cover; }
    </style>
</head>
<body>
    <div class="container mt-4">
        <h4 class="mb-3 fw-bold text-primary"><i class="bi bi-chat-quote-fill"></i> Tin nhắn từ Khách hàng</h4>
        
        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <?php if(mysqli_num_rows($query) > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php while($row = mysqli_fetch_assoc($query)): ?>
                            <a href="chat_reply.php?to_user_id=<?php echo $row['id']; ?>" class="list-group-item list-group-item-action p-3 d-flex align-items-center">
                                <img src="https://ui-avatars.com/api/?name=<?php echo $row['username']; ?>&background=random" class="avatar me-3">
                                <div class="flex-grow-1">
                                    <h6 class="mb-1 fw-bold"><?php echo htmlspecialchars($row['username']); ?></h6>
                                    <small class="text-muted"><?php echo $row['email']; ?></small>
                                </div>
                                <span class="badge bg-primary rounded-pill"><i class="bi bi-chat-dots"></i> Chat ngay</span>
                            </a>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="p-5 text-center text-muted">
                        <i class="bi bi-inbox fs-1"></i>
                        <p class="mt-2">Chưa có tin nhắn nào từ khách hàng.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="mt-3">
            <a href="dashboard.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Quay lại Dashboard</a>
        </div>
    </div>
</body>
</html>