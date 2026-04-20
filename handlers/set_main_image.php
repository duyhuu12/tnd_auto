<?php
require_once '../admin/admin_bootstrap.php';

if (isset($_GET['image_id']) && isset($_GET['car_id'])) {
    $img_id = intval($_GET['image_id']);
    $car_id = intval($_GET['car_id']);

    // 1. Lấy đường dẫn ảnh từ gallery
    $sql = "SELECT image_path FROM car_images WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $img_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($img = $result->fetch_assoc()) {
        $new_main_path = $img['image_path'];

        // 2. Cập nhật bảng 'cars' để đổi ảnh đại diện
        // Chúng ta giữ nguyên ảnh đó trong gallery, chỉ copy đường dẫn sang bảng cars
        $update_sql = "UPDATE cars SET image = ? WHERE id = ?";
        $upd_stmt = $conn->prepare($update_sql);
        $upd_stmt->bind_param("si", $new_main_path, $car_id);
        
        if ($upd_stmt->execute()) {
            header("Location: ../admin/hinhanh.php?msg=updated");
        } else {
            header("Location: ../admin/hinhanh.php?msg=upload_error");
        }
    } else {
        header("Location: ../admin/hinhanh.php?msg=upload_error");
    }
    exit();
} else {
    header("Location: ../admin/hinhanh.php");
    exit();
}
?>
