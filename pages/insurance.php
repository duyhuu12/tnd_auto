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
    $insurance_type = trim($_POST['insurance_type'] ?? '');
    $registration_year = (int) ($_POST['registration_year'] ?? 0);

    if ($insurance_type === '' || empty($name) || empty($phone)) {
        $error_message = 'Vui lòng nhập đầy đủ thông tin và chọn loại bảo hiểm.';
    } else {
        $base_prices = [
            'Bảo hiểm bắt buộc' => 480000,
            'Bảo hiểm thân vỏ' => 12000000,
            'Bảo hiểm toàn diện' => 18000000,
            'Bảo hiểm vật chất xe' => 15000000,
            'Cần tư vấn thêm' => 0
        ];

        $estimated = $base_prices[$insurance_type] ?? 0;
        if ($registration_year > 0 && $registration_year < (int) date('Y')) {
            $age = (int) date('Y') - $registration_year;
            $estimated *= max(0.7, 1 - ($age * 0.03));
        }

        $summary = [
            'car_model' => $car_model !== '' ? $car_model : 'Xe chưa xác định',
            'insurance_type' => $insurance_type,
            'estimated' => $estimated
        ];

        // Save request to database
        $payload = [
            'user_id' => $currentUser['id'] ?? null,
            'request_type' => 'insurance_request',
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'car_model' => $car_model,
            'metadata' => json_encode([
                'insurance_type' => $insurance_type,
                'registration_year' => $registration_year,
                'estimated_cost' => $estimated
            ])
        ];

        if (utility_insert_request($conn, $payload)) {
            $success_message = 'Yêu cầu báo giá bảo hiểm của bạn đã được gửi thành công!';
        }
    }
}

render_utility_header('Báo giá bảo hiểm');
render_utility_nav('insurance');
?>
<main class="utility-page">
    <div class="container utility-shell">
        <section class="utility-hero">
            <span class="utility-kicker">Bảo hiểm xe</span>
            <h1>Ước tính nhanh chi phí bảo hiểm theo nhu cầu</h1>
            <p>Chọn loại bảo hiểm và thông tin xe để xem mức chi phí tham khảo ngay trên trang. Chúng tôi sẽ hỗ trợ báo giá chính xác nhất từ đối tác.</p>
            <ul class="utility-features">
                <li>Ước lượng chi phí theo loại bảo hiểm bạn chọn.</li>
                <li>Điều chỉnh nhẹ theo năm đăng ký xe để tham khảo.</li>
                <li>Gửi yêu cầu báo giá để nhân viên chuyên trách gọi lại ngay.</li>
            </ul>
            <?php if ($summary): ?>
                <div class="result-panel">
                    <h3>Kết quả tham khảo</h3>
                    <div class="result-grid">
                        <div class="result-item">
                            <span>Xe</span>
                            <strong><?= htmlspecialchars($summary['car_model']) ?></strong>
                        </div>
                        <div class="result-item">
                            <span>Gói bảo hiểm</span>
                            <strong><?= htmlspecialchars($summary['insurance_type']) ?></strong>
                        </div>
                        <div class="result-item">
                            <span>Chi phí dự kiến</span>
                            <strong><?= $summary['estimated'] > 0 ? number_format($summary['estimated']) . ' đ' : 'Liên hệ tư vấn' ?></strong>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </section>

        <section class="utility-card">
            <h2>Thông tin bảo hiểm</h2>
            <p class="muted">Điền vài thông số cơ bản để nhận mức phí tham khảo.</p>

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
                        <label for="car_model">Mẫu xe</label>
                        <input id="car_model" name="car_model" value="<?= htmlspecialchars($_POST['car_model'] ?? '') ?>" placeholder="Ví dụ: Mazda CX-5">
                    </div>
                    <div class="form-group">
                        <label for="insurance_type">Loại bảo hiểm</label>
                        <select id="insurance_type" name="insurance_type" required>
                            <?php foreach (['Bảo hiểm bắt buộc', 'Bảo hiểm thân vỏ', 'Bảo hiểm toàn diện', 'Bảo hiểm vật chất xe', 'Cần tư vấn thêm'] as $option): ?>
                                <option value="<?= $option ?>" <?= ($_POST['insurance_type'] ?? '') === $option ? 'selected' : '' ?>><?= $option ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="registration_year">Năm đăng ký xe</label>
                        <input id="registration_year" type="number" min="2000" max="<?= date('Y') + 1 ?>" name="registration_year" value="<?= htmlspecialchars($_POST['registration_year'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-note">Mức phí hiển thị là ước tính nhanh để tham khảo, chưa phải báo giá chính thức từ đơn vị bảo hiểm.</div>
                <div class="utility-actions">
                    <button type="submit" class="btn btn-primary">Tính phí & Nhận báo giá</button>
                    <a href="cars.php" class="btn btn-outline">Xem xe phù hợp</a>
                </div>
            </form>
        </section>
    </div>
</main>
<?php render_utility_footer(); ?>
