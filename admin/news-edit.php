<?php
// 1. Kết nối Database
require_once 'admin_bootstrap.php';
$conn->set_charset("utf8mb4");

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$message = "";

// 2. Lấy dữ liệu bài viết hiện tại
$res = $conn->query("SELECT * FROM news WHERE id = $id");
$news = $res->fetch_assoc();

if (!$news) {
    die("Bài viết không tồn tại!");
}

// 3. Xử lý cậtp nhậtt khi nhẲ¥n Lưu
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title     = $conn->real_escape_string($_POST['title']);
    $content   = $_POST['content']; 
    $status    = $_POST['status']; 
    $author_id = intval($_POST['author_id']);
    
    // Xử lý ảnh
    $image_path = $news['image']; // Mặc định giữ lại đưỐng dẲ«n ảnh cũ
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "../assets/images/uploads/news/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        
        // Xóa ảnh cũ trên server để tránh rác dữ liệu (nếu có ảnh cũ)
        if (!empty($news['image'])) {
            $old_image_path = $news['image'];
            // Normalize path for deletion
            if (strpos($old_image_path, 'assets/') === 0) {
                $old_image_path = '../' . $old_image_path;
            }
            if (file_exists($old_image_path)) {
                unlink($old_image_path);
            }
        }
        
        $file_name = time() . "_" . basename($_FILES["image"]["name"]);
        $full_path = $target_dir . $file_name;
        if (move_uploaded_file($_FILES["image"]["tmp_name"], $full_path)) {
            $image_path = "assets/images/uploads/news/" . $file_name;
        }
    }

    $sql_update = "UPDATE news SET 
                    title = '$title', 
                    content = '$content', 
                    image = '$image_path', 
                    status = '$status', 
                    author_id = $author_id 
                   WHERE id = $id";

    if ($conn->query($sql_update)) {
        $message = "<div class='alert success'>✅ Cập nhật bài viết thành công!</div>";
        // Cập nhật lại biến $news để hiển thị dữ liệu mới lên form
        $res = $conn->query("SELECT * FROM news WHERE id = $id");
        $news = $res->fetch_assoc();
    } else {
        $message = "<div class='alert error'>❌ Lỗi: " . $conn->error . "</div>";
    }
}

// Lấy danh sách Admin để chỐn Tác giả
$admins = $conn->query("SELECT id, full_name FROM users WHERE role = 'admin'");
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chỉnh sửa bài viết - Quản trị <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <script src="https://cdn.ckeditor.com/ckeditor5/41.2.0/classic/ckeditor.js"></script>
    <style>
        .form-full { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .form-grid-news { display: grid; grid-template-columns: 2fr 1fr; gap: 25px; }
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-weight: bold; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .current-img { max-width: 100%; border-radius: 8px; margin: 10px 0; border: 1px solid #ddd; }
        .ck-editor__editable { min-height: 400px; }
        
        /* Cải thiện font chữ */
        body, input, textarea, select, button {
            font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
        }
        
        /* Đảm bảo emoji hiển thị đúng */
        .alert:before, h2:before, button:before {
            font-family: 'Apple Color Emoji', 'Segoe UI Emoji', 'Segoe UI Symbol', sans-serif;
        }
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
                    <h2 style="margin: 0;">✏️ Chỉnh sửa bài viết: #<?= $news['id'] ?></h2>
                </div>

                <?= $message ?>

                <form method="POST" enctype="multipart/form-data">
                    <div class="form-grid-news">
                        <div class="left-col">
                            <div class="form-group">
                                <label>Tiêu đỐ bài viết</label>
                                <input type="text" name="title" value="<?= htmlspecialchars($news['title']) ?>" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px;">
                            </div>

                            <div class="editor-container" style="margin-top: 20px;">
                                <label style="display: block; margin-bottom: 8px; font-weight: bold;">Nội dung</label>
                                <textarea name="content" id="editor"><?= htmlspecialchars($news['content']) ?></textarea>
                            </div>
                        </div>

                        <div class="right-col">
                            <div class="form-group" style="margin-bottom: 20px;">
                                <label>Tác giả</label>
                                <select name="author_id" style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid #ddd;">
                                    <?php while($adm = $admins->fetch_assoc()): ?>
                                        <option value="<?= $adm['id'] ?>" <?= $news['author_id'] == $adm['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($adm['full_name']) ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="form-group" style="margin-bottom: 20px;">
                                <label>Trạng thái</label>
                                <select name="status" style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid #ddd;">
                                    <option value="published" <?= $news['status'] == 'published' ? 'selected' : '' ?>>Công khai</option>
                                    <option value="draft" <?= $news['status'] == 'draft' ? 'selected' : '' ?>>Bản nháp</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Ảnh đại diện hiện tại</label>
                                <?php if(!empty($news['image'])): 
                                    $display_image = $news['image'];
                                    $display_image = str_replace('Assers\\Image\\', 'assets/images/', $display_image);
                                    $display_image = str_replace('Assers/Image/', 'assets/images/', $display_image);
                                    $display_image = str_replace('\\', '/', $display_image);
                                    // Convert to relative path from admin directory
                                    if (strpos($display_image, 'assets/') === 0) {
                                        $display_image = '../' . $display_image;
                                    } elseif (strpos($display_image, 'uploads/') === 0) {
                                        $display_image = '../assets/images/' . $display_image;
                                    }
                                ?>
                                    <img src="<?= $display_image ?>" class="current-img">
                                <?php endif; ?>
                                <label style="margin-top: 10px; display: block;">Thay đổi ảnh mới:</label>
                                <input type="file" name="image" accept="image/*">
                            </div>

                            <div class="form-footer" style="margin-top: 30px;">
                                <button type="submit" class="btn-submit" style="width: 100%; background: #4e73df; color: white; padding: 15px; border: none; border-radius: 8px; cursor: pointer; font-weight: bold;">💾 Lưu thay đổi</button>
                                <a href="news-list.php" style="display: block; text-align: center; margin-top: 15px; color: #666; text-decoration: none;">← Quay lại danh sách</a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </section>
    </main>
</div>

<script>
    ClassicEditor
        .create(document.querySelector('#editor'))
        .catch(error => { console.error(error); });
</script>
</body>
</html>
