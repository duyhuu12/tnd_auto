<?php
require_once '../admin/admin_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['user_id'])) {
    $id = intval($_POST['user_id']);
    $currentStatus = $_POST['current_status'];
    $return_to = isset($_POST['return_to']) ? $_POST['return_to'] : 'user-list.php';

    // Đảm bảo không redirect ra ngoài admin
    $safe_return = basename($return_to);
    if (!in_array($safe_return, ['user-list.php', 'user-lock.php'])) {
        $safe_return = 'user-list.php';
    }

    if (!admin_column_exists($conn, 'users', 'status')) {
        header("Location: ../admin/" . $safe_return . "?msg=status_missing");
        exit;
    }

    // Đảo ngược trạng thái
    $newStatus = ($currentStatus == 'active' || $currentStatus == 'Hoạt động') ? 'locked' : 'active';

    $sql = "UPDATE users SET status = '$newStatus' WHERE id = $id";
    
    if ($conn->query($sql)) {
        header("Location: ../admin/" . $safe_return . "?msg=updated");
    } else {
        echo "Lỗi: " . $conn->error;
    }
} else {
    header("Location: ../admin/user-list.php");
}
$conn->close();
?>
