<?php
// Kết nối Database
require_once 'admin_bootstrap.php';
$conn->set_charset("utf8mb4");

// Lấy danh sách Admin để chỐn Tác giả từ bảng users
$admins = $conn->query("SELECT id, full_name FROM users WHERE role = 'admin'");

$message = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title     = trim($_POST['title']);
    $content   = $_POST['content'];
    $status    = $_POST['status'];
    $author_id = intval($_POST['author_id']);

    $image_path = "";
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "../assets/images/uploads/news/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $file_name = time() . "_" . basename($_FILES["image"]["name"]);
        $full_path = $target_dir . $file_name;
        if (move_uploaded_file($_FILES["image"]["tmp_name"], $full_path)) {
            $image_path = "assets/images/uploads/news/" . $file_name;
        }
    }

    $stmt = $conn->prepare("INSERT INTO news (title, content, image, status, author_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssi", $title, $content, $image_path, $status, $author_id);

    if ($stmt->execute()) {
        $message = "<div class='alert success'>✅ Đăng bài viết thành công!</div>";
    } else {
        $message = "<div class='alert error'>❌ Lỗi: " . $stmt->error . "</div>";
    }
    $stmt->close();
}

?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Soạn thảo tin tức - Quản trị <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css"> <script src="https://cdn.ckeditor.com/4.22.1/standard/ckeditor.js"></script>
    <style>
        /* Đảm bảo giao diện đồng bộ với form-card của bạn */
        .form-full { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .form-grid-news { display: grid; grid-template-columns: 2fr 1fr; gap: 25px; }
        .editor-container { margin-top: 20px; }
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-weight: bold; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .preview-img { max-width: 100%; height: auto; border-radius: 8px; margin-top: 10px; display: none; border: 1px solid #ddd; }
    </style>
</head>
<body>
<div class="layout">
    <?php include 'sidebar.php'; ?>

    <main class="main">
        <?php include 'topbar.php'; ?>
        <section class="content">
            <div class="form-full">
                <div class="user-header" style="margin-bottom: 25px; border-bottom: 1px solid #eee; padding-bottom: 15px;">
                    <h2 style="margin: 0;">📰 Soạn thảo tin tức mới</h2>
                    <p style="color: #666; margin: 5px 0 0 0;">Tạo bài viết mới để cậtp nhậtt thị trường và công nghệ xe</p>
                </div>

                <?= $message ?>

                <form method="POST" enctype="multipart/form-data">
                    <div class="form-grid-news">
                        <div class="left-col">
                            <div class="form-group">
                                <label>Tiêu đề bài viết (Tối ưu SEO)</label>
                                <input type="text" name="title" placeholder="VD: Đánh giá chi tiết Toyota Camry 2026..." required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px;">
                            </div>

                            <div class="editor-container">
                                <label style="display: block; margin-bottom: 8px; font-weight: bold;">Nội dung chi tiết</label>
                                <textarea name="content" id="editor"></textarea>
                            </div>
                        </div>

                        <div class="right-col">
                            <div class="form-group" style="margin-bottom: 20px;">
                                <label>Tác giả (Biên tập viên)</label>
                                <select name="author_id" style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid #ddd;">
                                    <?php while($adm = $admins->fetch_assoc()): ?>
                                        <option value="<?= $adm['id'] ?>"><?= htmlspecialchars($adm['full_name']) ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="form-group" style="margin-bottom: 20px;">
                                <label>Chế độ hiển thị</label>
                                <select name="status" style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid #ddd;">
                                    <option value="published">Công khai ngay</option>
                                    <option value="draft">Lưu nháp</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Ảnh đại diện (Thumbnail)</label>
                                <input type="file" name="image" id="imgInput" accept="image/*" onchange="previewFile()" style="width: 100%; margin-bottom: 10px;">
                                <img id="preview" class="preview-img">
                                <p style="font-size: 12px; color: #888;">Nên dùng ảnh tỉ lệ 16:9 để hiển thị đẹp nhất.</p>
                            </div>

                            <div class="form-footer" style="margin-top: 30px;">
                                <button type="submit" class="btn-submit" style="width: 100%; background: #4e73df; color: white; padding: 15px; border: none; border-radius: 8px; cursor: pointer; font-weight: bold;">Đăng bài viết</button>
                                <a href="news-list.php" style="display: block; text-align: center; margin-top: 15px; color: #666; text-decoration: none;">Hủy bỏ </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </section>
    </main>
</div>
<script>
    // Thêm dòng này TRƯỐšC KHI gỐi CKEDITOR.replace
    CKEDITOR.config.versionCheck = false; // TẲ¯t kiểm tra phiên bản

    CKEDITOR.replace('editor', {
        height: 400,
        // Các cẲ¥u hình khác nếu có
    });
</script>
<script>
    // Kích hoạt CKEditor bản mới hơn (tránh lỗi bảo mậtt trong hình của bạn)
    CKEDITOR.replace('editor', {
        height: 400,
        removeButtons: 'PasteFromWord'
    });

    // Preview ảnh trước khi upload
    function previewFile() {
        const preview = document.getElementById('preview');
        const file = document.getElementById('imgInput').files[0];
        const reader = new FileReader();
        reader.onloadend = function () {
            preview.src = reader.result;
            preview.style.display = "block";
        }
        if (file) { reader.readAsDataURL(file); }
    }
</script>
</body>
</html>
