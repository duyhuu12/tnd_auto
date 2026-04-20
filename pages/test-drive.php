<?php
require_once '../config/db_config.php';
require_once '../auth/auth.php';
require_once '../includes/helpers.php';
require_once '../includes/utility_helpers.php';

$currentUser = current_user();
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $car_id = intval($_POST['car_id'] ?? 0);
    $date = $_POST['preferred_date'] ?? '';
    
    // Get car model name
    $car_model_str = '';
    if ($car_id) {
        $cres = $conn->query("SELECT brand, model FROM cars WHERE id = $car_id");
        if ($cres && $crow = $cres->fetch_assoc()) {
            $car_model_str = $crow['brand'] . ' ' . $crow['model'];
        }
    }

    if ($name === '' || $phone === '') {
        $error_message = 'Vui lòng điền tên và số điện thoại!';
    } else {
        $payload = [
            'user_id' => $currentUser['id'] ?? null,
            'request_type' => 'test-drive',
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'car_model' => $car_model_str,
            'preferred_date' => $date ?: null,
            'metadata' => json_encode(['notes' => $_POST['notes'] ?? ''])
        ];
        if (utility_insert_request($conn, $payload)) {
            header("Location: test-drive.php?success=1");
            exit();
        } else {
            $error_message = 'Lỗi hệ thống xin thử lại: ' . $conn->error;
        }
    }
}

// Lấy tin nhắn thành công từ URL
if (isset($_GET['success'])) {
    $success_message = 'Đăng ký lái thử thành công. Chuyên viên TND Auto sẽ gọi xác nhận lịch trình cho bạn.';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <title>Đăng ký lái thử - <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <?php include '../includes/head.php'; ?>
    <style>
        .td-hero {
            background: linear-gradient(rgba(15,23,42,0.8), rgba(15,23,42,0.8)), url('https://porsche-vietnam.vn/wp-content/uploads/2018/09/Panamera-G3-headbanner-1600x615.jpg') center/cover;
            color: #fff;
            padding: 80px 20px;
            text-align: center;
            border-radius: 0 0 40px 40px;
            margin-bottom: -40px;
            position: relative;
            z-index: 1;
        }
        .td-hero h1 { font-size: 42px; font-weight: 800; margin-bottom: 16px; }
        .td-hero p { font-size: 18px; max-width: 600px; margin: 0 auto; color: #cbd5e1; }
        
        .td-container {
            max-width: 800px;
            margin: 0 auto 80px;
            background: #fff;
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.08);
            position: relative;
            z-index: 5;
        }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 24px; }
        .form-group label { display: block; font-weight: 600; color: #334155; margin-bottom: 8px; }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%; padding: 14px 16px; border: 1px solid #cbd5e1; border-radius: 12px; font-size: 15px; box-sizing: border-box; background: #f8fafc; transition: all 0.2s;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none; border-color: var(--primary); background: #fff; box-shadow: 0 0 0 4px rgba(37,99,235,0.1);
        }
        .td-submit {
            background: linear-gradient(135deg, var(--primary), #38bdf8);
            color: #fff; border: none; padding: 16px 32px; font-size: 16px; font-weight: 700; border-radius: 99px; cursor: pointer; width: 100%; transition: all 0.3s;
            box-shadow: 0 10px 20px rgba(37,99,235,0.25);
        }
        .td-submit:hover { transform: translateY(-2px); box-shadow: 0 14px 28px rgba(37,99,235,0.35); }
        
        @media(max-width: 768px){ .form-grid { grid-template-columns: 1fr; } .td-container{ padding: 24px; margin: 0 20px 80px;} }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <div class="td-hero">
        <h1>Trải Nghiệm Đẳng Cấp</h1>
        <p>Đăng ký lái thử ngay hôm nay để tự mình cảm nhận sức mạnh và sự tiện nghi trên các dòng xe tại TND Auto.</p>
    </div>

    <div class="td-container">
        <?php if ($success_message): ?>
            <div style="background: #ecfdf5; border-left: 4px solid #10b981; padding: 16px; border-radius: 8px; margin-bottom: 24px; color: #065f46;"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>
        <?php if ($error_message): ?>
            <div style="background: #fef2f2; border-left: 4px solid #ef4444; padding: 16px; border-radius: 8px; margin-bottom: 24px; color: #991b1b;"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <form method="POST">
            <h3 style="font-size: 24px; margin-bottom: 24px; color: #0f172a;">Thông tin của bạn</h3>
            
            <div class="form-grid">
                <div class="form-group">
                    <label>Họ và Tên <span style="color:#ef4444">*</span></label>
                    <input type="text" name="name" required value="<?php echo utility_prefill_value($currentUser, 'name'); ?>">
                </div>
                <div class="form-group">
                    <label>Số điện thoại <span style="color:#ef4444">*</span></label>
                    <input type="tel" name="phone" required value="<?php echo utility_prefill_value($currentUser, 'phone'); ?>">
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 24px;">
                <label>Địa chỉ Email (Không bắt buộc)</label>
                <input type="email" name="email" value="<?php echo utility_prefill_value($currentUser, 'email'); ?>">
            </div>

            <h3 style="font-size: 24px; margin-bottom: 24px; color: #0f172a; margin-top: 40px;">Thông tin lái thử</h3>

            <div class="form-grid">
                <div class="form-group">
                    <label>Dòng xe muốn trải nghiệm <span style="color:#ef4444">*</span></label>
                    <select name="car_id" required>
                        <option value="">-- Chọn một dòng xe --</option>
                        <?php
                        $cars = $conn->query("SELECT id, brand, model FROM cars ORDER BY brand, model");
                        while ($c = $cars->fetch_assoc()) {
                            echo '<option value="' . $c['id'] . '">' . htmlspecialchars($c['brand'] . ' ' . $c['model']) . '</option>';
                        }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Ngày bạn muốn tới</label>
                    <input type="date" name="preferred_date">
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 32px;">
                <label>Ghi chú thêm</label>
                <textarea name="notes" rows="3" placeholder="Ví dụ: Tôi muốn lái thử vào buổi sáng..."></textarea>
            </div>

            <button type="submit" class="td-submit">Xác nhận đăng ký</button>
        </form>
    </div>

    <?php if ($currentUser): ?>
    <div class="td-container" style="margin-top: -40px; padding: 30px;">
        <h3 style="font-size: 22px; margin-bottom: 20px; color: #0f172a; display: flex; align-items: center; gap: 10px;">
            📝 Lịch sử đăng ký của bạn
        </h3>
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
                <thead>
                    <tr style="border-bottom: 2px solid #f1f5f9; text-align: left;">
                        <th style="padding: 12px 10px; color: #64748b;">Ngày đăng ký</th>
                        <th style="padding: 12px 10px; color: #64748b;">Mẫu xe</th>
                        <th style="padding: 12px 10px; color: #64748b;">Ngày hẹn</th>
                        <th style="padding: 12px 10px; color: #64748b; text-align: right;">Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $uid = $currentUser['id'];
                    $history = $conn->query("SELECT * FROM utility_requests WHERE user_id = $uid AND request_type = 'test-drive' ORDER BY created_at DESC");
                    if ($history && $history->num_rows > 0):
                        while ($h = $history->fetch_assoc()):
                            $s = strtolower(trim($h['status'] ?? 'new'));
                            if ($s === '') $s = 'new';
                            
                            $status_text = 'Đang xử lý';
                            $status_class = 'background: #f1f5f9; color: #475569;';
                            
                            if ($s === 'completed' || $s === 'confirmed') {
                                $status_text = 'Đã xác nhận';
                                $status_class = 'background: #dcfce7; color: #166534;';
                            } elseif ($s === 'cancelled' || $s === 'rejected') {
                                $status_text = 'Đã từ chối';
                                $status_class = 'background: #fee2e2; color: #991b1b;';
                            } elseif ($s === 'new' || $s === 'pending') {
                                $status_text = 'Đã gửi yêu cầu';
                                $status_class = 'background: #e0f2fe; color: #0369a1;';
                            }
                    ?>
                        <tr style="border-bottom: 1px solid #f8fafc;">
                            <td style="padding: 15px 10px;"><?= date('d/m/Y', strtotime($h['created_at'])) ?></td>
                            <td style="padding: 15px 10px; font-weight: 600;"><?= htmlspecialchars($h['car_model']) ?></td>
                            <td style="padding: 15px 10px;"><?= $h['preferred_date'] ? date('d/m/Y', strtotime($h['preferred_date'])) : 'Liên hệ sau' ?></td>
                            <td style="padding: 15px 10px; text-align: right;">
                                <span style="padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; <?= $status_class ?>"><?= $status_text ?></span>
                            </td>
                        </tr>
                    <?php endwhile; else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center; padding: 40px; color: #94a3b8;">
                                Bạn chưa có yêu cầu lái thử nào. Hãy đăng ký ngay phía trên!
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <?php include '../includes/footer.php'; ?>
</body>
</html>
