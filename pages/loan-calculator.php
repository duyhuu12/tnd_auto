<?php
require_once '../includes/utility_helpers.php';

// Ensure table exists
ensure_utility_requests_table($conn);

$currentUser = current_user();
$error_message = '';
$success_message = '';
$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $car_price = (float) ($_POST['car_price'] ?? 0);
    $down_payment = (float) ($_POST['down_payment'] ?? 0);
    $interest_rate = (float) ($_POST['interest_rate'] ?? 0);
    $loan_months = (int) ($_POST['loan_months'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $car_model = trim($_POST['car_model'] ?? '');

    if ($car_price <= 0 || $loan_months <= 0) {
        $error_message = 'Vui lòng nhập giá xe và thời hạn vay hợp lệ.';
    } elseif ($down_payment < 0 || $down_payment >= $car_price) {
        $error_message = 'Tiền trả trước phải nhỏ hơn giá xe.';
    } elseif (empty($name) || empty($phone)) {
        $error_message = 'Vui lòng nhập họ tên và số điện thoại để nhận tư vấn.';
    } else {
        $loan_amount = $car_price - $down_payment;
        $monthly_rate = $interest_rate / 12 / 100;
        $monthly_payment = $monthly_rate > 0
            ? ($loan_amount * $monthly_rate) / (1 - pow(1 + $monthly_rate, -$loan_months))
            : $loan_amount / $loan_months;
        $total_payment = $monthly_payment * $loan_months;
        $total_interest = $total_payment - $loan_amount;

        $result = [
            'loan_amount' => $loan_amount,
            'monthly_payment' => $monthly_payment,
            'total_payment' => $total_payment,
            'total_interest' => $total_interest
        ];

        // Save request to database
        $payload = [
            'user_id' => $currentUser['id'] ?? null,
            'request_type' => 'loan_calculation',
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'car_model' => $car_model,
            'metadata' => json_encode([
                'car_price' => $car_price,
                'down_payment' => $down_payment,
                'interest_rate' => $interest_rate,
                'loan_months' => $loan_months,
                'monthly_payment' => $monthly_payment
            ])
        ];

        if (utility_insert_request($conn, $payload)) {
            $success_message = 'Yêu cầu tư vấn của bạn đã được gửi thành công!';
        }
    }
}

render_utility_header('Tính lãi vay');
render_utility_nav('loan');
?>
<main class="utility-page">
    <div class="container utility-shell">
        <section class="utility-hero">
            <span class="utility-kicker">Tiện ích tài chính</span>
            <h1>Tính lãi vay mua xe nhanh và rõ ràng</h1>
            <p>Nhập số tiền vay, lãi suất và thời hạn để được tính khoản trả góp mỗi tháng. Kết quả giúp bạn dễ cân đối ngân sách trước khi chốt xe.</p>
            <ul class="utility-features">
                <li>Ước tính số tiền vay thực tế sau khi đã trả trước.</li>
                <li>Tính khoản trả hàng tháng theo lãi suất bạn chọn.</li>
                <li>Hỗ trợ lưu thông tin để đội ngũ tư vấn gọi lại ngay cho bạn.</li>
            </ul>
            <?php if ($result): ?>
                <div class="result-panel">
                    <h3>Kết quả tạm tính</h3>
                    <div class="result-grid">
                        <div class="result-item">
                            <span>Số tiền vay</span>
                            <strong><?= number_format($result['loan_amount']) ?> đ</strong>
                        </div>
                        <div class="result-item">
                            <span>Trả mỗi tháng</span>
                            <strong><?= number_format($result['monthly_payment']) ?> đ</strong>
                        </div>
                        <div class="result-item">
                            <span>Tổng phải trả</span>
                            <strong><?= number_format($result['total_payment']) ?> đ</strong>
                        </div>
                        <div class="result-item">
                            <span>Tổng lãi</span>
                            <strong><?= number_format($result['total_interest']) ?> đ</strong>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </section>

        <section class="utility-card">
            <h2>Thông tin khoản vay</h2>
            <p class="muted">Điền các thông số cơ bản để xem kết quả tính và nhận tư vấn chi tiết.</p>

            <?php if ($error_message): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error_message) ?></div>
            <?php endif; ?>

            <?php if ($success_message): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success_message) ?></div>
            <?php endif; ?>

            <form method="post" class="utility-form">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="name">Họ và tên</label>
                        <input id="name" name="name" required value="<?= utility_prefill_value($currentUser, 'name') ?>">
                    </div>
                    <div class="form-group">
                        <label for="phone">Số điện thoại</label>
                        <input id="phone" name="phone" required value="<?= utility_prefill_value($currentUser, 'phone') ?>">
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input id="email" type="email" name="email" value="<?= utility_prefill_value($currentUser, 'email') ?>">
                    </div>
                    <div class="form-group">
                        <label for="car_model">Mẫu xe quan tâm</label>
                        <input id="car_model" name="car_model" value="<?= htmlspecialchars($_POST['car_model'] ?? '') ?>" placeholder="Ví dụ: Honda CR-V">
                    </div>
                    <div class="form-group">
                        <label for="car_price">Giá xe (VNĐ)</label>
                        <input id="car_price" type="number" min="0" step="1000000" name="car_price" required value="<?= htmlspecialchars($_POST['car_price'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="down_payment">Trả trước (VNĐ)</label>
                        <input id="down_payment" type="number" min="0" step="1000000" name="down_payment" required value="<?= htmlspecialchars($_POST['down_payment'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="interest_rate">Lãi suất (% / năm)</label>
                        <input id="interest_rate" type="number" min="0" step="0.1" name="interest_rate" required value="<?= htmlspecialchars($_POST['interest_rate'] ?? '8.5') ?>">
                    </div>
                    <div class="form-group">
                        <label for="loan_months">Thời hạn vay (tháng)</label>
                        <select id="loan_months" name="loan_months" required>
                            <?php foreach ([12, 24, 36, 48, 60, 72, 84] as $month): ?>
                                <option value="<?= $month ?>" <?= (string) ($_POST['loan_months'] ?? '60') === (string) $month ? 'selected' : '' ?>><?= $month ?> tháng</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-note">Thông tin của bạn sẽ được bảo mật và chỉ dùng cho mục đích tư vấn tài chính mua xe.</div>
                <div class="utility-actions">
                    <button type="submit" class="btn btn-primary">Tính ngay & Nhận tư vấn</button>
                    <a href="cars.php" class="btn btn-outline">Xem danh sách xe</a>
                </div>
            </form>
        </section>
    </div>
</main>
<?php render_utility_footer(); ?>
