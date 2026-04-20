<?php
require_once 'config/db_config.php';
require_once 'auth/auth.php';
require_once 'includes/helpers.php';

$featured_sql = "SELECT id, brand, model, price, image, status FROM cars WHERE featured = TRUE LIMIT 6";
$featured_result = $conn->query($featured_sql);
$cars_count_result = $conn->query("SELECT COUNT(*) as total FROM cars");
$cars_count = $cars_count_result ? $cars_count_result->fetch_assoc()['total'] : 0;
$categories_result = $conn->query("SELECT categories.*, MIN(cars.price) as min_price FROM categories LEFT JOIN cars ON categories.id = cars.category_id GROUP BY categories.id ORDER BY categories.name");
$categories_count_result = $conn->query("SELECT COUNT(*) as total FROM categories");
$categories_count = $categories_count_result ? $categories_count_result->fetch_assoc()['total'] : 0;
?>
<!doctype html>
<html lang="vi">
  <head>
    <title><?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?> - Trang chủ</title>
    <?php include 'includes/head.php'; ?>
  </head>
  <body>
    <?php include 'includes/header.php'; ?>

    <main>
      <section class="hero">
        <div class="carousel" id="carousel">
          <div class="slides">
            <?php
            $banner_res = $conn->query("SELECT * FROM banners WHERE is_active = TRUE ORDER BY display_order ASC");
            if ($banner_res && $banner_res->num_rows > 0):
                while($b = $banner_res->fetch_assoc()):
            ?>
                <?php 
                    $banner_img = BASE_URL . $b['image_path']; 
                    $encoded_img = implode('/', array_map('rawurlencode', explode('/', $banner_img)));
                ?>
                <div class="slide" style="background-image: url('<?= $encoded_img ?>');">
                  <div class="overlay">
                    <div class="hero-inner container">
                      <div class="hero-text">
                        <h1><?= htmlspecialchars($b['title']) ?></h1>
                        <p><?= htmlspecialchars($b['description']) ?></p>
                        <?php if($b['link_url']): ?>
                        <div class="hero-actions">
                          <a class="btn btn-primary" href="<?= $b['link_url'] ?>"><?= htmlspecialchars($b['button_text'] ?: 'Xem thêm') ?></a>
                        </div>
                        <?php endif; ?>
                      </div>
                    </div>
                  </div>
                </div>
            <?php 
                endwhile;
            else: 
            ?>
            <div class="slide" style="background-image: url('https://porsche-vietnam.vn/wp-content/uploads/2024/12/MA24T4COX0001_low-headbanner-1600x615.jpg');">
              <div class="overlay">
                <div class="hero-inner container">
                  <div class="hero-text">
                    <h1>Đón năm mới - Chốt deal hấp dẫn</h1>
                    <p>Ưu đãi lên tới <strong>220 triệu đồng</strong> cùng gói bảo hành mở rộng và quyền lợi hội viên đặc biệt.</p>
                    <div class="hero-actions">
                      <a class="btn btn-primary" href="cars.php">Tìm xe ngay</a>
                      <a class="btn btn-outline" href="contact.php">Liên hệ tư vấn</a>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="slide" style="background-image:url('https://porsche-vietnam.vn/wp-content/uploads/2018/09/Panamera-G3-headbanner-1600x615.jpg')">
              <div class="overlay">
                <div class="hero-inner container">
                  <div class="hero-text">
                    <h1>Các hãng xe nổi tiếng</h1>
                    <p>Đa dạng mẫu xe, nhiều dòng xe sang nổi tiếng và luôn được cập nhật theo xu hướng mới.</p>
                    <div class="hero-actions">
                      <a class="btn btn-primary" href="cars.php">Khám phá</a>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <?php endif; ?>
          </div>
          <button class="arrow arrow-left" id="prev">‹</button>
          <button class="arrow arrow-right" id="next">›</button>
          <div class="dots" id="dots"></div>
        </div>
      </section>

      <section class="featured">
        <div class="container">
          <div class="section-title-wrap">
            <div class="section-badge">⭐ Xe nổi bật</div>
            <h2 class="section-title">Những mẫu xe được yêu thích nhất</h2>
            <p class="section-subtitle">Khám phá các dòng xe premium đang gây sốt tại TND Auto</p>
          </div>
          <?php if ($featured_result && $featured_result->num_rows > 0): ?>
          <div class="cards">
            <?php 
              while ($car = $featured_result->fetch_assoc()): 
                $display_image = fix_image_path($car['image']);
            ?>
            <article class="card" style="position: relative;">
              <div class="card-img-wrap">
                <img src="<?php echo htmlspecialchars($display_image); ?>" alt="<?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?>" onerror="this.src='<?= BASE_URL ?>assets/images/img/car.png'" loading="lazy">
                <div style="position: absolute; top: 12px; right: 12px; background: #fef3c7; color: #d97706; padding: 4px 8px; border-radius: 6px; font-weight: 700; font-size: 11px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); display: flex; align-items: center; gap: 4px; z-index: 10;">
                    <span>🔥</span> HOT
                </div>
              </div>
              <div class="card-body">
                <h3><a href="car-detail.php?id=<?php echo $car['id']; ?>" class="stretched-link" style="text-decoration: none; color: inherit;"><?php echo htmlspecialchars(format_car_name($car['brand'], $car['model'])); ?></a></h3>
                <div class="price" style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;"><span style="color:#64748b; font-size:13px; font-weight:600;">Chỉ từ</span><?php echo render_price_html($car['price'], $car['old_price'] ?? null); ?></div>
              </div>
            </article>
            <?php endwhile; ?>
          </div>
          <?php else: ?>
          <p class="muted" style="text-align:center;">Chưa có xe nổi bật nào. Vui lòng quay lại sau.</p>
          <?php endif; ?>
        </div>
      </section>

      <section class="price-list">
        <div class="container">
          <h2 class="section-title">Bảng giá xe theo phân khúc</h2>
          <div class="price-cards">
            <?php if ($categories_result && $categories_result->num_rows > 0): ?>
              <?php while ($category = $categories_result->fetch_assoc()): 
                  $min_price = (float)$category['min_price'];
                  $price_text = $min_price > 0 ? "Từ " . format_currency_short($min_price) : "Liên hệ";
              ?>
              <a class="price-card" href="cars.php?category=<?php echo urlencode($category['name']); ?>">
                <div class="price-badge"><?php echo htmlspecialchars($category['name']); ?></div>
                <div class="price-meta"><?= $price_text ?></div>
              </a>
              <?php endwhile; ?>
            <?php else: ?>
              <a class="price-card" href="cars.php?price=under-500">
                <div class="price-badge">Dưới 500 triệu</div>
                <div class="price-meta">Tiết kiệm</div>
              </a>
              <a class="price-card" href="cars.php?price=500-800">
                <div class="price-badge">500 - 800 triệu</div>
                <div class="price-meta">Tầm trung</div>
              </a>
              <a class="price-card" href="cars.php?price=800-1000">
                <div class="price-badge">800 triệu - 1 tỷ</div>
                <div class="price-meta">Cao cấp</div>
              </a>
              <a class="price-card" href="cars.php?price=above-1b">
                <div class="price-badge">Trên 1 tỷ</div>
                <div class="price-meta">Xe sang</div>
              </a>
            <?php endif; ?>
          </div>
        </div>
      </section>


      <section class="stats">
        <div class="stats-inner">
          <div class="stats-container">
          <div class="stats-header">
            <div class="stats-badge">📊 Con số thực tế</div>
            <h2 class="section-title">Thống kê TND Auto</h2>
            <p class="stats-subtitle">Những con số nói lên tất cả</p>
          </div>
          <div class="stats-grid">
            <div class="stat-item">
              <div class="stat-icon">🚗</div>
              <div class="stat-content">
                <div class="stat-number" data-count="<?php echo $cars_count; ?>" data-suffix="+">0+</div>
                <div class="stat-label">Mẫu xe đa dạng</div>
              </div>
            </div>
            <div class="stat-item">
              <div class="stat-icon">🏷️</div>
              <div class="stat-content">
                <div class="stat-number" data-count="<?php echo $categories_count; ?>" data-suffix="">0</div>
                <div class="stat-label">Danh mục xe</div>
              </div>
            </div>
            <div class="stat-item">
              <div class="stat-icon">⭐</div>
              <div class="stat-content">
                <div class="stat-number" data-count="100" data-suffix="%">0%</div>
                <div class="stat-label">Hài lòng khách hàng</div>
              </div>
            </div>
            <div class="stat-item">
              <div class="stat-icon">🛎️</div>
              <div class="stat-content">
                <div class="stat-number">24/7</div>
                <div class="stat-label">Hỗ trợ tư vấn</div>
              </div>
            </div>
          </div> <!-- stats-grid -->
          </div> <!-- stats-container -->
        </div> <!-- stats-inner -->
      </section>
      <script>
      (function() {
        function animateCount(el) {
          const target = parseInt(el.dataset.count);
          const suffix = el.dataset.suffix || '';
          if (isNaN(target)) return;
          let start = 0;
          const duration = 1800;
          const step = Math.ceil(target / (duration / 16));
          const timer = setInterval(() => {
            start += step;
            if (start >= target) { start = target; clearInterval(timer); }
            el.textContent = start + suffix;
          }, 16);
        }
        const observer = new IntersectionObserver((entries) => {
          entries.forEach(e => {
            if (e.isIntersecting) {
              e.target.querySelectorAll('.stat-number[data-count]').forEach(animateCount);
              observer.unobserve(e.target);
            }
          });
        }, { threshold: 0.3 });
        document.querySelectorAll('.stats').forEach(s => observer.observe(s));
      })();
      </script>


      <section class="cta-section">
        <div class="container cta-inner">
          <div class="cta-text">
            <h2>Khó chọn? Để chúng tôi giúp bạn</h2>
            <p>Liên hệ với đội ngũ tư vấn bán hàng để được hỗ trợ tìm chiếc xe phù hợp nhất.</p>
          </div>
          <a class="btn btn-primary" href="contact.php">Liên hệ ngay</a>
        </div>
      </section>
    </main>

    <?php include 'includes/footer.php'; ?>
  </body>
</html>
