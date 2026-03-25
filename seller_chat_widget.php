<?php
// --- PHẦN 1: API XỬ LÝ AJAX ---
if (isset($_POST['action']) && isset($_POST['is_ajax'])) {
    
    ob_start(); 
    session_start();
    error_reporting(0); 
    ini_set('display_errors', 0);

    if (file_exists('config/db.php')) include 'config/db.php';
    elseif (file_exists('../config/db.php')) include '../config/db.php';
    else { echo json_encode(['error' => 'DB not found']); exit; }

    if (!isset($_SESSION['user_id'])) { echo json_encode(['error' => 'No session']); exit; }
    
    $my_id = $_SESSION['user_id'];
    header('Content-Type: application/json'); 

    // API 1: Lấy danh sách khách hàng
    if ($_POST['action'] == 'get_conversations') {
        // (Giữ nguyên logic cũ, chỉ sửa phần hiển thị Avatar mặc định)
        $sql = "SELECT u.id, u.username,
                (SELECT msg FROM messages 
                 WHERE (incoming_msg_id = $my_id AND outgoing_msg_id = u.id) 
                    OR (incoming_msg_id = u.id AND outgoing_msg_id = $my_id) 
                 ORDER BY id DESC LIMIT 1) as last_msg,
                 
                (SELECT created_at FROM messages 
                 WHERE (incoming_msg_id = $my_id AND outgoing_msg_id = u.id) 
                    OR (incoming_msg_id = u.id AND outgoing_msg_id = $my_id) 
                 ORDER BY id DESC LIMIT 1) as last_time,
                 
                (SELECT COUNT(*) FROM messages 
                 WHERE incoming_msg_id = $my_id AND outgoing_msg_id = u.id AND status = 0) as unread
                 
                FROM users u
                WHERE u.id IN (
                    SELECT DISTINCT outgoing_msg_id FROM messages WHERE incoming_msg_id = $my_id
                    UNION
                    SELECT DISTINCT incoming_msg_id FROM messages WHERE outgoing_msg_id = $my_id
                )
                ORDER BY last_time DESC";
        
        $query = mysqli_query($conn, $sql);
        $output = "";
        $total_unread = 0;

        if ($query && mysqli_num_rows($query) > 0) {
            while ($row = mysqli_fetch_assoc($query)) {
                $total_unread += $row['unread'];
                $active = (isset($_POST['active_id']) && $_POST['active_id'] == $row['id']) ? 'active' : '';
                $bold = ($row['unread'] > 0) ? 'fw-bold text-dark' : 'text-muted';
                $badge = ($row['unread'] > 0) ? '<span class="badge bg-danger rounded-pill ms-auto">'.$row['unread'].'</span>' : '';
                $user_avatar = "https://ui-avatars.com/api/?name=".urlencode($row['username'])."&background=random";
                $time = $row['last_time'] ? date('H:i d/m', strtotime($row['last_time'])) : '';

                $output .= '
                <div class="user-item d-flex align-items-center p-2 '.$active.'" onclick="loadSellerChat('.$row['id'].', \''.addslashes($row['username']).'\')">
                    <img src="'.$user_avatar.'" class="rounded-circle border me-2" width="45" height="45" style="object-fit:cover;">
                    <div class="flex-grow-1 overflow-hidden" style="min-width: 0;">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-truncate text-dark" style="font-size:14px; max-width: 130px;">'.htmlspecialchars($row['username']).'</span>
                            <small class="text-muted ms-1" style="font-size:10px;">'.$time.'</small>
                        </div>
                        <div class="d-flex align-items-center justify-content-between">
                            <small class="text-truncate '.$bold.'" style="max-width: 150px; display:block;">'.htmlspecialchars($row['last_msg']).'</small>
                            '.$badge.'
                        </div>
                    </div>
                </div>';
            }
        } else {
            $output = '<div class="text-center small text-muted mt-5 pt-5"><i class="bi bi-inbox fs-1 opacity-50"></i><br>Hộp thư trống</div>';
        }
        
        ob_clean();
        echo json_encode(['html' => $output, 'total_unread' => $total_unread]);
        exit;
    }

    // API 2: Lấy chi tiết tin nhắn (CẬP NHẬT MỚI: THÊM GIỜ VÀ TRẠNG THÁI)
    if ($_POST['action'] == 'get_messages_detail') {
        $customer_id = intval($_POST['customer_id']);
        mysqli_query($conn, "UPDATE messages SET status = 1 WHERE incoming_msg_id = {$my_id} AND outgoing_msg_id = {$customer_id}");

        $sql = "SELECT * FROM messages 
                WHERE (outgoing_msg_id = {$my_id} AND incoming_msg_id = {$customer_id}) 
                OR (outgoing_msg_id = {$customer_id} AND incoming_msg_id = {$my_id}) 
                ORDER BY id ASC";
        $query = mysqli_query($conn, $sql);
        $output = "";
        
        if ($query && mysqli_num_rows($query) > 0) {
            while ($row = mysqli_fetch_assoc($query)) {
                // Lấy giờ (Ví dụ: 10:30)
                $msg_time = date('H:i', strtotime($row['created_at']));
                
                if ($row['outgoing_msg_id'] == $my_id) { 
                    // --- TIN NHẮN MÌNH GỬI (Outgoing) ---
                    // Kiểm tra trạng thái: 1 = Đã xem, 0 = Đã gửi
                    $status_text = ($row['status'] == 1) ? "Đã xem" : "Đã gửi";
                    $status_icon = ($row['status'] == 1) ? '<i class="bi bi-check-all text-primary"></i>' : '<i class="bi bi-check"></i>';
                    
                    $output .= '<div class="chat outgoing">
                                    <div class="details">
                                        <p>'.$row['msg'].'</p>
                                        <div class="msg-status">'.$msg_time.' • '.$status_text.' '.$status_icon.'</div>
                                    </div>
                                </div>';
                } else { 
                    // --- TIN NHẮN KHÁCH GỬI (Incoming) ---
                    $output .= '<div class="chat incoming">
                                    <div class="details">
                                        <p>'.$row['msg'].'</p>
                                        <div class="msg-status">'.$msg_time.'</div>
                                    </div>
                                </div>';
                }
            }
        } else {
            $output = '<div class="text-center text-muted mt-5 small">Chưa có tin nhắn nào.</div>';
        }
        ob_clean(); echo $output; exit;
    }
}
?>

<?php if(isset($_SESSION['user_id'])): 
    $root_path = "/shopee_project/"; 
    if($_SERVER['SERVER_NAME'] == 'localhost') {
        $path_parts = explode('/', $_SERVER['PHP_SELF']);
        if(count($path_parts) > 2 && !in_array($path_parts[1], ['admin','seller','buyer'])) {
             $root_path = "/" . $path_parts[1] . "/";
        }
    }
?>

<button id="seller-chat-btn" onclick="toggleSellerWidget()">
    <i class="bi bi-chat-dots-fill"></i>
    <span class="ms-2 d-none d-md-inline">Chat</span>
    <span id="seller-total-badge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-light" style="display:none; font-size: 0.7rem;">0</span>
</button>

<div id="seller-chat-container" class="shadow-lg">
    <div class="chat-sidebar">
        <div class="sidebar-header d-flex align-items-center justify-content-between">
            <h6 class="m-0 fw-bold text-primary"><i class="bi bi-chat-quote"></i> Tin nhắn</h6>
        </div>
        <div class="p-2 border-bottom bg-white">
            <input type="text" class="form-control form-control-sm rounded-pill bg-light border-0" placeholder="Tìm kiếm...">
        </div>
        <div class="user-list" id="seller-user-list">
            <div class="text-center mt-5 pt-5">
                <div class="spinner-border text-primary spinner-border-sm"></div>
            </div>
        </div>
    </div>

    <div class="chat-main">
        <div class="chat-main-header shadow-sm">
            <div id="chat-header-info">
                <span id="current-chat-name" class="fw-bold text-dark">Chọn khách hàng</span>
            </div>
            <button onclick="toggleSellerWidget()" class="btn btn-sm btn-light rounded-circle"><i class="bi bi-x-lg"></i></button>
        </div>

        <div class="chat-content" id="seller-chat-box">
            <div class="d-flex align-items-center justify-content-center h-100 text-muted flex-column">
                <i class="bi bi-chat-square-text fs-1 mb-3 opacity-25"></i>
                <p>Chọn một khách hàng để xem tin nhắn</p>
            </div>
        </div>

        <form class="chat-input-area" id="seller-chat-form" style="display:none;" autocomplete="off">
            <input type="text" name="incoming_id" id="target_customer_id" hidden>
            <input type="text" name="message" class="form-control form-control-sm me-2 rounded-pill bg-light" placeholder="Nhập tin nhắn..." id="seller-input-msg">
            <button class="btn btn-primary btn-sm rounded-circle shadow-sm" style="width:38px;height:38px;"><i class="bi bi-send-fill"></i></button>
        </form>
    </div>
</div>

<style>
    /* CSS Cũ */
    #seller-chat-btn { position: fixed; bottom: 20px; right: 20px; background: #00abff; color: white; border: none; padding: 10px 20px; border-radius: 50px; box-shadow: 0 4px 15px rgba(0,171,255,0.4); z-index: 9999; font-weight: bold; transition: 0.3s; display: flex; align-items: center; }
    #seller-chat-btn:hover { background: #0088cc; transform: translateY(-3px); }
    #seller-chat-container { position: fixed; bottom: 85px; right: 20px; width: 800px; height: 500px; background: white; border-radius: 12px; z-index: 9999; display: none; border: 1px solid #e0e0e0; overflow: hidden; font-family: Helvetica, Arial, sans-serif; }
    @media (max-width: 768px) { #seller-chat-container { width: 95%; right: 2.5%; height: 70vh; bottom: 80px; } .chat-sidebar { width: 70px !important; } .user-item .flex-grow-1, .sidebar-header h6 { display: none; } .sidebar-header { justify-content: center; } }
    .chat-sidebar { width: 280px; border-right: 1px solid #f0f0f0; background: #fff; display: flex; flex-direction: column; }
    .sidebar-header { height: 55px; padding: 0 15px; border-bottom: 1px solid #f0f0f0; }
    .user-list { flex: 1; overflow-y: auto; }
    .user-item { cursor: pointer; border-bottom: 1px solid #f9f9f9; transition: 0.2s; }
    .user-item:hover, .user-item.active { background: #eef8ff; }
    
    /* CSS Chat Chính */
    .chat-main { flex: 1; display: flex; flex-direction: column; background: white; }
    .chat-main-header { height: 55px; padding: 0 15px; border-bottom: 1px solid #f0f0f0; display: flex; align-items: center; justify-content: space-between; background: white; z-index: 10; }
    .chat-content { flex: 1; padding: 15px; overflow-y: auto; background: #fff; display: flex; flex-direction: column; gap: 8px; }
    .chat-input-area { padding: 10px; border-top: 1px solid #f0f0f0; display: flex; align-items: center; background: white; }

    /* CSS Bong bóng chat (Giữ nguyên fix lỗi hiển thị dọc) */
    .chat-main .chat { display: flex; width: 100%; margin-bottom: 5px; flex-direction: column; } /* Thêm flex-col để status nằm dưới */
    .chat-main .details { max-width: 75%; display: flex; flex-direction: column; }
    
    .chat-main .details p { 
        padding: 8px 14px; border-radius: 18px; word-wrap: break-word; margin: 0; font-size: 0.95rem; line-height: 1.4; 
    }
    
    /* CSS Mới: Trạng thái & Giờ */
    .msg-status { font-size: 10px; margin-top: 3px; color: #aaa; }
    
    .chat-main .outgoing { align-items: flex-end; }
    .chat-main .outgoing .details { align-items: flex-end; }
    .chat-main .outgoing .details p { background: #00abff; color: white; border-bottom-right-radius: 2px; }
    .chat-main .outgoing .msg-status { text-align: right; }

    .chat-main .incoming { align-items: flex-start; }
    .chat-main .incoming .details { align-items: flex-start; }
    .chat-main .incoming .details p { background: #f1f0f0; color: #333; border-bottom-left-radius: 2px; }
    .chat-main .incoming .msg-status { text-align: left; }
</style>

<script>
    const sellerWidget = document.getElementById('seller-chat-container');
    const userListDiv = document.getElementById('seller-user-list');
    const chatContentDiv = document.getElementById('seller-chat-box');
    const sellerForm = document.getElementById('seller-chat-form');
    let currentCustomerId = null;
    
    const widgetApiUrl = '<?php echo $root_path; ?>seller_chat_widget.php';
    const chatProcessUrl = '<?php echo $root_path; ?>chat_process.php';

    function toggleSellerWidget() {
        if (sellerWidget.style.display === 'flex') {
            sellerWidget.style.display = 'none';
        } else {
            sellerWidget.style.display = 'flex';
            loadConversations();
            scrollToBottom();
        }
    }

    function loadConversations() {
        let formData = new FormData();
        formData.append('action', 'get_conversations');
        formData.append('is_ajax', '1'); 
        if(currentCustomerId) formData.append('active_id', currentCustomerId);

        fetch(widgetApiUrl, { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if(sellerWidget.style.display === 'flex' && data.html && userListDiv.innerHTML !== data.html) {
                userListDiv.innerHTML = data.html;
            }
            const badge = document.getElementById('seller-total-badge');
            const menuBadge = document.getElementById('menu-msg-badge');
            const headerBadge = document.getElementById('header-chat-badge');
            
            if(data.total_unread > 0) {
                if(badge) { badge.innerText = data.total_unread; badge.style.display = 'block'; }
                if(menuBadge) { menuBadge.innerText = data.total_unread; menuBadge.style.display = 'inline-block'; }
                if(headerBadge) { headerBadge.innerText = data.total_unread; headerBadge.style.display = 'block'; }
            } else {
                if(badge) badge.style.display = 'none';
                if(menuBadge) menuBadge.style.display = 'none';
                if(headerBadge) headerBadge.style.display = 'none';
            }
        })
        .catch(err => { console.error(err); });
    }

    window.loadSellerChat = function(userId, username) {
        currentCustomerId = userId;
        document.getElementById('target_customer_id').value = userId;
        document.getElementById('current-chat-name').innerText = username;
        sellerForm.style.display = 'flex';
        refreshChatBox();
        setTimeout(scrollToBottom, 200);
    }

    function refreshChatBox() {
        if(!currentCustomerId) return;
        let formData = new FormData();
        formData.append('action', 'get_messages_detail');
        formData.append('is_ajax', '1');
        formData.append('customer_id', currentCustomerId);

        fetch(widgetApiUrl, { method: 'POST', body: formData })
        .then(res => res.text())
        .then(html => {
            if(chatContentDiv.innerHTML !== html) {
                chatContentDiv.innerHTML = html;
                scrollToBottom();
            }
        });
    }

    sellerForm.onsubmit = function(e) {
        e.preventDefault();
        const input = document.getElementById('seller-input-msg');
        if(!input.value.trim()) return;

        let formData = new FormData(sellerForm);
        let xhr = new XMLHttpRequest();
        xhr.open("POST", chatProcessUrl, true);
        xhr.onload = ()=>{
            if(xhr.readyState === XMLHttpRequest.DONE && xhr.status === 200){
                input.value = "";
                refreshChatBox();
                loadConversations(); 
                setTimeout(scrollToBottom, 200);
            }
        }
        xhr.send(formData);
    }

    function scrollToBottom() {
        chatContentDiv.scrollTop = chatContentDiv.scrollHeight;
    }

    // Chạy kiểm tra liên tục (cả khi đóng widget) để cập nhật badge
    setInterval(() => {
        loadConversations(); 
        if(sellerWidget.style.display === 'flex' && currentCustomerId) {
            refreshChatBox();
        }
    }, 3000);

    document.addEventListener('DOMContentLoaded', loadConversations);
</script>

<?php endif; ?>