<?php
// Auto-generate breadcrumb and page title based on current page
$current_page = basename($_SERVER['PHP_SELF']);

$page_map = [
    'admin.php'          => ['title' => 'Tổng quan',           'group' => null],
    'dsxe.php'           => ['title' => 'Danh sách xe',        'group' => 'Quản lý xe'],
    'categories.php'     => ['title' => 'Phân khúc xe',        'group' => 'Quản lý xe'],
    'nhapkho.php'        => ['title' => 'Nhập kho',            'group' => 'Quản lý xe'],
    'xuatkho.php'        => ['title' => 'Xuất kho',            'group' => 'Quản lý xe'],
    'tonkho.php'         => ['title' => 'Báo cáo tồn kho',     'group' => 'Quản lý xe'],
    'hinhanh.php'        => ['title' => 'Hình ảnh',            'group' => 'Quản lý xe'],
    'tinhtrang.php'      => ['title' => 'Tình trạng xe',       'group' => 'Quản lý xe'],
    'user-list.php'      => ['title' => 'Danh sách người dùng','group' => 'Người dùng'],
    'user-edit.php'      => ['title' => 'Chỉnh sửa người dùng','group' => 'Người dùng'],
    'user-lock.php'      => ['title' => 'Khóa tài khoản',      'group' => 'Người dùng'],
    'sale-create.php'    => ['title' => 'Tạo phiếu bán',       'group' => 'Bán xe'],
    'sale-list.php'      => ['title' => 'Danh sách phiếu',     'group' => 'Bán xe'],
    'sale-detail.php'    => ['title' => 'Chi tiết phiếu bán',  'group' => 'Bán xe'],
    'sale-edit.php'      => ['title' => 'Chỉnh sửa phiếu',     'group' => 'Bán xe'],
    'orders.php'         => ['title' => 'Yêu cầu mua xe',      'group' => 'Bán xe'],
    'requests.php'       => ['title' => 'Yêu cầu khách hàng',  'group' => 'Tiếp thị'],
    'news-list.php'      => ['title' => 'Danh sách tin tức',   'group' => 'Tin tức'],
    'news-add.php'       => ['title' => 'Thêm bài viết',       'group' => 'Tin tức'],
    'news-edit.php'      => ['title' => 'Chỉnh sửa bài viết',  'group' => 'Tin tức'],
    'news-detail.php'    => ['title' => 'Chi tiết bài viết',   'group' => 'Tin tức'],
    'banners.php'        => ['title' => 'Quản lý banner',      'group' => 'Tiếp thị'],
    'promotion-add.php'  => ['title' => 'Thêm khuyến mãi',     'group' => 'Tiếp thị'],
    'inventory-report.php'=>['title' => 'Báo cáo tổng hợp',   'group' => 'Báo cáo'],
    'setting-system.php' => ['title' => 'Cấu hình hệ thống',  'group' => 'Cài đặt'],
    'setting-log.php'    => ['title' => 'Nhật ký hoạt động',  'group' => 'Cài đặt'],
    'setting-backup.php' => ['title' => 'Sao lưu dữ liệu',    'group' => 'Cài đặt'],
    'admin-profile.php'  => ['title' => 'Hồ sơ Admin',        'group' => null],
];

$info = $page_map[$current_page] ?? ['title' => 'Trang quản trị', 'group' => null];
$page_title = $info['title'];
$group = $info['group'];

$admin_name = $currentAdmin['full_name'] ?? $currentAdmin['email'] ?? 'Quản trị viên';
?>
<header class="topbar">
    <div class="topbar-left">
        <div class="topbar-page-title"><?= $page_title ?></div>
        <div class="topbar-breadcrumb">
            <a href="<?= BASE_URL ?>admin/admin.php">🏠 Dashboard</a>
            <?php if ($group): ?>
                <span>/</span>
                <span><?= $group ?></span>
            <?php endif; ?>
            <?php if ($current_page !== 'admin.php'): ?>
                <span>/</span>
                <span style="color: #2563eb; font-weight: 600;"><?= $page_title ?></span>
            <?php endif; ?>
        </div>
    </div>

    <div class="profile">
        <img src="<?= BASE_URL ?>assets/images/img/profile.png" class="profile-icon" alt="Profile">
        <div class="profile-text">
            <span><?= htmlspecialchars($admin_name) ?></span>
            <small>Quản trị viên</small>
        </div>
    </div>
</header>
