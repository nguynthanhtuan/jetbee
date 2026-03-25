<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">

<style>
    /* CSS Cấu trúc Footer */
    .shopee-footer {
        background-color: #fbfbfb;
        color: rgba(0,0,0,.54);
        padding-top: 3rem;
        font-family: 'Roboto', sans-serif;
        border-top: 4px solid #ee4d2d; /* Đổi màu cam Shopee cho đồng bộ */
        font-size: 0.85rem;
    }
    
    /* Chia 5 cột trên màn hình lớn */
    @media (min-width: 992px) {
        .col-lg-2-4 {
            flex: 0 0 auto;
            width: 20%;
        }
    }

    .shopee-footer .footer-heading {
        font-size: .75rem;
        font-weight: 700;
        color: rgba(0,0,0,.87);
        margin-bottom: 1.25rem;
        text-transform: uppercase;
        margin-top: 10px;
    }
    
    .shopee-footer ul {
        list-style: none;
        padding: 0;
        margin-bottom: 1rem;
    }
    
    .shopee-footer ul li {
        margin-bottom: .5rem;
    }
    
    .shopee-footer ul li a {
        color: rgba(0,0,0,.54);
        text-decoration: none;
        font-size: 0.8rem;
    }
    
    .shopee-footer ul li a:hover {
        color: #ee4d2d;
    }

    /* CSS cho các Logo Thanh toán & Vận chuyển */
    .footer-payment-list, .footer-ship-list {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 20px;
    }
    
    .footer-img-box {
        width: 60px;
        height: 30px;
        background: #fff;
        box-shadow: 0 1px 1px rgba(0,0,0,.2);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 4px;
        border-radius: 2px;
    }
    
    .footer-img-box img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
    }

    /* Phần cuối Footer */
    .footer-bottom-info {
        background: #f5f5f5;
        padding: 2rem 0;
        margin-top: 2rem;
        border-top: 1px solid rgba(0,0,0,.1);
        font-size: .8rem;
    }
    
    .policy-links a {
        color: rgba(0,0,0,.54);
        text-decoration: none;
        padding: 0 1.5rem;
        border-right: 1px solid rgba(0,0,0,.09);
        text-transform: uppercase;
    }
    
    .policy-links a:last-child { border: none; }
    
    .bo-cong-thuong {
        width: 160px;
        margin-top: 15px;
    }
</style>

<footer class="shopee-footer">
    <div class="container">
        <div class="row">
            <div class="col-lg-2-4 col-md-4 col-6">
                <div class="footer-heading">CHĂM SÓC KHÁCH HÀNG</div>
                <ul>
                    <li><a href="#">Trung Tâm Trợ Giúp</a></li>
                    <li><a href="#">JETBEE Blog</a></li>
                    <li><a href="#">JETBEE Mall</a></li>
                    <li><a href="#">Hướng Dẫn Mua Hàng</a></li>
                    <li><a href="#">Thanh Toán</a></li>
                    <li><a href="#">Vận Chuyển</a></li>
                    <li><a href="#">Trả Hàng & Hoàn Tiền</a></li>
                    <li><a href="#">Chăm Sóc Khách Hàng</a></li>
                </ul>
            </div>

            <div class="col-lg-2-4 col-md-4 col-6">
                <div class="footer-heading">VỀ JETBEE</div>
                <ul>
                    <li><a href="#">Giới Thiệu Về JETBEE</a></li>
                    <li><a href="#">Tuyển Dụng</a></li>
                    <li><a href="#">Điều Khoản JETBEE</a></li>
                    <li><a href="#">Chính Sách Bảo Mật</a></li>
                    <li><a href="#">Chính Hãng</a></li>
                    <li><a href="#">Kênh Người Bán</a></li>
                </ul>
            </div>

            <div class="col-lg-2-4 col-md-4 col-12">
                <div class="footer-heading">THANH TOÁN</div>
                <div class="footer-payment-list">
                    <div class="footer-img-box"><img src="https://down-vn.img.susercontent.com/file/d4bbea4570b93bfd5fc652ca82a262a8" alt="Visa"></div>
                    <div class="footer-img-box"><img src="https://down-vn.img.susercontent.com/file/a0a9062ebe19b45c1ae0506f16af5c55" alt="Mastercard"></div>
                    <div class="footer-img-box"><img src="https://down-vn.img.susercontent.com/file/38fd98e55806c3b2e4535c4e4a6c4c08" alt="JCB"></div>
                    <div class="footer-img-box"><img src="https://down-vn.img.susercontent.com/file/bc2a874caeee705449c164be385b796c" alt="Amex"></div>
                    <div class="footer-img-box"><img src="https://down-vn.img.susercontent.com/file/2c46b83d84111ddc32cfd3b5995d9281" alt="COD"></div>
                    <div class="footer-img-box"><img src="https://down-vn.img.susercontent.com/file/5e3f0bee8605eb8e90d7044d9e6bc5fa" alt="ShopeePay"></div>
                </div>

                <div class="footer-heading">ĐƠN VỊ VẬN CHUYỂN</div>
                <div class="footer-ship-list">
                    <div class="footer-img-box"><img src="https://down-vn.img.susercontent.com/file/59270fb2f3fbb7cbc92fca3877edde3f" alt="SPX"></div>
                    <div class="footer-img-box"><img src="https://down-vn.img.susercontent.com/file/d10b0ec09f0322f9201a4f3daf378ed2" alt="GHN"></div>
                    <div class="footer-img-box"><img src="https://down-vn.img.susercontent.com/file/77bf96a871418fbc21cc63dd39fb5f15" alt="GHTK"></div>
                    <div class="footer-img-box"><img src="https://down-vn.img.susercontent.com/file/0b3014da32de48c5336465392316b773" alt="Viettel Post"></div>
                    <div class="footer-img-box"><img src="https://down-vn.img.susercontent.com/file/3900aefbf52b1c180ba66e5ec91190e5" alt="Ninja Van"></div>
                </div>
            </div>

            <div class="col-lg-2-4 col-md-4 col-6">
                <div class="footer-heading">THEO DÕI CHÚNG TÔI</div>
                <ul>
                    <li><a href="#"><i class="bi bi-facebook me-2"></i>Facebook</a></li>
                    <li><a href="#"><i class="bi bi-instagram me-2"></i>Instagram</a></li>
                    <li><a href="#"><i class="bi bi-linkedin me-2"></i>LinkedIn</a></li>
                </ul>
            </div>

            <div class="col-lg-2-4 col-md-4 col-6">
                <div class="footer-heading">TẢI ỨNG DỤNG</div>
                <div class="d-flex">
                    <img src="https://down-vn.img.susercontent.com/file/a5e589e8e118e937dc660f224b9a1472" width="80" class="me-3 shadow-sm border p-1 bg-white">
                    <div class="d-flex flex-column justify-content-between">
                        <img src="https://down-vn.img.susercontent.com/file/ad01628e90ddf248076685f73497c163" width="70" class="shadow-sm border p-1 bg-white">
                        <img src="https://down-vn.img.susercontent.com/file/ae7dced05f7243d0f3171f7ab300f305" width="70" class="shadow-sm border p-1 bg-white">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="footer-bottom-info text-center">
        <div class="container">
            <div class="policy-links mb-4 d-flex justify-content-center flex-wrap">
                <a href="#">CHÍNH SÁCH BẢO MẬT</a>
                <a href="#">QUY CHẾ HOẠT ĐỘNG</a>
                <a href="#">CHÍNH SÁCH VẬN CHUYỂN</a>
                <a href="#">CHÍNH SÁCH TRẢ HÀNG VÀ HOÀN TIỀN</a>
            </div>
            
            <div class="d-flex justify-content-center align-items-center gap-3">
                <img src="http://online.gov.vn/Content/EndUser/LogoCCDVSaleNoti/logoSaleNoti.png" class="bo-cong-thuong" alt="Đã thông báo Bộ Công Thương">
                <img src="http://online.gov.vn/Content/EndUser/LogoCCDVSaleNoti/logoSaleNoti.png" class="bo-cong-thuong" alt="Đã đăng ký Bộ Công Thương" style="width:140px;">
            </div>

            <div class="company-info mt-4 small opacity-75">
                <p class="mb-1 fw-bold">Công ty TNHH JETBEE</p>
                <p class="mb-1">Địa chỉ: 168, Nguyễn Văn Cừ nối dài, Phường An Bình, TP. Cần Thơ, Việt Nam.</p>
                <p class="mb-0">Mã số doanh nghiệp: 0106773786 do Sở Kế hoạch & Đầu tư TP. Cần Thơ cấp lần đầu ngày 10/02/2015</p>
                <p class="mb-0 mt-2">© 2026 - Bản quyền thuộc về Công ty TNHH JETBEE</p>
            </div>
        </div>
    </div>
</footer>