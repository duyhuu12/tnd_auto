<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>TND ADMINISTRATOR Dashboard</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<body>
<div class="layout">
    <!-- Sidebar -->
     
    <aside class="sidebar">
    <div class="logo">
      <img src="../assets/images/img/logo.png" class="logo-img">
      <span>Quản trị viên</span>
    </div>

    <div class="menu">

      <a href="admin.html">
        <img src="../assets/images/img/dashboard.png" class="menu-png">
        <span>Tổng quan</span>
      </a>


      <!-- Quản lý xe -->
      <div class="menu-group">
        <a class="menu-item">
          <img src="../assets/images/img/icon-car.png" class="menu-png">
          <span>Quản lý xe</span>
          <img src="../assets/images/img/arrow-right.png" class="arrow">
        </a>

        <div class="submenu">
          <a href="dsxe.html">Danh sách xe</a>
          <a href="nhapkho.html">NhẲ­p kho</a>
          <a href="xuatkho.html">XuẲ¥t kho</a>
          <a href="tonkho.html">Tồn kho</a>
          <a href="hinhanh.html">Quản lý hình ảnh xe</a>
          <a href="tinhtrang.html">CẲ­p nhẲ­t tình trạng xe</a>
        </div>
      </div>

      <!-- NgưỐi dùng -->
      <div class="menu-group">
        <a class="menu-item">
          <img src="../assets/images/img/users.png" class="menu-png">
          <span>NgưỐi dùng</span>
          <img src="../assets/images/img/arrow-right.png" class="arrow">
        </a>
        <div class="submenu">
          <a href="user-list.html">Danh sách ngưỐi dùng</a>
          <a href="user-lock.html">Khóa / mở khóa</a>
          <a href="user-edit.html">Chỉnh sỐ­a thông tin</a>
          <a href="user-role.html">PhÃ¢n quyỐn</a>
        </div>
      </div>

      <!-- Bán xe -->
      <div class="menu-group">
        <a class="menu-item">
          <img src="../assets/images/img/sale.png" class="menu-png">
          <span>Bán xe</span>
          <img src="../assets/images/img/arrow-right.png" class="arrow">
        </a>
        <div class="submenu">
          <a href="sale-create.html">Tạo phiếu bán</a>
          <a href="sale-list.html">Danh sách phiếu bán</a>
          <a href="sale-detail.html">Chi tiết phiếu bán</a>
          <a href="sale-edit.html">Chỉnh sỐ­a phiếu</a>
          <a href="sale-delete.html">Hủy / xóa phiếu</a>
        </div>
      </div>

      <!-- Nội dung --> 
      <div class="menu-group">
        <a class="menu-item">
          <img src="../assets/images/img/content.png" class="menu-png">
          <span>Nội dung</span>
          <img src="../assets/images/img/arrow-right.png" class="arrow">
        </a>

        <div class="submenu">
          <a href="news.html">Tin tức</a>
          <a href="promo.html">Khuyến mãi</a>
          <a href="banner.html">Banner quảng cáo</a>
        </div>
      </div>

      <!-- CÃ i đẲ·t -->
       <div class="sidebar-footer">
      <div class="menu-group">
        <a class="menu-item">
          <img src="../assets/images/img/settings.png" class="menu-png">
          <span>CÃ i đẲ·t</span>
          <img src="../assets/images/img/arrow-right.png" class="arrow">
        </a>

        
        <div class="submenu">
          <a href="setting-password.html">Äổi mẲ­t khẲ©u admin</a>
          <a href="setting-admin.html">Quản lý tÃ i khoản admin</a>
          <a href="setting-role.html">PhÃ¢n quyỐn</a>
          <a href="setting-backup.html">Sao lưu & phục hồi</a>
          <a href="setting-system.html">CẲ¥u hình hệ thống</a>
          <a href="setting-log.html">NhẲ­t ký hoạt động</a>
        </div>
      </div>

        <a href="Dang_nhap.html" class="logout">
          <img src="../assets/images/img/logout.png" class="menu-png">
          <span>ÄÄƒng xuẲ¥t</span>
        </a>
      </div>

    </div>
  </aside>
<div class="page active">
  <div class="form-full">

    <h2>ðŸ“¢ Quản lý banner quảng cáo</h2>

    <div class="form-grid-2">

      <div class="form-group full">
        <label>Tiêu đỐ banner</label>
        <input type="text" placeholder="Ví dụ: Mercedes ưu đãi 2026">
      </div>

      <div class="form-group">
        <label>Vị trí hiển thị</label>
        <select>
          <option>Trang chủ</option>
          <option>Trang sản phẲ©m</option>
          <option>Popup</option>
        </select>
      </div>

      <div class="form-group">
        <label>Trạng thái</label>
        <select>
          <option>Hiển thị</option>
          <option>Ẩn</option>
        </select>
      </div>

      <div class="form-group full">
        <label>Ẳ¢nh banner (1920x600)</label>
        <div class="upload-box">ðŸ“· Upload banner</div>
      </div>

      <div class="form-group full">
        <label>Link chuyển hướng</label>
        <input type="text" placeholder="https://...">
      </div>

    </div>

    <div class="form-footer">
      <button class="btn-cancel">Hủy</button>
      <button class="btn-submit">Lưu banner</button>
    </div>

  </div>
</div>
<script>
const currentPage = window.location.pathname.split("/").pop();

document.querySelectorAll(".menu a").forEach(link => {
  const linkPage = link.getAttribute("href");

  if(linkPage === currentPage){
    link.classList.add("active");

    // Nếu lÃ  submenu thì mở menu-group
    const parentGroup = link.closest(".menu-group");
    if(parentGroup){
      parentGroup.classList.add("open");
    }
  }
});
</script>
<script>
document.querySelectorAll('.menu-group .menu-item').forEach(item => {
  item.addEventListener('click', function (e) {
    e.preventDefault(); // ngÄƒn thẲ» <a> nhảy trang

    const group = this.parentElement;

    document.querySelectorAll('.menu-group').forEach(g => {
      if (g !== group) g.classList.remove('open');
    });

    group.classList.toggle('open');
  });
});
</script>
<script>
const sidebar = document.querySelector(".sidebar");

/* Hover mở */
sidebar.addEventListener("mouseenter", () => {
  sidebar.classList.remove("mini");
  sidebar.classList.add("hover-open");

  // mở submenu của menu đang active
  const activeLink = document.querySelector(".menu a.active");

  if (activeLink) {
    const parentGroup = activeLink.closest(".menu-group");
    if (parentGroup) {
      parentGroup.classList.add("open");
    }
  }
});

/* RỐi chuột thu nhỐ */
sidebar.addEventListener("mouseleave", () => {
  sidebar.classList.remove("hover-open");
  sidebar.classList.add("mini");

  // Äóng toÃ n bộ submenu khi mini
  document.querySelectorAll(".menu-group").forEach(g => {
    g.classList.remove("open");
  });
});

/* Click ra ngoÃ i thu nhỐ */
document.addEventListener("click", function (e) {
  if (!sidebar.contains(e.target)) {
    sidebar.classList.add("mini");
    sidebar.classList.remove("hover-open");

    document.querySelectorAll(".menu-group").forEach(g => {
      g.classList.remove("open");
    });
  }
});
</script>
<script>
document.querySelector(".sidebar").addEventListener("click", function (e) {
  e.stopPropagation();
});
</script>
</body>
</html>
