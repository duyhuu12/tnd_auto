<?php
// 1. Cấu hình kết nối
require_once 'admin_bootstrap.php';
$conn->set_charset("utf8mb4");

$message = "";

// 2. XỬ LÝ SAO LƯU (BACKUP)
if (isset($_POST['action']) && $_POST['action'] == 'backup') {
    $tables = array();
    $result = $conn->query("SHOW TABLES");
    while ($row = $result->fetch_row()) {
        $tables[] = $row[0];
    }

    $return = "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\nSTART TRANSACTION;\nSET time_zone = \"+00:00\";\n\n";

    foreach ($tables as $table) {
        $result = $conn->query("SELECT * FROM $table");
        $num_fields = $result->field_count;

        $return .= "DROP TABLE IF EXISTS $table;";
        $row2 = $conn->query("SHOW CREATE TABLE $table")->fetch_row();
        $return .= "\n\n" . $row2[1] . ";\n\n";

        while ($row = $result->fetch_row()) {
            $return .= "INSERT INTO $table VALUES(";
            for ($j = 0; $j < $num_fields; $j++) {
                $row[$j] = addslashes($row[$j]);
                $row[$j] = str_replace("\n", "\\n", $row[$j]);
                if (isset($row[$j])) { $return .= '"' . $row[$j] . '"'; } else { $return .= '""'; }
                if ($j < ($num_fields - 1)) { $return .= ','; }
            }
            $return .= ");\n";
        }
        $return .= "\n\n\n";
    }

    $backup_file = 'backups/db-backup-' . time() . '.sql';
    if (!is_dir('backups')) mkdir('backups', 0777, true);
    file_put_contents($backup_file, $return);

    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename=' . basename($backup_file));
    readfile($backup_file);
    exit;
}

// 3. XỬ LÝ PHỤC HỒI (RESTORE)
if (isset($_POST['action']) && $_POST['action'] == 'restore') {
    if ($_FILES['backup_file']['name']) {
        $filename = $_FILES['backup_file']['tmp_name'];
        $op_data = '';
        $lines = file($filename);
        foreach ($lines as $line) {
            if (substr($line, 0, 2) == '--' || $line == '') continue;
            $op_data .= $line;
            if (substr(trim($line), -1, 1) == ';') {
                $conn->query($op_data);
                $op_data = '';
            }
        }
        $message = "<div class='alert success'>✅ Hệ thống đã được khôi phục trạng thái thành công!</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Sao lưu & Phục hồi - Quản trị <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .form-card { background: white; padding: 40px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); max-width: 900px; margin: 0 auto; }
        .backup-section { 
            background: #f8fafc; 
            border: 2px dashed #e2e8f0; 
            padding: 30px; 
            border-radius: 15px; 
            margin-bottom: 25px; 
            transition: 0.3s;
        }
        .backup-section:hover { border-color: #2563eb; background: #fff; }
        .btn-backup { background: #2563eb; color: white; border: none; padding: 12px 30px; border-radius: 10px; cursor: pointer; font-weight: 700; width: 100%; }
        .btn-restore { background: #ef4444; color: white; border: none; padding: 12px 30px; border-radius: 10px; cursor: pointer; font-weight: 700; width: 100%; }
        .alert { padding: 15px; border-radius: 12px; margin-bottom: 25px; text-align: center; font-weight: 700; }
        .success { background: #dcfce7; color: #15803d; }
    </style>
</head>
<body>
<div class="layout">
    <?php include 'sidebar.php'; ?>

    <main class="main">
        <?php include 'topbar.php'; ?>

        <section class="content" style="padding: 30px;">
            <div class="form-card">
                <div class="page-header" style="margin-bottom: 30px; border-bottom: 1px solid #f1f5f9; padding-bottom: 20px;">
                    <h2 style="margin: 0;">💾 Sao lưu & Phục hồi hệ thống</h2>
                    <p style="color: #64748b;">Quản lý an toàn dữ liệu và các bản sao lưu cơ sở dữ liệu.</p>
                </div>

                <?= $message ?>

                <div class="backup-section">
                    <h3 style="margin-bottom: 10px;">📥 Sao lưu dữ liệu</h3>
                    <p style="font-size: 14px; color: #64748b; margin-bottom: 20px;">Tải xuống bản sao lưu toàn bộ Database bao gồm Xe, Đơn hàng, và Khách hàng hiện tại.</p>
                    <form method="POST">
                        <input type="hidden" name="action" value="backup">
                        <button type="submit" class="btn-backup">Tạo & Tải bản sao lưu (.sql)</button>
                    </form>
                </div>

                <div class="backup-section">
                    <h3 style="margin-bottom: 10px;">📤 Phục hồi dữ liệu</h3>
                    <p style="font-size: 14px; color: #ef4444; margin-bottom: 20px;"><strong>Cảnh báo:</strong> Việc khôi phục sẽ ghi đè toàn bộ dữ liệu hiện tại bằng dữ liệu từ file backup của bạn.</p>
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="restore">
                        <input type="file" name="backup_file" accept=".sql" required style="margin-bottom: 20px; display: block; width: 100%; padding: 10px; background: #fff; border-radius: 8px;">
                        <button type="submit" class="btn-restore" onclick="return confirm('Bạn có chắc chắn muốn khôi phục? Dữ liệu hiện tại sẽ bị xóa hoàn toàn và thay thế!')">Bắt đầu khôi phục</button>
                    </form>
                </div>
            </div>
        </section>
    </main>
</div>
</body>
</html>
