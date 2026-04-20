<?php
// 1. KẾT NỐI DATABASE
require_once 'admin_bootstrap.php';
if ($conn->connect_error) die("Kết nối thất bại: " . $conn->connect_error);
$conn->set_charset("utf8mb4");

// 2. XỬ LÝ TÌM KIẾM
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$whereClause = "";
if ($search != '') {
    $whereClause = " WHERE full_name LIKE '%$search%' OR email LIKE '%$search%' OR phone LIKE '%$search%'";
}

// 3. TRUY VẤN DANH SÁCH NGƯỜI DÙNG
$statusSelect = admin_column_exists($conn, 'users', 'status') ? 'status' : "'active' AS status";
$sql = "SELECT id, username, full_name, email, phone, role, $statusSelect FROM users $whereClause ORDER BY id DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý người dùng - Quản trị <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .status-active { background: #dcfce7; color: #15803d; }
        .status-locked { background: #fee2e2; color: #b91c1c; }
        .search-box { display: flex; gap: 10px; }
        .search-box input { padding: 10px 15px; border: 1px solid #d1d5db; border-radius: 8px; width: 300px; }
        .search-box button { padding: 10px 20px; background: #2563eb; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; }
        .btn-icon { width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; border: none; cursor: pointer; color: white; transition: 0.2s; }
        .btn-edit { background: #f1f5f9; color: #475569; }
        .btn-edit:hover { background: #e2e8f0; }
    </style>
</head>
<body>
    <div class="layout">
        <?php include 'sidebar.php'; ?>

        <main class="main">
            <?php include 'topbar.php'; ?>

            <section class="content" style="padding: 30px;">
                <div class="page-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                    <div>
                        <h2 style="margin: 0;">👥 Danh sách người dùng</h2>
                        <p style="color: #64748b;">Quản lý và thiết lập quyền truy cập cho khách hàng.</p>
                    </div>
                    
                    <form method="GET" class="search-box">
                        <input type="text" name="search" placeholder="Tên, Email hoặc SĐT..." value="<?= htmlspecialchars($search) ?>">
                        <button type="submit">Tìm kiếm</button>
                    </form>
                </div>

                <?php if(isset($_GET['msg']) && $_GET['msg'] == 'delete_success'): ?>
                    <div style="background: #dcfce7; color: #15803d; padding: 12px; margin-bottom: 20px; border-radius: 8px; font-weight: 600;">
                        ✅ Đã xóa người dùng thành công!
                    </div>
                <?php endif; ?>

                <div class="form-card" style="padding: 0; overflow: hidden;">
                    <table class="table" style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="text-align: left; background: #f8fafc; border-bottom: 2px solid #f1f5f9;">
                                <th style="padding: 15px;">ID</th>
                                <th>Họ Tên</th>
                                <th>Liên hệ</th>
                                <th>Vai trò</th>
                                <th>Trạng thái</th>
                                <th>Hành động</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php while($user = $result->fetch_assoc()): ?>
                                    <tr style="border-bottom: 1px solid #f8fafc;">
                                        <td style="padding: 15px;">#<?= $user['id'] ?></td>
                                        <td>
                                            <div style="display: flex; align-items: center;">
                                                <div>
                                                    <strong><?= htmlspecialchars($user['full_name']) ?></strong><br>
                                                    <small style="color: #94a3b8;"><?= htmlspecialchars($user['username']) ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div style="font-size: 13px;">
                                                <span>📧 <?= htmlspecialchars($user['email']) ?></span><br>
                                                <span>📞 <?= htmlspecialchars($user['phone']) ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <span style="font-size: 12px; font-weight: 600; color: #64748b; background: #f1f5f9; padding: 4px 10px; border-radius: 6px;">
                                                <?= strtoupper($user['role']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if($user['status'] == 'active' || $user['status'] == 'Hoạt động'): ?>
                                                <span class="status-badge status-active">Hoạt động</span>
                                            <?php else: ?>
                                                <span class="status-badge status-locked">Đã khóa</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div style="display: flex; gap: 5px;">
                                                <button onclick="location.href='user-edit.php?id=<?= $user['id'] ?>'" class="btn-icon btn-edit" title="Chỉnh sửa">✏️</button>

                                                <?php 
                                                    $isActive = ($user['status'] == 'active' || $user['status'] == 'Hoạt động');
                                                    $btnColor = $isActive ? '#f59e0b' : '#10b981';
                                                    $btnIcon = $isActive ? '🔒' : '🔓';
                                                    $btnTitle = $isActive ? 'Khóa tài khoản' : 'Mở khóa';
                                                ?>
                                                <button onclick="toggleLock(<?= $user['id'] ?>, '<?= $user['status'] ?>')" 
                                                        class="btn-icon"
                                                        title="<?= $btnTitle ?>" 
                                                        style="background:<?= $btnColor ?>;">
                                                    <?= $btnIcon ?>
                                                </button>

                                                <button onclick="deleteUser(<?= $user['id'] ?>)" class="btn-icon" title="Xóa" 
                                                        style="background:#ef4444;">
                                                    🗑️
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 40px; color: #94a3b8;">Không tìm thấy người dùng nào.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

    <script>
    function deleteUser(id) {
        if(confirm('Bạn có chắc chắn muốn xóa người dùng này?')) {
            window.location.href = '../handlers/delete-user-handler.php?id=' + id;
        }
    }
    function toggleLock(id, currentStatus) {
    const action = (currentStatus === 'active' || currentStatus === 'Hoạt động') ? 'KHÓA' : 'MỞ KHÓA';
    if(confirm(`Bạn có chắc chắn muốn ${action} người dùng này?`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '../handlers/toggle-status-handler.php';

        const idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'user_id';
        idInput.value = id;

        const statusInput = document.createElement('input');
        statusInput.type = 'hidden';
        statusInput.name = 'current_status';
        statusInput.value = currentStatus;

        const returnInput = document.createElement('input');
        returnInput.type = 'hidden';
        returnInput.name = 'return_to';
        returnInput.value = 'user-list.php';

        form.appendChild(idInput);
        form.appendChild(statusInput);
        form.appendChild(returnInput);
        document.body.appendChild(form);
        form.submit();
    }
}
    </script>
</body>
</html>
