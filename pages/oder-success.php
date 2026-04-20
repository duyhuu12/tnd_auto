<?php
require_once '../config/db_config.php';
require_once '../auth/auth.php';
require_once '../includes/helpers.php';

require_login();

$currentUser = current_user();
$orderId = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;
$order = null;

if ($orderId > 0) {
    $stmt = $conn->prepare("
        SELECT
            orders.id,
            orders.total_amount,
            orders.status,
            orders.order_date,
            orders.shipping_address,
            orders.payment_method,
            orders.notes,
            cars.brand,
            cars.model,
            order_items.quantity,
            order_items.price
        FROM orders
        LEFT JOIN order_items ON orders.id = order_items.order_id
        LEFT JOIN cars ON order_items.car_id = cars.id
        WHERE orders.id = ? AND orders.user_id = ?
        LIMIT 1
    ");

    if ($stmt) {
        $stmt->bind_param('ii', $orderId, $currentUser['id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $order = $result ? $result->fetch_assoc() : null;
        $stmt->close();
    }
}

$paymentLabels = [
    'bank_transfer' => 'Chuyển khoản đặt cọc',
    'cash' => 'Thanh toán tại showroom',
    'installment' => 'Trả góp'
];
?>
<!doctype html>
<html lang="vi">
    <title>Đặt hàng thành công - <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <?php include '../includes/head.php'; ?>
    <style>
      .success-page { padding: 60px 0; }
      .success-card { max-width: 760px; margin: 0 auto; background: #fff; border: 1px solid var(--border); border-radius: 20px; box-shadow: var(--shadow-lg); padding: 36px; }
      .success-card h1 { margin-bottom: 12px; text-align: center; }
      .success-card p { margin-bottom: 18px; color: var(--muted); text-align: center; }
      .success-grid { display: grid; gap: 14px; margin: 24px 0; }
      .success-line { display: flex; justify-content: space-between; gap: 16px; padding: 14px 0; border-bottom: 1px solid var(--border); }
      .success-actions { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; margin-top: 22px; }
      .empty-note { text-align: center; }
    </style>
  </head>
  <body>
    <?php include '../includes/header.php'; ?>

    <main class="container success-page">
      <div class="success-card">
        <?php if ($order): ?>
        <h1 style="color:var(--primary);">Đơn hàng đã được tạo thành công</h1>
        <p>Tài khoản <?php echo htmlspecialchars($currentUser['full_name'] ?: $currentUser['email']); ?> vừa tạo đơn hàng #<?php echo $order['id']; ?>.</p>

        <div class="success-grid">
          <div class="success-line">
            <span>Xe</span>
            <strong><?php echo htmlspecialchars(trim(($order['brand'] ?? '') . ' ' . ($order['model'] ?? ''))); ?></strong>
          </div>
          <div class="success-line">
            <span>Số lượng</span>
            <strong><?php echo (int) ($order['quantity'] ?? 0); ?></strong>
          </div>
          <div class="success-line">
            <span>Tổng tiền</span>
            <strong><?php echo format_price($order['total_amount']); ?></strong>
          </div>
          <div class="success-line">
            <span>Thanh toán</span>
            <strong><?php echo htmlspecialchars($paymentLabels[$order['payment_method']] ?? $order['payment_method']); ?></strong>
          </div>
          <div class="success-line">
            <span>Địa chỉ giao hàng</span>
            <strong><?php echo htmlspecialchars($order['shipping_address'] ?? ''); ?></strong>
          </div>
          <div class="success-line">
            <span>Thời gian tạo</span>
            <strong><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($order['order_date']))); ?></strong>
          </div>
        </div>
        <?php else: ?>
        <h1>Không tìm thấy đơn hàng</h1>
        <p class="empty-note">Đơn hàng này không tồn tại hoặc không thuộc tài khoản đang đăng nhập.</p>
        <?php endif; ?>

        <div class="success-actions">
          <a class="btn btn-primary" href="orders.php">Xem đơn hàng</a>
          <a class="btn btn-outline" href="cars.php">Tiếp tục xem xe</a>
        </div>
      </div>
    </main>
    <?php include '../includes/footer.php'; ?>
  </body>
</html>
