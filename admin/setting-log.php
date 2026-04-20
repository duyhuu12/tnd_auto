<?php
// 1. Kết nối Database
require_once 'admin_bootstrap.php';
$conn->set_charset("utf8mb4");

// 2. Logic Lọc (Nếu cần tìm kiếm theo người dùng hoặc hành động)
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$where = "";
if ($search) {
    $where = "WHERE username LIKE '%$search%' OR action LIKE '%$search%'";
}

// 3. Truy vấn nhật ký (Mới nhất hiện trên đầu)
$sql = "SELECT * FROM activity_logs $where ORDER BY created_at DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Nhật ký hệ thống - Quản trị <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .badge-action { padding: 5px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; }
        .bg-login { background: #e0f2fe; color: #0369a1; }
        .bg-delete { background: #fee2e2; color: #b91c1c; }
        .bg-update { background: #fef3c7; color: #b45309; }
        
        .filter-bar { margin-bottom: 25px; display: flex; gap: 10px; }
        .filter-bar input { padding: 10px 15px; border: 1px solid #d1d5db; border-radius: 8px; width: 350px; }
        .btn-search { background: #2563eb; color: white; border: none; padding: 10px 25px; border-radius: 8px; cursor: pointer; font-weight: 600; }
    </style>
</head>
<body>
<div class="layout">
    <?php include 'sidebar.php'; ?>

    <main class="main">
        <?php include 'topbar.php'; ?>

        <section class="content" style="padding: 30px;">
            <div class="form-card">
                <div class="page-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; border-bottom: 1px solid #f1f5f9; padding-bottom: 20px;">
                    <div>
                        <h2 style="margin: 0;">📜 Nhật ký hoạt động</h2>
                        <p style="color: #64748b; margin-top: 5px;">Theo dõi mọi thao tác thay đổi và bảo mật trên hệ thống.</p>
                    </div>
                    <form class="filter-bar" method="GET">
                        <input type="text" name="search" placeholder="Tìm người dùng hoặc hành động..." value="<?= htmlspecialchars($search) ?>">
                        <button type="submit" class="btn-search">Tìm kiếm</button>
                    </form>
                </div>

                <div class="table-wrap" style="overflow-x: auto;">
                    <table class="table" style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="text-align: left; background: #f8fafc; border-bottom: 2px solid #f1f5f9;">
                                <th style="padding: 15px;">Thời gian</th>
                                <th>Người quản trị</th>
                                <th>Hành động</th>
                                <th>Địa chỉ IP</th>
                                <th>Thiết bị</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result && $result->num_rows > 0): ?>
                                <?php while($row = $result->fetch_assoc()): ?>
                                <tr style="border-bottom: 1px solid #f8fafc;">
                                    <td style="padding: 15px; font-size: 14px; color: #64748b;">
                                        <?= date('d/m/Y H:i:s', strtotime($row['created_at'])) ?>
                                    </td>
                                    <td>
                                        <strong style="color: #1e293b;"><?= htmlspecialchars($row['username']) ?></strong>
                                    </td>
                                    <td>
                                        <?php 
                                            $class = "";
                                            $act = $row['action'];
                                            if(strpos($act, 'Đăng nhập') !== false) $class = "bg-login";
                                            if(strpos($act, 'Xóa') !== false) $class = "bg-delete";
                                            if(strpos($act, 'Cập nhật') !== false || strpos($act, 'Sửa') !== false) $class = "bg-update";
                                        ?>
                                        <span class="badge-action <?= $class ?>">
                                            <?= htmlspecialchars($act) ?>
                                        </span>
                                    </td>
                                    <td style="font-family: monospace; color: #64748b; font-size: 13px;">
                                        <?php 
                                            $disp_ip = $row['ip_address'];
                                            if ($disp_ip === '::1') {
                                                echo '127.0.0.1 (Localhost)';
                                            } else {
                                                echo htmlspecialchars($disp_ip);
                                            }
                                        ?>
                                    </td>
                                    <td style="font-size: 11px; color: #94a3b8; max-width: 250px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        <?= htmlspecialchars($row['user_agent']) ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 40px; color: #94a3b8;">Không có nhật ký hoạt động nào được ghi lại.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
</div>
</body>
</html>
