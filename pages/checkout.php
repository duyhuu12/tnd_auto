<?php
require_once '../config/db_config.php';
require_once '../auth/auth.php';
require_once '../includes/helpers.php';

require_login();

$currentUser = current_user();
$car = null;
$carId = isset($_GET['car_id']) ? (int) $_GET['car_id'] : (int) ($_POST['car_id'] ?? 0);
$error = '';
$quantity = max(1, (int) ($_POST['quantity'] ?? 1));
$shippingAddress = trim($_POST['shipping_address'] ?? ($currentUser['address'] ?? ''));
$paymentMethod = trim($_POST['payment_method'] ?? 'cash');
$notes = trim($_POST['notes'] ?? '');

if ($carId > 0) {
    $stmt = $conn->prepare("SELECT id, brand, model, price, image, stock_quantity FROM cars WHERE id = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('i', $carId);
        $stmt->execute();
        $result = $stmt->get_result();
        $car = $result ? $result->fetch_assoc() : null;
        $stmt->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$car) {
        $error = 'Không tìm thấy xe để đặt hàng.';
    } elseif ($shippingAddress === '') {
        $error = 'Vui lòng nhập địa chỉ giao hàng.';
    } elseif (!in_array($paymentMethod, ['bank_transfer', 'cash', 'installment'], true)) {
        $error = 'Phương thức thanh toán không hợp lệ.';
    } elseif ($quantity < 1) {
        $error = 'Số lượng đặt hàng không hợp lệ.';
    } elseif ((int) $car['stock_quantity'] < $quantity) {
        $error = 'Số lượng xe còn lại không đủ để đặt hàng.';
    } else {
        $totalAmount = (float) $car['price'] * $quantity;

        $conn->begin_transaction();

        try {
            $insertOrder = $conn->prepare("INSERT INTO orders (user_id, total_amount, status, shipping_address, payment_method, notes) VALUES (?, ?, 'pending', ?, ?, ?)");
            if (!$insertOrder) {
                throw new Exception('Không thể lưu đơn hàng.');
            }

            $insertOrder->bind_param(
                'idsss',
                $currentUser['id'],
                $totalAmount,
                $shippingAddress,
                $paymentMethod,
                $notes
            );

            if (!$insertOrder->execute()) {
                throw new Exception('Không thể lưu đơn hàng.');
            }

            $orderId = (int) $conn->insert_id;
            $insertOrder->close();

            $insertItem = $conn->prepare("INSERT INTO order_items (order_id, car_id, quantity, price) VALUES (?, ?, ?, ?)");
            if (!$insertItem) {
                throw new Exception('Không thể lưu chi tiết đơn hàng.');
            }

            $unitPrice = (float) $car['price'];
            $insertItem->bind_param('iiid', $orderId, $car['id'], $quantity, $unitPrice);

            if (!$insertItem->execute()) {
                throw new Exception('Không thể lưu sản phẩm trong đơn hàng.');
            }

            $insertItem->close();

            $updateStock = $conn->prepare("UPDATE cars SET stock_quantity = stock_quantity - ? WHERE id = ? AND stock_quantity >= ?");
            if (!$updateStock) {
                throw new Exception('Không thể cập nhật tồn kho.');
            }

            $updateStock->bind_param('iii', $quantity, $car['id'], $quantity);

            if (!$updateStock->execute() || $updateStock->affected_rows !== 1) {
                throw new Exception('Tồn kho đã thay đổi. Vui lòng thử lại.');
            }

            $updateStock->close();

            $conn->commit();

            header('Location: oder-success.php?order_id=' . $orderId);
            exit;
        } catch (Throwable $exception) {
            $conn->rollback();
            $error = $exception->getMessage();
        }
    }
}

$paymentLabels = [
    'bank_transfer' => 'Chuyển khoản',
    'cash' => 'Thanh toán tại showroom',
    'installment' => 'Trả góp'
];
?>
<!doctype html>
<html lang="vi">
  <head>
    <title>Thanh toán - <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <?php include '../includes/head.php'; ?>
    <style>
      .checkout-page { padding: 40px 0 60px; }
      .checkout-grid { display: grid; grid-template-columns: 1.1fr 0.9fr; gap: 24px; align-items: start; }
      .checkout-form, .checkout-summary { background: #fff; border: 1px solid var(--border); border-radius: 18px; box-shadow: var(--shadow-md); padding: 28px; }
      .checkout-form form { display: grid; gap: 18px; }
      .checkout-form h2, .checkout-summary h2 { margin-bottom: 16px; }
      .field label { display: block; margin-bottom: 8px; font-weight: 700; }
      .field input, .field select, .field textarea { width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 12px; font: inherit; }
      .field textarea { min-height: 120px; resize: vertical; }
      .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
      .summary-card { background: #f8fbff; border: 1px solid #e4eefc; border-radius: 14px; padding: 18px; }
      .summary-card img { width: 100%; max-height: 220px; object-fit: cover; border-radius: 12px; margin-bottom: 16px; }
      .summary-line { display: flex; justify-content: space-between; gap: 12px; padding: 10px 0; border-bottom: 1px solid #e4eefc; }
      .summary-line:last-child { border-bottom: 0; }
      .summary-total { font-size: 20px; font-weight: 800; color: var(--primary); }
      .alert-box { padding: 14px 16px; border-radius: 12px; margin-bottom: 18px; }
      .alert-error { background: #fff1f2; color: #be123c; border: 1px solid #fecdd3; }
      .empty-state { background: #fff; border: 1px solid var(--border); border-radius: 18px; padding: 28px; text-align: center; box-shadow: var(--shadow-md); }
      @media (max-width: 900px) { .checkout-grid, .form-row { grid-template-columns: 1fr; } }
    </style>
  </head>
  <body>
    <?php include '../includes/header.php'; ?>

    <main class="container checkout-page">
      <section class="page-head">
        <h1>Thông tin đặt hàng</h1>
        <p class="muted">Tài khoản đang đăng nhập sẽ được gắn trực tiếp vào đơn hàng sau khi bạn xác nhận.</p>
      </section>

      <?php if (!$car): ?>
      <div class="empty-state">
        <h2>Bạn chưa chọn xe nào</h2>
        <p class="muted">Hãy quay lại danh sách xe và chọn mẫu xe cần đặt.</p>
        <a class="btn btn-primary" href="cars.php">Xem danh sách xe</a>
      </div>
      <?php else: ?>
      <div class="checkout-grid">
        <section class="checkout-form">
          <h2>Xác nhận đơn hàng</h2>

          <?php if ($error !== ''): ?>
          <div class="alert-box alert-error"><?php echo htmlspecialchars($error); ?></div>
          <?php endif; ?>

          <form method="POST">
            <input type="hidden" name="car_id" value="<?php echo $car['id']; ?>">

            <div class="form-row">
              <div class="field">
                <label>Khách hàng</label>
                <input type="text" value="<?php echo htmlspecialchars($currentUser['full_name'] ?? ''); ?>" disabled>
              </div>
              <div class="field">
                <label>Email</label>
                <input type="text" value="<?php echo htmlspecialchars($currentUser['email'] ?? ''); ?>" disabled>
              </div>
            </div>

            <div class="form-row">
              <div class="field">
                <label for="quantity">Số lượng</label>
                <input type="number" id="quantity" name="quantity" min="1" max="<?php echo (int) $car['stock_quantity']; ?>" value="<?php echo $quantity; ?>" required>
              </div>
              <div class="field">
                <label for="payment_method">Thanh toán</label>
                <select id="payment_method" name="payment_method" required>
                  <?php foreach ($paymentLabels as $value => $label): ?>
                  <option value="<?php echo $value; ?>"<?php echo $paymentMethod === $value ? ' selected' : ''; ?>>
                    <?php echo htmlspecialchars($label); ?>
                  </option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div class="field">
              <label for="shipping_address">Địa chỉ giao hàng</label>
              <textarea id="shipping_address" name="shipping_address" required><?php echo htmlspecialchars($shippingAddress); ?></textarea>
            </div>

            <div class="field">
              <label for="notes">Ghi chú</label>
              <textarea id="notes" name="notes"><?php echo htmlspecialchars($notes); ?></textarea>
            </div>

            <div class="checkout-actions" style="margin-top: 25px;">
              <button type="submit" class="btn btn-primary" style="width: 100%; padding: 18px; border-radius: 12px; font-weight: 700; background: var(--primary); color: white; border: none; cursor: pointer; transition: 0.3s; font-size: 16px;">🚀 Xác nhận & Tạo đơn hàng</button>
            </div>
          </form>
        </section>

        <aside class="checkout-summary">
          <h2>Tóm tắt</h2>
          <div class="summary-card">
            <img src="<?php echo fix_image_path($car['image']); ?>" alt="<?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?>" onerror="this.src='/tnd_auto/assets/images/img/car.png'">
            <div class="summary-line">
              <span>Xe</span>
              <strong><?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?></strong>
            </div>
            <div class="summary-line">
              <span>Giá / xe</span>
              <strong><?php echo format_price($car['price']); ?></strong>
            </div>
            <div class="summary-line">
              <span>Tồn kho</span>
              <strong><?php echo (int) $car['stock_quantity']; ?> xe</strong>
            </div>
            <div class="summary-line">
              <span>Tạm tính</span>
              <strong class="summary-total"><?php echo format_price($car['price'] * $quantity); ?></strong>
            </div>
          </div>
        </aside>
      </div>
      <?php endif; ?>
    </main>
    <?php include '../includes/footer.php'; ?>
  </body>
</html>
