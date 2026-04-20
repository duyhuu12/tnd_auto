<?php
// 1. Kết nối Database
require_once 'admin_bootstrap.php';
$conn->set_charset("utf8mb4");

// 2. Xử lý xóa bài viết (nếu có yêu cẲ§u)
if (isset($_GET['delete'])) {
    $id_to_delete = intval($_GET['delete']);
    // Lấy link ảnh để xóa file vậtt lý trong thư mục uploads
    $res = $conn->query("SELECT image FROM news WHERE id = $id_to_delete");
    $row = $res->fetch_assoc();
    if ($row && file_exists($row['image'])) {
        unlink($row['image']);
    }
    $conn->query("DELETE FROM news WHERE id = $id_to_delete");
    header("Location: news-list.php?msg=deleted");
    exit();
}

// 3. Truy vẲ¥n danh sách tin tức (Join với bảng users để lẲ¥y tên tác giả)
$sql = "SELECT n.*, u.full_name as author_name 
        FROM news n 
        LEFT JOIN users u ON n.author_id = u.id 
        ORDER BY n.published_date DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý tin tức - Quản trị <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .news-thumb { width: 80px; height: 50px; object-fit: cover; border-radius: 4px; border: 1px solid #eee; }
        .badge { padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }
        .badge-published { background: #d4edda; color: #155724; }
        .badge-draft { background: #fff3cd; color: #856404; }
        .btn-action { padding: 6px 12px; border-radius: 4px; text-decoration: none; font-size: 13px; transition: 0.3s; }
        .btn-edit { background: #4e73df; color: white; margin-right: 5px; }
        .btn-delete { background: #e74a3b; color: white; }
        .btn-add { background: #1cc88a; color: white; padding: 10px 20px; border-radius: 6px; text-decoration: none; font-weight: bold; float: right; }
        .table-container { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); margin-top: 20px; }
    </style>
</head>
<body>
<div class="layout">
    <?php include 'sidebar.php'; ?>

    <main class="main">
        <?php include 'topbar.php'; ?>
        <section class="content">
            <div class="header-flex" style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h2 style="margin: 0;">📰 Quản lý bài viết tin tức</h2>
                    <p style="color: #666;">Danh sách các bài viết đã đăng trên hệ thống TND Auto</p>
                </div>
                <a href="news-add.php" class="btn-add">+ Viết bài mới</a>
            </div>

            <?php if(isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
                <div style="background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin: 15px 0;">
                    âœ… Đã xóa bài viết thành công!
                </div>
            <?php endif; ?>

            <div class="table-container">
                <table class="table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="text-align: left; border-bottom: 2px solid #eee;">
                            <th>ID</th>
                            <th>Ảnh</th>
                            <th style="width: 35%;">Tiêu đề</th>
                            <th>Tác giả</th>
                            <th>Ngày đăng</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result->num_rows > 0): ?>
                            <?php while($row = $result->fetch_assoc()): 
                                // Normalize image path
                                $image_path = $row['image'];
                                if (!empty($image_path)) {
                                    $image_path = str_replace('Assers\\Image\\', 'assets/images/', $image_path);
                                    $image_path = str_replace('Assers/Image/', 'assets/images/', $image_path);
                                    $image_path = str_replace('\\', '/', $image_path);
                                    // Convert to relative path from admin directory
                                    if (strpos($image_path, 'assets/') === 0) {
                                        $image_path = '../' . $image_path;
                                    } elseif (strpos($image_path, 'uploads/') === 0) {
                                        $image_path = '../assets/images/' . $image_path;
                                    }
                                }
                            ?>
                            <tr style="border-bottom: 1px solid #f9f9f9;">
                                <td>#<?= $row['id'] ?></td>
                                <td>
                                    <?php if(!empty($image_path)): ?>
                                        <img src="<?= $image_path ?>" class="news-thumb">
                                    <?php else: ?>
                                        <div class="news-thumb" style="background: #eee; display: flex; align-items: center; justify-content: center; font-size: 10px; color: #999;">No Image</div>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?= htmlspecialchars($row['title']) ?></strong></td>
                                <td><?= htmlspecialchars($row['author_name'] ?? 'Ẩn danh') ?></td>
                                <td><?= date('d/m/Y', strtotime($row['published_date'])) ?></td>
                                <td>
                                    <span class="badge <?= ($row['status'] == 'published') ? 'badge-published' : 'badge-draft' ?>">
                                        <?= ($row['status'] == 'published') ? 'Công khai' : 'Bản nháp' ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="news-edit.php?id=<?= $row['id'] ?>" class="btn-action btn-edit">Sửa</a>
                                    <a href="news-list.php?delete=<?= $row['id'] ?>" class="btn-action btn-delete" onclick="return confirm('Bạn có chắc chẲ¯n muốn xóa bài viết này?')">Xóa</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 30px; color: #999;">Chưa có bài viết nào. Hãy tạo bài viết đẲ§u tiên!</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
</body>
</html>
