<?php
// 1. KẾT NỐI DATABASE
require_once 'admin_bootstrap.php';
if ($conn->connect_error) die("Lỗi kết nối: " . $conn->connect_error);
$conn->set_charset("utf8mb4");
require_once '../includes/utility_helpers.php';
ensure_utility_requests_table($conn);

// Kiểm tra và ép thêm cột status nếu vẫn lỗi
$conn->query("ALTER TABLE utility_requests ADD COLUMN IF NOT EXISTS status VARCHAR(20) DEFAULT 'new' AFTER metadata");

// Đảm bảo bảng thông báo tồn tại
$conn->query("CREATE TABLE IF NOT EXISTS user_notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)");

// 2. LẤY DANH SÁCH YÊU CẦU
$sql = "SELECT r.*, u.full_name as user_full_name 
        FROM utility_requests r 
        LEFT JOIN users u ON r.user_id = u.id 
        ORDER BY r.created_at DESC";
$res_requests = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý yêu cầu | TND Administrator</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .status-badge { padding: 5px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; text-transform: uppercase; }
        .status-new { background: #e0f2fe; color: #0369a1; }
        .status-confirmed { background: #dcfce7; color: #166534; }
        .status-rejected { background: #fee2e2; color: #991b1b; }
        .status-completed { background: #f1f5f9; color: #475569; }
        
        .action-btns { display: flex; gap: 5px; }
        .btn-status { padding: 6px 10px; border: none; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 600; transition: 0.2s; }
        .btn-confirm { background: #10b981; color: white; }
        .btn-reject { background: #ef4444; color: white; }
        .btn-confirm:hover { background: #059669; }
        .btn-reject:hover { background: #dc2626; }
    </style>
</head>
<body>
<div class="layout">
    <?php include 'sidebar.php'; ?>
    <main class="main">
        <?php include 'topbar.php'; ?>

        <section class="content" style="padding: 25px;">
            <div class="form-card" style="background: white; padding: 25px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                    <h2 style="margin: 0;">📋 Quản lý Yêu cầu Tiện ích</h2>
                    <div class="header-actions">
                        <?php
                            $count_res = $conn->query("SELECT COUNT(*) as total FROM utility_requests");
                            $total_req = ($count_res) ? $count_res->fetch_assoc()['total'] : 0;
                        ?>
                        <span class="badge" style="background: #e2e8f0; color: #475569; padding: 5px 12px; border-radius: 99px; font-size: 13px; font-weight: 600; margin-right: 10px;">Tổng: <?= $total_req ?> yêu cầu</span>
                        <a href="../handlers/delete_request.php?all=1" onclick="return confirm('Bạn có chắc chắn muốn xóa TẤT CẢ yêu cầu không?')" style="background: #fee2e2; color: #991b1b; padding: 10px 20px; border-radius: 10px; text-decoration: none; font-weight: 600; font-size: 14px; border: 1px solid #fecaca;">🗑️ Xóa tất cả</a>
                    </div>
                </div>
                
                <?php if (isset($_GET['msg'])): ?>
                    <?php if($_GET['msg'] == 'success'): ?>
                        <div style="background: #dcfce7; color: #166534; padding: 12px; border-radius: 8px; margin-bottom: 20px;">✅ Cập nhật trạng thái và gửi thông báo thành công!</div>
                    <?php elseif($_GET['msg'] == 'all_deleted'): ?>
                        <div style="background: #fef2f2; color: #991b1b; padding: 12px; border-radius: 8px; margin-bottom: 20px;">🗑️ Đã xóa toàn bộ các yêu cầu.</div>
                    <?php elseif($_GET['msg'] == 'already_updated'): ?>
                        <div style="background: #fef3c7; color: #92400e; padding: 12px; border-radius: 8px; margin-bottom: 20px;">⚠️ Yêu cầu này đã được cập nhật trạng thái này từ trước.</div>
                    <?php elseif($_GET['msg'] == 'no_changes'): ?>
                        <div style="background: #f1f5f9; color: #475569; padding: 12px; border-radius: 8px; margin-bottom: 20px;">ℹ️ Không có thay đổi nào được ghi lại (Dữ liệu vẫn giữ nguyên).</div>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if (isset($_GET['error'])): ?>
                    <div style="background: #fee2e2; color: #991b1b; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
                        ❌ LỖI: <?= htmlspecialchars($_GET['error']) ?>
                    </div>
                <?php endif; ?>

                <table class="table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="text-align: left; background: #f8fafc; border-bottom: 2px solid #f1f5f9;">
                            <th style="padding: 15px;">Thời gian</th>
                            <th>Loại yêu cầu</th>
                            <th>Khách hàng</th>
                            <th>Nội dung</th>
                            <th>Trạng thái</th>
                            <th style="text-align: right;">Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($res_requests && $res_requests->num_rows > 0): ?>
                            <?php while($req = $res_requests->fetch_assoc()): ?>
                                <tr style="border-bottom: 1px solid #f8fafc;">
                                    <td style="padding: 15px; font-size: 13px; color: #64748b;">
                                        <?= date('H:i d/m/Y', strtotime($req['created_at'])) ?>
                                    </td>
                                    <td>
                                        <?php 
                                            $type_label = $req['request_type'];
                                            $type_color = '#64748b';
                                            switch($req['request_type']) {
                                                case 'test-drive': $type_label = 'Lái thử'; $type_color = '#2563eb'; break;
                                                case 'quote': $type_label = 'Báo giá'; $type_color = '#9333ea'; break;
                                                case 'loan_calculation': $type_label = 'Tính lãi vay'; $type_color = '#059669'; break;
                                                case 'insurance_request': $type_label = 'Bảo hiểm'; $type_color = '#d97706'; break;
                                                case 'service_request': $type_label = 'Dịch vụ'; $type_color = '#db2777'; break;
                                                case 'installment_request': $type_label = 'Trả góp'; $type_color = '#4f46e5'; break;
                                            }
                                        ?>
                                        <b style="color: <?= $type_color ?>;"><?= $type_label ?></b>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($req['name']) ?></strong><br>
                                        <small style="color: #64748b;"><?= htmlspecialchars($req['phone']) ?></small>
                                    </td>
                                    <td style="font-size: 13px;">
                                        Xe: <b><?= htmlspecialchars($req['car_model'] ?? 'N/A') ?></b><br>
                                        <?php if ($req['preferred_date'] && $req['preferred_date'] != '0000-00-00'): ?>
                                            Ngày hẹn: <?= date('d/m/Y', strtotime($req['preferred_date'])) ?><br>
                                        <?php endif; ?>
                                        <?php 
                                            $details = [];
                                            if (!empty($req['metadata'])) {
                                                $meta = json_decode($req['metadata'], true);
                                                if ($req['request_type'] == 'loan_calculation') {
                                                    if(isset($meta['car_price'])) $details[] = "Giá xe: " . number_format($meta['car_price']) . " đ";
                                                    if(isset($meta['loan_months'])) $details[] = "Vay: " . $meta['loan_months'] . " tháng";
                                                } elseif ($req['request_type'] == 'insurance_request') {
                                                    if(isset($meta['insurance_type'])) $details[] = "Loại: " . $meta['insurance_type'];
                                                } elseif ($req['request_type'] == 'service_request') {
                                                    if(isset($meta['service_type'])) $details[] = "Dịch vụ: " . $meta['service_type'];
                                                    if(isset($meta['mileage'])) $details[] = "Km: " . number_format($meta['mileage']);
                                                } elseif ($req['request_type'] == 'installment_request') {
                                                    if(isset($meta['down_payment_ratio'])) $details[] = "Trả trước: " . $meta['down_payment_ratio'];
                                                    if(isset($meta['loan_term'])) $details[] = "Vay: " . $meta['loan_term'];
                                                } else {
                                                    $note = $meta['notes'] ?? $meta['message'] ?? '';
                                                    if($note) $details[] = "Ghi chú: $note";
                                                }
                                            }
                                        ?>
                                        <?php if ($details): ?>
                                            <div style="margin-top: 5px; color: #64748b; font-size: 12px; line-height: 1.4;">
                                                <?= implode('<br>', array_map('htmlspecialchars', $details)) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                            // Lấy giá trị thực tế từ DB, nếu NULL hoặc rỗng thì coi là 'new'
                                            $raw_status = $req['status'] ?? '';
                                            $s = strtolower(trim($raw_status));
                                            
                                            if ($s === '' || $s === 'new') {
                                                $s_label = 'NEW'; 
                                                $s_class = 'status-new';
                                                $is_new = true;
                                            } else { 
                                                $s_label = 'OLD'; 
                                                $s_class = 'status-completed'; 
                                                $is_new = false;
                                            }
                                        ?>
                                        <span class="status-badge <?= $s_class ?>"><?= $s_label ?></span>
                                    </td>
                                    <td style="text-align: right;">
                                        <?php if($is_new): ?>
                                            <div class="action-btns">
                                                <a href="../handlers/request_status_handler.php?id=<?= $req['id'] ?>&status=confirmed" class="btn-status btn-confirm">Duyệt</a>
                                                <a href="../handlers/request_status_handler.php?id=<?= $req['id'] ?>&status=rejected" class="btn-status btn-reject">Từ chối</a>
                                            </div>
                                        <?php else: ?>
                                            <span style="color: #94a3b8; font-size: 13px; font-weight: 500;">✔️ Đã xử lý</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="6" style="text-align: center; padding: 40px; color: #94a3b8;">Chưa có yêu cầu nào.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
</body>
</html>
