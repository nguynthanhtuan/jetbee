<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">

<style>
    /* CSS Cấu trúc Footer */
    .shopee-footer {
        background-color: #fbfbfb;
        color: rgba(0,0,0,.54);
        padding-top: 3rem;
        font-family: 'Roboto', sans-serif;
        border-top: 4px solid #00abff; /* Đổi màu cam Shopee cho đồng bộ */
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
        color: #00abff;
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
                    <div class="footer-img-box"><img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAPQAAACUCAMAAACTBfSWAAAA51BMV
                    EX/AAD/gAD/////ggD/egD/dwD/fAD/hAD/cQD/hwD/fgD/iQD/KgD/TgD/bwD/NwD/aAD/WAD/GQD/9fX/PwD/+vr/Wlr/19f/fHz/cXH/v7//7e3
                    /q6v/xsb/tbX/5ub/UlL/SEj/KCj/ZGT/hob/Hh7/3t7/nJz/mVL/oqL/PDz/YAD/1r//MjL/8uv/z8//EhL/5df/zLD/jo7/tov/w6T/kUX/r4D/giP
                    /oWj/3sz/u5X/hz3/ikn/qHb/kVH/izD/cFf/dST/VR7/aDP/NBj/VTP/s5b/l13/lXv/WUD/Rxz/hFelQeJ+AAATL0lEQVR4nM1d6YLauLI2jOQ4nsTda
                    cfszdLshDaYZjHL0JzcuXe4J+f9n+dot4xtMIvofD+SBrx9qlJVqaSStezvDcexXdv1VqsJxnBVtm3Hufai2vXPZdtlAtu+/loyMNXZdLmzHi3LMigs6xH
                    Ot+vJyvOuuNs1pMv552ql339rFYoYrVa3X6mWRp0bkHe8yWy5gxaEQM+EYeoAGoY+X8yG3oUyv5R0rfpWaDZetQjag1yx1a3mr9HB4Xo71yEwzUwiMHX/f
                    TsdXnKfi0jXKvVGO8pXwsugXqyUL7l21p2++zrQjxCWiIPd+9Q9+xbnk7a7MfKNR7t1rsCd4RymIixLfDc8s0OdR9qpPRfTMmZoPtfSEnfcBTRAesIcugE
                    XZ3Xvc0jbz93BmZQxBv1RmidyVlMIz5BxSN4QLlbpxX0G6VLhAsYEL63qSdrDhX8pZUrb3w5vTvq5+HIpZ4Rxs3r06qvtVZQJbeDvVzcl3ckdt9YpaDdKi
                    Vd3Fj64kjKjvb0daftixQ5h0IlVcmfoGzegTADhJIX9SEHarl6j2CG0atHLe1vrMOi6AqaxPK3jp0mf7aSOoVE5EIQz8eHtKGNAsD4l7JOk31KHIqkwLnb
                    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" alt="Mastercard"></div>
                    <div class="footer-img-box"><img src="https://down-vn.img.susercontent.com/file/38fd98e55806c3b2e4535c4e4a6c4c08" alt="JCB"></div>
                    <div class="footer-img-box"><img src="https://down-vn.img.susercontent.com/file/bc2a874caeee705449c164be385b796c" alt="Amex"></div>
                    <div class="footer-img-box"><img src="https://down-vn.img.susercontent.com/file/2c46b83d84111ddc32cfd3b5995d9281" alt="COD"></div>
                </div>

                <div class="footer-heading">ĐƠN VỊ VẬN CHUYỂN</div>
                <div class="footer-ship-list">
                    <div class="footer-img-box"><img src="https://down-vn.img.susercontent.com/file/59270fb2f3fbb7cbc92fca3877edde3f" alt="viettel Post"></div>
                    <div class="footer-img-box"><img src="https://down-vn.img.susercontent.com/file/d10b0ec09f0322f9201a4f3daf378ed2" alt="GHTK"></div>
                    <div class="footer-img-box"><img src="https://down-vn.img.susercontent.com/file/77bf96a871418fbc21cc63dd39fb5f15" alt="GHN"></div>
                    <div class="footer-img-box"><img src="data:image/png;base64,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" alt="NinjaVan"></div>
                    <div class="footer-img-box"><img src="https://down-vn.img.susercontent.com/file/3900aefbf52b1c180ba66e5ec91190e5" alt="GrabExpress"></div>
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
                        <img src="" width="70" class="shadow-sm border p-1 bg-white">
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