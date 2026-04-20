<?php global $conn; ?>
<header class="site-header">
  <div class="container header-inner">
    <a class="logo" href="<?= BASE_URL ?>index.php">
      <img src="<?= BASE_URL . get_setting('site_logo', 'assets/images/logoTND.jpg') ?>" alt="<?= get_setting('site_name', 'TND Auto') ?>">
    </a>

    <nav class="main-nav">
      <ul>
        <li class="has-dropdown">
          <a href="#" aria-haspopup="true" aria-expanded="false">Showroom</a>
          <ul class="sub-menu">
            <li><a href="<?= BASE_URL ?>cars.php">Xe mới</a></li>
            <li><a href="<?= BASE_URL ?>test-drive.php">Đăng ký lái thử</a></li>
            <li><a href="<?= BASE_URL ?>showroom.php">Không gian đại lý</a></li>
          </ul>
        </li>
        <li>
          <a href="<?= BASE_URL ?>cars.php">Tìm xe</a>
        </li>
        <li class="has-dropdown">
          <a href="#" aria-haspopup="true" aria-expanded="false">Tiện ích</a>
          <ul class="sub-menu">
            <li><a href="<?= BASE_URL ?>quote-request.php">Báo giá xe</a></li>
            <li><a href="<?= BASE_URL ?>compare.php">So sánh xe</a></li>
            <li><a href="<?= BASE_URL ?>loan-calculator.php">Tính lãi vay</a></li>
            <li><a href="<?= BASE_URL ?>installment.php">Mua trả góp</a></li>
            <li><a href="<?= BASE_URL ?>insurance.php">Bảo hiểm</a></li>
            <li><a href="<?= BASE_URL ?>service.php">Dịch vụ & bảo dưỡng</a></li>
          </ul>
        </li>
        <li>
          <a href="<?= BASE_URL ?>news.php">Tin tức</a>
        </li>
        <li>
          <a href="<?= BASE_URL ?>contact.php">Liên hệ</a>
        </li>
      </ul>
    </nav>

    <div class="header-actions">
      <div class="search-trigger">
        <button class="icon-btn search-toggle" aria-label="Mở tìm kiếm"><img src="<?= BASE_URL ?>assets/images/search.png" alt=""></button>
        <div class="search-dropdown" aria-hidden="true">
          <form class="dropdown-search" action="<?= BASE_URL ?>cars.php">
            <input type="search" name="q" placeholder="Tìm mẫu xe, hãng, giá..." aria-label="Tìm kiếm">
            <button class="btn btn-search" type="submit">Tìm</button>
          </form>
          <div class="search-suggestions">
            <div class="suggest-title">Gợi ý nhanh</div>
            <ul>
              <li><a href="<?= BASE_URL ?>cars.php?price=under-500">Dưới 500 triệu</a></li>
              <li><a href="<?= BASE_URL ?>cars.php?price=500-800">500 - 800 triệu</a></li>
              <li><a href="<?= BASE_URL ?>cars.php?category=suv">SUV phổ biến</a></li>
              <li><a href="<?= BASE_URL ?>cars.php?category=sedan">Sedan</a></li>
            </ul>
          </div>
        </div>
      </div>
      <div class="notification-trigger">
        <button class="icon-btn" title="Thông báo">
          <img src="<?= BASE_URL ?>assets/images/notification.png" alt="Thông báo">
          <?php if (isset($_SESSION['user_id'])): 
                $uid = $_SESSION['user_id'];
                $unread = $conn->query("SELECT COUNT(*) as total FROM user_notifications WHERE user_id = $uid AND is_read = 0");
                $unread_count = $unread->fetch_assoc()['total'];
                if ($unread_count > 0): ?>
                    <span class="notification-badge"><?= $unread_count ?></span>
                <?php endif; ?>
          <?php endif; ?>
        </button>
        <div class="notification-dropdown">
            <div class="notif-header">
                <span>Thông báo của bạn</span>
                <?php if (isset($_SESSION['user_id'])): ?>
                <div class="notif-actions">
                    <a href="<?= BASE_URL ?>handlers/notification_handler.php?action=read_all" title="Đánh dấu đã đọc">✔️</a>
                    <a href="<?= BASE_URL ?>handlers/notification_handler.php?action=delete_all" title="Xóa tất cả" onclick="return confirm('Xóa tất cả thông báo?')">🗑️</a>
                </div>
                <?php endif; ?>
            </div>
            <div class="notif-list">
                <?php if (isset($_SESSION['user_id'])): 
                    $notifs = $conn->query("SELECT * FROM user_notifications WHERE user_id = $uid ORDER BY created_at DESC LIMIT 10");
                    if ($notifs->num_rows > 0): 
                        while($n = $notifs->fetch_assoc()): ?>
                            <div class="notif-item <?= $n['is_read'] ? '' : 'unread' ?>" onclick="window.location.href='<?= BASE_URL ?>handlers/notification_handler.php?action=read&id=<?= $n['id'] ?>'">
                                <div class="notif-title"><?= htmlspecialchars($n['title']) ?></div>
                                <div class="notif-body"><?= htmlspecialchars($n['message']) ?></div>
                                <div class="notif-time"><?= date('d/m/Y H:i', strtotime($n['created_at'])) ?></div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="notif-empty">Chưa có thông báo nào</div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="notif-empty">Vui lòng đăng nhập để xem</div>
                <?php endif; ?>
            </div>
        </div>
      </div>
      <?php echo render_auth_links(); ?>
      <a href="<?= BASE_URL ?>quote-request.php" class="quote-btn" style="text-decoration: none; display: inline-flex; align-items: center; justify-content: center; padding: 0 16px; font-size: 14px; font-weight: 700; border-radius: 99px; background: linear-gradient(135deg, #2563eb, #3b82f6); color: white; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2); border: none; white-space: nowrap; height: 42px; transition: all 0.3s ease;" onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 15px rgba(37, 99, 235, 0.35)';" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 12px rgba(37, 99, 235, 0.2)';">Báo giá</a>
      <?php echo render_logout_link(); ?>
    </div>
  </div>
</header>
