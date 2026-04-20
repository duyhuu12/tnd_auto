<?php
require_once '../admin/admin_bootstrap.php';
if ($conn->connect_error) die("Kết nối thất bại: " . $conn->connect_error);
$conn->set_charset("utf8mb4");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['image_id']) && isset($_FILES['new_image'])) {
    $image_id = intval($_POST['image_id']);
    $newImage = $_FILES['new_image'];

    $res = $conn->query("SELECT image_path FROM car_images WHERE id = $image_id");
    if (!$res || $res->num_rows === 0) {
        header("Location: ../admin/hinhanh.php?msg=not_found");
        exit();
    }

    $baseDir = realpath(__DIR__ . '/../');
    $row = $res->fetch_assoc();
    $oldPath = $baseDir . '/' . ltrim(str_replace(['web\\', '\\'], ['', '/'], $row['image_path']), '/');
    if (!empty($oldPath) && file_exists($oldPath)) {
        unlink($oldPath);
    }

    if ($newImage['error'] !== UPLOAD_ERR_OK) {
        header("Location: ../admin/hinhanh.php?msg=upload_error");
        exit();
    }

    $ext = strtolower(pathinfo($newImage['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowed, true)) {
        header("Location: ../admin/hinhanh.php?msg=invalid_type");
        exit();
    }

    $rel_dir = "uploads/gallery/";
    $abs_dir = $baseDir . '/assets/images/' . $rel_dir;
    if (!file_exists($abs_dir)) mkdir($abs_dir, 0777, true);

    $new_name = $image_id . "_replace_" . time() . "." . $ext;
    $target_path = $abs_dir . $new_name;
    $db_path = $rel_dir . $new_name;

    if (!move_uploaded_file($newImage['tmp_name'], $target_path)) {
        header("Location: ../admin/hinhanh.php?msg=upload_error");
        exit();
    }

    $stmt = $conn->prepare("UPDATE car_images SET image_path = ? WHERE id = ?");
    $stmt->bind_param("si", $db_path, $image_id);
    $stmt->execute();

    header("Location: ../admin/hinhanh.php?msg=updated");
    exit();
}

header("Location: ../admin/hinhanh.php?msg=invalid_request");
exit();
