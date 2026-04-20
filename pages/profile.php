<?php
require_once '../config/db_config.php';
require_once '../auth/auth.php';
require_once '../includes/helpers.php';

require_login();

$user = current_user();
$orderSummary = [
    'total_orders' => 0,
    'pending_orders' => 0
];
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    
    $updateStmt = $conn->prepare("UPDATE users SET full_name = ?, phone = ?, address = ? WHERE id = ?");
    if ($updateStmt) {
        $updateStmt->bind_param('sssi', $full_name, $phone, $address, $user['id']);
        if ($updateStmt->execute()) {
            $success_message = "Cập nhật thông tin thành công!";
            $user['full_name'] = $full_name;
            $user['phone'] = $phone;
            $user['address'] = $address;
            
            // Optional: update session if stored in session (usually current_user fetches from DB or Session, keep in sync)
            if (isset($_SESSION['user'])) {
                $_SESSION['user']['full_name'] = $full_name;
                $_SESSION['user']['phone'] = $phone;
                $_SESSION['user']['address'] = $address;
            }
        } else {
            $error_message = "Lỗi hệ thống: Không thể cập nhật thông tin.";
        }
        $updateStmt->close();
    }
}

// Get order summary
$summaryStmt = $conn->prepare("SELECT COUNT(*) as total_orders, SUM(CASE WHEN status IN ('pending', 'confirmed', 'processing') THEN 1 ELSE 0 END) as pending_orders FROM orders WHERE user_id = ?");
if ($summaryStmt) {
    $summaryStmt->bind_param('i', $user['id']);
    $summaryStmt->execute();
    $summaryResult = $summaryStmt->get_result();
    if ($summaryResult) {
        $orderSummary = $summaryResult->fetch_assoc() ?: $orderSummary;
    }
    $summaryStmt->close();
}
?>
<!doctype html>
<html lang="vi">
  <head>
    <title>Hồ sơ tài khoản - <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <?php include '../includes/head.php'; ?>
    <style>
      .profile-page { padding: 42px 0 60px; }
      .profile-wrap { display: grid; grid-template-columns: minmax(0, 1.2fr) minmax(280px, 360px); gap: 24px; }
      .profile-card, .profile-side { background: #fff; border: 1px solid var(--border); border-radius: 18px; box-shadow: var(--shadow-md); }
      .profile-card { padding: 28px; }
      .profile-side { padding: 24px; height: fit-content; }
      .profile-title { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 24px; }
      .profile-title h1 { font-size: 30px; margin-bottom: 6px; }
      .profile-chip { display: inline-flex; padding: 8px 12px; border-radius: 999px; background: var(--primary-light); color: var(--primary); font-weight: 700; font-size: 13px; }
      .profile-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; margin-bottom: 24px; }
      .form-group label { display: block; font-weight: 600; color: #334155; margin-bottom: 8px; font-size: 14px; }
      .form-input { width: 100%; border: 1px solid #cbd5e1; border-radius: 10px; padding: 12px 14px; font-size: 15px; transition: all 0.2s; background: #fff; }
      .form-input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(11, 99, 246, 0.1); outline: none; }
      .form-input[readonly] { background: #f8fafc; cursor: not-allowed; color: #64748b; }
      .profile-actions { display: flex; gap: 12px; flex-wrap: wrap; margin-top: 10px; border-top: 1px solid #f1f5f9; padding-top: 24px; }
      .profile-actions .btn { min-width: 150px; text-align: center; justify-content: center; }
      .side-stat { padding: 16px 0; border-bottom: 1px solid var(--border); }
      .side-stat:last-child { border-bottom: 0; }
      .side-stat strong { display: block; font-size: 28px; color: var(--primary); font-weight: 800; }
      .side-stat span { color: var(--muted); font-size: 14px; }
      @media (max-width: 900px) { .profile-wrap { grid-template-columns: 1fr; } }
      @media (max-width: 640px) { .profile-grid { grid-template-columns: 1fr; } .profile-title { flex-direction: column; align-items: flex-start; } .form-group.full-width { grid-column: span 1 !important; } }
    </style>
  </head>
  <body>
    <?php include '../includes/header.php'; ?>

    <main class="container profile-page">
      <div class="profile-wrap">
        <section class="profile-card">
          <div class="profile-title">
            <div>
              <h1><?php echo htmlspecialchars($user['full_name'] ?: 'Tài khoản của bạn'); ?></h1>
              <p class="muted">Cập nhật thông tin cá nhân của bạn bên dưới.</p>
            </div>
            <span class="profile-chip"><?php echo htmlspecialchars($user['role'] ?? 'user'); ?></span>
          </div>
          
          <?php if ($success_message): ?>
            <div class="alert alert-success" style="padding: 16px; background: #ecfdf5; border: 1px solid #a7f3d0; border-left: 4px solid #10b981; border-radius: 8px; color: #047857; margin-bottom: 24px; font-weight: 500;">
              <?php echo htmlspecialchars($success_message); ?>
            </div>
          <?php endif; ?>
          
          <?php if ($error_message): ?>
            <div class="alert alert-error" style="padding: 16px; background: #fef2f2; border: 1px solid #fecaca; border-left: 4px solid #ef4444; border-radius: 8px; color: #b91c1c; margin-bottom: 24px; font-weight: 500;">
              <?php echo htmlspecialchars($error_message); ?>
            </div>
          <?php endif; ?>

          <form method="POST" action="">
              <div class="profile-grid">
                <div class="form-group">
                  <label>Tên đăng nhập</label>
                  <input type="text" class="form-input" value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>" readonly title="Không thể thay đổi Username">
                </div>
                <div class="form-group">
                  <label>Địa chỉ Email</label>
                  <input type="text" class="form-input" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" readonly title="Liên hệ quản trị viên để thay đổi Email">
                </div>
                <div class="form-group">
                  <label>Họ và tên <span style="color: #ef4444;">*</span></label>
                  <input type="text" name="full_name" class="form-input" value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" required placeholder="Nhập họ và tên đầy đủ">
                </div>
                <div class="form-group">
                  <label>Số điện thoại</label>
                  <input type="tel" name="phone" class="form-input" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="Nhập số điện thoại của bạn">
                </div>
                <div class="form-group full-width" style="grid-column: span 2;">
                  <label>Địa chỉ liên hệ</label>
                  <input type="text" name="address" class="form-input" value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>" placeholder="Nhập địa chỉ của bạn để tiện giao dịch">
                </div>
              </div>

              <div style="text-align: right; margin-bottom: 24px;">
                  <button type="submit" class="btn btn-primary" style="padding: 14px 28px; font-weight: 600; border-radius: 10px; box-shadow: 0 4px 12px rgba(11, 99, 246, 0.25);">Lưu Cập Nhật</button>
              </div>
          </form>

          <div class="profile-actions">
            <?php if (is_admin()): ?>
            <a class="btn" href="admin/admin.php" style="background: #475569; color: #fff; border: none; box-shadow: 0 2px 8px rgba(71,85,105,0.18);">Trang quản trị</a>
            <?php endif; ?>
            <a class="btn" href="index.php" style="background: #64748b; color: #fff; border: none; box-shadow: 0 2px 8px rgba(100,116,139,0.18);">← Quay lại trang chủ</a>
            <a class="btn" href="auth/change-password.php" style="background: #0ea5e9; color: #fff; border: none; box-shadow: 0 2px 8px rgba(14, 165, 233, 0.25);">🔑 Đổi mật khẩu</a>
            <a class="btn" href="auth/logout.php" style="background: linear-gradient(135deg, #ef4444, #dc2626); color: #fff; border: none; box-shadow: 0 2px 8px rgba(239,68,68,0.25);" onclick="return confirm('Bạn có chắc muốn đăng xuất?')">Đăng xuất</a>
          </div>
        </section>

        <aside class="profile-side">
          <div class="side-stat">
            <strong><?php echo (int) ($orderSummary['total_orders'] ?? 0); ?></strong>
            <span>Tổng đơn hàng đã tạo</span>
          </div>
          <div class="side-stat">
            <strong><?php echo (int) ($orderSummary['pending_orders'] ?? 0); ?></strong>
            <span>Đơn hàng đang xử lý</span>
          </div>
          <div class="side-stat">
            <strong><?php echo htmlspecialchars(date('d/m/Y', strtotime($user['created_at'] ?? 'now'))); ?></strong>
            <span>Ngày tham gia</span>
          </div>
        </aside>
      </div>
    </main>
    <?php include '../includes/footer.php'; ?>
  </body>
</html>
