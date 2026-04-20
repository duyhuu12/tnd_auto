<?php
// 1. KẾT NỐI DATABASE
require_once 'admin_bootstrap.php';
if ($conn->connect_error) die("Lỗi kết nối: " . $conn->connect_error);
$conn->set_charset("utf8mb4");

// 2. LẤY DANH SÁCH XE ĐANG CÓ TRONG KHO (GROUP THEO BRAND)
$sql = "SELECT id, brand, model, price FROM cars WHERE stock_quantity > 0 ORDER BY brand ASC";
$result = $conn->query($sql);

$carData = [];
$brands = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $brand = $row['brand'];
        if (!in_array($brand, $brands)) $brands[] = $brand;
        $carData[$brand][] = [
            'id' => $row['id'],
            'model' => $row['model'],
            'price' => (float)$row['price']
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Lập phiếu bán - Quản trị <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .avatar-upload {
            position: relative;
            max-width: 150px;
            margin: 0 auto 20px auto;
            text-align: center;
        }
        .avatar-edit {
            position: absolute;
            right: 12px;
            z-index: 1;
            top: 10px;
        }
        .avatar-edit input { display: none; }
        .avatar-edit label {
            display: inline-block;
            width: 34px;
            height: 34px;
            border-radius: 100%;
            background: #FFFFFF;
            box-shadow: 0px 2px 4px 0px rgba(0, 0, 0, 0.12);
            cursor: pointer;
            line-height: 34px;
            text-align: center;
        }
        .avatar-preview {
            width: 150px;
            height: 150px;
            position: relative;
            border-radius: 100%;
            border: 6px solid #F8F8F8;
            box-shadow: 0px 2px 4px 0px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        .avatar-preview > div {
            width: 100%;
            height: 100%;
            background-size: cover;
            background-repeat: no-repeat;
            background-position: center;
        }
        .readonly-input { background: #f9f9f9; cursor: not-allowed; }
        .total-highlight { font-weight: bold; color: #b45309; font-size: 1.3rem; border: 2px solid #fbbf24 !important; background: #fffbeb !important; }
        .form-card { background: #fff; padding: 40px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); max-width: 1000px; margin: 0 auto; }
        .section-divider { background: #eff6ff; color: #2563eb; padding: 10px 15px; border-radius: 8px; margin: 25px 0 15px 0; font-size: 14px; font-weight: 700; text-transform: uppercase; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .form-group.full { grid-column: span 2; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #4b5563; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px; }
        .form-footer { margin-top: 30px; display: flex; justify-content: flex-end; gap: 15px; }
        .btn-submit { background: #2563eb; color: #fff; border: none; padding: 12px 30px; border-radius: 10px; cursor: pointer; font-weight: 600; }
        .btn-cancel { background: #f3f4f6; color: #4b5563; border: none; padding: 12px 30px; border-radius: 10px; cursor: pointer; }
    </style>
</head>
<body>
    <div class="layout">
        <?php include 'sidebar.php'; ?>
        <main class="main">
            <?php include 'topbar.php'; ?>

            <div class="page-content">
                <div class="form-card">
                    <h2 class="form-title">📝 LẬP PHIẾU BÁN XE TẠI CỬA HÀNG</h2>
                    <p class="form-subtitle">Thông tin khách hàng và ảnh sẽ được lưu trực tiếp vào hóa đơn hệ thống.</p>

                    <form class="car-form" id="saleForm" action="save-sale.php" method="POST" enctype="multipart/form-data">
                        <h3 class="section-divider">I. Thông tin khách hàng</h3>
                        
                        <div class="avatar-upload">
                            <div class="avatar-edit">
                                <input type='file' name="customer_image" id="imageUpload" accept=".png, .jpg, .jpeg" />
                                <label for="imageUpload">📸</label>
                            </div>
                            <div class="avatar-preview">
                                <div id="imagePreview" style="background-image: url('../assets/images/img/default-user.png');"></div>
                            </div>
                            <small style="color:#888; display:block; margin-top:5px;">Ảnh khách hàng (nếu có)</small>
                        </div>

                        <div class="form-grid">
                            <div class="form-group">
                                <label>Họ và tên khách hàng *</label>
                                <input type="text" name="customer_name" placeholder="Nguyễn Văn A" required>
                            </div>
                            <div class="form-group">
                                <label>Số điện thoại *</label>
                                <input type="tel" name="customer_phone" placeholder="090xxxxxxx" required>
                            </div>
                            <div class="form-group">
                                <label>Số CMND/CCCD *</label>
                                <input type="text" name="customer_id_card" placeholder="Nhập 12 số CCCD" required>
                            </div>
                            <div class="form-group">
                                <label>Địa chỉ thường trú *</label>
                                <input type="text" name="customer_address" placeholder="Số nhà, tên đường, tỉnh/thành..." required>
                            </div>
                        </div>

                        <h3 class="section-divider">II. Chi tiết xe giao dịch</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Hãng xe (Brand)</label>
                                <select id="brand_select" required>
                                    <option value="">-- Chọn hãng xe --</option>
                                    <?php foreach ($brands as $b): ?>
                                        <option value="<?= htmlspecialchars($b) ?>"><?= htmlspecialchars($b) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Dòng xe (Model)</label>
                                <select id="car_select" name="car_id" required>
                                    <option value="">-- Chọn Model --</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Giá niêm yết (VNĐ)</label>
                                <input type="number" id="unit_price" readonly class="readonly-input">
                            </div>
                            <div class="form-group">
                                <label>Giảm giá / Ưu đãi (VNĐ)</label>
                                <input type="number" name="discount" id="discount_amount" value="0">
                            </div>
                            <div class="form-group full">
                                <label>Tổng thanh toán (Sau chiết khấu)</label>
                                <input type="number" name="total_amount" id="total_amount" readonly class="total-highlight">
                            </div>
                        </div>

                        <h3 class="section-divider">III. Thanh toán & Ghi chú</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Hình thức thanh toán</label>
                                <select name="payment_method">
                                    <option value="Tiền mặt">Tiền mặt</option>
                                    <option value="Chuyển khoản">Chuyển khoản</option>
                                    <option value="Trả góp">Trả góp</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Nhân viên thực hiện</label>
                                <input type="text" value="<?= htmlspecialchars($currentAdmin['full_name'] ?? $currentAdmin['email'] ?? '') ?>" readonly class="readonly-input">
                            </div>
                            <div class="form-group full">
                                <label>Ghi chú đơn hàng</label>
                                <textarea name="notes" rows="3" placeholder="Ghi chú thêm về quà tặng, hẹn ngày lấy xe..."></textarea>
                            </div>
                        </div>

                        <div class="form-footer">
                            <button type="button" class="btn-cancel" onclick="location='sale-list.php'">Hủy lệnh</button>
                            <button type="submit" class="btn-submit">Xác nhận & Lưu phiếu</button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

<script>
const carData = <?= json_encode($carData) ?>;

const brandSelect = document.getElementById('brand_select');
const carSelect = document.getElementById('car_select');
const unitPriceInp = document.getElementById('unit_price');
const discountInp = document.getElementById('discount_amount');
const totalInp = document.getElementById('total_amount');

brandSelect.addEventListener('change', function() {
    const brand = this.value;
    carSelect.innerHTML = '<option value="">-- Chọn Model --</option>';
    if(carData[brand]) {
        carData[brand].forEach(car => {
            const opt = document.createElement('option');
            opt.value = car.id;
            opt.text = car.model;
            opt.dataset.price = car.price;
            carSelect.appendChild(opt);
        });
    }
    unitPriceInp.value = 0;
    calculateTotal();
});

carSelect.addEventListener('change', function() {
    const selectedOpt = this.options[this.selectedIndex];
    unitPriceInp.value = selectedOpt.dataset.price || 0;
    calculateTotal();
});

function calculateTotal() {
    const price = parseFloat(unitPriceInp.value) || 0;
    const discount = parseFloat(discountInp.value) || 0;
    const total = price - discount;
    totalInp.value = total > 0 ? total : 0;
}

discountInp.addEventListener('input', calculateTotal);

document.getElementById('imageUpload').addEventListener('change', function() {
    if (this.files && this.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('imagePreview').style.backgroundImage = 'url('+e.target.result +')';
        }
        reader.readAsDataURL(this.files[0]);
    }
});
</script>
</body>
</html>
