<?php
// 1. Kết nối Database
require_once 'admin_bootstrap.php';
$conn->set_charset("utf8mb4");

// Đảm bảo bảng promotions tồn tại
$conn->query("CREATE TABLE IF NOT EXISTS promotions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    discount_percent INT,
    apply_for VARCHAR(100),
    start_date DATE,
    end_date DATE,
    banner VARCHAR(255),
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Cột old_price
$check_old = $conn->query("SHOW COLUMNS FROM cars LIKE 'old_price'");
if ($check_old->num_rows == 0) {
    $conn->query("ALTER TABLE cars ADD COLUMN old_price DECIMAL(15,2) DEFAULT NULL AFTER price");
}

$message = "";

// --- XỬ LÝ XÓA KHUYẾN MÃI (HOÀN GIÁ GỐC) ---
if (isset($_GET['delete_id'])) {
    $del_id = intval($_GET['delete_id']);
    // Lấy thông tin khuyến mãi trước khi xóa
    $promo_res = $conn->query("SELECT * FROM promotions WHERE id = $del_id");
    $promo = $promo_res->fetch_assoc();

    if ($promo) {
        $apply_for = $promo['apply_for'];
        $conn->begin_transaction();
        try {
            // 1. Khôi phục giá gốc cho xe
            $where_clause = ($apply_for === 'All') ? "1=1" : "brand = '" . $conn->real_escape_string($apply_for) . "'";
            
            // Chỉ khôi phục những xe có old_price (có nghĩa là đang bị áp dụng giảm giá)
            $restore_sql = "UPDATE cars SET price = old_price, old_price = NULL WHERE $where_clause AND old_price IS NOT NULL";
            $conn->query($restore_sql);

            // 2. Xóa bản ghi khuyến mãi
            $conn->query("DELETE FROM promotions WHERE id = $del_id");

            $conn->commit();
            header("Location: promotion-add.php?msg=deleted");
            exit();
        } catch (Exception $e) {
            $conn->rollback();
            $message = "<div class='alert error'>Lỗi khi khôi phục giá: " . $e->getMessage() . "</div>";
        }
    }
}

// --- XỬ LÝ THÊM MỚI ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $conn->real_escape_string($_POST['name']);
    $discount = intval($_POST['discount']);
    $apply_for = $conn->real_escape_string($_POST['apply_for']);
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $description = $conn->real_escape_string($_POST['description']);

    $conn->begin_transaction();
    try {
        $sql = "INSERT INTO promotions (name, discount_percent, apply_for, start_date, end_date, description) 
                VALUES ('$name', $discount, '$apply_for', '$start_date', '$end_date', '$description')";
        $conn->query($sql);

        $where_clause = ($apply_for === 'All') ? "1=1" : "brand = '$apply_for'";
        
        // Cập nhật giá thật. Chú ý: nếu chưa có old_price thì mới lưu price vào old_price
        $update_cars = "UPDATE cars 
                        SET old_price = IFNULL(old_price, price), 
                            price = price * (1 - $discount / 100) 
                        WHERE $where_clause";
        $conn->query($update_cars);

        $conn->commit();
        $message = "<div class='alert success'>✅ Đã tạo khuyến mãi và cập nhật giá mới thành công!</div>";
    } catch (Exception $e) {
        $conn->rollback();
        $message = "<div class='alert error'>❌ Lỗi: " . $e->getMessage() . "</div>";
    }
}

// Lấy danh sách hãng
$brands_res = $conn->query("SELECT DISTINCT brand FROM cars");
$brands = [];
while($b = $brands_res->fetch_assoc()) $brands[] = $b['brand'];

// Lấy lịch sử
$history = $conn->query("SELECT * FROM promotions ORDER BY id DESC LIMIT 10");
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Khuyến Mãi - <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .form-card { background: white; padding: 40px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); max-width: 900px; margin: 0 auto 30px; }
        .alert { padding: 15px; border-radius: 12px; margin-bottom: 25px; text-align: center; font-weight: 700; }
        .success { background: #dcfce7; color: #15803d; }
        .error { background: #fee2e2; color: #b91c1c; }
        .form-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .full { grid-column: span 2; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #475569; }
        input, select, textarea { width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px; font-size: 14px; }
        .btn-submit { background: #2563eb; color: white; border: none; padding: 12px 30px; border-radius: 10px; cursor: pointer; font-weight: 600; transition: 0.3s; }
        .btn-submit:hover { background: #1d4ed8; }
        
        .history-card { background: white; padding: 30px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); max-width: 900px; margin: 0 auto; }
        .history-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .history-table th { text-align: left; padding: 12px; background: #f8fafc; color: #64748b; font-size: 11px; text-transform: uppercase; }
        .history-table td { padding: 12px; border-bottom: 1px solid #f1f5f9; font-size: 13px; }
        .badge { padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: 800; }
        .badge-discount { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
        .btn-del { color: #ef4444; background: none; border: none; cursor: pointer; font-size: 16px; padding: 5px; }
        .btn-del:hover { color: #b91c1c; }
    </style>
</head>
<body>
<div class="layout">
    <?php include 'sidebar.php'; ?>

    <main class="main">
        <?php include 'topbar.php'; ?>

        <section class="content" style="padding: 30px;">
            <div class="form-card">
                <div class="page-header" style="margin-bottom: 30px; border-bottom: 1px solid #f1f5f9; padding-bottom: 20px;">
                    <h2 style="margin: 0;">🏷️ Kích hoạt Khuyến mãi & Giảm giá</h2>
                    <p style="color: #64748b;">(Lưu ý: Khi xóa khuyến mãi, xe sẽ tự động trở về giá gốc)</p>
                </div>

                <?= $message ?>

                <form method="POST">
                    <div class="form-grid-2">
                        <div class="form-group full">
                            <label>Tên chương trình cực ngắn gọn</label>
                            <input type="text" name="name" placeholder="Ví dụ: Sale Thứ 6" required>
                        </div>
                        <div class="form-group">
                            <label>Mức giảm (%)</label>
                            <input type="number" name="discount" placeholder="10" min="1" max="90" required>
                        </div>
                        <div class="form-group">
                            <label>Hãng xe áp dụng</label>
                            <select name="apply_for">
                                <option value="All">Toàn bộ kho xe</option>
                                <?php foreach($brands as $brand): ?>
                                    <option value="<?= htmlspecialchars($brand) ?>"><?= htmlspecialchars($brand) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Từ ngày</label>
                            <input type="date" name="start_date" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Đến ngày</label>
                            <input type="date" name="end_date" required>
                        </div>
                        <div class="form-group full">
                            <label>Mô tả áp dụng</label>
                            <textarea name="description" rows="2" placeholder="Ghi chú thêm..."></textarea>
                        </div>
                    </div>
                    <div class="form-footer" style="margin-top: 25px;">
                        <button type="submit" class="btn-submit">🚀 Áp dụng giảm giá ngay</button>
                    </div>
                </form>
            </div>

            <div class="history-card">
                <h3 style="margin-bottom: 15px;">📜 Lịch sử và Quản lý</h3>
                <table class="history-table">
                    <thead>
                        <tr>
                            <th>Tên</th>
                            <th>Hãng</th>
                            <th>Mức giảm</th>
                            <th>Hết hạn</th>
                            <th style="text-align: right;">Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($history && $history->num_rows > 0): ?>
                            <?php while($h = $history->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($h['name']) ?></strong></td>
                                    <td><?= htmlspecialchars($h['apply_for']) ?></td>
                                    <td><span class="badge badge-discount">-<?= $h['discount_percent'] ?>%</span></td>
                                    <td><?= date('d/m/y', strtotime($h['end_date'])) ?></td>
                                    <td style="text-align: right;">
                                        <button class="btn-del" onclick="confirmDelete(<?= $h['id'] ?>, '<?= addslashes($h['name']) ?>')">🗑️ gỡ bỏ</button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" style="text-align: center; color: #94a3b8; padding: 20px;">Trống.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>

<script>
function confirmDelete(id, name) {
    Swal.fire({
        title: 'Gỡ bỏ khuyến mãi?',
        text: "Hệ thống sẽ xóa chương trình \"" + name + "\" và khôi phục lại giá gốc cho toàn bộ xe bị ảnh hưởng!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Đồng ý gỡ bỏ',
        cancelButtonText: 'Hủy'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'promotion-add.php?delete_id=' + id;
        }
    });
}

const params = new URLSearchParams(window.location.search);
if (params.get('msg') === 'deleted') {
    Swal.fire('Đã gỡ bỏ!', 'Khuyến mãi đã được xóa và giá xe đã trở về như cũ.', 'success').then(() => {
        window.history.replaceState({}, document.title, window.location.pathname);
    });
}
</script>
</body>
</html>
