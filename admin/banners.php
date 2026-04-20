<?php
require_once 'admin_bootstrap.php';

// Xử lý lấy danh sách banner
$conn->query("CREATE TABLE IF NOT EXISTS banners (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    title VARCHAR(255), 
    description TEXT, 
    image_path VARCHAR(255), 
    link_url VARCHAR(255), 
    button_text VARCHAR(50), 
    display_order INT DEFAULT 0, 
    is_active BOOLEAN DEFAULT TRUE, 
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$query = "SELECT * FROM banners ORDER BY display_order ASC, id DESC";
$res = $conn->query($query);
$banners = [];
while($row = $res->fetch_assoc()) {
    $banners[] = $row;
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Banner | TND Administrator</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --primary-blue: #2563eb;
            --success-green: #10b981;
            --danger-red: #ef4444;
            --bg-gray: #f8fafc;
            --border-color: #e2e8f0;
        }

        .layout { background: var(--bg-gray); }
        .banner-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px; }
        
        .banner-card { 
            background: white; 
            border-radius: 18px; 
            overflow: hidden; 
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05), 0 2px 4px -1px rgba(0,0,0,0.03); 
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); 
            border: 1px solid var(--border-color); 
            position: relative; 
            display: flex;
            flex-direction: column;
        }
        .banner-card:hover { transform: translateY(-4px); box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04); }
        
        .banner-img-wrapper { position: relative; width: 100%; height: 180px; overflow: hidden; background: #edf2f7; }
        .banner-img { width: 100%; height: 100%; object-fit: cover; transition: 0.5s; }
        .banner-card:hover .banner-img { transform: scale(1.05); }

        .banner-info { padding: 20px; flex-grow: 1; }
        .banner-title { font-weight: 800; font-size: 17px; margin-bottom: 8px; color: #1e293b; line-height: 1.4; }
        .banner-desc { font-size: 14px; color: #64748b; margin-bottom: 15px; line-height: 1.5; height: 42px; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
        
        .status-badge { position: absolute; top: 12px; right: 12px; padding: 6px 12px; border-radius: 30px; font-size: 11px; font-weight: 700; z-index: 10; backdrop-filter: blur(4px); }
        .status-active { background: rgba(16, 185, 129, 0.9); color: white; }
        .status-hidden { background: rgba(239, 68, 68, 0.9); color: white; }

        .banner-actions { display: flex; gap: 10px; padding: 15px 20px; background: #fcfcfd; border-top: 1px solid var(--border-color); }
        .btn-action { 
            flex: 1; 
            padding: 10px; 
            border-radius: 10px; 
            border: none; 
            font-size: 13px; 
            font-weight: 700; 
            cursor: pointer; 
            transition: 0.2s; 
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        
        .page { display: none !important; }
        .page.active { display: block !important; animation: slideUp 0.4s ease-out; }
        @keyframes slideUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }

        .form-container { max-width: 900px; margin: 40px auto; background: white; border-radius: 24px; padding: 40px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.08); }
        .preview-box { width: 100%; height: 250px; border-radius: 15px; border: 2px dashed #cbd5e1; margin-top: 10px; display: flex; align-items: center; justify-content: center; overflow: hidden; position: relative; background: #f8fafc; }
        .preview-box img { max-width: 100%; max-height: 100%; object-fit: contain; }
    </style>
</head>
<body>
<div class="layout">
    <?php include 'sidebar.php'; ?>

    <main class="main">
        <header class="topbar" style="justify-content: space-between; padding: 20px 30px;">
            <div>
                <h1 style="font-size: 22px; font-weight: 800; color: #0f172a;">Quản lý Banner Slider</h1>
                <p style="font-size: 14px; color: #64748b; margin-top: 2px;">Tùy chỉnh các chương trình khuyến mãi đầu trang chủ</p>
            </div>
            <div id="topbar-actions">
                <button class="btn-primary" onclick="showPage('add')" style="padding: 12px 24px; border-radius: 12px; border: none; background: var(--primary-blue); color: white; cursor: pointer; font-weight: 700; box-shadow: 0 4px 12px rgba(37,99,235,0.2);">+ Thêm Banner mới</button>
            </div>
        </header>

        <section class="content">
            <!-- PAGE: LIST -->
            <div id="page-list" class="page active">
                <div class="banner-grid">
                    <?php if(empty($banners)): ?>
                        <div style="grid-column: 1/-1; text-align: center; padding: 120px; background: white; border-radius: 24px; border: 1px solid var(--border-color);">
                            <div style="font-size: 50px; margin-bottom: 20px;">🖼️</div>
                            <h3 style="color: #1e293b;">Chưa có banner nào</h3>
                            <p style="color: #64748b; margin: 10px 0 20px;">Hãy bắt đầu tạo banner đầu tiên để làm đẹp trang chủ của bạn.</p>
                            <button class="btn-primary" onclick="showPage('add')" style="background: var(--primary-blue); color: white; border: none; padding: 10px 20px; border-radius: 10px; font-weight: 600; cursor: pointer;">Thêm ngay</button>
                        </div>
                    <?php endif; ?>

                    <?php foreach($banners as $b): 
                        $raw_img = BASE_URL . $b['image_path'];
                        $encoded_img = implode('/', array_map('rawurlencode', explode('/', $raw_img)));
                    ?>
                        <div class="banner-card">
                            <div class="status-badge <?= $b['is_active'] ? 'status-active' : 'status-hidden' ?>">
                                <?= $b['is_active'] ? '● Đang hiển thị' : '○ Đang ẩn' ?>
                            </div>
                            <div class="banner-img-wrapper">
                                <?php 
                                    $encoded_path = implode('/', array_map('rawurlencode', explode('/', $b['image_path'])));
                                ?>
                                <img src="../<?= $encoded_path ?>" class="banner-img" onerror="this.src='../assets/images/img/car.png'">
                            </div>
                            <div class="banner-info">
                                <h3 class="banner-title"><?= htmlspecialchars($b['title']) ?></h3>
                                <p class="banner-desc"><?= htmlspecialchars($b['description']) ?></p>
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 15px; border-top: 1px solid #f1f5f9; padding-top: 15px;">
                                    <span style="font-size: 13px; color: #94a3b8; font-weight: 600;">STT: #<?= $b['display_order'] ?></span>
                                    <span style="font-size: 12px; background: #f1f5f9; padding: 4px 10px; border-radius: 6px; color: #475569;"><?= $b['button_text'] ?: 'Mặc định' ?></span>
                                </div>
                            </div>
                            <div class="banner-actions">
                                <button class="btn-action" onclick="editBanner(<?= $b['id'] ?>)" style="background: #eff6ff; color: #1d4ed8;">✏️ Sửa</button>
                                <button class="btn-action" onclick="deleteBanner(<?= $b['id'] ?>)" style="background: #fff1f2; color: #be123c;">🗑️ Xóa</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- PAGE: ADD -->
            <div id="page-add" class="page">
                <div class="form-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
                        <h2 style="font-size: 24px; font-weight: 800;">✨ Thêm Banner mới</h2>
                        <button onclick="showPage('list')" style="background: none; border: none; color: #64748b; cursor: pointer; font-weight: 600;">✕ Đóng</button>
                    </div>
                    
                    <form action="../handlers/banner_handler.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="add">
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                            <div class="left-col">
                                <div class="form-group">
                                    <label>Tiêu đề chính</label>
                                    <input type="text" name="title" required placeholder="Tiêu đề to và nổi bật">
                                </div>
                                <div class="form-group">
                                    <label>Mô tả chi tiết</label>
                                    <textarea name="description" rows="4" placeholder="Thông tin chi tiết về chương trình..."></textarea>
                                </div>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                                    <div class="form-group">
                                        <label>Chữ trên nút</label>
                                        <input type="text" name="button_text" placeholder="VD: Khám phá ngay">
                                    </div>
                                    <div class="form-group">
                                        <label>Thứ tự ưu tiên</label>
                                        <input type="number" name="display_order" value="1">
                                    </div>
                                </div>
                                <div class="form-group" style="margin-bottom: 25px;">
                                    <label>Link liên kết (URL)</label>
                                    <input type="text" name="link_url" placeholder="VD: cars.php?id=... (Đang dùng đường dẫn nội bộ)">
                                </div>
                            </div>
                            
                            <div class="right-col">
                                <div class="form-group">
                                    <label>Hình ảnh Banner (Ngang)</label>
                                    <input type="file" name="image" required accept="image/*" onchange="previewImage(this, 'add')">
                                    <div class="preview-box" id="preview-add">
                                        <div style="text-align: center; color: #94a3b8;">
                                            <p style="font-size: 40px; margin-bottom: 10px;">📸</p>
                                            <p>Chưa có ảnh chọn</p>
                                        </div>
                                    </div>
                                    <p style="font-size: 12px; color: #94a3b8; margin-top: 10px;">Gợi ý: Ảnh tỉ lệ ~16:6 (Ví dụ 1600x615px)</p>
                                </div>
                            </div>
                        </div>

                        <div style="margin-top: 40px; display: flex; gap: 20px; border-top: 1px solid #f1f5f9; padding-top: 30px;">
                            <button type="submit" style="flex: 2; padding: 18px; border-radius: 12px; border: none; background: var(--primary-blue); color: white; font-weight: 800; cursor: pointer; font-size: 16px;">🚀 Lưu và Hiển thị ngay</button>
                            <button type="button" onclick="showPage('list')" style="flex: 1; padding: 18px; border-radius: 12px; border: none; background: #f1f5f9; color: #64748b; font-weight: 700; cursor: pointer;">Để sau</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- PAGE: EDIT -->
            <div id="page-edit" class="page">
                <div class="form-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
                        <h2 style="font-size: 24px; font-weight: 800;">✏️ Chỉnh sửa Banner</h2>
                        <button onclick="showPage('list')" style="background: none; border: none; color: #64748b; cursor: pointer; font-weight: 600;">✕ Đóng</button>
                    </div>

                    <form action="../handlers/banner_handler.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" id="edit-id">

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                            <div class="left-col">
                                <div class="form-group">
                                    <label>Tiêu đề</label>
                                    <input type="text" name="title" id="edit-title" required>
                                </div>
                                <div class="form-group">
                                    <label>Mô tả</label>
                                    <textarea name="description" id="edit-desc" rows="4"></textarea>
                                </div>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                                    <div class="form-group">
                                        <label>Chữ trên nút</label>
                                        <input type="text" name="button_text" id="edit-btn-text">
                                    </div>
                                    <div class="form-group">
                                        <label>Thứ tự</label>
                                        <input type="number" name="display_order" id="edit-order">
                                    </div>
                                </div>
                                <div class="form-group" style="margin-bottom: 25px;">
                                    <label>Đường dẫn liên kết</label>
                                    <input type="text" name="link_url" id="edit-url">
                                </div>
                                <div class="form-group" style="margin-top: 15px;">
                                    <label style="display: flex; align-items: center; gap: 12px; cursor: pointer; background: #f8fafc; padding: 18px; border-radius: 12px; border: 1px solid #e2e8f0; transition: 0.2s;">
                                        <input type="checkbox" name="is_active" id="edit-active" value="1" style="width: 20px; height: 20px; border-radius: 6px; cursor: pointer;">
                                        <span style="font-weight: 700; color: #1e293b;">Kích hoạt hiển thị banner này</span>
                                    </label>
                                </div>
                            </div>

                            <div class="right-col">
                                <div class="form-group">
                                    <label>Thay đổi hình ảnh</label>
                                    <input type="file" name="image" accept="image/*" onchange="previewImage(this, 'edit')">
                                    <div class="preview-box" id="preview-edit">
                                        <img src="" id="edit-img-preview">
                                    </div>
                                    <p style="font-size: 12px; color: #94a3b8; margin-top: 10px;">* Chỉ chọn tệp nếu bạn muốn thay đổi ảnh hiện tại.</p>
                                </div>
                            </div>
                        </div>

                        <div style="margin-top: 40px; display: flex; gap: 20px; border-top: 1px solid #f1f5f9; padding-top: 30px;">
                            <button type="submit" style="flex: 2; padding: 18px; border-radius: 12px; border: none; background: var(--primary-blue); color: white; font-weight: 800; cursor: pointer; font-size: 16px;">✅ Cập nhật thay đổi</button>
                            <button type="button" onclick="showPage('list')" style="flex: 1; padding: 18px; border-radius: 12px; border: none; background: #f1f5f9; color: #64748b; font-weight: 700; cursor: pointer;">Hủy bỏ</button>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </main>
</div>

<script>
const bannersData = <?= json_encode($banners) ?>;

function showPage(pageId) {
    document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
    document.getElementById('page-' + pageId).classList.add('active');
    
    // Tùy chỉnh Topbar
    const topbarActions = document.getElementById('topbar-actions');
    if (pageId === 'list') {
        topbarActions.innerHTML = `<button class="btn-primary" onclick="showPage('add')" style="padding: 12px 24px; border-radius: 12px; border: none; background: var(--primary-blue); color: white; cursor: pointer; font-weight: 700; box-shadow: 0 4px 12px rgba(37,99,235,0.2);">+ Thêm Banner mới</button>`;
    } else {
        topbarActions.innerHTML = `<button class="btn-action" onclick="showPage('list')" style="background: #f1f5f9; color: #64748b; padding: 10px 20px; border-radius: 10px;">↩ Quay lại danh sách</button>`;
    }
}

function previewImage(input, type) {
    const box = document.getElementById('preview-' + type);
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            box.innerHTML = `<img src="${e.target.result}" style="max-width:100%; max-height:100%; object-fit:contain;">`;
        }
        reader.readAsDataURL(input.files[0]);
    }
}

function editBanner(id) {
    console.log("Editing banner ID:", id);
    const banner = bannersData.find(b => parseInt(b.id) === parseInt(id));
    if(!banner) {
        console.error("Banner not found for ID:", id);
        return;
    }

    try {
        document.getElementById('edit-id').value = banner.id;
        document.getElementById('edit-title').value = banner.title;
        document.getElementById('edit-desc').value = banner.description || '';
        document.getElementById('edit-order').value = banner.display_order;
        document.getElementById('edit-url').value = banner.link_url || '';
        document.getElementById('edit-btn-text').value = banner.button_text || '';
        document.getElementById('edit-active').checked = (parseInt(banner.is_active) === 1);
        
        // Set current image preview
        const previewImg = "<?= BASE_URL ?>" + banner.image_path;
        const encodedPreview = previewImg.split('/').map(segment => segment.includes(':') ? segment : encodeURIComponent(segment)).join('/');
        document.getElementById('preview-edit').innerHTML = `<img src="${encodedPreview}" style="max-width:100%; max-height:100%; object-fit:contain;" onerror="this.src='../assets/images/img/card.png'">`;

        showPage('edit');
    } catch (e) {
        console.error("Error populating edit form:", e);
    }
}

function deleteBanner(id) {
    Swal.fire({
        title: 'Xác nhận xóa?',
        text: "Hành động này không thể hoàn tác!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Đồng ý xóa',
        cancelButtonText: 'Hủy'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = '../handlers/banner_handler.php?action=delete&id=' + id;
        }
    });
}

const urlParams = new URLSearchParams(window.location.search);
if(urlParams.get('msg') === 'success') {
    Swal.fire({
        title: 'Thành công!',
        text: 'Dữ liệu banner đã được cập nhật.',
        icon: 'success',
        timer: 1500,
        showConfirmButton: false
    }).then(() => {
        window.history.replaceState({}, document.title, window.location.pathname);
    });
}
</script>
</body>
</html>
