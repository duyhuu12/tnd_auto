<?php
require_once '../includes/utility_helpers.php';

// Ensure table exists
ensure_utility_requests_table($conn);

$currentUser = current_user();
$error_message = '';
$success_message = '';
$summary = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $car_model = trim($_POST['car_model'] ?? '');
    $monthly_income = (float) ($_POST['monthly_income'] ?? 0);
    $down_payment_ratio = trim($_POST['down_payment_ratio'] ?? '');
    $loan_term = trim($_POST['loan_term'] ?? '');
    $employment = trim($_POST['employment'] ?? '');

    if ($car_model === '' || $monthly_income <= 0 || empty($name) || empty($phone)) {
        $error_message = 'Vui lòng nhập đầy đủ thông tin để nhận tư vấn trả góp.';
    } else {
        $safe_payment = $monthly_income * 0.4;
        $summary = [
            'car_model' => $car_model,
            'safe_payment' => $safe_payment,
            'down_payment_ratio' => $down_payment_ratio !== '' ? $down_payment_ratio : 'Chưa chọn',
            'loan_term' => $loan_term !== '' ? $loan_term : 'Chưa chọn',
            'employment' => $employment !== '' ? $employment : 'Chưa chọn'
        ];

        // Save request to database
        $payload = [
            'user_id' => $currentUser['id'] ?? null,
            'request_type' => 'installment_request',
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'car_model' => $car_model,
            'metadata' => json_encode([
                'monthly_income' => $monthly_income,
                'down_payment_ratio' => $down_payment_ratio,
                'loan_term' => $loan_term,
                'employment' => $employment,
                'suggested_safe_payment' => $safe_payment
            ])
        ];

        if (utility_insert_request($conn, $payload)) {
            $success_message = 'Yêu cầu tư vấn trả góp của bạn đã được gửi thành công!';
        }
    }
}

render_utility_header('Mua trả góp');
render_utility_nav('installment');
?>
<main class="utility-page">
    <div class="container utility-shell">
        <section class="utility-hero">
            <span class="utility-kicker">Đăng ký trả góp</span>
            <h1>Ước tính khả năng trả góp phù hợp với tài chính của bạn</h1>
            <p>Nhập nhanh nhu cầu mua xe và mức thu nhập để xem mức trả góp an toàn hàng tháng. Chúng tôi sẽ liên hệ để tư vấn gói vay tối ưu nhất.</p>
            <ul class="utility-features">
                <li>Ước lượng mức trả góp nên giữ trong ngưỡng an toàn.</li>
                <li>Hiển thị nhanh cấu hình vay bạn đang quan tâm.</li>
                <li>Hỗ trợ lưu thông tin để nhận tư vấn từ chuyên viên ngân hàng.</li>
            </ul>
            <?php if ($summary): ?>
                <div class="result-panel">
                    <h3>Gợi ý nhanh</h3>
                    <div class="result-grid">
                        <div class="result-item">
                            <span>Xe quan tâm</span>
                            <strong><?= htmlspecialchars($summary['car_model']) ?></strong>
                        </div>
                        <div class="result-item">
                            <span>Mức trả góp nên giữ</span>
                            <strong><?= number_format($summary['safe_payment']) ?> đ/tháng</strong>
                        </div>
                        <div class="result-item">
                            <span>Trả trước dự kiến</span>
                            <strong><?= htmlspecialchars($summary['down_payment_ratio']) ?></strong>
                        </div>
                        <div class="result-item">
                            <span>Thời hạn vay</span>
                            <strong><?= htmlspecialchars($summary['loan_term']) ?></strong>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </section>

        <section class="utility-card">
            <h2>Thông tin mua trả góp</h2>
            <p class="muted">Điền thông tin để nhận phương án gợi ý ngay tại chỗ.</p>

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
                        <label for="car_model">Xe quan tâm</label>
                        <input id="car_model" name="car_model" required value="<?= htmlspecialchars($_POST['car_model'] ?? '') ?>" placeholder="Ví dụ: Toyota Camry 2024">
                    </div>
                    <div class="form-group">
                        <label for="monthly_income">Thu nhập hàng tháng (VNĐ)</label>
                        <input id="monthly_income" type="number" min="0" step="1000000" name="monthly_income" required value="<?= htmlspecialchars($_POST['monthly_income'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="down_payment_ratio">Dự kiến trả trước</label>
                        <select id="down_payment_ratio" name="down_payment_ratio">
                            <?php foreach (['20%', '30%', '40%', '50%', 'Chưa xác định'] as $option): ?>
                                <option value="<?= $option ?>" <?= ($_POST['down_payment_ratio'] ?? '') === $option ? 'selected' : '' ?>><?= $option ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="loan_term">Thời hạn vay mong muốn</label>
                        <select id="loan_term" name="loan_term">
                            <?php foreach (['36 tháng', '48 tháng', '60 tháng', '72 tháng', '84 tháng'] as $option): ?>
                                <option value="<?= $option ?>" <?= ($_POST['loan_term'] ?? '') === $option ? 'selected' : '' ?>><?= $option ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="employment">Nguồn thu nhập chính</label>
                        <select id="employment" name="employment">
                            <?php foreach (['Nhân viên văn phòng', 'Kinh doanh tự do', 'Hộ kinh doanh', 'Doanh nghiệp', 'Khác'] as $option): ?>
                                <option value="<?= $option ?>" <?= ($_POST['employment'] ?? '') === $option ? 'selected' : '' ?>><?= $option ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-note">Gợi ý trên trang lấy mốc tham khảo khoảng 40% thu nhập hàng tháng để bạn dễ cân đối chi tiêu.</div>
                <div class="utility-actions">
                    <button type="submit" class="btn btn-primary">Xem gợi ý & Nhận tư vấn</button>
                    <a href="loan-calculator.php" class="btn btn-outline">Tính lãi vay chi tiết</a>
                </div>
            </form>
        </section>
    </div>
</main>
<?php render_utility_footer(); ?>
