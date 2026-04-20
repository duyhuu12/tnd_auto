<?php
require_once 'admin_bootstrap.php';
$conn->set_charset("utf8mb4");

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['order_id'])) {
    $order_id = intval($_POST['order_id']);
    
    // Lấy thông tin phiếu cũ
    $sql_order = "SELECT o.user_id, o.notes, oi.car_id as old_car_id 
                  FROM orders o 
                  LEFT JOIN order_items oi ON o.id = oi.order_id 
                  WHERE o.id = $order_id";
    $res = $conn->query($sql_order);
    if (!$res || $res->num_rows == 0) {
        die("Không tìm thấy phiếu bán!");
    }
    
    $order = $res->fetch_assoc();
    $user_id = intval($order['user_id']);
    $old_car_id = intval($order['old_car_id']);
    
    // Dữ liệu update
    $customer_name    = $conn->real_escape_string($_POST['customer_name'] ?? '');
    $customer_phone   = $conn->real_escape_string($_POST['customer_phone'] ?? '');
    $customer_address = $conn->real_escape_string($_POST['customer_address'] ?? '');
    
    $car_id           = intval($_POST['car_id']);
    $unit_price       = floatval($_POST['unit_price']); // Giá gốc từ form
    $total_amount     = floatval($_POST['total_amount']); // Giá sau giảm
    $payment_method   = $conn->real_escape_string($_POST['payment_method'] ?? '');
    $status           = $conn->real_escape_string($_POST['status'] ?? 'pending');
    
    $edit_reason      = $conn->real_escape_string($_POST['edit_reason'] ?? '');
    $date_str         = date('d/m/Y H:i:s');
    $existing_notes   = $order['notes'] ? $order['notes'] . "\n" : "";
    $new_notes        = $existing_notes . "[Sửa ngày $date_str] - Lý do: $edit_reason";
    $new_notes_escaped = $conn->real_escape_string($new_notes);
    
    $conn->begin_transaction();
    try {
        // 1. Cập nhật thông tin khách hàng (users table)
        $conn->query("UPDATE users SET full_name = '$customer_name', phone = '$customer_phone', address = '$customer_address' WHERE id = $user_id");
        
        // 2. Cập nhật phiếu bán (orders table)
        $conn->query("UPDATE orders SET shipping_address = '$customer_address', total_amount = '$total_amount', status = '$status', payment_method = '$payment_method', notes = '$new_notes_escaped' WHERE id = $order_id");
        
        // 3. Cập nhật chi tiết xe giao dịch (order_items) - Lưu giá NIÊM YẾT vào price
        $conn->query("UPDATE order_items SET car_id = $car_id, price = '$unit_price' WHERE order_id = $order_id");
        
        // 4. Đồng bộ lại kho hàng nếu đổi xe
        if ($old_car_id > 0 && $old_car_id != $car_id) {
            $conn->query("UPDATE cars SET stock_quantity = stock_quantity + 1 WHERE id = $old_car_id");
            $conn->query("UPDATE cars SET stock_quantity = stock_quantity - 1 WHERE id = $car_id");
        }

        $conn->commit();
        echo "<script>alert('Cập nhật phiếu bán thành công!'); window.location='sale-list.php';</script>";
        
    } catch (Exception $e) {
        $conn->rollback();
        echo "<script>alert('Lỗi cập nhật: " . $conn->real_escape_string($e->getMessage()) . "'); history.back();</script>";
    }
} else {
    echo "<script>alert('Yêu cầu không hợp lệ!'); window.location='sale-list.php';</script>";
}
?>
