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
    $service_type = trim($_POST['service_type'] ?? '');
    $preferred_date = trim($_POST['preferred_date'] ?? '');
    $mileage = (int) ($_POST['mileage'] ?? 0);

    if ($service_type === '' || empty($name) || empty($phone)) {
        $error_message = 'Vui lòng nhập đầy đủ thông tin và chọn hạng mục dịch vụ.';
    } else {
        $recommended = [];

        if ($mileage >= 5000 && $mileage < 20000) {
            $recommended[] = 'Kiểm tra dầu máy và lọc gió';
        }
        if ($mileage >= 20000 && $mileage < 40000) {
            $recommended[] = 'Kiểm tra phanh và lốp';
        }
        if ($mileage >= 40000) {
            $recommended[] = 'Bảo dưỡng tổng quát và kiểm tra ắc quy';
        }
        if (empty($recommended)) {
            $recommended[] = 'Kiểm tra nhanh tổng thể trước khi vào xưởng';
        }

        $summary = [
            'car_model' => $car_model !== '' ? $car_model : 'Xe chưa xác định',
            'service_type' => $service_type,
            'preferred_date' => $preferred_date !== '' ? $preferred_date : 'Chưa chọn',
            'recommended' => $recommended
        ];

        // Save request to database
        $payload = [
            'user_id' => $currentUser['id'] ?? null,
            'request_type' => 'service_request',
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'car_model' => $car_model,
            'preferred_date' => !empty($preferred_date) ? $preferred_date : null,
            'metadata' => json_encode([
                'service_type' => $service_type,
                'mileage' => $mileage,
                'recommended_items' => $recommended
            ])
        ];

        if (utility_insert_request($conn, $payload)) {
            $success_message = 'Yêu cầu đặt lịch dịch vụ của bạn đã được gửi thành công!';
        }
    }
}

render_utility_header('Dịch vụ & bảo dưỡng');
render_utility_nav('service');
?>
<main class="utility-page">
    <div class="container utility-shell">
        <section class="utility-hero">
            <span class="utility-kicker">Chăm sóc xe</span>
            <h1>Gợi ý nhanh lịch bảo dưỡng và hạng mục nên kiểm tra</h1>
            <p>Chọn loại dịch vụ và nhập số km hiện tại để xem những hạng mục nên ưu tiên kiểm tra. Chúng tôi sẽ liên hệ để xác nhận lịch hẹn của bạn.</p>
            <ul class="utility-features">
                <li>Gợi ý hạng mục cần kiểm tra theo số km hiện tại.</li>
                <li>Hiển thị nhanh lịch hẹn bạn đang dự định.</li>
                <li>Hỗ trợ đặt lịch trực tuyến nhanh chóng và thuận tiện.</li>
            </ul>
            <?php if ($summary): ?>
                <div class="result-panel">
                    <h3>Gợi ý bảo dưỡng</h3>
                    <div class="result-grid">
                        <div class="result-item">
                            <span>Xe</span>
                            <strong><?= htmlspecialchars($summary['car_model']) ?></strong>
                        </div>
                        <div class="result-item">
                            <span>Hạng mục</span>
                            <strong><?= htmlspecialchars($summary['service_type']) ?></strong>
                        </div>
                        <div class="result-item">
                            <span>Ngày dự kiến</span>
                            <strong><?= htmlspecialchars($summary['preferred_date']) ?></strong>
                        </div>
                        <div class="result-item">
                            <span>Ưu tiên kiểm tra</span>
                            <strong><?= htmlspecialchars(implode(', ', $summary['recommended'])) ?></strong>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </section>

        <section class="utility-card">
            <h2>Thông tin dịch vụ</h2>
            <p class="muted">Điền thông tin xe để xem gợi ý bảo dưỡng và đặt lịch.</p>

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
                        <label for="car_model">Xe cần bảo dưỡng</label>
                        <input id="car_model" name="car_model" value="<?= htmlspecialchars($_POST['car_model'] ?? '') ?>" placeholder="Ví dụ: Kia Seltos 2022">
                    </div>
                    <div class="form-group">
                        <label for="service_type">Hạng mục dịch vụ</label>
                        <select id="service_type" name="service_type" required>
                            <?php foreach (['Bảo dưỡng định kỳ', 'Thay dầu - kiểm tra nhanh', 'Kiểm tra hệ thống phanh', 'Kiểm tra lốp & cân bằng', 'Kiểm tra tổng quát', 'Khác'] as $option): ?>
                                <option value="<?= $option ?>" <?= ($_POST['service_type'] ?? '') === $option ? 'selected' : '' ?>><?= $option ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="mileage">Số km hiện tại</label>
                        <input id="mileage" type="number" min="0" step="1000" name="mileage" value="<?= htmlspecialchars($_POST['mileage'] ?? '') ?>">
                    </div>
                    <div class="form-group full">
                        <label for="preferred_date">Ngày dự kiến đưa xe đi kiểm tra</label>
                        <input id="preferred_date" type="date" name="preferred_date" value="<?= htmlspecialchars($_POST['preferred_date'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-note">Đây là công cụ gợi ý nhanh để bạn chủ động chuẩn bị trước khi mang xe đi kiểm tra.</div>
                <div class="utility-actions">
                    <button type="submit" class="btn btn-primary">Xác nhận đặt lịch</button>
                    <a href="contact.php" class="btn btn-outline">Liên hệ trực tiếp</a>
                </div>
            </form>
        </section>
    </div>
</main>
<?php render_utility_footer(); ?>
