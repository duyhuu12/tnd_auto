<footer class="site-footer">
  <div class="container footer-content">
    <div class="footer-section">
      <h4>Về TND Auto</h4>
      <ul>
        <li><a href="#">Giới thiệu</a></li>
        <li><a href="<?= BASE_URL ?>news.php">Tin tức</a></li>
        <li><a href="<?= BASE_URL ?>contact.php">Liên hệ</a></li>
      </ul>
    </div>
    <div class="footer-section">
      <h4>Hỗ trợ</h4>
      <ul>
        <li><a href="#">FAQ</a></li>
        <li><a href="#">Điều khoản</a></li>
        <li><a href="#">Chính sách bảo mật</a></li>
      </ul>
    </div>
    <div class="footer-section">
      <h4>Thông tin liên hệ</h4>
      <p>Email: <?= htmlspecialchars(get_setting('site_email', 'info@tndauto.vn')) ?></p>
      <p>Hotline: <?= htmlspecialchars(get_setting('site_hotline', '1800 xxxx')) ?></p>
      <p>Địa chỉ: <?= htmlspecialchars(get_setting('site_address', '123 Đường ABC, TP. HCM')) ?></p>
    </div>
  </div>
  <div class="footer-bottom">
    <p>© 2024 TND Auto. Bảo lưu mọi quyền.</p>
  </div>
</footer>

<?php echo render_floating_social_links(); ?>
<script src="<?= BASE_URL ?>assets/js/main.js" defer></script>
