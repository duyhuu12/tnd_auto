<?php
// 1. KẾT NỐI DATABASE
require_once 'admin_bootstrap.php';
if ($conn->connect_error) die("Lỗi kết nối: " . $conn->connect_error);
$conn->set_charset("utf8mb4");

// 2. XỬ LÝ LỌC TRẠNG THÁI
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';
$where_clause = "";
if ($filter_status != '' && $filter_status != 'Tất cả trạng thái') {
    $where_clause = " WHERE o.status = '$filter_status' ";
}

// 3. TRUY VẤN DỮ LIỆU
$sql = "SELECT o.*, u.full_name, c.brand, c.model, 
        CONCAT(c.brand, ' ', c.model) as car_name 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        LEFT JOIN order_items oi ON o.id = oi.order_id 
        LEFT JOIN cars c ON oi.car_id = c.id 
        $where_clause
        ORDER BY o.id DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Danh sách phiếu bán - <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .page-header h2 { display: flex; align-items: center; gap: 10px; }
        .status { padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .status.done { background: #dcfce7; color: #15803d; }
        .status.pending { background: #fef3c7; color: #b45309; }
        .status.confirm { background: #e0f2fe; color: #0369a1; }
        .status.cancel { background: #fee2e2; color: #b91c1c; }
        .actions { display: flex; gap: 8px; }
        .btn-action { width: 32px; height: 32px; border-radius: 8px; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: 0.2s; }
        .btn-view { background: #f1f5f9; color: #475569; }
        .btn-edit { background: #e0f2fe; color: #0369a1; }
        .btn-del { background: #fee2e2; color: #b91c1c; }
    </style>
</head>
<body>
    <div class="layout">
        <?php include 'sidebar.php'; ?>

        <main class="main">
            <?php include 'topbar.php'; ?>

            <section class="content" style="padding: 30px;">
                <div class="page-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                    <div>
                        <h2>📊 Danh sách phiếu bán</h2>
                        <p style="color: #64748b;">Quản lý doanh thu và lịch sử bán hàng.</p>
                    </div>
                    <div class="page-actions" style="display: flex; gap: 10px;">
                        <input type="text" id="searchInput" placeholder="🔍 Tìm khách hàng..." onkeyup="searchTable()" style="padding: 10px 15px; border: 1px solid #d1d5db; border-radius: 8px; width: 250px;">
                        <button class="btn-add" onclick="location='sale-create.php'" style="background: #2563eb; color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-weight: 600;">+ Tạo phiếu mới</button>
                    </div>
                </div>
                <?php if(isset($_GET['msg']) && $_GET['msg'] == 'updated'): ?>
                    <div style="background: #dcfce7; color: #15803d; padding: 12px; margin-bottom: 20px; border-radius: 8px; font-weight: 600; text-align: center;">
                        ✅ Cập nhật trạng thái phiếu bán thành công!
                    </div>
                <?php endif; ?>

                <div class="form-card" style="padding: 0; overflow: hidden;">
                    <table class="table" style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="text-align: left; background: #f8fafc; border-bottom: 2px solid #f1f5f9;">
                                <th style="padding: 15px;">Mã đơn</th>
                                <th>Khách hàng</th>
                                <th>Xe giao dịch</th>
                                <th>Tổng tiền</th>
                                <th>Trạng thái</th>
                                <th>Hành động</th>
                            </tr>
                        </thead>
                        <tbody id="saleTable">
                            <?php if ($result && $result->num_rows > 0): ?>
                                <?php while($row = $result->fetch_assoc()): ?>
                                    <tr style="border-bottom: 1px solid #f8fafc;">
                                        <td style="padding: 15px;"><strong>#<?= $row['id'] ?></strong></td>
                                        <td><strong><?= htmlspecialchars($row['customer_name'] ?: ($row['full_name'] ?: 'Khách vãng lai')) ?></strong></td>
                                        <td><?= htmlspecialchars($row['car_name']) ?></td>
                                        <td><span style="font-weight: 700; color: #2563eb;"><?= number_format($row['total_amount'], 0, ',', '.') ?> VNĐ</span></td>
                                        <td>
                                            <?php 
                                                $status_map = [
                                                    'delivered' => ['class' => 'done', 'text' => 'Đã bàn giao xe'],
                                                    'completed' => ['class' => 'done', 'text' => 'Đã bàn giao xe'],
                                                    'pending'   => ['class' => 'pending', 'text' => 'Chờ xử lý'],
                                                    'confirmed' => ['class' => 'confirm', 'text' => 'Đã xác nhận'],
                                                    'cancelled' => ['class' => 'cancel', 'text' => 'Đã hủy']
                                                ];
                                                $stt = $status_map[$row['status']] ?? ['class' => '', 'text' => ($row['status'] ?: 'N/A')];
                                            ?>
                                            <span class="status <?= $stt['class'] ?>"><?= $stt['text'] ?></span>
                                        </td>
                                        <td>
                                            <div class="actions">
                                                <button class="btn-action btn-view" onclick="view(<?= $row['id'] ?>)" title="Xem">👁️</button>
                                                <button class="btn-action btn-edit" onclick="edit(<?= $row['id'] ?>)" title="Sửa">✏️</button>
                                                <button class="btn-action btn-del" onclick="del(<?= $row['id'] ?>)" title="Xóa">🗑️</button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="6" style="text-align:center; padding: 40px; color: #94a3b8;">Không có dữ liệu phiếu bán nào.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

<script>
function view(id){ location.href = "sale-detail.php?id=" + id; }
function edit(id){ location.href = "sale-edit.php?id=" + id; }

function del(id){ 
    Swal.fire({
        title: 'Bạn có chắc chắn?',
        text: "Phiếu bán #" + id + " sẽ bị xóa vĩnh viễn!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Đồng ý xóa',
        cancelButtonText: 'Hủy'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = '../handlers/delete_order_handler.php?id=' + id;
        }
    });
}

function searchTable() {
    let input = document.getElementById("searchInput").value.toUpperCase();
    let rows = document.getElementById("saleTable").getElementsByTagName("tr");
    for (let i = 0; i < rows.length; i++) {
        let nameCol = rows[i].getElementsByTagName("td")[1];
        if (nameCol) {
            let textValue = nameCol.textContent || nameCol.innerText;
            rows[i].style.display = textValue.toUpperCase().indexOf(input) > -1 ? "" : "none";
        }
    }
}

const urlParams = new URLSearchParams(window.location.search);
if (urlParams.get('msg') === 'deleted') {
    Swal.fire('Thành công!', 'Đã xóa phiếu bán thành công.', 'success').then(() => {
        window.history.replaceState({}, document.title, window.location.pathname);
        setTimeout(() => window.location.reload(), 100);
    });
}
</script>
</body>
</html>
