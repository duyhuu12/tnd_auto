<?php
require_once 'admin_bootstrap.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if (empty($full_name) || empty($email)) {
            $error = 'Vui lòng điền đầy đủ thông tin.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Email không hợp lệ.';
        } else {
            // Kiểm tra email trùng
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->bind_param("si", $email, $currentAdmin['id']);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $error = 'Email đã được sử dụng.';
            } else {
                $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?");
                $stmt->bind_param("sssi", $full_name, $email, $phone, $currentAdmin['id']);
                if ($stmt->execute()) {
                    $message = 'Cập nhật thông tin thành công.';
                    // Cập nhật session
                    $_SESSION['user_email'] = $email;
                    $_SESSION['user_name'] = $full_name;
                    $currentAdmin = current_user(); // Refresh
                } else {
                    $error = 'Lỗi cập nhật.';
                }
                $stmt->close();
            }
        }
    } elseif (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = 'Vui lòng điền đầy đủ mật khẩu.';
        } elseif ($new_password !== $confirm_password) {
            $error = 'Mật khẩu xác nhận không khớp.';
        } elseif (strlen($new_password) < 6) {
            $error = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
        } elseif (!password_verify($current_password, $currentAdmin['password'])) {
            $error = 'Mật khẩu hiện tại không đúng.';
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $hashed_password, $currentAdmin['id']);
            if ($stmt->execute()) {
                $message = 'Đổi mật khẩu thành công.';
            } else {
                $error = 'Lỗi đổi mật khẩu.';
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Tài khoản Admin - Quản trị <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .profile-card { background: white; padding: 40px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); max-width: 800px; margin: 0 auto; }
        .form-section { margin-bottom: 40px; padding-bottom: 30px; border-bottom: 1px solid #f1f5f9; }
        .form-section:last-child { border-bottom: none; margin-bottom: 0; }
        .form-section h2 { font-size: 20px; margin-bottom: 25px; color: #1e293b; display: flex; align-items: center; gap: 10px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #475569; }
        .form-group input { width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px; }
        .btn-primary { background: #2563eb; color: white; border: none; padding: 12px 30px; border-radius: 10px; cursor: pointer; font-weight: 600; transition: 0.2s; }
        .btn-primary:hover { background: #1d4ed8; }
        .alert { padding: 15px; border-radius: 10px; margin-bottom: 25px; font-weight: 500; }
        .alert-success { background: #dcfce7; color: #15803d; }
        .alert-error { background: #fee2e2; color: #b91c1c; }
    </style>
</head>
<body>
<div class="layout">
    <?php include 'sidebar.php'; ?>

    <main class="main">
        <?php include 'topbar.php'; ?>

        <section class="content" style="padding: 30px;">
            <div class="profile-card">
                <h1 style="margin-bottom: 30px; font-size: 24px;">🔧 Thiết lập tài khoản</h1>

                <?php if ($message): ?>
                    <div class="alert alert-success">✅ <?= htmlspecialchars($message) ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <div class="form-container">
                    <form method="POST" class="form-section">
                        <h2>👤 Cập nhật thông tin cá nhân</h2>
                        <div class="form-group">
                            <label for="full_name">Họ và tên:</label>
                            <input type="text" id="full_name" name="full_name" value="<?= htmlspecialchars($currentAdmin['full_name'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Địa chỉ Email:</label>
                            <input type="email" id="email" name="email" value="<?= htmlspecialchars($currentAdmin['email'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="phone">Số điện thoại:</label>
                            <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($currentAdmin['phone'] ?? '') ?>">
                        </div>
                        <button type="submit" name="update_profile" class="btn-primary">Lưu thay đổi</button>
                    </form>

                    <form method="POST" class="form-section">
                        <h2>🔒 Đổi mật khẩu</h2>
                        <div class="form-group">
                            <label for="current_password">Mật khẩu hiện tại:</label>
                            <input type="password" id="current_password" name="current_password" required>
                        </div>
                        <div class="form-group">
                            <label for="new_password">Mật khẩu mới:</label>
                            <input type="password" id="new_password" name="new_password" required>
                        </div>
                        <div class="form-group">
                            <label for="confirm_password">Xác nhận mật khẩu mới:</label>
                            <input type="password" id="confirm_password" name="confirm_password" required>
                        </div>
                        <button type="submit" name="change_password" class="btn-primary">Cập nhật mật khẩu</button>
                    </form>
                </div>
            </div>
        </section>
    </main>
</div>
</body>
</html>