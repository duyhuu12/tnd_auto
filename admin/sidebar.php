<?php
// Sidebar file for admin pages
?>
<aside class="sidebar">
    <div class="logo">
      <img src="<?= BASE_URL . get_setting('site_logo', 'assets/images/logoTND.jpg') ?>" class="logo-img">
      <span><?= get_setting('site_name', 'TND Administrator') ?></span>
    </div>

    <div class="menu">

      <a href="<?= BASE_URL ?>admin/admin.php">
        <img src="<?= BASE_URL ?>assets/images/img/dashboard.png" class="menu-png">
        <span>Tổng quan</span>
      </a>

      <!-- Quản lý xe -->
      <div class="menu-group">
        <a class="menu-item">
          <img src="<?= BASE_URL ?>assets/images/img/icon-car.png" class="menu-png">
          <span>Quản lý xe</span>
          <img src="<?= BASE_URL ?>assets/images/img/arrow-right.png" class="arrow">
        </a>

        <div class="submenu">
          <a href="<?= BASE_URL ?>admin/dsxe.php">Danh sách xe</a>
          <a href="<?= BASE_URL ?>admin/categories.php">Phân khúc</a>
          <a href="<?= BASE_URL ?>admin/nhapkho.php">Nhập kho</a>
          <a href="<?= BASE_URL ?>admin/xuatkho.php">Xuất kho</a>
          <a href="<?= BASE_URL ?>admin/tonkho.php">Tồn kho</a>
          <a href="<?= BASE_URL ?>admin/hinhanh.php">Hình ảnh</a>
          <a href="<?= BASE_URL ?>admin/tinhtrang.php">Tình trạng xe</a>
        </div>
      </div>

      <!-- Người dùng -->
      <div class="menu-group">
        <a class="menu-item">
          <img src="<?= BASE_URL ?>assets/images/img/users.png" class="menu-png">
          <span>Người dùng</span>
          <img src="<?= BASE_URL ?>assets/images/img/arrow-right.png" class="arrow">
        </a>
        <div class="submenu">
          <a href="<?= BASE_URL ?>admin/user-list.php">Danh sách</a>
          <a href="<?= BASE_URL ?>admin/user-lock.php">Khóa / Mở khóa</a>
        </div>
      </div>

      <!-- Bán xe -->
      <div class="menu-group">
        <a class="menu-item">
          <img src="<?= BASE_URL ?>assets/images/img/sale.png" class="menu-png">
          <span>Bán xe</span>
          <img src="<?= BASE_URL ?>assets/images/img/arrow-right.png" class="arrow">
        </a>
        <div class="submenu">
          <a href="<?= BASE_URL ?>admin/sale-create.php">Tạo phiếu bán</a>
          <a href="<?= BASE_URL ?>admin/sale-list.php">Danh sách phiếu</a>
        </div>
      </div>

      <!-- Quản lý yêu cầu (Tiện ích) -->
      <div class="menu-group">
        <a class="menu-item">
          <img src="<?= BASE_URL ?>assets/images/img/dashboard.png" class="menu-png" style="filter: hue-rotate(180deg);">
          <span>Quản lý yêu cầu</span>
          <img src="<?= BASE_URL ?>assets/images/img/arrow-right.png" class="arrow">
        </a>
        <div class="submenu">
          <a href="<?= BASE_URL ?>admin/requests.php">Tất cả yêu cầu</a>
        </div>
      </div>

      <!-- Nội dung --> 
      <div class="menu-group">
        <a class="menu-item">
          <img src="<?= BASE_URL ?>assets/images/img/content.png" class="menu-png">
          <span>Nội dung</span>
          <img src="<?= BASE_URL ?>assets/images/img/arrow-right.png" class="arrow">
        </a>

        <div class="submenu">
          <a href="<?= BASE_URL ?>admin/banners.php">Banner Slider</a>
          <a href="<?= BASE_URL ?>admin/news-list.php">Tin tức</a>
          <a href="<?= BASE_URL ?>admin/promotion-add.php">Khuyến mãi</a>
        </div>
      </div>

      <!-- Cài đặt -->
       <div class="sidebar-footer">
      <div class="menu-group">
        <a class="menu-item">
          <img src="<?= BASE_URL ?>assets/images/img/settings.png" class="menu-png">
          <span>Cài đặt</span>
          <img src="<?= BASE_URL ?>assets/images/img/arrow-right.png" class="arrow">
        </a>

        <div class="submenu">
          <a href="<?= BASE_URL ?>admin/setting-backup.php">Sao lưu</a>
          <a href="<?= BASE_URL ?>admin/setting-system.php">Cấu hình</a>
          <a href="<?= BASE_URL ?>admin/setting-log.php">Nhật ký</a>
          <a href="<?= BASE_URL ?>admin/admin-profile.php">Tài khoản</a>
        </div>
      </div>

        <a href="<?= BASE_URL ?>index.php" class="logout">
          <img src="<?= BASE_URL ?>assets/images/img/profile.png" class="menu-png">
          <span>Về trang chủ</span>
        </a>

        <a href="<?= BASE_URL ?>auth/logout.php" class="logout">
          <img src="<?= BASE_URL ?>assets/images/img/logout.png" class="menu-png">
          <span>Đăng xuất</span>
        </a>
      </div>

    </div>
  </aside>

<div id="nprogress-bar"></div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const currentPage = window.location.pathname.split("/").pop();
    const menuGroups = document.querySelectorAll('.menu-group');
    const loadingBar = document.getElementById('nprogress-bar');

    // Hiệu ứng Loading Bar khi click link
    document.querySelectorAll('.sidebar a').forEach(link => {
        link.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            if (href && !href.startsWith('#') && !this.classList.contains('menu-item')) {
                loadingBar.style.opacity = '1';
                loadingBar.style.width = '70%';
                document.body.classList.add('page-fade-exit');
            }
        });
    });

    // Reset ngay khi trang vừa nạp xong
    loadingBar.style.width = '0%';
    loadingBar.style.opacity = '1';

    // 1. Khôi phục trạng thái từ localStorage
    const openGroups = JSON.parse(localStorage.getItem('admin_sidebar_open') || '[]');
    
    menuGroups.forEach((group, index) => {
        group.dataset.index = index;
        if (openGroups.includes(index.toString())) {
            group.classList.add('open');
        }

        // 2. Tự động mở group chứa trang hiện tại
        const links = group.querySelectorAll('a');
        links.forEach(link => {
            const href = link.getAttribute("href");
            if(href && href.includes(currentPage) && currentPage !== "") {
                link.classList.add("active");
                group.classList.add("open");
            }
        });
    });

    // 3. Xử lý click và lưu trạng thái
    document.querySelectorAll('.menu-group .menu-item').forEach(item => {
        item.addEventListener('click', function (e) {
            e.preventDefault();
            const group = this.closest('.menu-group');
            group.classList.toggle('open');

            const currentlyOpen = [];
            document.querySelectorAll('.menu-group.open').forEach(g => {
                currentlyOpen.push(g.dataset.index);
            });
            localStorage.setItem('admin_sidebar_open', JSON.stringify(currentlyOpen));
        });
    });

    // Hoàn tất loading hiệu ứng
    setTimeout(() => {
        loadingBar.style.width = '100%';
        document.body.classList.remove('page-fade-exit'); // Xóa hiệu ứng mờ
        setTimeout(() => { 
            loadingBar.style.opacity = '0';
        }, 300);
    }, 100);

    // Active cho link lẻ
    document.querySelectorAll(".menu > a").forEach(link => {
        const href = link.getAttribute("href");
        if(href && href.includes(currentPage) && currentPage !== "") {
            link.classList.add("active");
        }
    });
});

// Fix hoàn toàn lỗi trắng/mờ trang khi bấm nút Quay lại (Back button)
window.addEventListener('pageshow', function(event) {
    const loadingBar = document.getElementById('nprogress-bar');
    if (loadingBar) {
        loadingBar.style.width = '100%';
        loadingBar.style.opacity = '0';
    }
    document.body.classList.remove('page-fade-exit');
});
</script>
