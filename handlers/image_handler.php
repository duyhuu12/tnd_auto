<?php
require_once '../admin/admin_bootstrap.php';
if ($conn->connect_error) die("Kết nối thất bại: " . $conn->connect_error);
$conn->set_charset("utf8mb4");

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['car_photos'])) {
    $car_id = intval($_POST['car_id']);
    $image_type = $_POST['image_type'];
    $color_code = isset($_POST['color_code']) ? $_POST['color_code'] : null;

    $rel_dir = "uploads/gallery/";
    $abs_dir = "../assets/images/" . $rel_dir;
    if (!file_exists($abs_dir)) mkdir($abs_dir, 0777, true);

    foreach ($_FILES['car_photos']['name'] as $key => $name) {
        if ($_FILES['car_photos']['error'][$key] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (!in_array($ext, $allowed, true)) {
                continue;
            }

            $type_slug = ($image_type === 'Nội thất') ? 'int' : (($image_type === 'Đại diện') ? 'main' : 'ext');
            $new_name = $car_id . "_" . $type_slug . "_" . time() . "_" . rand(100, 999) . "." . $ext;
            $target_path = $abs_dir . $new_name;

            if (move_uploaded_file($_FILES['car_photos']['tmp_name'][$key], $target_path)) {
                $db_path = $rel_dir . $new_name;
                
                if ($image_type === 'Đại diện') {
                    // Update main image in cars table
                    $stmt = $conn->prepare("UPDATE cars SET image = ? WHERE id = ?");
                    $stmt->bind_param("si", $db_path, $car_id);
                } else {
                    // Insert into gallery
                    $stmt = $conn->prepare("INSERT INTO car_images (car_id, image_path, image_type, color_code) VALUES (?, ?, ?, ?)");
                    $stmt->bind_param("isss", $car_id, $db_path, $image_type, $color_code);
                }
                $stmt->execute();
            }
        }
    }
    
    header("Location: ../admin/hinhanh.php?msg=success");
    exit();
}
?>
