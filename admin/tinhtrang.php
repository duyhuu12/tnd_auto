<?php
session_start();

// 1. KẾT NỐI DATABASE
require_once 'admin_bootstrap.php';
if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// 2. LẤY DANH SÁCH XE (Ghép cột brand và model thành Tên xe)
// Chú ý: Cần đảm bảo bảng 'cars' đã có cột 'status'
$sql_cars = "SELECT id, CONCAT(brand, ' ', model) AS car_name, status FROM cars ORDER BY brand ASC, model ASC";
$result_cars = $conn->query($sql_cars);

$cars = [];
if ($result_cars && $result_cars->num_rows > 0) {
    while($row = $result_cars->fetch_assoc()) {
        $cars[] = $row;
    }
}

// 3. XỬ LÝ KHI BẤM NÚT CẬP NHẬT
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $car_id = $_POST['car_id'];
    $new_status = $_POST['new_status'];
    $notes = trim($_POST['notes']);

    // Cập nhật trạng thái và ghi chú vào DB
    $stmt = $conn->prepare("UPDATE cars SET status = ?, notes = ? WHERE id = ?");
    $stmt->bind_param("ssi", $new_status, $notes, $car_id);
    
    if ($stmt->execute()) {
        echo "<script>alert('Cập nhật trạng thái xe thành công!'); window.location.href='tinhtrang.php';</script>";
    } else {
        echo "<script>alert('Có lỗi xảy ra, vui lòng thử lại!');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>TND ADMINISTRATOR - Cập nhật tình trạng</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="layout">
    <?php include 'sidebar.php'; ?>
    <main class="main">
        <?php include 'topbar.php'; ?>

        <div class="page-content">
            <div class="form-card">
                <h2>🔄 Cập nhật tình trạng xe</h2>
                <p style="color: #64748b; margin-bottom: 25px;">Chọn xe và trạng thái mới để cập nhật hệ thống.</p>
                
                <form action="" method="POST" class="car-form">
                    <div class="form-grid">
                        
                        <div class="form-group">
                            <label>Tên xe</label>
                            <select name="car_id" id="carSelect" onchange="updateStatus()" required>
                                <option value="">-- Chọn xe cần cập nhật --</option>
                                <?php foreach($cars as $car): ?>
                                    <option value="<?= $car['id'] ?>" data-status="<?= htmlspecialchars($car['status'] ?? 'Còn hàng') ?>">
                                        <?= htmlspecialchars($car['car_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Trạng thái hiện tại</label>
                            <input type="text" id="currentStatus" value="" readonly style="background-color: #f1f5f9; cursor: not-allowed;">
                        </div>

                        <div class="form-group">
                            <label>Trạng thái mới</label>
                            <select name="new_status" required>
                                <option value="Đã đặt cọc">Đã đặt cọc</option>
                                <option value="Đã bán">Đã bán</option>
                                <option value="Đang sửa">Đang sửa</option>
                                <option value="Còn hàng">Còn hàng</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Ngày cập nhật</label>
                            <input type="date" value="<?= date('Y-m-d') ?>" disabled style="background-color: #f1f5f9;">
                        </div>

                        <div class="form-group full">
                            <label>Ghi chú</label>
                            <textarea name="notes" rows="3" placeholder="Nhập lý do hoặc ghi chú nếu có..."></textarea>
                        </div>
                    </div>

                    <div class="form-footer">
                        <button type="button" class="btn-cancel" onclick="window.history.back();">Hủy</button>
                        <button type="submit" class="btn-submit">Cập nhật ngay</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>

<script>
    function updateStatus() {
        var select = document.getElementById("carSelect");
        var statusInput = document.getElementById("currentStatus");
        var selectedOption = select.options[select.selectedIndex];
        
        if (selectedOption.value !== "") {
            statusInput.value = selectedOption.getAttribute("data-status");
        } else {
            statusInput.value = ""; 
        }
    }
</script>
</body>
</html>
