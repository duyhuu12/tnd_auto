<?php
// 1. KẾT NỐI DATABASE
require_once 'admin_bootstrap.php';
if ($conn->connect_error) die("Lỗi kết nối: " . $conn->connect_error);
$conn->set_charset("utf8mb4");

// 1. Lấy danh sách các Hãng xe duy nhất cho ô chọn 1
$res_brands = $conn->query("SELECT DISTINCT brand FROM cars ORDER BY brand ASC");

// 2. Lấy tất cả dữ liệu xe để JS lọc (bao gồm cả year để tự điền)
$res_all_cars = $conn->query("SELECT id, model, brand, year FROM cars ORDER BY model ASC");
$all_cars_data = [];
while ($row = $res_all_cars->fetch_assoc()) {
    $all_cars_data[] = $row;
}

// 3. ĐẢM BẢO BẢNG LOG TỒN TẠI
$conn->query("CREATE TABLE IF NOT EXISTS inventory_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    car_id INT NOT NULL,
    action_type ENUM('import', 'export') NOT NULL,
    quantity INT NOT NULL,
    reason VARCHAR(255),
    vin_list TEXT,
    log_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    admin_id INT
)");

// Cập nhật cột vin_list nếu chưa có
$check_vin = $conn->query("SHOW COLUMNS FROM inventory_logs LIKE 'vin_list'");
if ($check_vin->num_rows == 0) {
    $conn->query("ALTER TABLE inventory_logs ADD COLUMN vin_list TEXT AFTER reason");
}

// 4. TỔNG HỢP GIÁ TRỊ LÔ HÀNG TRONG THÁNG
$current_month = date('m');
$current_year = date('Y');
$summary_query = "SELECT SUM(l.quantity) as total_qty, SUM(l.quantity * c.price) as total_value
                  FROM inventory_logs l
                  JOIN cars c ON l.car_id = c.id
                  WHERE l.action_type = 'import' 
                  AND MONTH(l.log_date) = $current_month 
                  AND YEAR(l.log_date) = $current_year";
$summary_res = $conn->query($summary_query);
$summary = $summary_res->fetch_assoc();

// 5. LẤY LỊCH SỬ NHẬP KHO GẦN ĐÂY
$logs_query = "SELECT l.*, c.brand, c.model, cat.name as category_name
               FROM inventory_logs l 
               JOIN cars c ON l.car_id = c.id 
               LEFT JOIN categories cat ON c.category_id = cat.id
               WHERE l.action_type = 'import'
               ORDER BY l.created_at DESC LIMIT 5";
$res_logs = $conn->query($logs_query);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Nhập kho xe | TND Administrator</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .form-card { background: white; padding: 40px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); max-width: 900px; margin: 0 auto 30px; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .full { grid-column: span 2; }
        input, select, textarea { width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px; font-size: 14px; }
        .form-footer { margin-top: 30px; display: flex; gap: 10px; justify-content: flex-end; }
        .btn-submit { background: #10b981; color: white; border: none; padding: 12px 30px; border-radius: 10px; cursor: pointer; font-weight: 600; transition: 0.3s; }
        .btn-submit:hover { background: #059669; transform: translateY(-2px); }
        .btn-cancel { background: #f3f4f6; color: #4b5563; border: none; padding: 12px 30px; border-radius: 10px; cursor: pointer; }
        .readonly-bg { background: #f9fafb; cursor: not-allowed; }
        .btn-quick-add { background: #3b82f6; color: white; padding: 4px 10px; border-radius: 6px; text-decoration: none; font-size: 12px; font-weight: 600; }

        .history-card { background: white; padding: 30px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); max-width: 900px; margin: 0 auto; }
        .history-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .history-table th { text-align: left; padding: 12px; background: #f8fafc; color: #64748b; font-size: 11px; text-transform: uppercase; }
        .history-table td { padding: 12px; border-bottom: 1px solid #f1f5f9; font-size: 14px; }
        .badge { padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: 700; }
        .badge-import { background: #dcfce7; color: #166534; }
    </style>
</head>
<body>
<div class="layout">
    <?php include 'sidebar.php'; ?>

    <main class="main">
        <?php include 'topbar.php'; ?>

        <section class="content">
            <div class="page-content">
                <div class="form-card">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
                        <div>
                            <h2 class="form-title" style="margin: 0;">📥 NHẬP KHO XE</h2>
                            <p style="color: #64748b; margin-top: 5px;">Vui lòng chọn xe và nhập thông tin lô hàng mới nhập kho.</p>
                        </div>
                        <a href="dsxe.php" class="btn-quick-add">➕ Thêm mẫu xe mới</a>
                    </div>

                    <form action="../handlers/import_handler.php" method="POST">
                        <div class="form-grid">
                            
                            <div class="form-group">
                                <label>1. Chọn Hãng xe</label>
                                <select id="brand-selector" onchange="filterCarsByBrand()">
                                    <option value="">-- Tất cả hãng --</option>
                                    <?php while($b = $res_brands->fetch_assoc()): ?>
                                        <option value="<?= htmlspecialchars($b['brand']) ?>"><?= htmlspecialchars($b['brand']) ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>2. Chọn Mẫu xe (Model)</label>
                                <select name="car_id" id="car-selector" required disabled onchange="updateYearInfo()">
                                    <option value="">-- Vui lòng chọn hãng trước --</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Năm sản xuất (Tự động)</label>
                                <input type="text" id="display-year" class="readonly-bg" readonly placeholder="Sẽ hiện khi chọn xe">
                            </div>

                            <div class="form-group">
                                <label>Màu sắc</label>
                                <input type="text" name="color" placeholder="VD: Trắng, Đen..." required>
                            </div>

                            <div class="form-group">
                                <label>Số lượng nhập</label>
                                <input type="number" name="quantity" min="1" value="1" required>
                            </div>

                            <div class="form-group">
                                <label>Ngày nhập kho</label>
                                <input type="date" name="import_date" value="<?= date('Y-m-d') ?>" required>
                            </div>

                            <div class="form-group full">
                                <label>Danh sách số khung (VIN) - Mỗi số một dòng</label>
                                <textarea name="vin_list" rows="3" placeholder="Ví dụ:&#10;VIN123456789&#10;VIN987654321"></textarea>
                            </div>

                            <div class="form-group full">
                                <label>Ghi chú lô hàng</label>
                                <textarea name="note" rows="2" placeholder="VD: Nhập lô hàng mới từ cảng..."></textarea>
                            </div>
                        </div>

                        <div class="form-footer">
                            <button type="button" class="btn-cancel" onclick="window.location.href='dsxe.php'">Hủy</button>
                            <button type="submit" class="btn-submit">Xác nhận nhập kho</button>
                        </div>
                    </form>
                </div>

                <div class="history-card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; background: #f0fdf4; padding: 20px; border-radius: 12px; border: 1px solid #bbf7d0; gap: 30px;">
                        <div style="flex: 1;">
                            <span style="display: block; font-size: 11px; color: #166534; font-weight: 600; text-transform: uppercase;">Số lượng nhập trong tháng <?= date('m/Y') ?></span>
                            <strong style="font-size: 22px; color: #16a34a;"><?= number_format($summary['total_qty'] ?? 0) ?> <small style="font-size: 14px;">chiếc</small></strong>
                        </div>
                        
                        <div style="flex: 1.5; border-left: 1px dashed #bbf7d0; padding-left: 30px;">
                            <span style="display: block; font-size: 11px; color: #166534; font-weight: 600; text-transform: uppercase;">Giá trị lô hàng (Sơ bộ)</span>
                            <strong style="font-size: 22px; color: #16a34a;"><?= number_format($summary['total_value'] ?? 0) ?> <small style="font-size: 14px;">VNĐ</small></strong>
                        </div>

                        <div style="text-align: right;">
                            <a href="inventory-report.php" target="_blank" style="display: inline-flex; align-items: center; gap: 8px; background: #16a34a; color: white; padding: 10px 20px; border-radius: 10px; text-decoration: none; font-weight: 600; font-size: 13px; transition: 0.3s; box-shadow: 0 4px 10px rgba(22, 163, 74, 0.2);">
                                🖨️ In Báo cáo Tồn kho
                            </a>
                        </div>
                    </div>

                    <h3 style="margin-bottom: 5px;">🕛 Lịch sử nhập gần đây</h3>
                    <p style="color: #64748b; font-size: 13px; margin-bottom: 20px;">Theo dõi các lô hàng vừa được nhập kho.</p>
                    
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th>Thời gian</th>
                                <th>Tên xe & Model</th>
                                <th>Loại xe</th>
                                <th>SL</th>
                                <th>Ghi chú</th>
                                <th>Trạng thái</th>
                                <th style="text-align: right;">In</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($res_logs && $res_logs->num_rows > 0): ?>
                                <?php while($log = $res_logs->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= date('H:i d/m/Y', strtotime($log['created_at'])) ?></td>
                                        <td><strong><?= htmlspecialchars($log['brand'] . ' ' . $log['model']) ?></strong></td>
                                        <td><span style="font-size: 13px; color: #64748b;"><?= htmlspecialchars($log['category_name'] ?? 'Chưa rõ') ?></span></td>
                                        <td><?= $log['quantity'] ?></td>
                                        <td><?= htmlspecialchars($log['reason']) ?></td>
                                        <td><span class="badge badge-import">NHẬP</span></td>
                                        <td style="text-align: right;">
                                            <a href="nhapkho-print.php?id=<?= $log['id'] ?>" target="_blank" style="text-decoration: none; font-size: 16px;">🖨️</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="6" style="text-align: center; color: #94a3b8; padding: 30px;">Chưa có dữ liệu lịch sử.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
</div>

<script>
// Dữ liệu xe từ PHP
const allCars = <?php echo json_encode($all_cars_data); ?>;

// Hàm 1: Lọc danh sách xe khi chọn hãng
function filterCarsByBrand() {
    const brandValue = document.getElementById('brand-selector').value;
    const carSelector = document.getElementById('car-selector');
    const yearInput = document.getElementById('display-year');

    carSelector.innerHTML = '<option value="">-- Chọn mẫu xe --</option>';
    yearInput.value = '';

    if (brandValue === "") {
        carSelector.disabled = true;
        return;
    }

    const filtered = allCars.filter(car => car.brand === brandValue);

    if (filtered.length > 0) {
        filtered.forEach(car => {
            const opt = document.createElement('option');
            opt.value = car.id;
            opt.textContent = car.model;
            opt.setAttribute('data-year', car.year);
            carSelector.appendChild(opt);
        });
        carSelector.disabled = false;
    } else {
        carSelector.innerHTML = '<option value="">Hãng này chưa có xe</option>';
        carSelector.disabled = true;
    }
}

function updateYearInfo() {
    const carSelector = document.getElementById('car-selector');
    const yearInput = document.getElementById('display-year');
    const selectedOption = carSelector.options[carSelector.selectedIndex];
    
    yearInput.value = selectedOption.getAttribute('data-year') || '';
}

const urlParams = new URLSearchParams(window.location.search);
if(urlParams.has('success')) {
    Swal.fire({
        icon: 'success',
        title: 'Thành công!',
        text: 'Lô hàng đã được nhập kho và ghi nhận lịch sử.',
        confirmButtonColor: '#10b981'
    }).then(() => {
        window.history.replaceState({}, document.title, window.location.pathname);
    });
}
</script>
</body>
</html>
