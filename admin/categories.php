<?php
require_once 'admin_bootstrap.php';
$conn->set_charset("utf8mb4");

// Lấy danh sách phân khúc và đếm số xe
$sql = "SELECT c.*, COUNT(cars.id) as car_count 
        FROM categories c 
        LEFT JOIN cars ON c.id = cars.category_id 
        GROUP BY c.id 
        ORDER BY c.created_at DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý phân khúc - TND Admin</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .btn { padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer; border: none; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; }
        .btn-primary { background: #2563eb; color: white; }
        .btn-edit { background: #f59e0b; color: white; padding: 6px 12px; border-radius: 6px; font-size: 13px; }
        .btn-delete { background: #ef4444; color: white; padding: 6px 12px; border-radius: 6px; font-size: 13px; margin-left: 5px; }
        
        /* Modal Style */
        .modal { display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.5); z-index: 100; align-items: center; justify-content: center; }
        .modal.active { display: flex; }
        .modal-content { background: white; width: 100%; max-width: 500px; border-radius: 16px; padding: 30px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid #f1f5f9; padding-bottom: 15px; }
        .modal-header h3 { margin: 0; font-size: 18px; color: #1e293b; }
        .close-modal { background: none; border: none; font-size: 24px; color: #94a3b8; cursor: pointer; }
        
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 500; font-size: 14px; }
        .form-group input, .form-group textarea { width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-family: inherit; }
        .modal-footer { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; }
        .btn-cancel { background: #f1f5f9; color: #475569; }
    </style>
</head>
<body>
<div class="layout">
    <?php include 'sidebar.php'; ?>

    <main class="main">
        <?php include 'topbar.php'; ?>

        <section class="content" style="padding: 30px;">
            <div class="page-header">
                <div>
                    <h2 style="margin: 0; color: #1e293b;">🏷️ Quản lý phân khúc</h2>
                    <p style="color: #64748b; margin-top: 5px;">Thêm mới và chỉnh sửa các danh mục xe hiển thị trên website.</p>
                </div>
                <button class="btn btn-primary" onclick="openAddModal()">+ Thêm phân khúc</button>
            </div>

            <div style="background: white; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); overflow: hidden;">
                <table class="table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #f8fafc; text-align: left;">
                            <th style="padding: 15px; border-bottom: 2px solid #e2e8f0; width: 60px;">ID</th>
                            <th style="padding: 15px; border-bottom: 2px solid #e2e8f0;">Tên phân khúc</th>
                            <th style="padding: 15px; border-bottom: 2px solid #e2e8f0;">Mô tả</th>
                            <th style="padding: 15px; border-bottom: 2px solid #e2e8f0; text-align: center;">Số lượng xe</th>
                            <th style="padding: 15px; border-bottom: 2px solid #e2e8f0; text-align: right;">Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result && $result->num_rows > 0): ?>
                            <?php while($row = $result->fetch_assoc()): ?>
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 15px; color: #64748b;">#<?= $row['id'] ?></td>
                                <td style="padding: 15px; font-weight: 600; color: #0f172a;"><?= htmlspecialchars($row['name']) ?></td>
                                <td style="padding: 15px; color: #64748b;"><?= htmlspecialchars($row['description']) ?: '<i>Không có mô tả</i>' ?></td>
                                <td style="padding: 15px; text-align: center;"><span style="background: #eff6ff; color: #2563eb; padding: 4px 10px; border-radius: 99px; font-size: 13px; font-weight: 600;"><?= $row['car_count'] ?></span></td>
                                <td style="padding: 15px; text-align: right;">
                                    <button class="btn-edit" onclick="openEditModal(<?= $row['id'] ?>, '<?= htmlspecialchars(addslashes($row['name'])) ?>', '<?= htmlspecialchars(addslashes($row['description'])) ?>')">Sửa</button>
                                    <button class="btn-delete" onclick="confirmDelete(<?= $row['id'] ?>)">Xóa</button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" style="text-align:center; padding: 30px; color: #64748b;">Chưa có phân khúc nào.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>

<!-- Modal Thêm/Sửa Phân khúc -->
<div class="modal" id="cateModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle">Thêm phân khúc mới</h3>
            <button class="close-modal" onclick="closeModal()">×</button>
        </div>
        <form action="../handlers/category_handler.php" method="POST">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="id" id="cateId" value="">
            
            <div class="form-group">
                <label>Tên phân khúc (bắt buộc)</label>
                <input type="text" name="name" id="cateName" required placeholder="VD: SUV, Sedan, Luxury...">
            </div>
            <div class="form-group">
                <label>Mô tả ngắn</label>
                <textarea name="description" id="cateDesc" rows="3" placeholder="Thông tin thêm về phân khúc này..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-cancel" onclick="closeModal()">Hủy</button>
                <button type="submit" class="btn btn-primary">Lưu lại</button>
            </div>
        </form>
    </div>
</div>

<script>
    const urlParams = new URLSearchParams(window.location.search);
    if(urlParams.get('msg') === 'add_success') Swal.fire('Thành công', 'Đã thêm phân khúc mới!', 'success').then(() => window.history.replaceState({}, document.title, window.location.pathname));
    if(urlParams.get('msg') === 'edit_success') Swal.fire('Thành công', 'Đã cập nhật phân khúc!', 'success').then(() => window.history.replaceState({}, document.title, window.location.pathname));
    if(urlParams.get('msg') === 'del_success') Swal.fire('Đã xóa', 'Phân khúc đã bị xóa!', 'success').then(() => window.history.replaceState({}, document.title, window.location.pathname));

    function openModal() { document.getElementById('cateModal').classList.add('active'); }
    function closeModal() { document.getElementById('cateModal').classList.remove('active'); }

    function openAddModal() {
        document.getElementById('modalTitle').innerText = 'Thêm phân khúc mới';
        document.getElementById('formAction').value = 'add';
        document.getElementById('cateId').value = '';
        document.getElementById('cateName').value = '';
        document.getElementById('cateDesc').value = '';
        openModal();
    }

    function openEditModal(id, name, desc) {
        document.getElementById('modalTitle').innerText = 'Chỉnh sửa phân khúc';
        document.getElementById('formAction').value = 'edit';
        document.getElementById('cateId').value = id;
        document.getElementById('cateName').value = name;
        document.getElementById('cateDesc').value = desc;
        openModal();
    }

    function confirmDelete(id) {
        Swal.fire({
            title: 'Chắc chắn muốn xóa?',
            text: "Lưu ý: Các xe thuộc phân khúc này sẽ bị mất thông tin phân khúc chứ không bị xóa.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Đồng ý xóa',
            cancelButtonText: 'Hủy'
        }).then((result) => {
            if (result.isConfirmed) window.location.href = '../handlers/category_handler.php?action=delete&id=' + id;
        });
    }
</script>
</body>
</html>
