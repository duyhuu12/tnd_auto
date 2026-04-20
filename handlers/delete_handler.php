<?php
require_once '../admin/admin_bootstrap.php';
if ($conn->connect_error) die("Kết nối thất bại: " . $conn->connect_error);
$conn->set_charset("utf8mb4");

// 1. TRƯỜNG HỢP XÓA TOÀN BỘ XE
if (isset($_GET['id'])) {
    $car_id = intval($_GET['id']);

    // --- BƯỚC 1: XÓA FILE ẢNH VẬT LÝ ---
    $car_result = $conn->query("SELECT image FROM cars WHERE id = $car_id");
    if ($car = $car_result->fetch_assoc()) {
        $main_path = str_replace(['web\\', '\\'], ['', '/'], $car['image']); 
        if (!empty($main_path) && file_exists($main_path)) {
            unlink($main_path);
        }
    }

    $img_result = $conn->query("SELECT image_path FROM car_images WHERE car_id = $car_id");
    while ($img = $img_result->fetch_assoc()) {
        $path = str_replace(['web\\', '\\'], ['', '/'], $img['image_path']);
        if (!empty($path) && file_exists($path)) {
            unlink($path);
        }
    }

    $color_result = $conn->query("SELECT image_path FROM car_color_images WHERE car_id = $car_id");
    while ($c_img = $color_result->fetch_assoc()) {
        $c_path = str_replace(['web\\', '\\'], ['', '/'], $c_img['image_path']);
        if (!empty($c_path) && file_exists($c_path)) {
            unlink($c_path);
        }
    }

    // --- BƯỚC 2: XÓA DỮ LIỆU TRONG DATABASE ---
    $del_car = $conn->query("DELETE FROM cars WHERE id = $car_id");

    if ($del_car) {
        log_activity("Xóa xe (ID: $car_id)");
        header("Location: ../admin/dsxe.php?msg=car_deleted");
    } else {
        echo "Lỗi xóa xe: " . $conn->error;
    }
    exit();
}

// 2. TRƯỜNG HỢP XÓA MỘT ẢNH TRONG ALBUM
if (isset($_GET['image_id'])) {
    $img_id = intval($_GET['image_id']);
    $res = $conn->query("SELECT image_path FROM car_images WHERE id = $img_id");
    if ($row = $res->fetch_assoc()) {
        $file_path = str_replace(['web\\', '\\'], ['', '/'], $row['image_path']);
        if (file_exists($file_path)) unlink($file_path);
        $conn->query("DELETE FROM car_images WHERE id = $img_id");
        header("Location: ../admin/hinhanh.php?msg=deleted");
    }
    exit();
}

$conn->close();
?>
