<?php 
  session_start();
  include_once "config/db.php"; 
  
  if(!isset($_SESSION['user_id'])){ header("location: auth/login.php"); }
  
  $shop_id = mysqli_real_escape_string($conn, $_GET['shop_id']); 

  // --- SỬA Ở ĐÂY: Lấy user_id của chủ shop ---
  $sql = mysqli_query($conn, "SELECT * FROM stores WHERE id = {$shop_id}");
  if(mysqli_num_rows($sql) > 0){
    $row = mysqli_fetch_assoc($sql);
    $shop_name = $row['store_name'];
    $shop_owner_id = $row['user_id']; // <-- QUAN TRỌNG: Lấy ID tài khoản người bán
    $shop_logo = !empty($row['store_logo']) ? 'uploads/'.$row['store_logo'] : 'https://via.placeholder.com/50';
  } else {
    // Nếu shop lỗi thì quay về trang chủ
    header("location: index.php");
  }
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat với <?php echo $shop_name; ?> | JetBee</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        body { background: #f0f2f5; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; height: 100vh; overflow: hidden; display: flex; justify-content: center; align-items: center; }
        .chat-container { width: 100%; max-width: 500px; height: 90vh; background: #fff; display: flex; flex-direction: column; border-radius: 15px; box-shadow: 0 5px 25px rgba(0,0,0,0.1); overflow: hidden; }
        .chat-header { background: linear-gradient(90deg, #00abff, #0088cc); color: white; padding: 15px; display: flex; align-items: center; gap: 15px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); z-index: 10; }
        .back-icon { color: white; font-size: 1.2rem; cursor: pointer; text-decoration: none; }
        .shop-avatar { width: 45px; height: 45px; border-radius: 50%; object-fit: cover; border: 2px solid white; background: white; }
        .shop-info h6 { margin: 0; font-weight: bold; font-size: 1rem; }
        .shop-status { font-size: 0.75rem; opacity: 0.9; display: flex; align-items: center; gap: 5px; }
        .active-dot { width: 8px; height: 8px; background: #00ff00; border-radius: 50%; display: inline-block; }
        .chat-box { flex: 1; overflow-y: auto; padding: 20px; background: #eef1f5; display: flex; flex-direction: column; gap: 10px; scroll-behavior: smooth; }
        .chat-box::-webkit-scrollbar { width: 6px; }
        .chat-box::-webkit-scrollbar-thumb { background: #ccc; border-radius: 10px; }
        .chat { display: flex; width: 100%; }
        .chat .details { max-width: 75%; }
        .chat .details p { padding: 10px 15px; font-size: 0.95rem; line-height: 1.4; border-radius: 18px; margin: 0; box-shadow: 0 1px 2px rgba(0,0,0,0.1); word-wrap: break-word; }
        .chat.incoming { justify-content: flex-start; }
        .chat.incoming .details p { background: #fff; color: #333; border-bottom-left-radius: 2px; border: 1px solid #e0e0e0; }
        .chat.outgoing { justify-content: flex-end; }
        .chat.outgoing .details p { background: #00abff; color: #fff; border-bottom-right-radius: 2px; }
        .msg-status { font-size: 10px; margin-top: 3px; opacity: 0.7; display: flex; align-items: center; gap: 3px; }
        .chat.outgoing .details { display: flex; flex-direction: column; align-items: flex-end; }
        .chat.outgoing .msg-status { color: #333; margin-right: 5px; }
        .chat.incoming .details { display: flex; flex-direction: column; align-items: flex-start; }
        .chat.incoming .msg-status { color: #777; margin-left: 5px; }
        .typing-area { padding: 15px; background: white; border-top: 1px solid #ddd; display: flex; align-items: center; gap: 10px; }
        .input-field { flex: 1; padding: 10px 15px; border-radius: 25px; border: 1px solid #ddd; outline: none; background: #f9f9f9; transition: 0.2s; }
        .input-field:focus { border-color: #00abff; background: white; }
        .btn-send { width: 45px; height: 45px; border: none; background: #00abff; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: 0.2s; font-size: 1.2rem; }
        .btn-send:hover { background: #0088cc; transform: scale(1.05); }
        .btn-back-shop { font-size: 0.8rem; background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.4); padding: 4px 10px; border-radius: 15px; color: white; text-decoration: none; margin-left: auto; transition: 0.2s; }
        .btn-back-shop:hover { background: rgba(255,255,255,0.3); color: white; }
    </style>
</head>
<body>

    <div class="chat-container">
        <header class="chat-header">
            <a href="seller/shop.php?id=<?php echo $shop_id; ?>" class="back-icon"><i class="bi bi-arrow-left"></i></a>
            <img src="<?php echo $shop_logo; ?>" alt="Logo" class="shop-avatar">
            <div class="shop-info">
                <h6><?php echo htmlspecialchars($shop_name); ?></h6>
                <div class="shop-status"><span class="active-dot"></span> Đang hoạt động</div>
            </div>
            <a href="seller/shop.php?id=<?php echo $shop_id; ?>" class="btn-back-shop">Ghé Shop <i class="bi bi-shop"></i></a>
        </header>

        <div class="chat-box">
            <div class="text-center text-muted mt-5"><div class="spinner-border text-primary spinner-border-sm"></div> Đang tải...</div>
        </div>

        <form action="#" class="typing-area" autocomplete="off">
            <input type="text" name="outgoing_id" value="<?php echo $_SESSION['user_id']; ?>" hidden>
            
            <input type="text" name="incoming_id" value="<?php echo $shop_owner_id; ?>" hidden>
            
            <button type="button" class="btn btn-light text-secondary rounded-circle" style="width: 40px; height: 40px;"><i class="bi bi-plus-lg"></i></button>
            <input type="text" name="message" class="input-field" placeholder="Nhập tin nhắn...">
            <button class="btn-send"><i class="bi bi-send-fill"></i></button>
        </form>
    </div>

    <script>
        const form = document.querySelector(".typing-area"),
        inputField = form.querySelector(".input-field"),
        sendBtn = form.querySelector(".btn-send"),
        chatBox = document.querySelector(".chat-box");

        form.onsubmit = (e)=>{ e.preventDefault(); }
        inputField.focus();

        sendBtn.onclick = ()=>{
            let xhr = new XMLHttpRequest();
            xhr.open("POST", "chat_process.php", true);
            xhr.onload = ()=>{
                if(xhr.readyState === XMLHttpRequest.DONE){
                    if(xhr.status === 200){
                        inputField.value = ""; 
                        scrollToBottom();
                    }
                }
            }
            let formData = new FormData(form); 
            xhr.send(formData);
        }

        chatBox.onmouseenter = ()=>{ chatBox.classList.add("active"); }
        chatBox.onmouseleave = ()=>{ chatBox.classList.remove("active"); }

        setInterval(() =>{
            let xhr = new XMLHttpRequest();
            xhr.open("POST", "chat_process.php", true);
            xhr.onload = ()=>{
                if(xhr.readyState === XMLHttpRequest.DONE){
                    if(xhr.status === 200){
                        chatBox.innerHTML = xhr.response;
                        if(!chatBox.classList.contains("active")){
                            scrollToBottom();
                        }
                    }
                }
            }
            
            let formData = new FormData();
            formData.append('outgoing_id', form.querySelector("input[name='outgoing_id']").value);
            formData.append('incoming_id', form.querySelector("input[name='incoming_id']").value);
            formData.append('get_chat', 'true');
            
            xhr.send(formData);
        }, 500);

        function scrollToBottom(){ chatBox.scrollTop = chatBox.scrollHeight; }
    </script>
</body>
</html>