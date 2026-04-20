<?php
// 1. KẾT NỐI DATABASE
require_once 'admin_bootstrap.php';
if ($conn->connect_error) die("Kết nối thất bại: " . $conn->connect_error);
$conn->set_charset("utf8mb4");

// 1. Lấy các Hãng xe duy nhất
$brands_res = $conn->query("SELECT DISTINCT brand FROM cars ORDER BY brand ASC");

// 2. Lấy tất cả Xe
$cars_res = $conn->query("SELECT id, model, brand FROM cars ORDER BY model ASC");
$all_cars = [];
while($row = $cars_res->fetch_assoc()) {
    $all_cars[] = $row;
}

// 3. XỬ LÝ XÓA ẢNH (Nếu có yêu cầu)
if (isset($_GET['delete_id'])) {
    $del_id = intval($_GET['delete_id']);
    $img_query = $conn->query("SELECT image_path FROM car_images WHERE id = $del_id");
    if ($img_data = $img_query->fetch_assoc()) {
        $real_path = str_replace('\\', '/', $img_data['image_path']);
        if (file_exists($real_path)) unlink($real_path);
        $conn->query("DELETE FROM car_images WHERE id = $del_id");
        header("Location: hinhanh.php?msg=deleted");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Media Xe | TND Administrator</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .upload-area { border: 2px dashed #3498db; padding: 40px; text-align: center; border-radius: 12px; cursor: pointer; background: #f8fafc; transition: 0.3s; }
        .upload-area:hover { background: #eff6ff; border-color: #2563eb; }
        .image-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 15px; margin-top: 20px; }
        .image-card { position: relative; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.05); background: #fff; border: 1px solid #e2e8f0; }
        .image-card img { width: 100%; height: 130px; object-fit: cover; display: block; }
        .image-card-actions { position: absolute; top: 10px; right: 10px; display: flex; gap: 8px; z-index: 5; }
        .image-card-actions button, .image-card-actions a, .image-card-actions label.edit { display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 10px; border: none; cursor: pointer; color: white; font-size: 14px; text-decoration: none; }
        .image-card-actions label.edit { background: #2563eb; }
        .image-card-actions a.delete { background: #ef4444; }
        .image-card-actions a.set-main { background: #f59e0b; }
        .image-card-actions input[type=file] { display: none; }
        
        /* Màu sắc cho từng loại ảnh */
        .type-badge { position: absolute; bottom: 8px; left: 8px; color: white; font-size: 10px; padding: 3px 8px; border-radius: 6px; backdrop-filter: blur(4px); font-weight: 600; }
        .badge-main { background: #10b981; } /* Xanh lá cho ảnh chính */
        .badge-ext { background: #3b82f6; }  /* Xanh dương cho ngoại thất */
        .badge-int { background: #f59e0b; }  /* Vàng cam cho nội thất */
        .badge-other { background: #64748b; }
        
        .gallery-section { margin-top: 50px; border-top: 2px solid #f1f5f9; padding-top: 30px; }
        .car-media-group { background: white; padding: 20px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.02); margin-bottom: 30px; border: 1px solid #f1f5f9; }
    </style>
</head>
<body style="margin: 0;">
<div class="layout">
    <?php include 'sidebar.php'; ?>

    <main class="main">
        <?php include 'topbar.php'; ?>

        <section class="content" style="padding: 25px;">
            <div class="form-card" style="background: white; padding: 40px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05);">
                <h2>🖼️ Quản lý hình ảnh xe (Album Chi tiết)</h2>
                <p style="color: #64748b; margin-bottom: 20px;">Tải lên nhiều ảnh chi tiết (Nội thất, ngoại thất) cho từng mẫu xe.</p>
                <?php if (isset($_GET['msg'])): ?>
                    <?php if ($_GET['msg'] === 'updated'): ?>
                        <div style="background: #dcfce7; color: #166534; padding: 14px 18px; border-radius: 12px; margin-bottom: 20px;">✅ Ảnh đã được thay mới thành công.</div>
                    <?php elseif ($_GET['msg'] === 'deleted'): ?>
                        <div style="background: #fee2e2; color: #991b1b; padding: 14px 18px; border-radius: 12px; margin-bottom: 20px;">✅ Ảnh đã được xóa thành công.</div>
                    <?php elseif ($_GET['msg'] === 'success'): ?>
                        <div style="background: #dcfce7; color: #166534; padding: 14px 18px; border-radius: 12px; margin-bottom: 20px;">✅ Ảnh đã được tải lên thành công.</div>
                    <?php elseif ($_GET['msg'] === 'upload_error'): ?>
                        <div style="background: #fee2e2; color: #991b1b; padding: 14px 18px; border-radius: 12px; margin-bottom: 20px;">❌ Có lỗi khi tải ảnh lên. Vui lòng thử lại.</div>
                    <?php elseif ($_GET['msg'] === 'invalid_type'): ?>
                        <div style="background: #fee2e2; color: #991b1b; padding: 14px 18px; border-radius: 12px; margin-bottom: 20px;">❌ Định dạng file không hợp lệ. Vui lòng chọn JPG, PNG, GIF hoặc WEBP.</div>
                    <?php endif; ?>
                <?php endif; ?>

                <form action="../handlers/image_handler.php" method="POST" enctype="multipart/form-data">
                    <div class="form-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px;">
                        <div class="form-group">
                            <label style="display: block; margin-bottom: 8px; font-weight: 600;">1. Chọn Hãng xe</label>
                            <select id="select_brand" onchange="updateCarList()" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                                <option value="">-- Chọn hãng --</option>
                                <?php while($b = $brands_res->fetch_assoc()): ?>
                                    <option value="<?= htmlspecialchars($b['brand']) ?>"><?= htmlspecialchars($b['brand']) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label style="display: block; margin-bottom: 8px; font-weight: 600;">2. Chọn mẫu xe cụ thể</label>
                            <select name="car_id" id="select_car" required disabled style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                                <option value="">-- Vui lòng chọn hãng trước --</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label style="display: block; margin-bottom: 8px; font-weight: 600;">3. Mục đích sử dụng</label>
                            <select name="image_type" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                                <option value="Đại diện">Làm ảnh đại diện xe (Thumbnail)</option>
                                <option value="Ngoại thất">Thêm vào Album Ngoại thất</option>
                                <option value="Nội thất">Thêm vào Album Nội thất</option>
                                <option value="Khác">Phân loại khác</option>
                            </select>
                        </div>
                    </div>

                    <div class="upload-area" id="dropZone">
                        <p id="uploadText" style="margin: 0; color: #475569; font-size: 16px;">📸 Kéo & thả nhiều ảnh vào đây hoặc click để chọn tệp</p>
                        <input type="file" name="car_photos[]" id="fileInput" multiple hidden accept="image/*">
                    </div>

                    <div class="image-grid" id="preview"></div>

                    <div class="form-footer" style="margin-top: 30px; text-align: right; border-top: 2px solid #f1f5f9; padding-top: 25px;">
                        <button type="submit" style="background: #2563eb; color: white; padding: 15px 40px; border: none; border-radius: 12px; cursor: pointer; font-weight: 700;">
                            BẮT ĐẦU TẢI LÊN
                        </button>
                    </div>
                </form>

                <section class="gallery-section">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                        <h3>📂 Thư viện ảnh đã tải lên</h3>
                        
                        <div class="filter-box">
                            <label style="font-weight: 600; color: #475569;">Lọc theo hãng: </label>
                            <select id="brandFilter" onchange="filterByBrand()" style="padding: 10px; border-radius: 8px; border: 1px solid #d1d5db;">
                                <option value="all">-- Tất cả hãng xe --</option>
                                <?php 
                                $brands_res->data_seek(0);
                                while($b = $brands_res->fetch_assoc()): 
                                ?>
                                    <option value="<?= htmlspecialchars($b['brand']) ?>"><?= htmlspecialchars($b['brand']) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>

                    <div id="gallery-container">
                        <?php
                        $res_cars = $conn->query("SELECT id, brand, model FROM cars ORDER BY brand ASC");
                        while($car = $res_cars->fetch_assoc()):
                            $current_car_id = $car['id'];
                        ?>
                            <div class="car-media-group" data-brand="<?= htmlspecialchars($car['brand']) ?>">
                                <h4 style="margin: 0 0 15px 0; color: #1e293b; display: flex; align-items: center; gap: 8px;">
                                    🚗 <?= htmlspecialchars($car['brand']) ?> <?= htmlspecialchars($car['model']) ?>
                                </h4>
                                
                                <div class="image-grid">
                                    <?php 
                                    $cid = $car['id'];
                                    $sql_imgs = "
                                        SELECT id, image as path, 'Đại diện' as type, 'car' as source FROM cars WHERE id = $cid AND image != ''
                                        UNION ALL
                                        SELECT id, image_path as path, image_type as type, 'gallery' as source FROM car_images WHERE car_id = $cid
                                    ";
                                    $res_imgs = $conn->query($sql_imgs);

                                    if ($res_imgs && $res_imgs->num_rows > 0):
                                        while($img = $res_imgs->fetch_assoc()): 
                                            $p = ltrim(str_replace('\\', '/', $img['path']), './');
                                            $p = str_ireplace('Assers', 'assets', $p);
                                            $p = str_replace('assets/Image', 'assets/images', $p);
                                            if (strpos($p, 'anhxe/') === 0 || strpos($p, 'uploads/') === 0) {
                                                $p = 'assets/images/' . $p;
                                            }
                                            $path = (strpos($p, 'http') === 0) ? $p : BASE_URL . $p;
                                    ?>
                                        <div class="image-card">
                                            <img src="<?= $path ?>" onerror="this.src='../assets/images/img/car.png'">
                                            <div class="image-card-actions">
                                                <?php if ($img['source'] === 'gallery'): ?>
                                                    <a class="set-main" href="../handlers/set_main_image.php?image_id=<?= intval($img['id']) ?>&car_id=<?= $cid ?>" title="Đặt làm ảnh đại diện">⭐</a>
                                                    
                                                    <form action="../handlers/update_image_handler.php" method="POST" enctype="multipart/form-data" style="margin: 0;">
                                                        <input type="hidden" name="image_id" value="<?= intval($img['id']) ?>">
                                                        <input type="file" name="new_image" id="replace-image-<?= intval($img['id']) ?>" accept="image/*" onchange="this.form.submit()">
                                                        <label class="edit" for="replace-image-<?= intval($img['id']) ?>" title="Thay ảnh">✏️</label>
                                                    </form>
                                                    <a class="delete" href="../handlers/delete_handler.php?image_id=<?= intval($img['id']) ?>" onclick="return confirm('Xác nhận xóa ảnh này?')" title="Xóa">🗑️</a>
                                                <?php endif; ?>
                                            </div>
                                            <?php 
                                                $b_class = 'badge-other';
                                                if($img['type'] === 'Đại diện') $b_class = 'badge-main';
                                                elseif($img['type'] === 'Ngoại thất') $b_class = 'badge-ext';
                                                elseif($img['type'] === 'Nội thất') $b_class = 'badge-int';
                                            ?>
                                            <span class="type-badge <?= $b_class ?>"><?= htmlspecialchars($img['type']) ?></span>
                                        </div>
                                    <?php 
                                        endwhile; 
                                    else:
                                        echo "<p style='color: #94a3b8; font-size: 13px;'>Chưa có hình ảnh nào cho xe này.</p>";
                                    endif; 
                                    ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </section>
            </div>
        </section>
    </main>
</div>

<script>
const allCars = <?= json_encode($all_cars) ?>;

function updateCarList() {
    const brandSelect = document.getElementById('select_brand');
    const carSelect = document.getElementById('select_car');
    const selectedBrand = brandSelect.value;
    
    carSelect.innerHTML = '<option value="">-- Chọn mẫu xe --</option>';
    if (selectedBrand === "") {
        carSelect.disabled = true;
        return;
    }

    const filteredCars = allCars.filter(car => car.brand.trim() === selectedBrand.trim());
    if (filteredCars.length > 0) {
        filteredCars.forEach(car => {
            const option = document.createElement('option');
            option.value = car.id;
            option.textContent = car.model;
            carSelect.appendChild(option);
        });
        carSelect.disabled = false;
    } else {
        carSelect.innerHTML = '<option value="">Không có mẫu xe nào</option>';
        carSelect.disabled = true;
    }
}

function filterByBrand() {
    const selectedBrand = document.getElementById('brandFilter').value;
    document.querySelectorAll('.car-media-group').forEach(group => {
        group.style.display = (selectedBrand === 'all' || group.getAttribute('data-brand') === selectedBrand) ? 'block' : 'none';
    });
}

const dropZone = document.getElementById("dropZone");
const input = document.getElementById("fileInput");
const preview = document.getElementById("preview");

dropZone.onclick = () => input.click();

input.onchange = (e) => {
    const files = e.target.files;
    if (files.length > 0) {
        document.getElementById("uploadText").innerText = `✅ Đã chọn ${files.length} ảnh. Nhấn nút bên dưới để tải lên.`;
        preview.innerHTML = "";
        Array.from(files).forEach(file => {
            const reader = new FileReader();
            reader.onload = (event) => {
                const div = document.createElement("div");
                div.className = "image-card";
                div.innerHTML = `<img src="${event.target.result}">`;
                preview.appendChild(div);
            };
            reader.readAsDataURL(file);
        });
    }
};
</script>
</body>
</html>
