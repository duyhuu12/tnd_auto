<?php
// 1. KẾT NỐI DATABASE
require_once 'admin_bootstrap.php';
if ($conn->connect_error) die("Lỗi kết nối: " . $conn->connect_error);
$conn->set_charset("utf8mb4");

// 2. LẤY DANH SÁCH HÃNG XE
$query_brands = "SELECT DISTINCT brand FROM cars WHERE stock_quantity > 0 ORDER BY brand ASC";
$res_brands = $conn->query($query_brands);

// 3. LẤY TẤT CẢ XE CÒN HÀNG ĐỂ JS LỌC
$query_all_cars = "SELECT id, model, brand, stock_quantity FROM cars WHERE stock_quantity > 0 ORDER BY model ASC";
$res_all_cars = $conn->query($query_all_cars);
$all_cars_data = [];
while ($row = $res_all_cars->fetch_assoc()) {
    $all_cars_data[] = $row;
}

// 4. ĐẢM BẢO BẢNG LOG TỒN TẠI (Để tránh lỗi lần đầu truy cập)
$conn->query("CREATE TABLE IF NOT EXISTS inventory_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    car_id INT NOT NULL,
    action_type ENUM('import', 'export') NOT NULL,
    quantity INT NOT NULL,
    reason VARCHAR(255),
    log_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    admin_id INT
)");

// 5. LẤY LỊCH SỬ XUẤT KHO GẦN ĐÂY
$logs_query = "SELECT l.*, c.brand, c.model 
               FROM inventory_logs l 
               JOIN cars c ON l.car_id = c.id 
               WHERE l.action_type = 'export'
               ORDER BY l.created_at DESC LIMIT 5";
$res_logs = $conn->query($logs_query);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Xuất kho xe | TND Administrator</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .form-card { background: white; padding: 40px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); max-width: 900px; margin: 0 auto 30px; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .form-group.full { grid-column: span 2; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #4b5563; }
        input, select, textarea { width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px; font-size: 14px; }
        .form-footer { margin-top: 30px; display: flex; gap: 10px; justify-content: flex-end; }
        .btn-submit { background: #e74c3c; color: white; border: none; padding: 12px 30px; border-radius: 10px; cursor: pointer; font-weight: 600; transition: 0.3s; }
        .btn-submit:hover { background: #c0392b; transform: translateY(-2px); }
        .btn-cancel { background: #f3f4f6; color: #4b5563; border: none; padding: 12px 30px; border-radius: 10px; cursor: pointer; }
        .readonly-bg { background: #f9fafb; cursor: not-allowed; }
        
        .history-card { background: white; padding: 30px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); max-width: 900px; margin: 0 auto; }
        .history-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .history-table th { text-align: left; padding: 12px; background: #f8fafc; color: #64748b; font-size: 13px; text-transform: uppercase; }
        .history-table td { padding: 12px; border-bottom: 1px solid #f1f5f9; font-size: 14px; }
        .badge { padding: 4px 8px; border-radius: 6px; font-size: 12px; font-weight: 600; }
        .badge-export { background: #fee2e2; color: #b91c1c; }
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
                    <h2 style="margin-bottom: 10px; display: flex; align-items: center; gap: 10px;">📦 XUẤT KHO XE</h2>
                    <p style="color: #64748b; margin-bottom: 30px;">Vui lòng chọn xe và nhập số lượng cần xuất khỏi kho.</p>

                    <form id="exportForm" action="../handlers/export_handler.php" method="POST">
                        <div class="form-grid">
                            <div class="form-group">
                                <label>1. Chọn Hãng xe</label>
                                <select id="brand-selector" onchange="filterCars()">
                                    <option value="">-- Tất cả hãng --</option>
                                    <?php while($b = $res_brands->fetch_assoc()): ?>
                                        <option value="<?= htmlspecialchars($b['brand']) ?>"><?= htmlspecialchars($b['brand']) ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>2. Chọn Mẫu xe (Model)</label>
                                <select name="car_id" id="export-car" required disabled onchange="updateStockInfo()">
                                    <option value="">-- Vui lòng chọn hãng trước --</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Số lượng tồn hiện tại</label>
                                <input type="number" id="display-stock" class="readonly-bg" readonly value="0">
                            </div>

                            <div class="form-group">
                                <label>Số lượng xuất</label>
                                <input type="number" name="quantity" id="export-qty" min="1" required oninput="checkQty()">
                                <small id="qty-error" style="color: red; display: none; font-weight: bold; margin-top: 5px;">⚠️ Số lượng xuất vượt quá tồn kho!</small>
                            </div>

                            <div class="form-group">
                                <label>Lý do xuất</label>
                                <select name="reason">
                                    <option value="Bán xe">Bán xe</option>
                                    <option value="Trưng bày">Trưng bày</option>
                                    <option value="Bảo hành / Sửa chữa">Bảo hành / Sửa chữa</option>
                                    <option value="Khác">Khác</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Ngày xuất</label>
                                <input type="date" name="export_date" value="<?= date('Y-m-d') ?>" required>
                            </div>

                            <div class="form-group">
                                <label>Người thực hiện xuất (Họ tên)</label>
                                <input type="text" name="exported_by_name" placeholder="VD: Nguyễn Văn A" required>
                            </div>

                            <div class="form-group full">
                                <label>Trạng thái cập nhật sau khi xuất</label>
                                <select name="status_after">
                                    <option value="Còn hàng">Vẫn còn hàng (Nếu còn tồn)</option>
                                    <option value="Hết hàng">Đánh dấu hết hàng ngay</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-footer">
                            <button type="button" class="btn-cancel" onclick="window.location.href='dsxe.php'">Hủy</button>
                            <button type="submit" id="btn-submit" class="btn-submit">Xác nhận xuất kho</button>
                        </div>
                    </form>
                </div>

                <div class="history-card">
                    <h3 style="margin-bottom: 5px;">🕛 Lịch sử xuất gần đây</h3>
                    <p style="color: #64748b; font-size: 13px; margin-bottom: 20px;">Theo dõi các biến động kho mới nhất.</p>
                    
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th>Thời gian</th>
                                <th>Xe</th>
                                <th>SL</th>
                                <th>Lý do</th>
                                <th>Loại</th>
                                <th style="text-align: right;">In</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($res_logs && $res_logs->num_rows > 0): ?>
                                <?php while($log = $res_logs->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= date('H:i d/m/Y', strtotime($log['created_at'])) ?></td>
                                        <td><strong><?= htmlspecialchars($log['brand'] . ' ' . $log['model']) ?></strong></td>
                                        <td><?= $log['quantity'] ?></td>
                                        <td><?= htmlspecialchars($log['reason']) ?></td>
                                        <td><span class="badge badge-export">XUẤT</span></td>
                                        <td style="text-align: right;">
                                            <a href="xuatkho-print.php?id=<?= $log['id'] ?>" target="_blank" style="text-decoration: none; font-size: 18px;" title="In phiếu xuất">🖨️</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="5" style="text-align: center; color: #94a3b8; padding: 30px;">Chưa có dữ liệu lịch sử.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
</div>

<script>
const allCars = <?php echo json_encode($all_cars_data); ?>;

function filterCars() {
    const brandValue = document.getElementById('brand-selector').value;
    const carSelector = document.getElementById('export-car');
    const stockInput = document.getElementById('display-stock');
    
    carSelector.innerHTML = '<option value="">-- Chọn mẫu xe --</option>';
    stockInput.value = 0;

    if (brandValue === "") {
        carSelector.disabled = true;
        return;
    }

    const filtered = allCars.filter(car => car.brand === brandValue);

    if (filtered.length > 0) {
        filtered.forEach(car => {
            const opt = document.createElement('option');
            opt.value = car.id;
            opt.textContent = `${car.model} (Hiện có: ${car.stock_quantity})`;
            opt.setAttribute('data-stock', car.stock_quantity);
            carSelector.appendChild(opt);
        });
        carSelector.disabled = false;
    } else {
        carSelector.innerHTML = '<option value="">Hãng này đã hết hàng</option>';
        carSelector.disabled = true;
    }
    checkQty();
}

function updateStockInfo() {
    const selector = document.getElementById('export-car');
    const selectedOption = selector.options[selector.selectedIndex];
    const stock = selectedOption ? selectedOption.getAttribute('data-stock') : 0;
    document.getElementById('display-stock').value = stock || 0;
    checkQty();
}

function checkQty() {
    const stock = parseInt(document.getElementById('display-stock').value) || 0;
    const qtyInput = document.getElementById('export-qty');
    const qtyExport = parseInt(qtyInput.value) || 0;
    const errorMsg = document.getElementById('qty-error');
    const btnSubmit = document.getElementById('btn-submit');

    if (qtyExport > stock || qtyExport <= 0) {
        if (qtyExport > stock) errorMsg.style.display = 'block';
        btnSubmit.disabled = true;
        btnSubmit.style.opacity = '0.5';
    } else {
        errorMsg.style.display = 'none';
        btnSubmit.disabled = false;
        btnSubmit.style.opacity = '1';
    }
}

// Kiểm tra tham số success trên URL
const urlParams = new URLSearchParams(window.location.search);
if (urlParams.get('success') === '1') {
    Swal.fire({
        icon: 'success',
        title: 'Thành công!',
        text: 'Dữ liệu kho đã được cập nhật và lưu nhật ký.',
        confirmButtonColor: '#e74c3c'
    }).then(() => {
        // Xóa tham số trên thanh địa chỉ cho sạch
        window.history.replaceState({}, document.title, window.location.pathname);
    });
}
</script>
</body>
</html>
