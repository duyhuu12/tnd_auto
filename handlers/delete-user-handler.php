<?php
require_once '../admin/admin_bootstrap.php';

if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // Thực hiện lệnh xóa
    $sql = "DELETE FROM users WHERE id = $id";

    if ($conn->query($sql)) {
        header("Location: ../admin/user-list.php?msg=delete_success");
    } else {
        echo "Lỗi: Không thể xóa người dùng này vì có dữ liệu liên quan (đơn hàng, bài viết...)";
        echo "<br><a href='../admin/user-list.php'>Quay lại</a>";
    }
} else {
    header("Location: ../admin/user-list.php");
}

$conn->close();
?>
