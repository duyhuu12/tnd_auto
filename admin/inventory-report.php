<?php
require_once 'admin_bootstrap.php';

// Lấy danh sách xe còn tồn kho
$sql = "SELECT brand, model, year, stock_quantity, price 
        FROM cars 
        WHERE stock_quantity > 0 
        ORDER BY brand ASC, model ASC";
$res = $conn->query($sql);

$total_qty = 0;
$total_value = 0;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Báo cáo Tồn kho - <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; padding: 40px; color: #333; }
        .report-header { text-align: center; border-bottom: 2px solid #10b981; padding-bottom: 20px; margin-bottom: 30px; }
        .report-header h1 { color: #10b981; margin: 0; text-transform: uppercase; }
        
        .summary-info { display: flex; justify-content: space-between; margin-bottom: 20px; font-weight: bold; }
        
        .report-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .report-table th, .report-table td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        .report-table th { background: #f0fdf4; color: #166534; }
        .report-table tr:nth-child(even) { background: #f9fafb; }
        .report-table td.number { text-align: right; font-family: 'Courier New', Courier, monospace; }
        
        .footer { margin-top: 50px; display: flex; justify-content: space-between; }
        .signature-box { text-align: center; width: 250px; }
        .sig-space { height: 100px; }

        @media print {
            .no-print { display: none; }
            body { padding: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 20px; text-align: center;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #10b981; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold;">🖨️ BẮT ĐẦU IN BÁO CÁO</button>
        <button onclick="window.close()" style="padding: 10px 20px; background: #64748b; color: white; border: none; border-radius: 5px; cursor: pointer; margin-left: 10px;">Đóng</button>
    </div>

    <div class="report-header">
        <h1>BÁO CÁO TỔNG HỢP TỒN KHO</h1>
        <p>Thời điểm báo cáo: <?= date('d/m/Y H:i') ?></p>
        <p>Showroom: TND AUTO - Chi nhánh TP.HCM</p>
    </div>

    <div class="summary-info">
        <span>Đơn vị: VNĐ / Chiếc</span>
        <span>Phạm vi: Tất cả xe còn hàng trong kho</span>
    </div>

    <table class="report-table">
        <thead>
            <tr>
                <th style="width: 50px;">STT</th>
                <th>Thương hiệu</th>
                <th>Mẫu xe (Model)</th>
                <th>Năm SX</th>
                <th style="text-align: right;">Giá niêm yết</th>
                <th style="text-align: center;">Tồn kho</th>
                <th style="text-align: right;">Thành tiền</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $stt = 1;
            if ($res && $res->num_rows > 0):
                while($row = $res->fetch_assoc()): 
                    $subtotal = $row['stock_quantity'] * $row['price'];
                    $total_qty += $row['stock_quantity'];
                    $total_value += $subtotal;
            ?>
                <tr>
                    <td style="text-align: center;"><?= $stt++ ?></td>
                    <td><?= htmlspecialchars($row['brand']) ?></td>
                    <td><strong><?= htmlspecialchars($row['model']) ?></strong></td>
                    <td style="text-align: center;"><?= $row['year'] ?></td>
                    <td class="number"><?= number_format($row['price']) ?></td>
                    <td style="text-align: center;"><?= $row['stock_quantity'] ?></td>
                    <td class="number"><strong><?= number_format($subtotal) ?></strong></td>
                </tr>
            <?php 
                endwhile; 
            else:
                echo "<tr><td colspan='7' style='text-align: center;'>Không có xe nào trong kho.</td></tr>";
            endif;
            ?>
        </tbody>
        <tfoot style="background: #f0fdf4; font-weight: bold;">
            <tr>
                <td colspan="5" style="text-align: right;">TỔNG CỘNG</td>
                <td style="text-align: center;"><?= number_format($total_qty) ?></td>
                <td class="number" style="font-size: 18px; color: #166534;"><?= number_format($total_value) ?> VNĐ</td>
            </tr>
        </tfoot>
    </table>

    <div class="footer">
        <div class="signature-box">
            <p>Người lập báo cáo</p>
            <small>(Ký, ghi rõ họ tên)</small>
            <div class="sig-space"></div>
            <strong><?= htmlspecialchars($currentAdmin['full_name'] ?? 'Admin') ?></strong>
        </div>
        <div class="signature-box">
            <p>Kế toán trưởng</p>
            <small>(Ký, ghi rõ họ tên)</small>
            <div class="sig-space"></div>
        </div>
        <div class="signature-box">
            <p>Giám đốc Showroom</p>
            <small>(Ký, ghi rõ họ tên)</small>
            <div class="sig-space"></div>
        </div>
    </div>
</body>
</html>
