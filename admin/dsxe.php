<?php
// 1. KẾT NỐI DB
require_once 'admin_bootstrap.php';
if ($conn->connect_error) die("Lỗi kết nối: " . $conn->connect_error);
$conn->set_charset("utf8mb4");

// 2. LẤY DANH SÁCH CATEGORIES
$sql_cate = "SELECT * FROM categories ORDER BY name ASC";
$result_cate = $conn->query($sql_cate);
$categories = [];
while ($row_cate = $result_cate->fetch_assoc()) {
    $categories[] = $row_cate;
}

// 3. LẤY DỮ LIỆU XE VÀ MÀU SẮC
$sql = "SELECT c.*, 
        (SELECT GROUP_CONCAT(ci.image_path) FROM car_images ci WHERE ci.car_id = c.id) as gallery,
        (SELECT GROUP_CONCAT(CONCAT(color_name, '|', color_code, '|', image_path) SEPARATOR '||') 
         FROM car_color_images cci WHERE cci.car_id = c.id) as colors_raw
        FROM cars c 
        GROUP BY c.id 
        ORDER BY c.id DESC";

$result = $conn->query($sql);
$cars = [];

while ($row = $result->fetch_assoc()) {
    // SIÊU GIẢI QUYẾT ĐƯỜNG DẪN (Super Path Resolver V3)
    $p = str_replace('\\', '/', $row['image']);
    $p = ltrim($p, './'); 
    
    // Sửa lỗi chính tả "Assers" -> "assets" và "Image" -> "images"
    $p = str_ireplace('Assers', 'assets', $p);
    $p = str_replace('assets/Image', 'assets/images', $p);
    
    // Nếu đường dẫn là anhxe/... hoặc uploads/... hoặc web/... thì thêm tiền tố
    if (strpos($p, 'anhxe/') === 0 || strpos($p, 'uploads/') === 0) {
        $p = 'assets/images/' . $p;
    }
    
    $row['image_fixed'] = (strpos($p, 'http') === 0) ? $p : BASE_URL . $p;
    
    // URL-encode spaces in image path for proper browser handling
    $row['image_fixed_encoded'] = implode('/', array_map('rawurlencode', explode('/', $row['image_fixed'])));

    // Xử lý Gallery
    $row['gallery_array'] = [];
    $row['gallery_array_encoded'] = [];
    if (!empty($row['gallery'])) {
        foreach (explode(',', $row['gallery']) as $img) {
            $p = ltrim(str_replace('\\', '/', $img), './');
            $p = str_ireplace('Assers', 'assets', $p);
            $p = str_replace('assets/Image', 'assets/images', $p);
            if (strpos($p, 'anhxe/') === 0 || strpos($p, 'uploads/') === 0) $p = 'assets/images/' . $p;
            $final_path = (strpos($p, 'http') === 0) ? $p : BASE_URL . $p;
            $row['gallery_array'][] = $final_path;
            $row['gallery_array_encoded'][] = implode('/', array_map('rawurlencode', explode('/', $final_path)));
        }
    }

    // XỬ LÝ MÀU SẮC CHO JAVASCRIPT
    $row['colors_array'] = [];
    if (!empty($row['colors_raw'])) {
        $color_items = explode('||', $row['colors_raw']);
        foreach ($color_items as $item) {
            $parts = explode('|', $item);
            if (count($parts) === 3) {
                $p = ltrim(str_replace('\\', '/', $parts[2]), './');
                $p = str_ireplace('Assers', 'assets', $p);
                $p = str_replace('assets/Image', 'assets/images', $p);
                if (strpos($p, 'anhxe/') === 0 || strpos($p, 'uploads/') === 0) {
                    $p = 'assets/images/' . $p;
                }
                $final_color_path = (strpos($p, 'http') === 0) ? $p : BASE_URL . $p;
                $encoded_color_path = implode('/', array_map('rawurlencode', explode('/', $final_color_path)));
                $row['colors_array'][] = [
                    'name'  => $parts[0],
                    'code'  => $parts[1],
                    'image' => $encoded_color_path
                ];
            }
        }
    }
    $cars[$row['id']] = $row;
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý xe | TND Administrator</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .page { display: none !important; }
        .page.active { display: block !important; }
        .full { grid-column: span 2; }
        .view-body { display: flex; gap: 30px; margin-top: 20px; }
        .main-image { width: 100%; border-radius: 15px; max-height: 400px; object-fit: cover; }
        #tab-edit, #tab-view { display: none; }
        .badge { padding: 4px 10px; border-radius: 4px; font-size: 12px; font-weight: 500; display: inline-block; }
        .car-card { transition: 0.3s; }
        .car-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        .card-actions button { width: 35px; height: 35px; border-radius: 8px; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: 0.2s; }
        .btn-edit { background: #f1f5f9; color: #475569; }
        .btn-view { background: #e0f2fe; color: #0369a1; }
        .btn-delete.danger { background: #fee2e2; color: #ef4444; }
        /* Chống tràn cho Album và Gallery */
        #view-album {
            display: flex;
            gap: 15px;
            overflow-x: auto;
            padding: 15px 5px;
            margin-top: 15px;
            scrollbar-width: thin;
            scrollbar-color: rgba(37, 99, 235, 0.3) transparent;
            scroll-behavior: smooth;
        }
        
        #view-album img {
            width: 110px !important;
            height: 80px !important;
            object-fit: cover;
            border-radius: 12px;
            cursor: pointer;
            border: 3px solid transparent;
            flex-shrink: 0;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }

        #view-album img:hover {
            transform: translateY(-5px) scale(1.05);
            box-shadow: 0 8px 15px rgba(0,0,0,0.1);
            border-color: rgba(37, 99, 235, 0.2);
        }

        #view-album img.active {
            border-color: #2563eb !important;
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.2);
        }
        
        #view-album::-webkit-scrollbar { height: 6px; }
        #view-album::-webkit-scrollbar-thumb { background: rgba(37, 99, 235, 0.2); border-radius: 10px; }
        #view-album:hover::-webkit-scrollbar-thumb { background: rgba(37, 99, 235, 0.4); }

        #gallery-preview-container-edit, 
        #gallery-preview-container-add,
        #edit-color-list {
            max-height: 400px;
            overflow-y: auto;
            padding: 15px;
            background: #f8fafc;
            border-radius: 15px;
            border: 1px solid #e2e8f0;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }
    </style>
</head>
<body style="margin: 0;">
<div id="lightbox" onclick="this.style.display='none'" style="display: none; position: fixed; z-index: 10000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.9); justify-content: center; align-items: center; cursor: zoom-out;">
    <img id="lightbox-img" style="max-width: 90%; max-height: 80%; border: 3px solid white; border-radius: 5px; box-shadow: 0 0 20px rgba(0,0,0,0.5);">
</div>
<div class="layout">
    <?php include 'sidebar.php'; ?>

    <main class="main">
        <?php include 'topbar.php'; ?>

        <section class="content" style="padding: 25px;">
            <div class="tabs" style="margin-bottom: 30px;">
                <div class="tab-bar" style="background: #f8fafc; padding: 5px; border-radius: 12px; display: inline-flex; gap: 5px;">
                    <button class="tab-item active" data-tab="list" style="padding: 10px 20px; border-radius: 10px; border: none; cursor: pointer; font-weight: 600;">Danh sách xe</button>
                    <button class="tab-item" data-tab="add" style="padding: 10px 20px; border-radius: 10px; border: none; cursor: pointer; font-weight: 600;">Thêm xe mới</button>
                    <button class="tab-item" id="tab-edit" data-tab="edit" style="padding: 10px 20px; border-radius: 10px; border: none; cursor: pointer; font-weight: 600;">Sửa xe</button>
                    <button class="tab-item" id="tab-view" data-tab="view" style="padding: 10px 20px; border-radius: 10px; border: none; cursor: pointer; font-weight: 600;">Chi tiết</button>
                </div>
            </div>

            <div id="page-list" class="page active">
                <div class="filter-bar" style="margin-bottom: 25px; display: flex; gap: 15px; background: #fff; padding: 20px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.03);">
                    <div class="filter-item">
                        <label style="font-weight: 600; display: block; margin-bottom: 8px; color: #475569;">Hãng xe:</label>
                        <select id="filter-brand" onchange="applyFilter()" style="padding: 10px; border-radius: 8px; border: 1px solid #d1d5db; min-width: 150px;">
                            <option value="all">Tất cả hãng</option>
                            <?php 
                            $brands = array_unique(array_column($cars, 'brand'));
                            foreach($brands as $b): 
                            ?>
                                <option value="<?= htmlspecialchars($b) ?>"><?= htmlspecialchars($b) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-item">
                        <label style="font-weight: 600; display: block; margin-bottom: 8px; color: #475569;">Loại xe:</label>
                        <select id="filter-category" onchange="applyFilter()" style="padding: 10px; border-radius: 8px; border: 1px solid #d1d5db; min-width: 150px;">
                            <option value="all">Tất cả loại</option>
                            <?php foreach($categories as $cate): ?>
                                <option value="<?= $cate['id'] ?>"><?= htmlspecialchars($cate['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-item" style="flex-grow: 1;">
                        <label style="font-weight: 600; display: block; margin-bottom: 8px; color: #475569;">Tìm nhanh:</label>
                        <input type="text" id="filter-search" onkeyup="applyFilter()" placeholder="Nhập tên xe cần tìm..." style="padding: 10px; border-radius: 8px; border: 1px solid #d1d5db; width: 100%;">
                    </div>
                </div>

                <div class="car-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 25px;">
                    <?php foreach ($cars as $car): ?>
                    <div class="car-card" data-brand="<?= htmlspecialchars($car['brand']) ?>" data-category="<?= $car['category_id'] ?>" data-model="<?= strtolower(htmlspecialchars($car['model'])) ?>" style="background: white; border-radius: 20px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.05); border: 1px solid #f1f5f9; position: relative;">
                        <?php 
                        $stt = !empty($car['status']) ? $car['status'] : 'Còn hàng';
                        
                        // Tự động chuyển sang 'Hết hàng' nếu số lượng = 0 và không có trạng thái đặc biệt
                        if ($car['stock_quantity'] <= 0 && $stt == 'Còn hàng') {
                            $stt = 'Hết hàng';
                        }

                        $stt_class = 'background-color: #e8f5e9; color: #1c6f20;'; // Mặc định: Còn hàng
                        
                        if ($stt == 'Đã đặt cọc') {
                            $stt_class = 'background-color: #fff8e1; color: #ffb300;';
                        } elseif ($stt == 'Đã bán' || $stt == 'Hết hàng') {
                            $stt_class = 'background-color: #fdeaea; color: #eb5757;';
                        } elseif ($stt == 'Đang sửa') {
                            $stt_class = 'background-color: #f4f4f5; color: #909399;';
                        }
                        ?>
                        <span class="badge" style="position: absolute; top: 15px; right: 15px; z-index: 5; <?= $stt_class ?>">
                            ● <?= htmlspecialchars($stt) ?>
                        </span>
                        
                        <div style="height: 180px; overflow: hidden;">
                                <img src="<?= htmlspecialchars($car['image_fixed_encoded'], ENT_QUOTES, 'UTF-8') ?>" class="car-img" style="width: 100%; height: 100%; object-fit: cover;" 
                                     onload="console.log('Loaded')" 
                                     onerror="console.error('Failed'); this.src='../assets/images/img/car.png'">
                        </div>

                        <div class="car-info" style="padding: 20px;">
                            <span class="meta" style="font-size: 13px; color: #94a3b8;"><?= htmlspecialchars($car['brand']) ?> • <?= $car['year'] ?></span>
                            <h3 style="margin: 8px 0; font-size: 18px; color: #1e293b; display: flex; align-items: center; gap: 8px;">
                                <?= htmlspecialchars($car['model']) ?> 
                                <?php if($car['featured'] == 1): ?>
                                    <span style="font-size: 10px; background: #fef3c7; color: #d97706; padding: 2px 6px; border-radius: 6px; white-space: nowrap;">🔥 HOT</span>
                                <?php endif; ?>
                            </h3>
                            <p style="color: #64748b; font-size: 14px; margin-bottom: 20px;">Kho: <?= $car['stock_quantity'] ?> chiếc</p>
                            
                            <div class="card-actions" style="display: flex; gap: 10px;">
                                <button class="btn-edit" onclick="goToEditCar(<?= $car['id'] ?>)" title="Sửa">Sửa</button>
                                <button class="btn-view" onclick="handleView(<?= $car['id'] ?>)" title="Xem">Xem</button>
                                <button class="btn-delete danger" onclick="deleteCar(<?= $car['id'] ?>)" title="Xóa">Xóa</button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div id="page-add" class="page">
                <div class="form-card" style="background: white; padding: 40px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); max-width: 1000px; margin: 0 auto;">
                    <h2 style="margin-bottom: 30px; border-bottom: 2px solid #f1f5f9; padding-bottom: 15px;">➕ Thêm xe mới vào hệ thống</h2>
                    <form action="../handlers/post_handler.php" method="POST" enctype="multipart/form-data">
                        <div class="form-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px;">
                            <div class="form-group">
                                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Tên xe (Model)</label>
                                <input type="text" name="model" placeholder="Ví dụ: Camry 2.5Q" required style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                            </div>
                            <div class="form-group">
                                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Hãng xe (Brand)</label>
                                <input type="text" name="brand" placeholder="Ví dụ: Toyota" required style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                            </div>
                            <div class="form-group">
                                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Loại xe (Category) <a href="categories.php" style="font-size: 13px; color: #2563eb; font-weight: normal; margin-left: 10px; text-decoration: underline;">+ Thêm phân khúc mới</a></label>
                                <select name="category_id" required style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                                    <option value="">-- Chọn loại xe --</option>
                                    <?php foreach ($categories as $cate): ?>
                                        <option value="<?= $cate['id'] ?>"><?= htmlspecialchars($cate['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Hộp số</label>
                                <select name="transmission" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                                    <option value="Số tự động">Số tự động</option>
                                    <option value="Số sàn">Số sàn</option>
                                    <option value="Số điện tử">Số điện tử (Xe điện)</option>
                                    <option value="Vô cấp CVT">Vô cấp CVT</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Loại nhiên liệu</label>
                                <select name="fuel_type" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                                    <option value="Xăng">Xăng</option>
                                    <option value="Dầu (Diesel)">Dầu (Diesel)</option>
                                    <option value="Điện">Điện</option>
                                    <option value="Hybrid">Hybrid</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Dung tích động cơ</label>
                                <input type="text" name="engine_size" placeholder="Ví dụ: 2.0L Turbo" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                            </div>
                            <div class="form-group">
                                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Số chỗ ngồi</label>
                                <input type="number" name="seating_capacity" value="5" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                            </div>
                            <div class="form-group">
                                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Năm sản xuất</label>
                                <input type="number" name="year" value="<?= date('Y') ?>" required style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                            </div>
                            <div class="form-group">
                                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Hệ dẫn động</label>
                                <select name="drive_type" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                                    <option value="FWD (Cầu trước)">FWD (Cầu trước)</option>
                                    <option value="RWD (Cầu sau)">RWD (Cầu sau)</option>
                                    <option value="AWD (4 bánh toàn thời gian)">AWD (4 bánh toàn thời gian)</option>
                                    <option value="4WD (2 cầu)">4WD (2 cầu)</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Kích thước (DxRxC)</label>
                                <input type="text" name="dimensions" placeholder="Ví dụ: 4885 x 1840 x 1445 mm" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                            </div>
                            <div class="form-group">
                                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Mức tiêu thụ nhiên liệu</label>
                                <input type="text" name="fuel_consumption" placeholder="Ví dụ: 7.0L/100km" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                            </div>
                            <div class="form-group">
                                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Giá bán (VNĐ)</label>
                                <input type="number" name="price" placeholder="Nhập đầy đủ các chữ số, ví dụ: 3500000000" required style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                            </div>
                            <div class="form-group">
                                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Số lượng kho</label>
                                <input type="number" name="stock_quantity" value="1" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                            </div>
                            <div class="form-group" style="display: flex; align-items: center; gap: 10px; padding-top: 30px;">
                                <input type="checkbox" name="featured" value="1" id="featured-add" style="width: 20px; height: 20px; cursor: pointer;">
                                <label for="featured-add" style="font-weight: 700; color: #d97706; cursor: pointer;">🔥 Hot</label>
                            </div>
                            <div class="form-group full">
                                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Ảnh đại diện</label>
                                <input type="file" name="image" accept="image/*" onchange="previewImage(this, 'add')" required style="width: 100%; padding: 10px; background: #f8fafc; border-radius: 10px;">
                                <div id="preview-container-add" style="margin-top: 15px; display: none;">
                                    <img id="img-preview-add" src="" style="width:200px; height:130px; object-fit: cover; border-radius: 12px; border: 2px solid #e2e8f0;">
                                </div>
                            </div>
                            <div class="form-group full">
                                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Ảnh phụ / Gallery (Có thể chọn nhiều ảnh)</label>
                                <input type="file" name="gallery[]" accept="image/*" multiple onchange="previewGallery(this, 'add')" style="width: 100%; padding: 10px; background: #f8fafc; border-radius: 10px;">
                                <div id="gallery-preview-container-add" style="margin-top: 15px; display: flex; gap: 10px; flex-wrap: wrap;"></div>
                            </div>
                            <div class="form-group full">
                                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Mô tả sản phẩm</label>
                                <textarea name="description" rows="5" placeholder="Nhập đặc điểm nổi bật, thông số kỹ thuật chi tiết..." style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px; font-family: inherit;"></textarea>
                            </div>
                        </div>
                        
                        <div class="form-footer" style="margin-top: 40px; display: flex; gap: 15px; border-top: 2px solid #f1f5f9; padding-top: 25px;">
                            <button type="button" class="btn-cancel" onclick="showPage('list')" style="background: #e2e8f0; color: #475569; border: none; padding: 15px 30px; border-radius: 12px; font-weight: 700; cursor: pointer; flex: 1; transition: 0.3s;">⬅️ Quay lại</button>
                            <button type="reset" onclick="return confirm('Bạn có muốn xóa toàn bộ nội dung đã nhập?')" style="background: #f1f5f9; color: #475569; border: none; padding: 15px 30px; border-radius: 12px; font-weight: 700; cursor: pointer; flex: 1; transition: 0.3s;">🧹 Làm mới</button>
                            <button type="submit" name="submit_add" style="background: #2563eb; color: white; border: none; padding: 15px 30px; border-radius: 12px; font-weight: 700; cursor: pointer; flex: 1; transition: 0.3s;">💾 Lưu thông tin xe</button>
                        </div>
                    </form>
                </div>
            </div>

            <div id="page-edit" class="page">
                <div class="form-card" style="background: white; padding: 40px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); max-width: 1000px; margin: 0 auto;">
                    <h2 style="margin-bottom: 30px; border-bottom: 2px solid #f1f5f9; padding-bottom: 15px;">✏️ Sửa thông tin xe</h2>
                    <form id="editCarForm" action="../handlers/update_handler.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="id" id="edit-id">
                        <div class="form-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px;">
                            <div class="form-group">
                                <label>Tên xe (Model)</label>
                                <input type="text" name="model" id="edit-name" required style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                            </div>
                            <div class="form-group">
                                <label>Hãng xe (Brand)</label>
                                <input type="text" name="brand" id="edit-brand" required style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                            </div>
                            <div class="form-group">
                                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Loại xe (Category) <a href="categories.php" style="font-size: 13px; color: #2563eb; font-weight: normal; margin-left: 10px; text-decoration: underline;">+ Chỉnh sửa phân khúc</a></label>
                                <select name="category_id" id="edit-category" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                                    <?php foreach ($categories as $cate): ?>
                                        <option value="<?= $cate['id'] ?>"><?= htmlspecialchars($cate['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Giá bán (VNĐ)</label>
                                <input type="number" name="price" id="edit-price" placeholder="Ví dụ: 3500000000" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                            </div>
                            <div class="form-group">
                                <label>Năm sản xuất</label>
                                <input type="number" name="year" id="edit-year" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                            </div>
                            <div class="form-group">
                                <label>Số lượng kho</label>
                                <input type="number" name="stock_quantity" id="edit-stock" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                            </div>
                            <div class="form-group">
                                <label>Hộp số</label>
                                <select name="transmission" id="edit-transmission" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                                    <option value="Số tự động">Số tự động</option>
                                    <option value="Số sàn">Số sàn</option>
                                    <option value="Số điện tử">Số điện tử (Xe điện)</option>
                                    <option value="Vô cấp CVT">Vô cấp CVT</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Loại nhiên liệu</label>
                                <select name="fuel_type" id="edit-fuel" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                                    <option value="Xăng">Xăng</option>
                                    <option value="Dầu (Diesel)">Dầu (Diesel)</option>
                                    <option value="Điện">Điện</option>
                                    <option value="Hybrid">Hybrid</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Dung tích động cơ</label>
                                <input type="text" name="engine_size" id="edit-engine" placeholder="Ví dụ: 2.0L Turbo" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                            </div>
                            <div class="form-group">
                                <label>Hệ dẫn động</label>
                                <select name="drive_type" id="edit-drive-type" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                                    <option value="FWD (Cầu trước)">FWD (Cầu trước)</option>
                                    <option value="RWD (Cầu sau)">RWD (Cầu sau)</option>
                                    <option value="AWD (4 bánh toàn thời gian)">AWD (4 bánh toàn thời gian)</option>
                                    <option value="4WD (2 cầu)">4WD (2 cầu)</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Kích thước (DxRxC)</label>
                                <input type="text" name="dimensions" id="edit-dimensions" placeholder="Ví dụ: 4885 x 1840 x 1445 mm" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                            </div>
                            <div class="form-group">
                                <label>Mức tiêu thụ nhiên liệu</label>
                                <input type="text" name="fuel_consumption" id="edit-fuel-consumption" placeholder="Ví dụ: 7.0L/100km" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                            </div>
                            <div class="form-group">
                                <label>Số chỗ ngồi</label>
                                <input type="number" name="seating_capacity" id="edit-seats" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;">
                            </div>
                            <div class="form-group" style="display: flex; align-items: center; gap: 10px; padding-top: 30px;">
                                <input type="checkbox" name="featured" value="1" id="edit-featured" style="width: 20px; height: 20px; cursor: pointer;">
                                <label for="edit-featured" style="font-weight: 700; color: #d97706; cursor: pointer;">🔥 Hot</label>
                            </div>
                            <div class="form-group full">
                                <label>Ảnh đại diện (Mới)</label>
                                <input type="file" name="image" accept="image/*" onchange="previewImage(this, 'edit')" style="width: 100%; padding: 10px; background: #f8fafc; border-radius: 10px;">
                                <div id="preview-container-edit" style="margin-top: 15px;">
                                    <img id="img-preview-edit" src="" style="width:150px; height:100px; object-fit: cover; border-radius: 10px; border: 1px solid #d1d5db;">
                                </div>
                            </div>
                            <div class="form-group full">
                                <label>Thêm ảnh phụ / Gallery (Có thể chọn nhiều ảnh)</label>
                                <input type="file" name="gallery[]" accept="image/*" multiple onchange="previewGallery(this, 'edit')" style="width: 100%; padding: 10px; background: #f8fafc; border-radius: 10px;">
                                <div id="gallery-preview-container-edit" style="margin-top: 15px; display: flex; gap: 10px; flex-wrap: wrap;"></div>
                            </div>
                            <div class="form-group full" style="background: #f8fafc; padding: 25px; border-radius: 15px; border: 1px dashed #cbd5e1;">
                                <label style="font-size: 16px; margin-bottom: 20px; display: block;">🎨 Quản lý màu sắc & Ảnh theo màu</label>
                                <div id="edit-color-list"></div>
                                <button type="button" onclick="addColorRow()" style="margin-top: 15px; padding: 10px 20px; background: #10b981; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600;">+ Thêm màu mới</button>
                            </div>            
                            <div class="form-group full">
                                <label>Mô tả chi tiết</label>
                                <textarea name="description" id="edit-desc" rows="5" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px;"></textarea>
                            </div>
                        </div>
                        <div class="form-footer" style="margin-top: 35px; display: flex; gap: 15px;">
                            <button type="button" onclick="showPage('list')" style="background: #e2e8f0; color: #475569; border: none; padding: 15px 30px; border-radius: 12px; font-weight: 700; cursor: pointer; flex: 1; transition: 0.3s;">⬅️ Quay lại</button>
                            <button type="reset" onclick="return confirm('Bạn có muốn xóa rỗng các thông số đang nhập?')" style="background: #f1f5f9; color: #475569; border: none; padding: 15px 30px; border-radius: 12px; font-weight: 700; cursor: pointer; flex: 1; transition: 0.3s;">🧹 Làm mới</button>
                            <button type="submit" style="background: #2563eb; color: white; border: none; padding: 15px 30px; border-radius: 12px; font-weight: 700; cursor: pointer; flex: 1; transition: 0.3s;">💾 Lưu thay đổi</button>
                        </div>
                    </form>
                </div>
            </div>

            <div id="page-view" class="page">
                <div class="form-card" style="background: white; padding: 40px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); max-width: 1100px; margin: 0 auto;">
                    <div class="view-header" style="border-bottom: 2px solid #f1f5f9; padding-bottom: 20px; margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center;">
                        <h2 id="view-name" style="margin: 0; color: #1e293b; font-size: 28px;">---</h2>
                        <div id="view-badge-hot"></div>
                    </div>

                    <div class="view-body" style="display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 40px;">
                        <div>
                            <img id="view-main-image" src="" class="main-image" style="width: 100%; border-radius: 20px; box-shadow: 0 10px 25px rgba(0,0,0,0.08); cursor: zoom-in;">
                            <div style="margin-top: 25px; background: #f8fafc; padding: 20px; border-radius: 15px;">
                                <p style="margin: 0 0 12px 0; font-weight: 700; color: #1e293b;">Màu sắc khả dụng: <span id="current-color-name" style="color: #64748b; font-weight: 400;">Mặc định</span></p>
                                <div id="view-color-picker" style="display: flex; gap: 15px; flex-wrap: wrap;"></div>
                            </div>                        
                            <div id="view-album" style="display: flex; gap: 12px; overflow-x: auto; padding: 15px 0; margin-top: 15px;"></div>
                        </div>

                        <div>
                            <div style="background: #eff6ff; padding: 25px; border-radius: 15px; border-left: 6px solid #2563eb; margin-bottom: 25px;">
                                <span style="color: #1d4ed8; font-size: 14px; font-weight: 600; text-transform: uppercase;">Giá niêm yết (VAT):</span>
                                <h3 id="view-price" style="color: #2563eb; font-size: 36px; margin: 8px 0;">0 VNĐ</h3>
                            </div>

                            <div class="specs-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                                <div style="background: #f8fafc; padding: 15px; border-radius: 12px; border: 1px solid #f1f5f9;">
                                    <small style="color: #94a3b8; display: block; margin-bottom: 4px;">Hộp số</small>
                                    <strong id="view-transmission" style="color: #1e293b;">---</strong>
                                </div>
                                <div style="background: #f8fafc; padding: 15px; border-radius: 12px; border: 1px solid #f1f5f9;">
                                    <small style="color: #94a3b8; display: block; margin-bottom: 4px;">Động cơ</small>
                                    <strong id="view-engine" style="color: #1e293b;">---</strong>
                                </div>
                                <div style="background: #f8fafc; padding: 15px; border-radius: 12px; border: 1px solid #f1f5f9;">
                                    <small style="color: #94a3b8; display: block; margin-bottom: 4px;">Nhiên liệu</small>
                                    <strong id="view-fuel" style="color: #1e293b;">---</strong>
                                </div>
                                <div style="background: #f8fafc; padding: 15px; border-radius: 12px; border: 1px solid #f1f5f9;">
                                    <small style="color: #94a3b8; display: block; margin-bottom: 4px;">Số chỗ</small>
                                    <strong id="view-seats" style="color: #1e293b;">---</strong>
                                </div>
                                <div style="background: #f8fafc; padding: 15px; border-radius: 12px; border: 1px solid #f1f5f9;">
                                    <small style="color: #94a3b8; display: block; margin-bottom: 4px;">Hệ dẫn động</small>
                                    <strong id="view-drive-type" style="color: #1e293b;">---</strong>
                                </div>
                                <div style="background: #f8fafc; padding: 15px; border-radius: 12px; border: 1px solid #f1f5f9;">
                                    <small style="color: #94a3b8; display: block; margin-bottom: 4px;">Kích thước</small>
                                    <strong id="view-dimensions" style="color: #1e293b;">---</strong>
                                </div>
                                <div style="background: #f8fafc; padding: 15px; border-radius: 12px; border: 1px solid #f1f5f9;">
                                    <small style="color: #94a3b8; display: block; margin-bottom: 4px;">Tiêu hao NL</small>
                                    <strong id="view-fuel-consumption" style="color: #1e293b;">---</strong>
                                </div>
                                <div style="background: #f8fafc; padding: 15px; border-radius: 12px; border: 1px solid #f1f5f9;">
                                    <small style="color: #94a3b8; display: block; margin-bottom: 4px;">Loại xe</small>
                                    <strong id="view-category-name" style="color: #1e293b;">---</strong>
                                </div>
                                <div style="background: #f8fafc; padding: 15px; border-radius: 12px; border: 1px solid #f1f5f9;">
                                    <small style="color: #94a3b8; display: block; margin-bottom: 4px;">Năm SX</small>
                                    <strong id="view-year" style="color: #1e293b;">---</strong>
                                </div>
                            </div>

                            <div style="margin-top: 30px;">
                                <h4 style="border-bottom: 2px solid #f1f5f9; padding-bottom: 10px; margin-bottom: 15px; color: #1e293b;">Mô tả sản phẩm</h4>
                                <p id="view-desc" style="line-height: 1.7; color: #475569; white-space: pre-line; font-size: 15px;"></p>
                            </div>
                        </div>
                    </div>

                    <div class="form-footer" style="margin-top: 40px; border-top: 2px solid #f1f5f9; padding-top: 30px; display: flex; gap: 15px; justify-content: space-between; align-items: center;">
                        <button type="button" onclick="showPage('list')" style="flex: 1; min-width: 0; background: #f1f5f9; color: #475569; padding: 15px 20px; border-radius: 12px; border: none; font-weight: 700; cursor: pointer;">Quay lại</button>
                        <button type="button" id="btn-edit-from-view" style="flex: 1; min-width: 0; background: #2563eb; color: white; padding: 15px 20px; border-radius: 12px; border: none; font-weight: 700; cursor: pointer;">Sửa xe</button>
                    </div>
                </div>
            </div>
        </section>
    </main>
</div>

<script>
const carsData = <?= json_encode($cars) ?>;
const categoriesJS = <?= json_encode($categories) ?>;

function showPage(pageId, recordId = null) {
    document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
    const target = document.getElementById('page-' + pageId);
    if(target) target.classList.add('active');

    document.querySelectorAll('.tab-item').forEach(t => t.classList.remove('active'));
    const activeTab = document.querySelector(`[data-tab="${pageId}"]`);
    if(activeTab) activeTab.classList.add('active');

    if(pageId === 'list' || pageId === 'add') {
        if(document.getElementById('tab-edit')) document.getElementById('tab-edit').style.display = 'none';
        if(document.getElementById('tab-view')) document.getElementById('tab-view').style.display = 'none';
    }

    // Cập nhật URL để ghi nhớ khi reload
    const url = new URL(window.location);
    url.searchParams.set('tab', pageId);
    if (recordId) url.searchParams.set('id', recordId);
    else url.searchParams.delete('id');
    window.history.replaceState({}, '', url);
}

function addColorRow(data = { name: '', code: '#000000', image: '' }) {
    const container = document.getElementById('edit-color-list');
    const row = document.createElement('div');
    row.className = 'color-row';
    row.style = "display: grid; grid-template-columns: 1fr 1fr 2fr auto; gap: 15px; align-items: end; background: white; padding: 15px; border-radius: 10px; margin-bottom:12px; border: 1px solid #e2e8f0;";
    
    row.innerHTML = `
        <div>
            <small style="color:#64748b; font-weight:600; display:block; margin-bottom:5px;">Tên màu</small>
            <input type="text" name="color_names[]" value="${data.name}" placeholder="Ví dụ: Đen Metallic" style="width:100%; padding:8px; border:1px solid #d1d5db; border-radius:6px;">
        </div>
        <div>
            <small style="color:#64748b; font-weight:600; display:block; margin-bottom:5px;">Mã màu</small>
            <input type="color" name="color_codes[]" value="${data.code}" style="width:100%; height:38px; cursor:pointer; border:1px solid #d1d5db; border-radius:6px;">
        </div>
        <div>
            <small style="color:#64748b; font-weight:600; display:block; margin-bottom:5px;">Ảnh xe màu này</small>
            <input type="file" name="color_images[]" accept="image/*" style="width:100%; font-size:12px;">
            ${data.image ? `<img src="${data.image}" style="height:35px; margin-top:5px; border-radius:4px; border:1px solid #ccc; display:block;">` : ''}
            <input type="hidden" name="existing_color_images[]" value="${data.image}">
        </div>
        <button type="button" onclick="this.parentElement.remove()" style="background:#fee2e2; color:#ef4444; border:none; padding:10px; border-radius:8px; cursor:pointer; height:38px; display:flex; align-items:center; justify-content:center; font-size:18px;">✕</button>
    `;
    container.appendChild(row);
}

function applyFilter() {
    const brandVal = document.getElementById('filter-brand').value;
    const categoryVal = document.getElementById('filter-category').value;
    const searchVal = document.getElementById('filter-search').value.toLowerCase();
    
    document.querySelectorAll('.car-card').forEach(card => {
        const matchBrand = (brandVal === 'all' || card.dataset.brand === brandVal);
        const matchCategory = (categoryVal === 'all' || card.dataset.category === categoryVal);
        const matchSearch = card.dataset.model.toLowerCase().includes(searchVal);
        card.style.display = (matchBrand && matchCategory && matchSearch) ? 'block' : 'none';
    });
}

function handleView(id) {
    const car = carsData[id];
    if (!car) return;

    const mainImg = document.getElementById('view-main-image');
    mainImg.src = car.image_fixed_encoded;

    const colorPicker = document.getElementById('view-color-picker');
    const colorNameDisplay = document.getElementById('current-color-name');
    colorPicker.innerHTML = ''; 
    colorNameDisplay.innerText = "Mặc định";

    if (car.colors_array && car.colors_array.length > 0) {
        car.colors_array.forEach((colorObj) => {
            const btn = document.createElement('button');
            btn.type = "button";
            btn.style = `width:35px; height:35px; border-radius:50%; background-color:${colorObj.code}; border:3px solid #fff; box-shadow:0 0 0 2px #e2e8f0; cursor:pointer; transition:0.2s;`;
            btn.title = colorObj.name;

            btn.onclick = function() {
                mainImg.src = colorObj.image; 
                colorNameDisplay.innerText = colorObj.name;
                document.querySelectorAll('#view-color-picker button').forEach(b => {
                    b.style.boxShadow = '0 0 0 2px #e2e8f0';
                    b.style.transform = 'scale(1)';
                });
                this.style.boxShadow = '0 0 0 2px #2563eb';
                this.style.transform = 'scale(1.1)';
            };
            colorPicker.appendChild(btn);
        });
    }

    const albumContainer = document.getElementById('view-album');
    albumContainer.innerHTML = ''; 
    const allPics = [car.image_fixed_encoded, ...(car.gallery_array_encoded || [])];
    allPics.forEach((src) => {
        if(!src) return;
        const thumb = document.createElement('img');
        thumb.src = src;
        if (src === mainImg.src) thumb.classList.add('active'); // Đánh dấu ảnh đầu tiên
        
        thumb.onclick = function() {
            mainImg.src = src;
            document.querySelectorAll('#view-album img').forEach(i => i.classList.remove('active'));
            this.classList.add('active');
        };
        albumContainer.appendChild(thumb);
    });

    document.getElementById('view-name').innerText = car.model;
    const badgeHot = document.getElementById('view-badge-hot');
    badgeHot.innerHTML = car.featured == 1 ? '<span style="background: #fef3c7; color: #d97706; padding: 6px 12px; border-radius: 8px; font-weight: 700; font-size: 14px;">🔥 XE HOT</span>' : '';
    document.getElementById('view-price').innerText = new Intl.NumberFormat().format(car.price) + " VNĐ";
    document.getElementById('view-transmission').innerText = car.transmission || "---";
    document.getElementById('view-engine').innerText = car.engine_size || "---";
    document.getElementById('view-fuel').innerText = car.fuel_type || "---";
    document.getElementById('view-year').innerText = car.year || "---";
    document.getElementById('view-desc').innerText = car.description || "Chưa có mô tả chi tiết cho sản phẩm này.";
    document.getElementById('view-seats').innerText = car.seating_capacity ? car.seating_capacity + " chỗ" : "---";
    document.getElementById('view-drive-type').innerText = car.drive_type || "---";
    document.getElementById('view-dimensions').innerText = car.dimensions || "---";
    document.getElementById('view-fuel-consumption').innerText = car.fuel_consumption || "---";

    const cate = categoriesJS.find(c => c.id == car.category_id);
    document.getElementById('view-category-name').innerText = cate ? cate.name : "Chưa xác định";

    const editFromViewBtn = document.getElementById('btn-edit-from-view');
    editFromViewBtn.onclick = () => goToEditCar(id);
    editFromViewBtn.type = 'button';
    document.getElementById('tab-view').style.display = 'inline-block';
    showPage('view', id);
}

function goToEditCar(id) {
    const car = carsData[id];
    if(!car) return;

    document.getElementById('edit-id').value = car.id;
    document.getElementById('edit-name').value = car.model;
    document.getElementById('edit-brand').value = car.brand;
    document.getElementById('edit-price').value = car.price;
    document.getElementById('edit-year').value = car.year;
    document.getElementById('edit-stock').value = car.stock_quantity;
    document.getElementById('edit-desc').value = car.description;
    document.getElementById('edit-category').value = car.category_id;
    
    if (document.getElementById('edit-transmission')) document.getElementById('edit-transmission').value = car.transmission || 'Số tự động';
    if (document.getElementById('edit-fuel')) document.getElementById('edit-fuel').value = car.fuel_type || 'Xăng';
    if (document.getElementById('edit-engine')) document.getElementById('edit-engine').value = car.engine_size || '';
    if (document.getElementById('edit-seats')) document.getElementById('edit-seats').value = car.seating_capacity || 5;
    if (document.getElementById('edit-drive-type')) document.getElementById('edit-drive-type').value = car.drive_type || 'FWD (Cầu trước)';
    if (document.getElementById('edit-dimensions')) document.getElementById('edit-dimensions').value = car.dimensions || '';
    if (document.getElementById('edit-fuel-consumption')) document.getElementById('edit-fuel-consumption').value = car.fuel_consumption || '';
    if (document.getElementById('edit-featured')) document.getElementById('edit-featured').checked = (car.featured == 1);

    const previewImg = document.getElementById('img-preview-edit');
    previewImg.src = car.image_fixed_encoded;

    const colorContainer = document.getElementById('edit-color-list');
    colorContainer.innerHTML = ''; 

    if(car.colors_array && car.colors_array.length > 0) {
        car.colors_array.forEach(c => addColorRow({ name: c.name, code: c.code, image: c.image }));
    } else { addColorRow(); }

    document.getElementById('tab-edit').style.display = 'inline-block';
    showPage('edit', id);
}

function deleteCar(id) {
    Swal.fire({
        title: 'Bạn có chắc chắn?',
        text: "Dữ liệu xe này sẽ bị xóa vĩnh viễn khỏi hệ thống!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Đồng ý xóa',
        cancelButtonText: 'Hủy bỏ'
    }).then((result) => {
        if (result.isConfirmed) window.location.href = '../handlers/delete_handler.php?id=' + id;
    });
}

function previewImage(input, type) {
    const preview = document.getElementById('img-preview-' + type);
    const container = document.getElementById('preview-container-' + type);
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            preview.src = e.target.result;
            container.style.display = 'block';
        }
        reader.readAsDataURL(input.files[0]);
    }
}

function previewGallery(input, type) {
    const container = document.getElementById('gallery-preview-container-' + type);
    container.innerHTML = '';
    if (input.files) {
        Array.from(input.files).forEach(file => {
            const reader = new FileReader();
            reader.onload = e => {
                const img = document.createElement('img');
                img.src = e.target.result;
                img.style.width = '100px';
                img.style.height = '75px';
                img.style.objectFit = 'cover';
                img.style.borderRadius = '8px';
                img.style.border = '1px solid #d1d5db';
                container.appendChild(img);
            }
            reader.readAsDataURL(file);
        });
    }
}

document.addEventListener("DOMContentLoaded", () => {
    document.querySelectorAll('.tab-item').forEach(btn => {
        btn.addEventListener('click', () => showPage(btn.dataset.tab));
    });

    const urlParams = new URLSearchParams(window.location.search);
    
    // 1. Phục hồi trạng thái từ URL
    const tabUrl = urlParams.get('tab');
    const idUrl = urlParams.get('id');
    
    if (tabUrl === 'view' && idUrl) {
        handleView(idUrl);
    } else if (tabUrl === 'edit' && idUrl) {
        goToEditCar(idUrl);
    } else if (tabUrl) {
        showPage(tabUrl);
    }

    if(urlParams.get('msg') === 'success') {
        Swal.fire('Thành công!', 'Dữ liệu đã được cập nhật.', 'success').then(() => {
            window.history.replaceState({}, document.title, window.location.pathname);
        });
    }
    if(urlParams.get('msg') === 'car_deleted') {
        Swal.fire('Đã xóa!', 'Xe đã được loại bỏ khỏi danh sách.', 'success').then(() => {
            window.history.replaceState({}, document.title, window.location.pathname);
        });
    }
});
</script>
</body>
</html>
