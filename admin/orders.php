<?php
require_once '../config/db_config.php';
require_once '../auth/auth.php';

require_login();

$user = current_user();
$status_counts = [];
$orders = [];

$stmt = $conn->prepare("SELECT orders.id, orders.total_amount, orders.status, orders.order_date, COUNT(order_items.id) as item_count FROM orders LEFT JOIN order_items ON orders.id = order_items.order_id WHERE orders.user_id = ? GROUP BY orders.id ORDER BY orders.order_date DESC");
if ($stmt) {
    $stmt->bind_param('i', $user['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($result && $row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
    $stmt->close();
}

$statusStmt = $conn->prepare("SELECT status, COUNT(*) as count FROM orders WHERE user_id = ? GROUP BY status");
if ($statusStmt) {
    $statusStmt->bind_param('i', $user['id']);
    $statusStmt->execute();
    $statusResult = $statusStmt->get_result();
    while ($statusResult && $row = $statusResult->fetch_assoc()) {
        $status_counts[$row['status']] = $row['count'];
    }
    $statusStmt->close();
}
?>
<!doctype html>
<html lang="vi">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Đơn hàng của bạn - <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <style>
        .orders-page { padding: 40px 0 60px; font-family: 'Inter', sans-serif; }
        .orders-head { margin-bottom: 24px; }
        .orders-table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 18px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.05); border: 1px solid #eee; }
        .orders-table th, .orders-table td { padding: 14px 16px; text-align: left; border-bottom: 1px solid #eee; }
        .orders-table th { background: #f8fafc; font-weight: 700; color: #475569; }
        .status-badge { display: inline-block; padding: 6px 12px; border-radius: 999px; font-size: 12px; font-weight: 700; }
        .status-pending { background-color: #fef3c7; color: #92400e; }
        .status-confirmed { background-color: #dcfce7; color: #166534; }
        .status-processing { background-color: #e0f2fe; color: #075985; }
        .status-shipped { background-color: #f1f5f9; color: #475569; }
        .status-delivered { background-color: #dcfce7; color: #15803d; }
        .status-cancelled { background-color: #fee2e2; color: #991b1b; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 16px; margin: 20px 0 28px; }
        .stat-card { background: #fff; padding: 22px; border-radius: 16px; text-align: center; border: 1px solid #eee; box-shadow: 0 2px 10px rgba(0,0,0,0.02); }
        .stat-card strong { font-size: 32px; display: block; color: #2563eb; }
        .stat-card small { color: #64748b; font-weight: 600; }
        .orders-empty { background: #fff; border: 1px solid #eee; border-radius: 18px; padding: 40px; text-align: center; }
        .btn-primary { background: #2563eb; color: white; padding: 10px 25px; border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-block; margin-top: 15px; }
    </style>
  </head>
  <body>
    <header class="site-header">
      <div class="container header-inner">
        <a class="logo" href="index.php">
          <img src="../assets/images/Image/logoTND.jpg" alt="TND Auto">
        </a>
        <nav class="main-nav">
          <ul>
            <li><a href="index.php">Trang chủ</a></li>
            <li><a href="cars.php">Danh sách xe</a></li>
            <li><a href="news.php">Tin tức</a></li>
            <li><a href="quote-request.php">Yêu cầu báo giá</a></li>
          </ul>
        </nav>
        <div class="header-actions">
          <?php echo render_auth_links(); ?>
        </div>
      </div>
    </header>

    <main class="container orders-page">
      <section class="orders-head">
        <h1>Đơn hàng của <?php echo htmlspecialchars($user['full_name'] ?: $user['email']); ?></h1>
        <p class="muted">Chỉ hiển thị các đơn hàng thuộc tài khoản đang đăng nhập.</p>
      </section>

      <div class="stats-grid">
        <div class="stat-card">
          <strong><?php echo $status_counts['pending'] ?? 0; ?></strong>
          <small>Chờ xác nhận</small>
        </div>
        <div class="stat-card">
          <strong><?php echo $status_counts['confirmed'] ?? 0; ?></strong>
          <small>Đã xác nhận</small>
        </div>
        <div class="stat-card">
          <strong><?php echo $status_counts['processing'] ?? 0; ?></strong>
          <small>Đang xử lý</small>
        </div>
        <div class="stat-card">
          <strong><?php echo $status_counts['delivered'] ?? 0; ?></strong>
          <small>Đã giao</small>
        </div>
      </div>

      <?php if ($orders): ?>
      <table class="orders-table">
        <thead>
          <tr>
            <th>Mã đơn</th>
            <th>Số lượng</th>
            <th>Tổng tiền</th>
            <th>Trạng thái</th>
            <th>Ngày đặt</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $order): ?>
          <tr>
            <td><strong>#<?php echo $order['id']; ?></strong></td>
            <td><?php echo (int) $order['item_count']; ?> xe</td>
            <td><strong><?php echo number_format($order['total_amount']); ?> VNĐ</strong></td>
            <td>
              <span class="status-badge status-<?php echo htmlspecialchars($order['status']); ?>">
                <?php
                $status_labels = [
                    'pending' => 'Chờ xác nhận',
                    'confirmed' => 'Đã xác nhận',
                    'processing' => 'Đang xử lý',
                    'shipped' => 'Đã gửi',
                    'delivered' => 'Đã giao',
                    'cancelled' => 'Hủy bỏ',
                ];
                echo htmlspecialchars($status_labels[$order['status']] ?? $order['status']);
                ?>
              </span>
            </td>
            <td><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($order['order_date']))); ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
      <div class="orders-empty">
        <div style="font-size: 50px; margin-bottom: 10px;">📦</div>
        <h2>Bạn chưa có đơn hàng nào</h2>
        <p class="muted">Khi có giao dịch, đơn hàng của tài khoản này sẽ hiển thị tại đây.</p>
        <a class="btn-primary" href="cars.php">Khám phá xe ngay</a>
      </div>
      <?php endif; ?>
    </main>
  <?php echo render_floating_social_links(); ?>
  </body>
</html>
