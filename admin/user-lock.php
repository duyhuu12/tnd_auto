<?php
require_once 'admin_bootstrap.php';
$conn->set_charset("utf8mb4");

$statusSelect = admin_column_exists($conn, 'users', 'status') ? 'status' : "'active' AS status";
$sql = "SELECT id, full_name, $statusSelect FROM users ORDER BY id DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Khóa / Mở khóa tài khoản - Quản trị <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .user-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px; margin-top: 25px; }
        .user-card { background: white; padding: 30px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); text-align: center; border: 1px solid #f1f5f9; transition: 0.3s; }
        .user-card:hover { transform: translateY(-5px); box-shadow: 0 15px 35px rgba(0,0,0,0.08); }
        .user-card h3 { margin-bottom: 8px; color: #1e293b; font-size: 18px; }
        .status-pill { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; margin-bottom: 20px; }
        .pill-active { background: #dcfce7; color: #15803d; }
        .pill-locked { background: #fee2e2; color: #b91c1c; }
        .btn-toggle { width: 100%; padding: 12px; border: none; border-radius: 10px; cursor: pointer; color: white; font-weight: 600; transition: 0.2s; }
        .btn-lock { background: #f59e0b; }
        .btn-unlock { background: #10b981; }
        .btn-toggle:hover { opacity: 0.9; transform: scale(1.02); }
    </style>
</head>
<body>
<div class="layout">
    <?php include 'sidebar.php'; ?>

    <main class="main">
        <?php include 'topbar.php'; ?>

        <section class="content" style="padding: 30px;">
            <div class="page-header">
                <h2>🔒 Quản lý trạng thái tài khoản</h2>
                <p style="color: #64748b;">Khóa hoặc mở khóa tài khoản người dùng ngay lập tức.</p>
            </div>

            <div class="user-grid">
                <?php if ($result->num_rows > 0): ?>
                    <?php while($u = $result->fetch_assoc()): ?>
                        <?php 
                            $isActive = ($u['status'] == 'active' || $u['status'] == 'Hoạt động');
                        ?>
                        <div class="user-card">
                            <h3><?= htmlspecialchars($u['full_name']) ?></h3>
                            <div class="status-pill <?= $isActive ? 'pill-active' : 'pill-locked' ?>">
                                <?= $isActive ? "●  Đang hoạt động" : "●  Đã bị khóa" ?>
                            </div>
                            
                            <form action="../handlers/toggle-status-handler.php" method="POST">
                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                <input type="hidden" name="current_status" value="<?= $u['status'] ?>">
                                <input type="hidden" name="return_to" value="user-lock.php">
                                <button type="submit" class="btn-toggle <?= $isActive ? 'btn-lock' : 'btn-unlock' ?>">
                                    <?= $isActive ? "Khóa tài khoản này" : "Mở khóa tài khoản" ?>
                                </button>
                            </form>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div style="grid-column: span 3; text-align: center; padding: 50px; color: #94a3b8;">
                        Không có người dùng nào trong hệ thống.
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>
</div>
</body>
</html>
