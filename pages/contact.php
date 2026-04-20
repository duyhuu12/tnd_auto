<?php
require_once '../includes/utility_helpers.php';

$currentUser = current_user();
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($name === '' || $phone === '') {
        $error_message = 'Vui lòng điền tên và số điện thoại!';
    } else {
        $payload = [
            'user_id' => $currentUser['id'] ?? null,
            'request_type' => 'contact',
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'car_model' => $subject ?: 'Liên hệ tổng quát',
            'preferred_date' => null,
            'metadata' => json_encode(['message' => $message])
        ];
        
        if (utility_insert_request($conn, $payload)) {
            $success_message = 'Cảm ơn! Chúng tôi đã nhận được tin nhắn và sẽ liên hệ lại sớm.';
            $_POST = [];
        } else {
            $error_message = 'Lỗi hệ thống: ' . $conn->error;
        }
    }
}

render_utility_header('Liên hệ');
render_utility_nav('contact');
?>

<main class="utility-page">
    <div class="utility-shell">
        <section class="utility-hero">
            <span class="utility-kicker">Hỗ trợ 24/7</span>
            <h1>Liên hệ với chúng tôi</h1>
            <p>Đội ngũ chăm sóc khách hàng của TND Auto luôn sẵn sàng lắng nghe và giải đáp mọi thắc mắc của bạn.</p>
            
            <div style="margin-top: 30px; display: grid; gap: 20px;">
                <div style="display: flex; gap: 15px; align-items: start;">
                    <span style="font-size: 20px;">📍</span>
                    <div>
                        <b style="display: block; color: #0f172a;">Địa chỉ</b>
                        <small style="color: #64748b;"><?= htmlspecialchars(get_setting('site_address', '123 Đường ABC, TP. Hồ Chí Minh')) ?></small>
                    </div>
                </div>
                <div style="display: flex; gap: 15px; align-items: start;">
                    <span style="font-size: 20px;">📞</span>
                    <div>
                        <b style="display: block; color: #0f172a;">Hotline</b>
                        <small style="color: #64748b;"><?= htmlspecialchars(get_setting('site_hotline', '1800 XXXX')) ?></small>
                    </div>
                </div>
                <div style="display: flex; gap: 15px; align-items: start;">
                    <span style="font-size: 20px;">✉️</span>
                    <div>
                        <b style="display: block; color: #0f172a;">Email</b>
                        <small style="color: #64748b;"><?= htmlspecialchars(get_setting('site_email', 'info@tndauto.vn')) ?></small>
                    </div>
                </div>
            </div>
        </section>

        <section class="utility-card">
            <h2>Gửi tin nhắn</h2>
            <p class="muted">Chúng tôi sẽ phản hồi yêu cầu của bạn sớm nhất có thể.</p>
            
            <?php if ($success_message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>

            <form method="POST" class="utility-form">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Tên của bạn *</label>
                        <input type="text" name="name" required value="<?php echo utility_prefill_value($currentUser, 'name'); ?>">
                    </div>
                    <div class="form-group">
                        <label>Số điện thoại *</label>
                        <input type="tel" name="phone" required value="<?php echo utility_prefill_value($currentUser, 'phone'); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label>Địa chỉ Email</label>
                    <input type="email" name="email" value="<?php echo utility_prefill_value($currentUser, 'email'); ?>">
                </div>

                <div class="form-group">
                    <label>Chủ đề</label>
                    <input type="text" name="subject" placeholder="Ví dụ: Cần tư vấn bảo dưỡng..." value="<?php echo htmlspecialchars($_POST['subject'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label>Nội dung tin nhắn *</label>
                    <textarea name="message" rows="4" required placeholder="Nhập nội dung..."><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                </div>

                <div class="utility-actions">
                    <button type="submit" class="btn btn-primary" style="width: 100%; border-radius: 12px; font-weight: 700;">Gửi Tin Nhắn Ngay</button>
                </div>
            </form>
        </section>
    </div>
</main>

<?php render_utility_footer(); ?>
