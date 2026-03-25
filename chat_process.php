<?php
session_start();
include_once "config/db.php"; 

if(isset($_SESSION['user_id'])){
    $outgoing_id = $_SESSION['user_id'];
    $incoming_id = mysqli_real_escape_string($conn, $_POST['incoming_id']);

    // --- 1. XỬ LÝ GỬI TIN NHẮN ---
    if(isset($_POST['message'])){
        $message = mysqli_real_escape_string($conn, $_POST['message']);
        if(!empty($message)){
            // Mặc định status = 0 (Chưa xem)
            $sql = mysqli_query($conn, "INSERT INTO messages (incoming_msg_id, outgoing_msg_id, msg, status) 
                                        VALUES ({$incoming_id}, {$outgoing_id}, '{$message}', 0)") or die();
        }
    }
    
    // --- 2. XỬ LÝ LẤY TIN NHẮN & CẬP NHẬT ĐÃ XEM ---
    if(isset($_POST['get_chat'])){
        
        // Cập nhật trạng thái "Đã xem" cho những tin nhắn mả ĐỐI PHƯƠNG gửi cho MÌNH
        // (Tức là incoming_msg_id là mình, outgoing_msg_id là họ)
        $update_query = "UPDATE messages SET status = 1 WHERE incoming_msg_id = {$outgoing_id} AND outgoing_msg_id = {$incoming_id}";
        mysqli_query($conn, $update_query);

        // Lấy tin nhắn ra
        $output = "";
        $sql = "SELECT * FROM messages 
                WHERE (outgoing_msg_id = {$outgoing_id} AND incoming_msg_id = {$incoming_id}) 
                OR (outgoing_msg_id = {$incoming_id} AND incoming_msg_id = {$outgoing_id}) 
                ORDER BY id ASC";
        $query = mysqli_query($conn, $sql);
        
        if(mysqli_num_rows($query) > 0){
            while($row = mysqli_fetch_assoc($query)){
                // Format giờ (Ví dụ: 10:30)
                $time = date('H:i', strtotime($row['created_at'])); 
                
                if($row['outgoing_msg_id'] === $outgoing_id){ 
                    // --> Tin nhắn CỦA MÌNH gửi đi
                    // Kiểm tra xem họ đã xem chưa
                    $status_text = ($row['status'] == 1) ? "Đã xem" : "Đã gửi";
                    $status_icon = ($row['status'] == 1) ? '<i class="bi bi-check-all text-primary"></i>' : '<i class="bi bi-check"></i>';

                    $output .= '<div class="chat outgoing">
                                    <div class="details">
                                        <p>'. $row['msg'] .'</p>
                                        <div class="msg-status">'. $time .' • '. $status_text . ' ' . $status_icon .'</div>
                                    </div>
                                </div>';
                }else{ 
                    // --> Tin nhắn CỦA HỌ gửi đến
                    $output .= '<div class="chat incoming">
                                    <div class="details">
                                        <p>'. $row['msg'] .'</p>
                                        <div class="msg-status">'. $time .'</div>
                                    </div>
                                </div>';
                }
            }
        }else{
            $output .= '<div class="text-center text-muted mt-5">Chưa có tin nhắn nào. Hãy nói "Xin chào"!</div>';
        }
        echo $output;
    }
} else {
    echo "Vui lòng đăng nhập.";
}
?>