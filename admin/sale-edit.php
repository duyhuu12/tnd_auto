<?php
require_once 'admin_bootstrap.php';
$conn->set_charset("utf8mb4");

$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$sql_order = "SELECT o.*, u.full_name, u.phone, u.address, oi.car_id, oi.price as unit_price
              FROM orders o
              JOIN users u ON o.user_id = u.id
              LEFT JOIN order_items oi ON o.id = oi.order_id
              WHERE o.id = $order_id";
$order_res = $conn->query($sql_order);
$order = $order_res->fetch_assoc();

if (!$order) {
    die("Không tìm thấy phiếu bán này!");
}

$sql_cars = "SELECT id, brand, model, price FROM cars";
$cars_res = $conn->query($sql_cars);
$carData = [];
$brands = [];
while ($c = $cars_res->fetch_assoc()) {
    $brand = $c['brand'];
    if (!in_array($brand, $brands)) $brands[] = $brand;
    $carData[$brand][] = $c;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chỉnh sửa phiếu bán #<?= $order['id'] ?> - Quản trị <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f8fafc; color: #1e293b; }
        .edit-container { max-width: 1000px; margin: 0 auto; padding: 20px; }
        .form-card { background: white; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); overflow: hidden; }
        .form-header { background: #1e293b; color: white; padding: 30px; }
        .form-header h2 { margin: 0; font-size: 24px; display: flex; align-items: center; gap: 12px; }
        .form-body { padding: 40px; }
        .section-title { font-size: 18px; font-weight: 700; color: #334155; margin-bottom: 25px; border-left: 4px solid #3b82f6; padding-left: 15px; }
        .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 24px; margin-bottom: 40px; }
        .form-group { display: flex; flex-direction: column; gap: 8px; }
        .form-group label { font-size: 14px; font-weight: 600; color: #64748b; }
        .form-group input, .form-group select, .form-group textarea { padding: 12px 16px; border: 1px solid #e2e8f0; border-radius: 10px; font-size: 15px; transition: 0.2s; }
        .form-group input:focus, .form-group select:focus { border-color: #3b82f6; outline: none; box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1); }
        .readonly-input { background: #f1f5f9; color: #64748b; cursor: not-allowed; }
        .total-highlight { background: #eff6ff; border-color: #3b82f6 !important; font-weight: 700; color: #1d4ed8; font-size: 20px !important; }
        .avatar-section { display: flex; align-items: center; gap: 20px; margin-bottom: 30px; background: #f8fafc; padding: 20px; border-radius: 12px; }
        .avatar-img { width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 3px solid white; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .form-footer { display: flex; justify-content: flex-end; gap: 15px; padding-top: 30px; border-top: 1px solid #f1f5f9; }
        .btn { padding: 12px 30px; border-radius: 10px; font-weight: 600; cursor: pointer; transition: 0.2s; border: none; font-size: 15px; }
        .btn-cancel { background: #f1f5f9; color: #475569; }
        .btn-cancel:hover { background: #e2e8f0; }
        .btn-submit { background: #3b82f6; color: white; box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3); }
        .btn-submit:hover { background: #2563eb; transform: translateY(-1px); }
        .full-width { grid-column: span 2; }
    </style>
</head>
<body>
    <div class="layout">
        <?php include 'sidebar.php'; ?>
        
        <main class="main" style="padding: 0;">
            <?php include 'topbar.php'; ?>

            <div class="edit-container">
                <div class="form-card">
                    <div class="form-header">
                        <h2>📝 Chỉnh sửa Phiếu bán hàng #<?= $order['id'] ?></h2>
                    </div>

                    <div class="form-body">
                        <form action="update-sale.php" method="POST">
                            <input type="hidden" name="order_id" value="<?= $order['id'] ?>">

                            <div class="section-title">I. Thông tin khách hàng</div>
                            <div class="avatar-section">
                                <img src="../assets/images/img/default-user.png" class="avatar-img">
                                <div>
                                    <h4 style="margin: 0; color: #1e293b;"><?= htmlspecialchars($order['full_name']) ?></h4>
                                    <p style="margin: 5px 0 0 0; font-size: 13px; color: #64748b;">Khách hàng từ hệ thống</p>
                                </div>
                            </div>

                            <div class="form-grid">
                                <div class="form-group">
                                    <label>Họ và tên khách hàng</label>
                                    <input type="text" name="customer_name" value="<?= htmlspecialchars($order['full_name']) ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Số điện thoại</label>
                                    <input type="tel" name="customer_phone" value="<?= htmlspecialchars($order['phone']) ?>" required>
                                </div>
                                <div class="form-group full-width">
                                    <label>Địa chỉ thường trú</label>
                                    <input type="text" name="customer_address" value="<?= htmlspecialchars($order['address'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="section-title">II. Chi tiết xe & Giá trị giao dịch</div>
                            <div class="form-grid">
                                <div class="form-group">
                                    <label>Chọn xe giao dịch</label>
                                    <select id="car_select" name="car_id">
                                        <?php foreach($carData as $brand => $models): ?>
                                            <optgroup label="<?= $brand ?>">
                                                <?php foreach($models as $m): ?>
                                                    <option value="<?= $m['id'] ?>" 
                                                            data-price="<?= $m['price'] ?>"
                                                            <?= $m['id'] == $order['car_id'] ? 'selected' : '' ?>>
                                                        <?= $m['model'] ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </optgroup>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Giá niêm yết (VNĐ)</label>
                                    <input type="number" id="unit_price" name="unit_price" value="<?= $order['unit_price'] ?>" readonly class="readonly-input">
                                </div>
                                <div class="form-group">
                                    <label>Giảm giá (VNĐ)</label>
                                    <?php $discount = $order['unit_price'] - $order['total_amount']; ?>
                                    <input type="number" name="discount" id="discount_amount" value="<?= $discount ?>">
                                </div>
                                <div class="form-group">
                                    <label>Tổng thanh toán cuối cùng</label>
                                    <input type="number" name="total_amount" id="total_amount" value="<?= $order['total_amount'] ?>" readonly class="total-highlight">
                                </div>
                            </div>

                            <div class="section-title">III. Trạng thái & Thanh toán</div>
                            <div class="form-grid">
                                <div class="form-group">
                                    <label>Phương thức thanh toán</label>
                                    <select name="payment_method">
                                        <option value="bank_transfer" <?= $order['payment_method'] == 'bank_transfer' ? 'selected' : '' ?>>Chuyển khoản / Ngân hàng</option>
                                        <option value="cash" <?= $order['payment_method'] == 'cash' ? 'selected' : '' ?>>Tiền mặt</option>
                                        <option value="installment" <?= $order['payment_method'] == 'installment' ? 'selected' : '' ?>>Trả góp tài chính</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Trạng thái đơn hàng</label>
                                    <select name="status">
                                        <option value="pending" <?= $order['status'] == 'pending' ? 'selected' : '' ?>>Chờ xử lý</option>
                                        <option value="confirmed" <?= $order['status'] == 'confirmed' ? 'selected' : '' ?>>Đã xác nhận</option>
                                        <option value="delivered" <?= ($order['status'] == 'delivered' || $order['status'] == 'completed') ? 'selected' : '' ?>>Đã bàn giao xe</option>
                                        <option value="cancelled" <?= $order['status'] == 'cancelled' ? 'selected' : '' ?>>Hủy phiếu</option>
                                    </select>
                                </div>
                                <div class="form-group full-width">
                                    <label>Lý do chỉnh sửa hồ sơ</label>
                                    <textarea name="edit_reason" rows="3" placeholder="Nhập lý do để lưu lịch sử..." required></textarea>
                                </div>
                            </div>

                            <div class="form-footer">
                                <button type="button" class="btn btn-cancel" onclick="location.href='sale-list.php'">Hủy bỏ</button>
                                <button type="submit" class="btn btn-submit">Lưu thay đổi</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        const carSelect = document.getElementById('car_select');
        const unitPriceInp = document.getElementById('unit_price');
        const discountInp = document.getElementById('discount_amount');
        const totalInp = document.getElementById('total_amount');

        function calculateTotal() {
            const price = parseFloat(unitPriceInp.value) || 0;
            const discount = parseFloat(discountInp.value) || 0;
            const total = price - discount;
            totalInp.value = Math.max(0, total);
        }

        carSelect.addEventListener('change', function() {
            const selectedOpt = this.options[this.selectedIndex];
            unitPriceInp.value = selectedOpt.dataset.price || 0;
            calculateTotal();
        });

        discountInp.addEventListener('input', calculateTotal);
    </script>
</body>
</html>
