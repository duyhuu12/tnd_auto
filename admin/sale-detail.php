<?php
// 1. Kết nối DB
require_once 'admin_bootstrap.php';
if ($conn->connect_error) die("Lỗi kết nối: " . $conn->connect_error);
$conn->set_charset("utf8mb4");

// 2. Lấy ID hóa đơn từ URL
$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// 3. Truy vấn thông tin chi tiết hóa đơn, khách hàng và xe (Lấy thêm thông số kỹ thuật)
$sql = "SELECT o.*, c.brand, c.model, c.year, c.transmission, c.engine_size, c.fuel_type, c.seating_capacity, oi.price as original_price, u.full_name, u.phone as u_phone
        FROM orders o
        JOIN order_items oi ON o.id = oi.order_id
        JOIN cars c ON oi.car_id = c.id
        LEFT JOIN users u ON o.user_id = u.id
        WHERE o.id = $order_id";

$result = $conn->query($sql);
$order = $result->fetch_assoc();

if (!$order) {
    die("Không tìm thấy thông tin phiếu bán này.");
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chi tiết phiếu bán #PB-<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .invoice-box { max-width: 900px; margin: auto; padding: 30px; border: 1px solid #eee; background: #fff; line-height: 24px; color: #555; }
        .invoice-header { display: flex; justify-content: space-between; border-bottom: 2px solid #333; padding-bottom: 20px; margin-bottom: 20px; }
        .customer-info-section { display: flex; gap: 30px; margin-bottom: 30px; align-items: flex-start; }
        .customer-photo { width: 140px; height: 170px; border: 1px solid #eee; object-fit: cover; border-radius: 8px; background: #f9f9f9; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
        .info-grid { flex: 1; display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .info-item b { color: #333; font-weight: 600; }
        .item-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .item-table th { background: #f8f9fa; border: 1px solid #dee2e6; padding: 12px; text-align: left; }
        .item-table td { border: 1px solid #dee2e6; padding: 12px; }
        .total-section { text-align: right; margin-top: 20px; font-size: 1.1rem; }
        .signature-section { display: flex; justify-content: space-around; margin-top: 50px; text-align: center; }
        .section-title { border-left: 4px solid #1a237e; padding-left: 10px; margin: 30px 0 15px; font-size: 17px; color: #1a237e; text-transform: uppercase; font-weight: 700; }
        .spec-badge { background: #f8fafc; padding: 5px 12px; border-radius: 6px; font-size: 13px; color: #475569; display: inline-block; margin: 2px; border: 1px solid #e2e8f0; }
        @media print { 
            .no-print { display: none; } 
            .layout { background: white !important; }
            .sidebar { display: none; }
            .main { padding: 0 !important; margin: 0 !important; }
            .invoice-box { border: none; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="layout">
        <?php include 'sidebar.php'; ?>
        <main class="main">
            <?php include 'topbar.php'; ?>

            <div class="page-content">
                <div class="invoice-box">
                    <div class="invoice-header">
                        <div>
                            <h2 style="color: #1a237e; margin: 0;">TND AUTO SHOWROOM</h2>
                            <p style="font-size: 14px; color: #666; margin-top: 5px;">
                                Địa chỉ: 123 Đường ABC, Quận X, TP. HCM<br>
                                Hotline: 1900 xxxx | Website: tndauto.com
                            </p>
                        </div>
                        <div style="text-align: right;">
                            <h2 style="color: #d32f2f; margin: 0; letter-spacing: 2px;">PHIẾU BÁN XE</h2>
                            <p style="margin-top: 5px;">Số phiếu: <b>#PB-<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></b><br>
                            Ngày lập: <?= date('d/m/Y', strtotime($order['order_date'])) ?></p>
                        </div>
                    </div>

                    <h3 class="section-title">THÔNG TIN KHÁCH HÀNG</h3>
                    
                    <div class="customer-info-section">
                        <div class="photo-container">
                            <?php if (!empty($order['customer_image']) && file_exists("../assets/images/uploads/customers/" . $order['customer_image'])): ?>
                                <img src="../assets/images/uploads/customers/<?= htmlspecialchars($order['customer_image']) ?>" class="customer-photo" alt="Ảnh khách hàng">
                            <?php else: ?>
                                <img src="../assets/images/img/default-user.png" class="customer-photo" alt="Mặc định">
                            <?php endif; ?>
                        </div>

                        <div class="info-grid">
                            <?php 
                                $final_name = !empty($order['customer_name']) ? $order['customer_name'] : ($order['full_name'] ?? 'Chưa xác định');
                                $final_phone = !empty($order['customer_phone']) ? $order['customer_phone'] : ($order['u_phone'] ?? 'Chưa xác định');
                            ?>
                            <div class="info-item"><b>Họ tên:</b> <?= htmlspecialchars($final_name) ?></div>
                            <div class="info-item"><b>Điện thoại:</b> <?= htmlspecialchars($final_phone) ?></div>
                            <div class="info-item"><b>CCCD:</b> <?= htmlspecialchars($order['customer_id_card'] ?? 'Chưa cập nhật') ?></div>
                            <div class="info-item"><b>Địa chỉ:</b> <?= htmlspecialchars($order['shipping_address'] ?: ($order['address'] ?? 'Tại cửa hàng')) ?></div>
                            <div class="info-item"><b>Hình thức:</b> <?= htmlspecialchars($order['payment_method']) ?></div>
                            <div class="info-item"><b>Trạng thái:</b> 
                                <?php
                                    $status_labels = [
                                        'pending'   => 'Chờ xử lý',
                                        'confirmed' => 'Đã xác nhận',
                                        'delivered' => 'Đã bàn giao',
                                        'completed' => 'Hoàn tất',
                                        'cancelled' => 'Đã hủy'
                                    ];
                                    echo $status_labels[$order['status']] ?? $order['status'];
                                ?>
                            </div>
                        </div>
                    </div>

                    <h3 class="section-title">CHI TIẾT SẢN PHẨM & THÔNG SỐ</h3>
                    <table class="item-table">
                        <thead>
                            <tr>
                                <th>Mẫu xe & Thông số kỹ thuật</th>
                                <th>Hãng</th>
                                <th style="text-align: right;">Giá niêm yết</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <strong style="font-size: 16px; color: #333;"><?= htmlspecialchars($order['brand'] . ' ' . $order['model']) ?></strong><br>
                                    <div style="margin-top: 10px;">
                                        <span class="spec-badge">Năm SX: <?= htmlspecialchars($order['year']) ?></span>
                                        <span class="spec-badge">Hộp số: <?= htmlspecialchars($order['transmission'] ?: 'Tự động') ?></span>
                                        <span class="spec-badge">Động cơ: <?= htmlspecialchars($order['engine_size'] ?: '---') ?></span>
                                        <span class="spec-badge">Nhiên liệu: <?= htmlspecialchars($order['fuel_type'] ?: '---') ?></span>
                                        <span class="spec-badge">Số chỗ: <?= htmlspecialchars($order['seating_capacity'] ?: '5') ?> chỗ</span>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($order['brand']) ?></td>
                                <td style="text-align: right; font-weight: bold; font-size: 15px;"><?= number_format($order['original_price'], 0, ',', '.') ?> VNĐ</td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="total-section">
                        <?php 
                            $discount = $order['original_price'] - $order['total_amount'];
                            if ($discount > 0):
                        ?>
                            <div style="margin-bottom: 5px;">Giá niêm yết: <span style="text-decoration: line-through; color: #999;"><?= number_format($order['original_price'], 0, ',', '.') ?> VNĐ</span></div>
                            <div style="margin-bottom: 5px; color: #166534; font-weight: 600;">Giảm giá ưu đãi: -<?= number_format($discount, 0, ',', '.') ?> VNĐ</div>
                        <?php else: ?>
                            <div style="margin-bottom: 5px;">Giá niêm yết: <?= number_format($order['original_price'], 0, ',', '.') ?> VNĐ</div>
                        <?php endif; ?>
                        <div style="color: #d32f2f; font-weight: bold; font-size: 22px; margin-top: 10px;">TỔNG THANH TOÁN: <?= number_format($order['total_amount'], 0, ',', '.') ?> VNĐ</div>
                    </div>

                    <div style="margin-top: 30px; padding: 15px; background: #fdfdfd; border: 1px dashed #ddd; border-radius: 8px;">
                        <b>Ghi chú:</b> <?= htmlspecialchars($order['notes'] ?: 'Không có ghi chú.') ?>
                    </div>

                    <div class="signature-section">
                        <div>
                            <b>Khách hàng</b><br>
                            <small>(Ký và ghi rõ họ tên)</small>
                            <div style="height: 100px;"></div>
                            <strong style="text-transform: uppercase;"><?= htmlspecialchars($final_name) ?></strong>
                        </div>
                        <div>
                            <b>Người lập phiếu</b><br>
                            <small>(Ký và ghi rõ họ tên)</small>
                            <div style="height: 100px;"></div>
                            <strong><?= htmlspecialchars($currentAdmin['full_name'] ?? $currentAdmin['email'] ?? 'Quản trị viên') ?></strong>
                        </div>
                    </div>

                    <div class="no-print" style="margin-top: 50px; text-align: center; border-top: 1px solid #eee; padding-top: 30px; display: flex; justify-content: center; gap: 15px;">
                        <button onclick="window.print()" style="background: #28a745; color: white; padding: 12px 25px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                            🖨️ In phiếu bán
                        </button>
                        <button onclick="location.href='sale-list.php'" style="background: #6c757d; color: white; padding: 12px 25px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600;">
                            Quay lại danh sách
                        </button>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
