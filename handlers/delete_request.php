<?php
require_once '../admin/admin_bootstrap.php';

if (isset($_GET['all']) && $_GET['all'] == '1') {
    // Xóa tất cả các yêu cầu trong bảng utility_requests
    if ($conn->query("DELETE FROM utility_requests")) {
        header("Location: ../admin/requests.php?msg=all_deleted");
    } else {
        header("Location: ../admin/requests.php?error=" . urlencode($conn->error));
    }
    exit();
}

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    if ($conn->query("DELETE FROM utility_requests WHERE id = $id")) {
        header("Location: ../admin/requests.php?msg=deleted");
    } else {
        header("Location: ../admin/requests.php?error=" . urlencode($conn->error));
    }
    exit();
}

header("Location: ../admin/requests.php");
exit();
?>
