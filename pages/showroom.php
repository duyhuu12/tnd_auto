<?php
require_once '../config/db_config.php';
require_once '../auth/auth.php';
require_once '../includes/helpers.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <title>Không Gian Trưng Bày - <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <?php include '../includes/head.php'; ?>
    <style>
        .showroom-page {
            background-color: #0f172a;
            color: #f8fafc;
        }
        /* Override specific nav elements for dark background if needed, but standard header is fine */
        .sr-hero {
            position: relative;
            height: 70vh;
            min-height: 500px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .sr-hero-bg {
            position: absolute;
            inset: 0;
            background: url('<?= BASE_URL ?>assets/images/img/showroom-hero.png') center/cover no-repeat fixed;
            filter: brightness(0.4) contrast(1.1);
            z-index: 0;
        }
        .sr-hero-content {
            position: relative;
            z-index: 10;
            text-align: center;
            max-width: 800px;
            padding: 0 20px;
        }
        .sr-kicker {
            color: #38bdf8;
            font-weight: 800;
            letter-spacing: 4px;
            text-transform: uppercase;
            font-size: 14px;
            margin-bottom: 20px;
            display: block;
        }
        .sr-hero h1 {
            font-size: 56px;
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: 24px;
            background: linear-gradient(135deg, #fff, #94a3b8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .sr-hero p {
            font-size: 18px;
            color: #cbd5e1;
            line-height: 1.7;
        }

        .sr-section { padding: 100px 20px; }
        .sr-container { max-width: 1200px; margin: 0 auto; }
        
        .sr-split {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            align-items: center;
            margin-bottom: 80px;
        }
        .sr-split.reverse { direction: rtl; }
        .sr-split.reverse > * { direction: ltr; }
        
        .sr-img {
            position: relative;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 30px 60px rgba(0,0,0,0.5);
            aspect-ratio: 4/3;
        }
        .sr-img img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.7s ease; }
        .sr-img:hover img { transform: scale(1.05); }
        
        .sr-text h2 {
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 24px;
            color: #fff;
        }
        .sr-text p {
            font-size: 16px;
            color: #94a3b8;
            line-height: 1.8;
            margin-bottom: 20px;
        }
        
        .sr-features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            margin-top: 60px;
        }
        .feature-card {
            background: rgba(30, 41, 59, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.05);
            padding: 40px;
            border-radius: 20px;
            backdrop-filter: blur(10px);
            transition: all 0.3s;
        }
        .feature-card:hover {
            transform: translateY(-10px);
            background: rgba(30, 41, 59, 0.8);
            border-color: rgba(56, 189, 248, 0.3);
        }
        .feature-icon {
            font-size: 40px;
            margin-bottom: 20px;
            display: block;
        }
        .feature-card h3 { font-size: 22px; color: #f8fafc; margin-bottom: 12px; }
        .feature-card p { color: #94a3b8; line-height: 1.6; }

        @media (max-width: 900px) {
            .sr-split { grid-template-columns: 1fr; gap: 40px; }
            .sr-hero h1 { font-size: 40px; }
        }
    </style>
</head>
<body class="showroom-page">
    <?php include '../includes/header.php'; ?>

    <div class="sr-hero">
        <div class="sr-hero-bg"></div>
        <div class="sr-hero-content">
            <span class="sr-kicker">Chào mừng đến với TND Auto</span>
            <h1>Định Chuẩn Mới Cho Trải Nghiệm Mua Xe</h1>
            <p>Khám phá không gian trưng bày xe sang trọng, kiến trúc hiện đại cùng dịch vụ chăm sóc khách hàng đẳng cấp nhất khu vực.</p>
        </div>
    </div>

    <section class="sr-section">
        <div class="sr-container">
            <div class="sr-split">
                <div class="sr-text">
                    <h2>Khu Vực Trưng Bày Xe Đẳng Cấp</h2>
                    <p>Với diện tích hơn 2,000m2, không gian trưng bày của TND Auto được thiết kế theo tiêu chuẩn quốc tế với hệ thống ánh sáng thông minh làm nổi bật từng đường nét tinh tế của mỗi chiếc xe.</p>
                    <p>Khách hàng có thể thoải mái chiêm ngưỡng, ngồi thử và trải nghiệm đa dạng các mẫu xe sang đến từ nhiều thương hiệu danh tiếng trong một không gian mát mẻ, sang trọng.</p>
                </div>
                <div class="sr-img">
                    <img src="<?= BASE_URL ?>assets/images/img/showroom-luxury.png" alt="Showroom không gian rộng">
                </div>
            </div>

            <div class="sr-split reverse">
                <div class="sr-text">
                    <h2>Phòng Chờ VIP Cá Nhân Hóa</h2>
                    <p>Trong thời gian chờ đợi hoàn tất thủ tục hoặc xem xe, quý khách sẽ được thư giãn tại khu vực Lounge thiết kế riêng.</p>
                    <p>Thưởng thức cafe pha tẩm nghệ thuật, không gian yên tĩnh, Wi-fi tốc độ cao cùng ghế massage giúp bạn cảm thấy hoàn toàn sảng khoái và được phục vụ tận tâm nhất.</p>
                </div>
                <div class="sr-img">
                    <img src="<?= BASE_URL ?>assets/images/img/showroom-lounge.png" alt="Phòng chờ VIP">
                </div>
            </div>

            <div class="sr-split">
                <div class="sr-text">
                    <h2>Xưởng Dịch Vụ - Bảo Dưỡng Áp Dụng Công Nghệ Cao</h2>
                    <p>Sau không gian bán hàng là xưởng dịch vụ được trang bị máy móc chẩn đoán 3D, hệ thống cầu nâng hiện đại tiêu chuẩn Châu Âu và kho phụ tùng chính hãng.</p>
                    <p>Đội ngũ kỹ thuật viên được cấp chứng chỉ Master luôn sẵn sàng chăm sóc chiếc xe của bạn một cách nhanh chóng và chính xác nhất.</p>
                </div>
                <div class="sr-img">
                    <img src="<?= BASE_URL ?>assets/images/img/showroom-service.png" alt="Xưởng dịch vụ TND">
                </div>
            </div>

            <div class="sr-features">
                <div class="feature-card">
                    <span class="feature-icon">☕</span>
                    <h3>Cafe & Đồ uống miễn phí</h3>
                    <p>Khu vực quầy bar phục vụ đa dạng các loại đồ uống tiêu chuẩn khách sạn 5 sao.</p>
                </div>
                <div class="feature-card">
                    <span class="feature-icon">🏎️</span>
                    <h3>Giao xe tận nhà</h3>
                    <p>Dịch vụ bàn giao xe tận nơi bằng xe lồng kính chuyên dụng an toàn tuyệt đối.</p>
                </div>
                <div class="feature-card">
                    <span class="feature-icon">💼</span>
                    <h3>Hỗ trợ thủ tục 24/7</h3>
                    <p>Giải quyết nhanh gọn mọi thủ tục vay vốn, bảo hiểm, đăng ký ngay tại showroom.</p>
                </div>
            </div>

            <!-- Development Notice Section -->
            <div style="margin-top: 80px; text-align: center; background: rgba(56, 189, 248, 0.05); border: 1px dashed rgba(56, 189, 248, 0.4); padding: 50px; border-radius: 30px; backdrop-filter: blur(10px);">
                <div style="width: 12px; height: 12px; background: #38bdf8; border-radius: 50%; display: inline-block; margin-bottom: 20px; box-shadow: 0 0 15px #38bdf8; animation: pulse 2s infinite;"></div>
                <h2 style="font-size: 28px; color: #fff; margin-bottom: 16px;">Đang Trong Quá Trình Phát Triển Thêm</h2>
                <p style="color: #94a3b8; max-width: 600px; margin: 0 auto; line-height: 1.6;">Chúng tôi hiện đang nâng cấp thêm các tính năng trải nghiệm thực tế ảo (VR) và xem xe 360 độ trực tuyến ngay trên nền tảng này. Hãy quay lại sớm để trải nghiệm!</p>
                <style>
                    @keyframes pulse {
                        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(56, 189, 248, 0.7); }
                        70% { transform: scale(1); box-shadow: 0 0 0 10px rgba(56, 189, 248, 0); }
                        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(56, 189, 248, 0); }
                    }
                </style>
            </div>
        </div>
    </section>

    <?php include '../includes/footer.php'; ?>
</body>
</html>
