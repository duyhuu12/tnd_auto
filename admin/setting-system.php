<?php
// 1. Kết nối Database
require_once 'admin_bootstrap.php';
$conn->set_charset("utf8mb4");

// Khởi tạo bảng settings nếu chưa có
$conn->query("CREATE TABLE IF NOT EXISTS system_settings (
    setting_key VARCHAR(50) PRIMARY KEY,
    setting_value TEXT,
    description VARCHAR(255)
)");

// Chèn mặc định nếu chưa có
$defaults = [
    'site_name' => 'TND Auto',
    'site_logo' => 'assets/images/logoTND.jpg',
    'site_email' => 'info@tndauto.vn',
    'site_hotline' => '1800 XXXX',
    'site_address' => '123 Đường ABC, TP. HCM'
];
foreach($defaults as $key => $val) {
    $conn->query("INSERT IGNORE INTO system_settings (setting_key, setting_value) VALUES ('$key', '$val')");
}

$message = "";

// 2. Xử lý cập nhật cấu hình
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    foreach ($_POST as $key => $value) {
        if ($key == 'site_logo') continue;
        $safe_value = $conn->real_escape_string($value);
        $conn->query("UPDATE system_settings SET setting_value = '$safe_value' WHERE setting_key = '$key'");
    }

    // Xử lý Upload Logo
    if (isset($_FILES['site_logo']) && $_FILES['site_logo']['error'] == 0) {
        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
        $ext = strtolower(pathinfo($_FILES['site_logo']['name'], PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed_exts)) {
            $upload_dir = "../assets/images/uploads/";
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            
            $filename = "logo_site_" . time() . "." . $ext;
            $target_file = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['site_logo']['tmp_name'], $target_file)) {
                // Lưu đường dẫn tương đối để dễ dùng ở cả admin và client
                $db_path = "assets/images/uploads/" . $filename;
                $conn->query("UPDATE system_settings SET setting_value = '$db_path' WHERE setting_key = 'site_logo'");
            }
        } else {
            $message = "<div class='alert' style='background:#fef2f2;color:#b91c1c;'>❌ Định dạng file không hợp lệ!</div>";
        }
    }
    
    if (empty($message)) {
        log_activity("Cập nhật cấu hình hệ thống");
        $message = "<div class='alert success'>✅ Cấu hình hệ thống đã được cập nhật thành công!</div>";
    }
}

// 3. Lấy cấu hình hiện tại
$settings = [];
$result = $conn->query("SELECT setting_key, setting_value FROM system_settings");
while ($row = $result->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Cấu hình hệ thống - Quản trị <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .form-card { background: white; padding: 40px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); max-width: 900px; margin: 0 auto; }
        .alert { padding: 15px; border-radius: 12px; margin-bottom: 25px; text-align: center; font-weight: 700; }
        .success { background: #dcfce7; color: #15803d; }
        .logo-preview { width: 140px; height: auto; border: 1px solid #e2e8f0; border-radius: 12px; padding: 10px; background: #f8fafc; }
        .upload-area { border: 2px dashed #cbd5e1; padding: 25px; border-radius: 15px; text-align: center; cursor: pointer; transition: 0.2s; }
        .upload-area:hover { border-color: #2563eb; background: #f8fafc; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #475569; }
        input { width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px; }
        .btn-submit { background: #2563eb; color: white; border: none; padding: 15px 40px; border-radius: 10px; cursor: pointer; font-weight: 700; }
    </style>
</head>
<body>
<div class="layout">
    <?php include 'sidebar.php'; ?>

    <main class="main">
        <?php include 'topbar.php'; ?>

        <section class="content" style="padding: 30px;">
            <div class="form-card">
                <div class="page-header" style="border-bottom: 1px solid #f1f5f9; margin-bottom: 30px; padding-bottom: 20px;">
                    <h2 style="margin:0;">⚙️ Cấu hình hệ thống</h2>
                    <p style="color: #64748b; font-size: 14px;">Quản lý thông tin cơ bản và nhận diện thương hiệu của Website.</p>
                </div>

                <?= $message ?>

                <form method="POST" enctype="multipart/form-data">
                    <div class="form-grid-2">
                        <div class="form-group" style="margin-bottom: 20px;">
                            <label>Tên website</label>
                            <input type="text" name="site_name" value="<?= htmlspecialchars($settings['site_name'] ?? '') ?>" required>
                        </div>

                        <div class="form-group" style="margin-bottom: 20px;">
                            <label>Email hệ thống (Nhận thông báo)</label>
                            <input type="email" name="site_email" value="<?= htmlspecialchars($settings['site_email'] ?? '') ?>" required>
                        </div>

                        <div class="form-group" style="margin-bottom: 20px;">
                            <label>Hotline CSKH</label>
                            <input type="text" name="site_hotline" value="<?= htmlspecialchars($settings['site_hotline'] ?? '') ?>">
                        </div>

                        <div class="form-group" style="margin-bottom: 20px;">
                            <label>Địa chỉ văn phòng / Showroom</label>
                            <input type="text" name="site_address" value="<?= htmlspecialchars($settings['site_address'] ?? '') ?>">
                        </div>

                        <div class="form-group full">
                            <label>Logo Website</label>
                            <div style="display: flex; align-items: center; gap: 30px;">
                                <?php 
                                $current_logo = get_setting('site_logo', 'assets/images/logoTND.jpg');
                                ?>
                                <img src="<?= BASE_URL . $current_logo ?>" class="logo-preview" id="logo-img">
                                <div class="upload-area" onclick="document.getElementById('logo-input').click()">
                                    <p style="margin: 0; font-weight: 600; color: #2563eb;">📷 Thay đổi Logo</p>
                                    <input type="file" name="site_logo" id="logo-input" hidden accept="image/*" onchange="previewLogo(this)">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-footer" style="margin-top: 40px; border-top: 1px solid #f1f5f9; padding-top: 30px; text-align: center;">
                        <button type="submit" class="btn-submit">💾 Lưu cấu hình</button>
                    </div>
                </form>
            </div>
        </section>
    </main>
</div>

<script>
    function previewLogo(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('logo-img').src = e.target.result;
            }
            reader.readAsDataURL(input.files[0]);
        }
    }
</script>
</body>
</html>
