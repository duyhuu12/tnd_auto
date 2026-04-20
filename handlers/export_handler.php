<?php
require_once '../admin/admin_bootstrap.php';

// Đảm bảo có bảng để lưu nhật ký nếu chưa có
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

// Kiểm tra và thêm cột exported_by_name nếu chưa có
$check_col = $conn->query("SHOW COLUMNS FROM inventory_logs LIKE 'exported_by_name'");
if ($check_col->num_rows == 0) {
    $conn->query("ALTER TABLE inventory_logs ADD COLUMN exported_by_name VARCHAR(255) AFTER reason");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $car_id = intval($_POST['car_id']);
    $qty = intval($_POST['quantity']);
    $date = $_POST['export_date'] ?: date('Y-m-d');
    $reason = $_POST['reason'] ?? 'Bán xe';
    $status_after = $_POST['status_after'] ?? 'Còn hàng';
    $exported_by_name = $_POST['exported_by_name'] ?? '';

    // 1. Kiểm tra tồn kho
    $check = $conn->query("SELECT stock_quantity, brand, model FROM cars WHERE id = $car_id");
    $car = $check->fetch_assoc();

    if ($car && $car['stock_quantity'] >= $qty) {
        $conn->begin_transaction();
        try {
            // 2. Cập nhật số lượng và trạng thái (nếu cần)
            $new_qty = $car['stock_quantity'] - $qty;
            
            // Nếu xuất hết hoặc chọn "Hết hàng" thì set status là Hết hàng
            $final_status = ($new_qty <= 0) ? 'Hết hàng' : $status_after;

            $update_sql = "UPDATE cars SET stock_quantity = ?, status = ? WHERE id = ?";
            $stmt = $conn->prepare($update_sql);
            $stmt->bind_param("isi", $new_qty, $final_status, $car_id);
            $stmt->execute();

            // 3. Ghi log vào thẻ kho
            $log_sql = "INSERT INTO inventory_logs (car_id, action_type, quantity, reason, exported_by_name, log_date, admin_id) VALUES (?, 'export', ?, ?, ?, ?, ?)";
            $log_stmt = $conn->prepare($log_sql);
            $admin_id = $_SESSION['admin_id'] ?? 0;
            $log_stmt->bind_param("iisssi", $car_id, $qty, $reason, $exported_by_name, $date, $admin_id);
            $log_stmt->execute();

            $conn->commit();
            header("Location: ../admin/xuatkho.php?success=1");
            exit();
        } catch (Exception $e) {
            $conn->rollback();
            echo "Lỗi hệ thống: " . $e->getMessage();
        }
    } else {
        echo "Lỗi: Số lượng xuất vượt quá tồn kho thực tế!";
    }
}
?>
