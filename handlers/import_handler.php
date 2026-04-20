<?php
require_once '../admin/admin_bootstrap.php';

// Đảm bảo có bảng nhật ký (Thẻ kho)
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

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $car_id = intval($_POST['car_id']);
    $qty = intval($_POST['quantity']);
    $date = $_POST['import_date'];
    $note = $_POST['note'] ?? 'Nhập lô hàng mới';
    $vin_list = $_POST['vin_list'] ?? '';

    // Bắt đầu Transaction
    $conn->begin_transaction();

    try {
        // 1. Cập nhật số lượng tồn kho trong bảng 'cars'
        $sql_update = "UPDATE cars SET stock_quantity = stock_quantity + ?, status = 'Còn hàng' WHERE id = ?";
        $stmt1 = $conn->prepare($sql_update);
        $stmt1->bind_param("ii", $qty, $car_id);
        $stmt1->execute();

        // 2. Lưu vào bảng lịch sử nhập kho (inventory_logs)
        $log_sql = "INSERT INTO inventory_logs (car_id, action_type, quantity, reason, vin_list, log_date, admin_id) VALUES (?, 'import', ?, ?, ?, ?, ?)";
        $log_stmt = $conn->prepare($log_sql);
        $admin_id = $_SESSION['admin_id'] ?? 0;
        $log_stmt->bind_param("iisssi", $car_id, $qty, $note, $vin_list, $date, $admin_id);
        $log_stmt->execute();

        $conn->commit();
        // Redirect về trang nhập kho trong thư mục admin
        header("Location: ../admin/nhapkho.php?success=1");
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        echo "Lỗi: " . $e->getMessage();
    }
}
?>
