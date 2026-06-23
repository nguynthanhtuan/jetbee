# JETBEE — Sàn Thương Mại Điện Tử

<div align="center">
  <img src="https://img.shields.io/badge/PHP-8.x-blue?logo=php" alt="PHP">
  <img src="https://img.shields.io/badge/MySQL-8.x-orange?logo=mysql" alt="MySQL">
  <img src="https://img.shields.io/badge/Bootstrap-5.3-purple?logo=bootstrap" alt="Bootstrap">
  <img src="https://img.shields.io/badge/XAMPP-8.x-red?logo=apachefriends" alt="XAMPP">
  <img src="https://img.shields.io/badge/PWA-Ready-green?logo=googlechrome" alt="PWA">
</div>

<br>

> **JETBEE** là một sàn thương mại điện tử được xây dựng bằng PHP thuần (không dùng framework), MySQL và Bootstrap 5. Hỗ trợ ba vai trò người dùng: **Admin**, **Seller** và **Buyer**, với đầy đủ các tính năng mua bán online hiện đại.

---

##  Mục Lục

- [Tính năng](#-tính-năng)
- [Công nghệ sử dụng](#-công-nghệ-sử-dụng)
- [Cấu trúc thư mục](#-cấu-trúc-thư-mục)
- [Cài đặt](#-cài-đặt)
- [Cấu hình](#-cấu-hình)
- [Hướng dẫn sử dụng](#-hướng-dẫn-sử-dụng)
- [Cơ sở dữ liệu](#-cơ-sở-dữ-liệu)

---

## Tính Năng

### Buyer (Người mua)
- Đăng ký / Đăng nhập (Email + Mật khẩu, Google OAuth, Facebook Login)
- Trang chủ với banner carousel, Flash Sale đếm ngược, danh mục sản phẩm
- Tìm kiếm & lọc sản phẩm theo danh mục, sắp xếp theo giá / bán chạy
- Giỏ hàng (thêm, cập nhật số lượng, xóa, chọn từng shop)
- Thanh toán với hỗ trợ COD và VNPAY
- Voucher giảm giá (lưu voucher, áp dụng khi thanh toán)
- JETBEE Coin (kiếm coin sau mỗi đơn hàng, dùng coin để giảm giá tối đa 10%)
- Wishlist (danh sách yêu thích)
- Quản lý đơn hàng (xem trạng thái, xác nhận nhận hàng, hủy đơn)
- Thông báo real-time (polling 15 giây)
- Chat với seller
- Hồ sơ cá nhân (đổi avatar, thông tin)
- Progressive Web App (PWA) — cài đặt về thiết bị như app

### Seller (Người bán)
- Tạo và quản lý cửa hàng
- Quản lý sản phẩm (thêm, sửa, xóa, phân loại/variant)
- Dashboard doanh thu với biểu đồ (Chart.js) — 7 hoặc 30 ngày
- Xử lý đơn hàng (duyệt, giao hàng, in phiếu)
- Tạo mã giảm giá (voucher) riêng cho shop
- Chat với khách hàng
- Xem đơn hàng đã giao

### Admin
- Tổng quan hệ thống
- Quản lý người dùng
- Quản lý cửa hàng
- Quản lý danh mục
- Quản lý đơn hàng
- Quản lý voucher hệ thống (tạo, gia hạn, xóa)
- Quản lý Flash Sale (thêm, bật/tắt, xóa)
- Quản lý vận chuyển

---

## 🛠 Công Nghệ Sử Dụng

| Thành phần | Công nghệ |
|------------|-----------|
| Backend | PHP 8.x (thuần, không framework) |
| Database | MySQL 8.x |
| Frontend | HTML5, CSS3, JavaScript (ES6+) |
| UI Framework | Bootstrap 5.3 |
| Icons | Bootstrap Icons 1.11 |
| AJAX | jQuery 3.6 |
| Charts | Chart.js |
| Slider | Swiper.js 11 |
| Alerts | SweetAlert2 |
| Multi-select | Select2 |
| Auth bên thứ 3 | Google Identity Services, Facebook SDK |
| Server | XAMPP (Apache + PHP + MySQL) |
| PWA | Web App Manifest + Service Worker |

---

## 📁 Cấu Trúc Thư Mục

```
shopee_project/
│
├── 📂 admin/               # Trang quản trị Admin
│   ├── dashboard.php
│   ├── manage_categories.php
│   ├── manage_flash_sales.php
│   ├── manage_orders.php
│   ├── manage_shipping.php
│   ├── manage_stores.php
│   ├── manage_users.php
│   ├── manage_vouchers.php
│   └── order_detail.php
│
├── 📂 auth/                # Xác thực người dùng
│   ├── login.php
│   ├── login_google.php
│   ├── login_facebook.php
│   ├── login_process.php
│   ├── register.php
│   ├── forgot_password.php
│   ├── reset_password.php
│   ├── verify_otp.php
│   └── logout.php
│
├── 📂 buyer/               # Trang dành cho người mua
│   ├── my_coins.php
│   ├── my_orders.php
│   ├── my_vouchers.php
│   ├── my_wishlist.php
│   ├── order_detail.php
│   └── save_voucher.php
│
├── 📂 seller/              # Trang dành cho người bán
│   ├── dashboard.php
│   ├── add_product.php
│   ├── edit_product.php
│   ├── manage_products.php
│   ├── delete_product.php
│   ├── create_store.php
│   ├── shop.php
│   ├── shop_profile.php
│   ├── order_detail.php
│   ├── delivered_orders.php
│   ├── vouchers.php
│   ├── message_list.php
│   ├── print_label.php
│   ├── sidebar.php
│   └── footer.php
│
├── 📂 config/
│   └── db.php              # Kết nối cơ sở dữ liệu
│
├── 📂 notifications/       # Module thông báo
├── 📂 uploads/             # File upload (ảnh sản phẩm, avatar, banner)
│
├── index.php               # Trang chủ
├── header.php              # Header dùng chung
├── footer.php              # Footer dùng chung
├── product_detail.php      # Chi tiết sản phẩm
├── cart.php                # Giỏ hàng
├── checkout.php            # Thanh toán
├── add_to_cart.php         # Xử lý thêm vào giỏ
├── remove_cart.php         # Xóa khỏi giỏ hàng
├── all_vouchers.php        # Tất cả voucher
├── toggle_wishlist.php     # Toggle yêu thích
├── profile.php             # Hồ sơ cá nhân
├── chat.php                # Chat
├── chat_process.php        # Xử lý chat
├── get_notifications.php   # Lấy thông báo
├── api_check_notif.php     # API kiểm tra thông báo
├── payment_gateway.php     # Cổng thanh toán
├── setup_tables.php        # Script tạo bảng DB
├── manifest.json           # PWA Manifest
├── sw.js                   # Service Worker (PWA)
└── README.md
```

---

## Cài Đặt

### Yêu cầu hệ thống
- **XAMPP** 8.x (hoặc bất kỳ server Apache + PHP 8.x + MySQL)
- PHP >= 7.4 (khuyến nghị 8.x)
- MySQL >= 5.7

### Các bước cài đặt

**1. Clone / tải dự án về thư mục htdocs**
```bash
# Đặt thư mục dự án tại:
C:\xampp\htdocs\shopee_project\
```

**2. Import cơ sở dữ liệu**

Mở **phpMyAdmin** (`http://localhost/phpmyadmin`), tạo database mới tên `tikitaka` rồi import file SQL:
```
Tạo database: tikitaka
Charset: utf8mb4_unicode_ci
```

**3. Tạo các bảng bổ sung**

Truy cập URL sau để chạy script tạo bảng:
```
http://localhost/shopee_project/setup_tables.php
```
> Xóa file `setup_tables.php` sau khi chạy xong để bảo mật.

**4. Khởi động XAMPP**
- Bật **Apache** và **MySQL** trong XAMPP Control Panel

**5. Truy cập website**
```
http://localhost/shopee_project/
```

---

## ⚙️ Cấu Hình

### Kết nối Database — `config/db.php`
```php
$host   = "localhost";
$user   = "root";        // Username MySQL
$pass   = "";            // Password MySQL (mặc định XAMPP để trống)
$dbname = "tikitaka";    // Tên database
```

### Đăng nhập Google OAuth — `auth/login.php`
```javascript
google.accounts.id.initialize({
    client_id: "YOUR_GOOGLE_CLIENT_ID.apps.googleusercontent.com",
    callback: handleCredentialResponse,
});
```
> Đăng ký tại [Google Cloud Console](https://console.cloud.google.com/) → Credentials → OAuth 2.0 Client ID

### Đăng nhập Facebook — `auth/login.php`
```javascript
FB.init({
    appId: 'YOUR_FACEBOOK_APP_ID',
    version: 'v18.0'
});
```
> Đăng ký tại [Facebook Developers](https://developers.facebook.com/)

### Đường dẫn gốc — `header.php`
```php
$base_url = '/shopee_project/';
```

---

## 📖 Hướng Dẫn Sử Dụng

### Tạo tài khoản Admin
Vào phpMyAdmin, chạy lệnh SQL sau:
```sql
UPDATE users SET role = 'admin' WHERE username = 'your_username';
```

### Tài khoản mặc định (sau khi đăng ký)
- **Buyer**: Đăng ký tài khoản mới → chọn "Người Mua"
- **Seller**: Đăng ký tài khoản mới → chọn "Người Bán" → tạo cửa hàng

### Luồng hoạt động chính

```
Buyer đặt hàng → Seller nhận thông báo → Seller duyệt & giao hàng 
→ Buyer xác nhận nhận hàng → Đơn hoàn thành → Buyer nhận Coin
```

### JETBEE Coin
- Mỗi **10.000đ** chi tiêu = **1 Coin**
- Khi thanh toán, có thể dùng Coin để giảm tối đa **10%** giá trị đơn hàng

---

## 🗄 Cơ Sở Dữ Liệu

### Các bảng chính

| Bảng | Mô tả |
|------|-------|
| `users` | Người dùng (id, username, email, password, role, avatar, ...) |
| `stores` | Cửa hàng của seller |
| `products` | Sản phẩm (name, price, stock_quantity, sold_count, ...) |
| `categories` | Danh mục sản phẩm |
| `orders` | Đơn hàng (buyer_id, store_id, total_amount, status, ...) |
| `order_items` | Chi tiết sản phẩm trong đơn hàng |
| `cart` | Giỏ hàng lưu DB (tùy chọn) |
| `vouchers` | Mã giảm giá (store_id=0 là voucher Admin) |
| `user_vouchers` | Voucher đã lưu của từng user |
| `wishlists` | Sản phẩm yêu thích |
| `flash_sales` | Flash sale (giá, thời gian, trạng thái) |
| `user_coins` | Số dư Coin của user |
| `coin_transactions` | Lịch sử giao dịch Coin |
| `notifications` | Thông báo hệ thống |
| `messages` | Tin nhắn chat |

### Trạng thái đơn hàng

```
pending → processing → shipping → completed
                              ↘ cancelled
```

---

## Bảo Mật

- Mật khẩu được mã hóa bằng `password_hash()` / `password_verify()` (bcrypt)
- Input từ người dùng được escape bằng `mysqli_real_escape_string()` trước khi INSERT/UPDATE
- Kiểm tra session và role trên mọi trang cần xác thực
- `intval()` được dùng cho các tham số số nguyên trong query

---

## PWA (Progressive Web App)

Website hỗ trợ cài đặt như app native:
- Manifest tại `manifest.json`
- Service Worker tại `sw.js` (cache offline)
- Theme color: `#00abff`

---

## Đóng Góp

Dự án được phát triển cho mục đích học tập. Mọi đóng góp hoặc báo lỗi đều được chào đón!

---

<div align="center">
  <strong>JETBEE</strong> — Mua sắm tiện lợi, giá tốt mỗi ngày 🐝
</div>
