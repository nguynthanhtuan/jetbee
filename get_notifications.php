<?php
session_start();
include 'config/db.php';

// Định nghĩa đường dẫn gốc (để tránh lỗi khi gọi file từ thư mục con)
$base_url = '/shopee_project/'; 

if (!isset($_SESSION['user_id'])) {
    echo '<div class="p-3 text-center text-muted">Vui lòng đăng nhập.</div>';
    exit();
}

$user_id = $_SESSION['user_id'];
$sql = "SELECT * FROM notifications WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 10";
$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) > 0) {
    echo '<div class="list-group list-group-flush">';
    while ($row = mysqli_fetch_assoc($result)) {
        // Giao diện: Chưa đọc (0) thì đậm & nền xám nhạt, Đã đọc (1) thì nền trắng
        $bg_class = ($row['is_read'] == 0) ? 'bg-light fw-bold' : 'bg-white';
        $icon_color = ($row['is_read'] == 0) ? 'text-primary' : 'text-secondary';
        $icon_bell = ($row['is_read'] == 0) ? '<i class="bi bi-bell-fill"></i>' : '<i class="bi bi-bell"></i>';
        
        $link = !empty($row['link']) ? $row['link'] : '';
        
        // Thêm attribute data để JS xử lý dễ hơn
        echo '
        <a href="javascript:void(0);" 
           class="list-group-item list-group-item-action border-0 py-3 '.$bg_class.'" 
           onclick="markAndGo('.$row['id'].', \''.$link.'\', this)">
            
            <div class="d-flex w-100 align-items-center">
                <div class="me-3 fs-4 notification-icon-wrapper '.$icon_color.'">
                    '.$icon_bell.'
                </div>
                <div>
                    <div class="mb-1 text-dark" style="font-size: 0.9rem;">'.htmlspecialchars($row['title']).'</div>
                    <div class="text-muted text-truncate" style="font-size: 0.8rem; max-width: 220px;">'.htmlspecialchars($row['message']).'</div>
                    <small class="text-secondary" style="font-size: 0.7rem;">'.date('H:i d/m', strtotime($row['created_at'])).'</small>
                </div>
            </div>
        </a>';
    }
    echo '</div>';
} else {
    echo '
    <div class="text-center py-5">
        <img src="https://deo.shopeemobile.com/shopee/shopee-pcmall-live-sg/assets/99e561e3944805a023e87a81d4869600.png" width="80" class="mb-3 opacity-50">
        <p class="text-muted small">Chưa có thông báo nào</p>
    </div>';
}
?>

<script>
function markAndGo(id, url, element) {
    // 1. Xử lý giao diện ngay lập tức (để người dùng thấy phản hồi nhanh)
    if (element.classList.contains('fw-bold')) {
        element.classList.remove('bg-light', 'fw-bold');
        element.classList.add('bg-white');
        
        // Đổi màu cái chuông nhỏ bên trong
        let iconDiv = element.querySelector('.notification-icon-wrapper');
        if(iconDiv) {
            iconDiv.classList.remove('text-primary');
            iconDiv.classList.add('text-secondary');
            iconDiv.innerHTML = '<i class="bi bi-bell"></i>';
        }

        // Trừ số trên Badge đỏ ở Header (nếu có)
        let badge = document.querySelector('.custom-badge');
        if (badge) {
            let count = parseInt(badge.innerText);
            if (count > 1) {
                badge.innerText = count - 1;
            } else {
                badge.style.display = 'none';
                // Tắt rung chuông lớn
                let bigBell = document.getElementById('notifDropdown');
                if(bigBell) bigBell.classList.remove('bell-active');
            }
        }
    }

    // 2. Gửi request cập nhật Database và CHỜ XONG mới chuyển trang
    $.ajax({
        url: '<?php echo $base_url; ?>mark_read.php',
        type: 'POST',
        data: { notif_id: id },
        success: function(response) {
            // Server đã nhận lệnh -> Giờ mới chuyển trang
            if (url && url !== '' && url !== '#') {
                window.location.href = url;
            }
        },
        error: function() {
            // Kể cả lỗi cũng cho chuyển trang
            if (url && url !== '' && url !== '#') {
                window.location.href = url;
            }
        }
    });
}
</script>