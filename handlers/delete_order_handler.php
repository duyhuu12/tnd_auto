<?php
require_once '../admin/admin_bootstrap.php';
$conn->set_charset("utf8mb4");

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // Xóa order_items trước
    $conn->query("DELETE FROM order_items WHERE order_id = $id");
    
    // Sau đó xóa đơn hàng
    $sql = "DELETE FROM orders WHERE id = $id";
    
    if ($conn->query($sql)) {
        log_activity("Xóa phiếu bán: #$id");
        header("Location: ../admin/sale-list.php?msg=deleted");
        exit();
    } else {
        echo "Lỗi khi xóa đơn hàng: " . $conn->error;
    }
}
?>
