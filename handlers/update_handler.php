<?php
// 1. KẾT NỐI DB
require_once '../admin/admin_bootstrap.php';
if ($conn->connect_error) die("Kết nối thất bại: " . $conn->connect_error);
$conn->set_charset("utf8mb4");

function uploadColorImage($file, $brand) {
    if (!isset($file['name']) || $file['error'] !== UPLOAD_ERR_OK) return null;

    $rel_dir = "web/anhxe/" . strtolower(str_replace(' ', '_', $brand)) . "/colors/";
    $abs_dir = "../" . $rel_dir;
    if (!file_exists($abs_dir)) mkdir($abs_dir, 0777, true);

    $ext = pathinfo($file["name"], PATHINFO_EXTENSION);
    $fileName = time() . "_" . rand(100, 999) . "_color." . $ext;
    $targetFile = $abs_dir . $fileName;

    if (move_uploaded_file($file["tmp_name"], $targetFile)) {
        return $rel_dir . $fileName;
    }
    return null;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
    $id = intval($_POST['id']);
    $model = $_POST['model'];
    $brand = $_POST['brand'];
    $year = intval($_POST['year']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock_quantity']);
    $category_id = intval($_POST['category_id']);
    $featured = intval($_POST['featured'] ?? 0);
    $description = $_POST['description'];

    // Technical Specs
    $transmission = $_POST['transmission'] ?? '';
    $fuel_type = $_POST['fuel_type'] ?? '';
    $engine_size = $_POST['engine_size'] ?? '';
    $seating_capacity = isset($_POST['seating_capacity']) ? intval($_POST['seating_capacity']) : 5;
    $drive_type = $_POST['drive_type'] ?? '';
    $dimensions = $_POST['dimensions'] ?? '';
    $fuel_consumption = $_POST['fuel_consumption'] ?? '';

    // --- A. XỬ LÝ ẢNH CHÍNH CỦA XE ---
    $main_image_path = null;
    if (!empty($_FILES['image']['name'])) {
        $rel_dir = "web/anhxe/" . strtolower(str_replace(' ', '_', $brand)) . "/";
        $abs_dir = "../" . $rel_dir;
        if (!file_exists($abs_dir)) mkdir($abs_dir, 0777, true);

        $file_name = time() . "_" . basename($_FILES["image"]["name"]);
        $target_file = $abs_dir . $file_name;

        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            $main_image_path = $rel_dir . $file_name;
            $sql_old = "SELECT image FROM cars WHERE id = $id";
            $res_old = $conn->query($sql_old);
            if ($row_old = $res_old->fetch_assoc()) {
                $old_path = "../" . $row_old['image'];
                if (!empty($row_old['image']) && file_exists($old_path)) unlink($old_path);
            }
        }
    }

    // Cập nhật bảng cars
    if ($main_image_path) {
        $sql = "UPDATE cars SET brand=?, model=?, year=?, price=?, description=?, image=?, stock_quantity=?, category_id=?, featured=?, transmission=?, engine_size=?, fuel_type=?, seating_capacity=?, drive_type=?, dimensions=?, fuel_consumption=? WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssidssiiisssssssi", $brand, $model, $year, $price, $description, $main_image_path, $stock, $category_id, $featured, $transmission, $engine_size, $fuel_type, $seating_capacity, $drive_type, $dimensions, $fuel_consumption, $id);
    } else {
        $sql = "UPDATE cars SET brand=?, model=?, year=?, price=?, description=?, stock_quantity=?, category_id=?, featured=?, transmission=?, engine_size=?, fuel_type=?, seating_capacity=?, drive_type=?, dimensions=?, fuel_consumption=? WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssidsiiisssssssi", $brand, $model, $year, $price, $description, $stock, $category_id, $featured, $transmission, $engine_size, $fuel_type, $seating_capacity, $drive_type, $dimensions, $fuel_consumption, $id);
    }
    $update_success = $stmt->execute();
    $stmt->close();

    // --- B. XỬ LÝ ẢNH THEO MÀU ---
    if ($update_success) {
        $conn->query("DELETE FROM car_color_images WHERE car_id = $id");
        if (isset($_POST['color_names']) && count($_POST['color_names']) > 0) {
            $color_names = $_POST['color_names'];
            $color_codes = $_POST['color_codes'];
            $existing_color_images = $_POST['existing_color_images'] ?? [];

            for ($i = 0; $i < count($color_names); $i++) {
                $c_name = $conn->real_escape_string($color_names[$i]);
                $c_code = $conn->real_escape_string($color_codes[$i]);
                $final_path = $existing_color_images[$i] ?? ''; 

                if (isset($_FILES['color_images']['name'][$i]) && $_FILES['color_images']['error'][$i] === UPLOAD_ERR_OK) {
                    $current_file = [
                        'name'     => $_FILES['color_images']['name'][$i],
                        'tmp_name' => $_FILES['color_images']['tmp_name'][$i],
                        'error'    => $_FILES['color_images']['error'][$i],
                        'size'     => $_FILES['color_images']['size'][$i]
                    ];
                    $uploaded_path = uploadColorImage($current_file, $brand);
                    if ($uploaded_path) { $final_path = $uploaded_path; }
                }

                if (!empty($c_name) && !empty($final_path)) {
                    $c_path = $conn->real_escape_string($final_path);
                    $sql_color = "INSERT INTO car_color_images (car_id, color_name, color_code, image_path) 
                                 VALUES ('$id', '$c_name', '$c_code', '$c_path')";
                    $conn->query($sql_color);
                }
            }
        }
        
        // --- C. XỬ LÝ ẢNH PHỤ (GALLERY) ---
        if (isset($_FILES['gallery']) && !empty($_FILES['gallery']['name'][0])) {
            $gallery_rel_dir = "uploads/gallery/";
            $gallery_abs_dir = "../assets/images/" . $gallery_rel_dir;
            if (!file_exists($gallery_abs_dir)) {
                mkdir($gallery_abs_dir, 0777, true);
            }

            foreach ($_FILES['gallery']['name'] as $key => $g_name) {
                if ($_FILES['gallery']['error'][$key] === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($g_name, PATHINFO_EXTENSION));
                    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                    if (in_array($ext, $allowed, true)) {
                        $new_g_name = $id . "_ext_" . time() . "_" . rand(100, 999) . "." . $ext;
                        $g_target_path = $gallery_abs_dir . $new_g_name;

                        if (move_uploaded_file($_FILES['gallery']['tmp_name'][$key], $g_target_path)) {
                            $db_g_path = $gallery_rel_dir . $new_g_name;
                            $stmt_g = $conn->prepare("INSERT INTO car_images (car_id, image_path, image_type) VALUES (?, ?, 'Ngoại thất')");
                            $stmt_g->bind_param("is", $id, $db_g_path);
                            $stmt_g->execute();
                        }
                    }
                }
            }
        }
    }

    if ($update_success) {
        log_activity("Cập nhật thông tin xe: $brand $model (ID: $id)");
        header("Location: ../admin/dsxe.php?msg=success");
    } else {
        header("Location: ../admin/dsxe.php?e=1");
    }
}
$conn->close();
?>
