<?php
require_once 'admin_bootstrap.php';

$log_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($log_id === 0) {
    die("Phiếu nhập không tồn tại.");
}

$sql = "SELECT l.*, c.brand, c.model, c.year, u.full_name as admin_name
        FROM inventory_logs l 
        JOIN cars c ON l.car_id = c.id 
        LEFT JOIN users u ON l.admin_id = u.id
        WHERE l.id = ? AND l.action_type = 'import'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $log_id);
$stmt->execute();
$res = $stmt->get_result();
$data = $res->fetch_assoc();

if (!$data) {
    die("Không tìm thấy thông tin phiếu nhập.");
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>In Phiếu Nhập Kho - #<?= $data['id'] ?></title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; line-height: 1.6; color: #333; padding: 40px; }
        .print-container { max-width: 800px; margin: 0 auto; border: 1px solid #eee; padding: 30px; }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #333; padding-bottom: 20px; margin-bottom: 30px; }
        .company-info h1 { margin: 0; color: #10b981; font-size: 28px; }
        .company-info p { margin: 5px 0; font-size: 14px; width: 300px; }
        .doc-title { text-align: center; text-transform: uppercase; margin-bottom: 40px; }
        .doc-title h2 { margin: 0; font-size: 24px; text-decoration: underline; }
        .doc-title p { margin: 5px 0; font-style: italic; }
        
        .info-section { margin-bottom: 30px; }
        .info-row { display: flex; margin-bottom: 10px; }
        .info-label { width: 180px; font-weight: bold; }
        .info-value { flex: 1; border-bottom: 1px dotted #ccc; }
        
        .details-table { width: 100%; border-collapse: collapse; margin: 30px 0; }
        .details-table th, .details-table td { border: 1px solid #333; padding: 12px; text-align: center; }
        .details-table th { background: #f9fafb; }
        
        .signatures { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; margin-top: 60px; text-align: center; }
        .sig-box { height: 120px; }

        @media print {
            .no-print { display: none; }
            body { padding: 0; }
            .print-container { border: none; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 20px; text-align: center;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #10b981; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold;">🖨️ BẮT ĐẦU IN PHIẾU NHẬP</button>
        <button onclick="window.close()" style="padding: 10px 20px; background: #64748b; color: white; border: none; border-radius: 5px; cursor: pointer; margin-left: 10px;">Đóng trang</button>
    </div>

    <div class="print-container">
        <div class="header">
            <div class="company-info">
                <h1>TND AUTO SHOWROOM</h1>
                <p>Địa chỉ: 123 Đường Lớn, Quận Bình Tân, TP. Hồ Chí Minh</p>
                <p>Hotline: 0909.123.456 | Website: tndauto.com</p>
            </div>
            <div class="invoice-meta" style="text-align: right;">
                <p>Số phiếu: <strong>NK-<?= str_pad($data['id'], 6, '0', STR_PAD_LEFT) ?></strong></p>
                <p>Ngày in: <?= date('d/m/Y') ?></p>
            </div>
        </div>

        <div class="doc-title">
            <h2>PHIẾU NHẬP KHO XE</h2>
            <p>Ngày <?= date('d', strtotime($data['log_date'])) ?> tháng <?= date('m', strtotime($data['log_date'])) ?> năm <?= date('Y', strtotime($data['log_date'])) ?></p>
        </div>

        <div class="info-section">
            <div class="info-row">
                <span class="info-label">Đơn vị giao hàng:</span>
                <span class="info-value">....................................................................................................</span>
            </div>
            <div class="info-row">
                <span class="info-label">Người tiếp nhận:</span>
                <span class="info-value"><strong><?= htmlspecialchars($data['admin_name'] ?? 'Quản trị viên') ?></strong></span>
            </div>
            <div class="info-row">
                <span class="info-label">Ghi chú lô hàng:</span>
                <span class="info-value"><?= htmlspecialchars($data['reason']) ?></span>
            </div>
            <?php if (!empty($data['vin_list'])): ?>
            <div class="info-row">
                <span class="info-label">Danh sách số khung (VIN):</span>
                <span class="info-value" style="border: none; white-space: pre-wrap; font-family: monospace; font-size: 12px;"><?= htmlspecialchars($data['vin_list']) ?></span>
            </div>
            <?php endif; ?>
        </div>

        <table class="details-table">
            <thead>
                <tr>
                    <th>STT</th>
                    <th>Tên xe / Model</th>
                    <th>Năm SX</th>
                    <th>SL nhập</th>
                    <th>Đơn vị</th>
                    <th>Tình trạng</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>1</td>
                    <td style="text-align: left;"><strong><?= htmlspecialchars($data['brand'] . ' ' . $data['model']) ?></strong></td>
                    <td><?= htmlspecialchars($data['year']) ?></td>
                    <td><strong><?= $data['quantity'] ?></strong></td>
                    <td>Chiếc</td>
                    <td>Mới 100%</td>
                </tr>
            </tbody>
        </table>

        <div style="font-style: italic; margin-bottom: 40px;">
            * Ghi chú: Phiếu nhập kho xác nhận số lượng xe đã được kiểm tra và nhận đủ vào kho bảo quản.
        </div>

        <div class="signatures">
            <div>
                <strong>Bên giao xe</strong><br>
                <small>(Ký, ghi rõ họ tên)</small>
                <div class="sig-box"></div>
            </div>
            <div>
                <strong>Thủ kho</strong><br>
                <small>(Ký, ghi rõ họ tên)</small>
                <div class="sig-box"></div>
                <strong><?= htmlspecialchars($data['admin_name'] ?? 'Admin') ?></strong>
            </div>
            <div>
                <strong>Kế toán kho</strong><br>
                <small>(Ký, ghi rõ họ tên)</small>
                <div class="sig-box"></div>
            </div>
        </div>
    </div>
</body>
</html>
