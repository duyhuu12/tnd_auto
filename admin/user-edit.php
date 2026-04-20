<?php
require_once 'admin_bootstrap.php';
$conn->set_charset("utf8mb4");

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$message = "";
$hasUserStatus = admin_column_exists($conn, 'users', 'status');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = $conn->real_escape_string($_POST['full_name']);
    $email = $conn->real_escape_string($_POST['email']);
    $phone = $conn->real_escape_string($_POST['phone']);
    $role = $conn->real_escape_string($_POST['role']);
    $username = $conn->real_escape_string($_POST['username']);

    $fields = [
        "full_name = '$full_name'",
        "email = '$email'",
        "phone = '$phone'",
        "role = '$role'",
        "username = '$username'",
    ];

    if ($hasUserStatus) {
        $status = $conn->real_escape_string($_POST['status'] ?? 'active');
        $fields[] = "status = '$status'";
    }

    $sql_update = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = $id";

    if ($conn->query($sql_update)) {
        $message = "<div class='alert success'>Đã cập nhật thông tin thành công!</div>";
    } else {
        $message = "<div class='alert error'>Lỗi: " . htmlspecialchars($conn->error) . "</div>";
    }
}

$res = $conn->query("SELECT * FROM users WHERE id = $id");
$user = $res ? $res->fetch_assoc() : null;

if (!$user) {
    die("Không tìm thấy người dùng!");
}

if (!$hasUserStatus) {
    $user['status'] = 'active';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý chi tiết: <?= htmlspecialchars($user['full_name']) ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .edit-container { max-width: 800px; margin: 30px auto; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #444; }
        .form-group input, .form-group select { width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 6px; font-size: 14px; }
        .form-group input:focus { border-color: #4e73df; outline: none; box-shadow: 0 0 5px rgba(78,115,223,0.3); }
        .btn-group { margin-top: 25px; display: flex; gap: 10px; }
        .btn { padding: 12px 25px; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; flex: 1; transition: 0.3s; }
        .btn-save { background: #4e73df; color: white; }
        .btn-save:hover { background: #2e59d9; }
        .btn-back { background: #f8f9fc; color: #5a5c69; border: 1px solid #ddd; text-align: center; text-decoration: none; }
        .alert { padding: 15px; border-radius: 6px; margin-bottom: 20px; font-weight: bold; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .notice { margin-top: 12px; padding: 12px; border-radius: 8px; background: #fff3cd; color: #856404; }
        .user-header { border-bottom: 2px solid #eee; margin-bottom: 25px; padding-bottom: 10px; }
    </style>
</head>
<body>
<div class="layout">
    <?php include 'sidebar.php'; ?>

    <main class="main">
        <?php include 'topbar.php'; ?>

        <div class="edit-container">
            <div class="user-header">
                <h2>Quản lý người dùng: #<?= $user['id'] ?></h2>
                <p style="color: #888;">Cập nhật thông tin định danh và quyền hạn hệ thống</p>
            </div>

            <?= $message ?>

            <form method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Tên đăng nhập</label>
                        <input type="text" name="username" value="<?= htmlspecialchars($user['username'] ?? '') ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Họ và tên</label>
                        <input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Số điện thoại</label>
                        <input type="text" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label>Vai trò hệ thống</label>
                        <select name="role">
                            <option value="admin" <?= ($user['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Quản trị viên (Admin)</option>
                            <option value="user" <?= ($user['role'] ?? '') === 'user' ? 'selected' : '' ?>>Người dùng (User)</option>
                        </select>
                    </div>

                    <?php if ($hasUserStatus): ?>
                    <div class="form-group">
                        <label>Trạng thái tài khoản</label>
                        <select name="status">
                            <option value="active" <?= ($user['status'] ?? '') === 'active' ? 'selected' : '' ?>>Đang hoạt động</option>
                            <option value="locked" <?= ($user['status'] ?? '') === 'locked' ? 'selected' : '' ?>>Đang bị khóa</option>
                        </select>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if (!$hasUserStatus): ?>
                <div class="notice">Bảng <code>users</code> chưa có cột <code>status</code>, nên mục khóa/mở khóa tạm thời được ẩn đi.</div>
                <?php endif; ?>

                <div class="btn-group">
                    <a href="user-list.php" class="btn btn-back">Quay lại</a>
                    <button type="submit" class="btn btn-save">Lưu thay đổi</button>
                </div>
            </form>
        </div>
    </main>
</div>
</body>
</html>
