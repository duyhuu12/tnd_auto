<?php
require_once '../includes/utility_helpers.php';

$currentUser = current_user();
$car_id = isset($_GET['car_id']) ? intval($_GET['car_id']) : null;
$car_data = null;
$success_message = '';
$error_message = '';

if ($car_id) {
    $sql = "SELECT id, brand, model, price, image FROM cars WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $car_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $car_data = $result->fetch_assoc();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $car_id = intval($_POST['car_id'] ?? 0);
    $message = trim($_POST['message'] ?? '');
    
    // Get car model name for the unified table
    $car_model_str = $_POST['car_model_name'] ?? '';
    if ($car_id && !$car_model_str) {
        $cres = $conn->query("SELECT brand, model FROM cars WHERE id = $car_id");
        if ($cres && $crow = $cres->fetch_assoc()) {
            $car_model_str = $crow['brand'] . ' ' . $crow['model'];
        }
    }

    if ($name === '' || $phone === '') {
        $error_message = 'Vui lòng điền tên và số điện thoại!';
    } else {
        // Use the unified utility_insert_request
        $payload = [
            'user_id' => $currentUser['id'] ?? null,
            'request_type' => 'quote',
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'car_model' => $car_model_str,
            'preferred_date' => null,
            'metadata' => json_encode(['message' => $message])
        ];
        
        if (utility_insert_request($conn, $payload)) {
            $success_message = 'Yêu cầu báo giá của bạn đã được gửi thành công! Chúng tôi sẽ phản hồi sớm.';
            $_POST = [];
        } else {
            $error_message = 'Lỗi hệ thống: ' . $conn->error;
        }
    }
}

render_utility_header('Yêu cầu báo giá');
render_utility_nav('quote');
?>
<main class="utility-page">
    <div class="utility-shell">
        <section class="utility-hero">
            <span class="utility-kicker">Nhận tư vấn VIP</span>
            <h1>Báo Giá Lăn Bánh & Ưu Đãi Độc Quyền</h1>
            <p>Để nhận bảng tính giá lăn bánh và các chương trình khuyến mãi tốt nhất từ đại lý, vui lòng để lại thông tin.</p>
            
            <ul class="utility-features">
                <li>Báo giá lăn bánh chính xác nhất tại địa phương.</li>
                <li>Tư vấn chi tiết bộ quà tặng phụ kiện chính hãng.</li>
                <li>Hỗ trợ tư vấn gói vay trả góp lãi suất thấp nhất.</li>
            </ul>
        </section>

        <section class="utility-card">
            <h2>Thông tin yêu cầu</h2>
            <p class="muted">Cam kết bảo mật 100% thông tin cá nhân của bạn.</p>
            
            <?php if ($success_message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
            <?php endif; ?>

            <?php if ($error_message): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>

            <form method="POST" class="utility-form">
                <?php if ($car_data): ?>
                    <div style="background: #f8fafc; padding: 20px; border-radius: 16px; border: 1px solid #e2e8f0; margin-bottom: 25px; display: flex; align-items: center; gap: 20px;">
                        <img src="<?php echo fix_image_path($car_data['image']); ?>" style="width: 120px; height: 80px; object-fit: cover; border-radius: 12px;" onerror="this.src='assets/images/img/car.png'">
                        <div>
                            <h4 style="margin: 0; font-size: 18px;"><?php echo htmlspecialchars($car_data['brand'] . ' ' . $car_data['model']); ?></h4>
                            <p style="color: #e11d48; font-weight: 700; margin: 4px 0 0;"><?php echo format_price($car_data['price']); ?></p>
                            <input type="hidden" name="car_id" value="<?php echo $car_data['id']; ?>">
                            <input type="hidden" name="car_model_name" value="<?php echo htmlspecialchars($car_data['brand'] . ' ' . $car_data['model']); ?>">
                        </div>
                    </div>
                <?php endif; ?>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Họ và tên *</label>
                        <input type="text" name="name" required placeholder="Nguyễn Văn A" value="<?php echo utility_prefill_value($currentUser, 'name'); ?>">
                    </div>
                    <div class="form-group">
                        <label>Số điện thoại *</label>
                        <input type="tel" name="phone" required placeholder="0xxx xxx xxx" value="<?php echo utility_prefill_value($currentUser, 'phone'); ?>">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Địa chỉ Email</label>
                        <input type="email" name="email" placeholder="email@gmail.com" value="<?php echo utility_prefill_value($currentUser, 'email'); ?>">
                    </div>
                    <?php if (!$car_data): ?>
                    <div class="form-group">
                        <label>Dòng xe bạn quan tâm</label>
                        <select name="car_id" required>
                            <option value="">Chọn dòng xe</option>
                            <?php
                            $cars = $conn->query("SELECT id, brand, model FROM cars ORDER BY brand, model");
                            while ($c = $cars->fetch_assoc()) {
                                echo '<option value="' . $c['id'] . '">' . htmlspecialchars($c['brand'] . ' ' . $c['model']) . '</option>';
                            }
                            ?>
                        </select>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label>Ghi chú / Yêu cầu thêm</label>
                    <textarea name="message" rows="3" placeholder="Ví dụ: Cần báo giá lăn bánh tại TP.HCM..."><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                </div>

                <div class="utility-actions">
                    <button type="submit" class="btn btn-primary" style="width: 100%; border-radius: 12px; font-weight: 700;">Gửi Yêu Cầu Báo Giá</button>
                </div>
            </form>
        </section>
    </div>
</main>
<?php render_utility_footer(); ?>
