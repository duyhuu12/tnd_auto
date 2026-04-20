<?php
require_once '../admin/admin_bootstrap.php';
if ($conn->connect_error) die("Kết nối thất bại: " . $conn->connect_error);
$conn->set_charset("utf8mb4");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $brand = $_POST['brand'];
    $model = $_POST['model'];
    $year  = $_POST['year'];
    $price = $_POST['price'];
    $stock = $_POST['stock_quantity'];
    $desc  = $_POST['description'];
    $category_id = isset($_POST['category_id']) ? intval($_POST['category_id']) : 0;
    
    // Technical Specs
    $transmission = $_POST['transmission'] ?? '';
    $fuel_type = $_POST['fuel_type'] ?? '';
    $engine_size = $_POST['engine_size'] ?? '';
    $seating_capacity = isset($_POST['seating_capacity']) ? intval($_POST['seating_capacity']) : 5;
    $drive_type = $_POST['drive_type'] ?? '';
    $dimensions = $_POST['dimensions'] ?? '';
    $fuel_consumption = $_POST['fuel_consumption'] ?? '';

    $featured = intval($_POST['featured'] ?? 0);
    $image_db_path = "assets/images/img/default-car.png";

    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $folder_name = strtolower(trim($model));
        $folder_name = str_replace(' ', '-', $folder_name); 
        $folder_name = preg_replace('/[^A-Za-z0-9\-]/', '', $folder_name); 

        // Lưu vào web/anhxe để đồng bộ với các xe cũ
        $rel_dir = "web/anhxe/" . $folder_name . "/";
        $abs_dir = "../" . $rel_dir;

        if (!file_exists($abs_dir)) {
            mkdir($abs_dir, 0777, true);
        }

        $file_extension = pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION);
        $file_name = "1." . $file_extension;
        $target_file = $abs_dir . $file_name; 

        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            $image_db_path = $rel_dir . $file_name; 
        }
    }

    $sql = "INSERT INTO cars (brand, model, year, price, description, image, stock_quantity, category_id, featured, transmission, engine_size, fuel_type, seating_capacity, drive_type, dimensions, fuel_consumption) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssidssiiisssssss", $brand, $model, $year, $price, $desc, $image_db_path, $stock, $category_id, $featured, $transmission, $engine_size, $fuel_type, $seating_capacity, $drive_type, $dimensions, $fuel_consumption);

    if ($stmt->execute()) {
        $new_car_id = $conn->insert_id;

        // Xử lý upload ảnh gallery ngoại thất/nội thất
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
                        $new_g_name = $new_car_id . "_ext_" . time() . "_" . rand(100, 999) . "." . $ext;
                        $g_target_path = $gallery_abs_dir . $new_g_name;

                        if (move_uploaded_file($_FILES['gallery']['tmp_name'][$key], $g_target_path)) {
                            $db_g_path = $gallery_rel_dir . $new_g_name;
                            $stmt_g = $conn->prepare("INSERT INTO car_images (car_id, image_path, image_type) VALUES (?, ?, 'Ngoại thất')");
                            $stmt_g->bind_param("is", $new_car_id, $db_g_path);
                            $stmt_g->execute();
                        }
                    }
                }
            }
        }

        log_activity("Thêm xe mới: $brand $model");
        header("Location: ../admin/dsxe.php?msg=success");
    } else {
        echo "Lỗi: " . $stmt->error;
    }
    $stmt->close();
    $conn->close();
}
?>
