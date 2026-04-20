<?php
require_once '../config/db_config.php';
require_once '../auth/auth.php';
require_once '../includes/helpers.php';

$car_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($car_id === 0) {
    header('Location: ' . BASE_URL . 'cars.php');
    exit;
}

// Fetch car with gallery and colors (Synced with Admin Logic)
$sql = "SELECT c.*, categories.name AS category_name,
        (SELECT GROUP_CONCAT(ci.image_path) FROM car_images ci WHERE ci.car_id = c.id) as gallery,
        (SELECT GROUP_CONCAT(CONCAT(color_name, '|', color_code, '|', image_path) SEPARATOR '||') 
         FROM car_color_images cci WHERE cci.car_id = c.id) as colors_raw
        FROM cars c
        LEFT JOIN categories ON c.category_id = categories.id
        WHERE c.id = ?
        GROUP BY c.id";

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $car_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: ' . BASE_URL . 'cars.php');
    exit;
}

$car = $result->fetch_assoc();

// Prepare Gallery Array
$gallery_images = [];
$primary_img = fix_image_path($car['image']);
$gallery_images[] = $primary_img;

if (!empty($car['gallery'])) {
    foreach (explode(',', $car['gallery']) as $img) {
        $gallery_images[] = fix_image_path($img);
    }
}
$gallery_images = array_values(array_unique(array_filter($gallery_images)));

// Prepare Colors Array
$colors = [];
if (!empty($car['colors_raw'])) {
    $color_items = explode('||', $car['colors_raw']);
    foreach ($color_items as $item) {
        $parts = explode('|', $item);
        if (count($parts) === 3) {
            $colors[] = [
                'name'  => $parts[0],
                'code'  => $parts[1],
                'image' => fix_image_path($parts[2])
            ];
        }
    }
}

$main_image = $primary_img;

$related_sql = "SELECT id, brand, model, price, image, status, stock_quantity FROM cars WHERE brand = ? AND id != ? LIMIT 4";
$related_stmt = $conn->prepare($related_sql);
$related_stmt->bind_param('si', $car['brand'], $car_id);
$related_stmt->execute();
$related_cars = $related_stmt->get_result();
?>
<!doctype html>
<html lang="vi">
  <head>
    <title><?php echo htmlspecialchars(format_car_name($car['brand'], $car['model'])); ?> - <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <?php include '../includes/head.php'; ?>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/car-detail.css">
  </head>
  <body>
    <?php include '../includes/header.php'; ?>

    <main class="container">
      <nav class="breadcrumb">
        <a href="<?= BASE_URL ?>index.php">Trang chủ</a> /
        <a href="<?= BASE_URL ?>cars.php">Danh sách xe</a> /
        <span><?php echo htmlspecialchars(format_car_name($car['brand'], $car['model'])); ?></span>
      </nav>

      <div class="car-detail-layout">
        <div class="car-detail-image">
          <div class="car-gallery">
            <div class="car-gallery-main">
              <button type="button" class="gallery-nav prev" id="prevBtn" aria-label="Ảnh trước"><span>&#10094;</span></button>
              <img id="mainCarImage" src="<?php echo htmlspecialchars($main_image); ?>" alt="<?php echo htmlspecialchars(format_car_name($car['brand'], $car['model'])); ?>">
              <button type="button" class="gallery-nav next" id="nextBtn" aria-label="Ảnh tiếp theo"><span>&#10095;</span></button>
            </div>

            <?php if (count($gallery_images) > 1): ?>
            <div class="car-gallery-thumbs">
              <?php foreach ($gallery_images as $index => $image): ?>
              <button type="button" class="car-gallery-thumb<?php echo $index === 0 ? ' is-active' : ''; ?>" data-image="<?php echo htmlspecialchars($image); ?>">
                <img src="<?php echo htmlspecialchars($image); ?>" alt="Thumbnail <?= $index + 1 ?>">
              </button>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>
          </div>
        </div>

        <div class="car-detail-info">
          <div style="margin-bottom: 15px;">
            <?php echo get_status_badge($car['status'], $car['stock_quantity']); ?>
            <?php if($car['featured']): ?>
              <span class="badge-hot" style="background: #fff7ed; color: #f97316; padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 700; border: 1px solid #ffedd5; text-transform: uppercase;">🔥 Nổi bật</span>
            <?php endif; ?>
          </div>
          <h1><?php echo htmlspecialchars(format_car_name($car['brand'], $car['model'])); ?></h1>
          
          <div class="detail-specs">
            <div class="spec-item">
              <span class="spec-label">Năm Sản Xuất</span> 
              <span class="spec-value"><?php echo htmlspecialchars($car['year']); ?></span>
            </div>
            <div class="spec-item">
              <span class="spec-label">Loại xe</span> 
              <span class="spec-value"><?php echo htmlspecialchars($car['category_name'] ?? 'N/A'); ?></span>
            </div>
            <div class="spec-item">
              <span class="spec-label">Hộp số</span> 
              <span class="spec-value"><?php echo htmlspecialchars($car['transmission'] ?? '---'); ?></span>
            </div>
            <div class="spec-item">
              <span class="spec-label">Động cơ</span> 
              <span class="spec-value"><?php echo htmlspecialchars($car['engine_size'] ?? '---'); ?></span>
            </div>
            <div class="spec-item">
              <span class="spec-label">Nhiên liệu</span> 
              <span class="spec-value"><?php echo htmlspecialchars($car['fuel_type'] ?? '---'); ?></span>
            </div>
            <div class="spec-item">
              <span class="spec-label">Số chỗ ngồi</span> 
              <span class="spec-value"><?php echo ($car['seating_capacity'] ?? 0) > 0 ? $car['seating_capacity'] . ' chỗ' : '---'; ?></span>
            </div>
            <div class="spec-item">
              <span class="spec-label">Tình trạng kho</span> 
              <span class="spec-value"><?php echo htmlspecialchars($car['stock_quantity']); ?> chiếc</span>
            </div>
            <div class="spec-item">
              <span class="spec-label">Hệ dẫn động</span> 
              <span class="spec-value"><?php echo htmlspecialchars($car['drive_type'] ?? '---'); ?></span>
            </div>
            <div class="spec-item">
              <span class="spec-label">Kích thước</span> 
              <span class="spec-value"><?php echo htmlspecialchars($car['dimensions'] ?? '---'); ?></span>
            </div>
            <div class="spec-item">
              <span class="spec-label">Tiêu thụ NL</span> 
              <span class="spec-value"><?php echo htmlspecialchars($car['fuel_consumption'] ?? '---'); ?></span>
            </div>
            <div class="spec-item">
              <span class="spec-label">Thương hiệu</span> 
              <span class="spec-value"><?php echo htmlspecialchars($car['brand']); ?></span>
            </div>
          </div>

          <?php if (!empty($colors)): ?>
          <div class="color-picker-section">
            <div class="color-picker-title">
              <span>MÀU SẮC NGOẠI THẤT</span>
              <span id="currentColorName" style="color: var(--primary); font-weight: 700;">Mặc định</span>
            </div>
            <div class="color-options">
              <button type="button" class="color-btn is-active" 
                      style="background-color: #f1f5f9;" 
                      data-image="<?php echo htmlspecialchars($primary_img); ?>" 
                      data-name="Mặc định"
                      title="Mặc định"></button>
              <?php foreach ($colors as $color): ?>
              <button type="button" class="color-btn" 
                      style="background-color: <?php echo htmlspecialchars($color['code']); ?>;" 
                      data-image="<?php echo htmlspecialchars($color['image']); ?>" 
                      data-name="<?php echo htmlspecialchars($color['name']); ?>"
                      title="<?php echo htmlspecialchars($color['name']); ?>"></button>
              <?php endforeach; ?>
            </div>
          </div>
          <?php endif; ?>

          <div class="car-detail-price">
            <span class="price-label">Giá bán:</span>
            <?php echo render_price_html((float)$car['price'], (float)($car['old_price'] ?? 0)); ?>
          </div>

          <div class="car-detail-description">
            <h3>Chi tiết xe</h3>
            <p><?php echo nl2br(htmlspecialchars($car['description'] ?: 'Không có mô tả chi tiết.')); ?></p>
          </div>

          <div class="car-detail-actions">
            <a href="<?= BASE_URL ?>checkout.php?car_id=<?php echo $car['id']; ?>" class="btn btn-primary btn-large">Đặt ngay</a>
            <a href="<?= BASE_URL ?>quote-request.php?car_id=<?php echo $car['id']; ?>" class="btn btn-outline btn-large">Yêu cầu báo giá</a>
          </div>

        </div>
      </div>

      <?php if ($related_cars && $related_cars->num_rows > 0): ?>
      <section class="related-cars">
        <h2>Xe cùng thương hiệu</h2>
        <div class="cards">
           <?php while ($related = $related_cars->fetch_assoc()): ?>
            <article class="card">
              <img src="<?php echo fix_image_path($related['image']); ?>" alt="<?= htmlspecialchars($related['model']) ?>" onerror="this.src='<?= BASE_URL ?>assets/images/img/car.png'" loading="lazy">
              <div class="card-body">
                <div style="margin-bottom: 8px;"><?php echo get_status_badge($related['status'], $related['stock_quantity']); ?></div>
                <h3><?php echo htmlspecialchars(format_car_name($related['brand'], $related['model'])); ?></h3>
                <p class="price" style="font-size: 15px; color: var(--primary); font-weight: 700; text-align: center;"><?php echo format_price($related['price']); ?></p>
                <div class="card-actions" style="display: flex; gap: 8px; justify-content: center;">
                  <a class="btn btn-outline" href="car-detail.php?id=<?php echo $related['id']; ?>" style="flex: 1; padding: 8px; font-size: 14px;">Chi tiết</a>
                  <a class="btn btn-primary" href="checkout.php?car_id=<?php echo $related['id']; ?>" style="flex: 1; padding: 8px; font-size: 14px;">Đặt mua</a>
                </div>
              </div>
            </article>
           <?php endwhile; ?>
        </div>
      </section>
      <?php endif; ?>
    </main>

    <?php include '../includes/footer.php'; ?>
    <script>
      const mainImg = document.getElementById('mainCarImage');
      const currentColorName = document.getElementById('currentColorName');
      const galleryImages = <?php echo json_encode($gallery_images); ?>;
      let currentIndex = 0;

      function updateMainImage(index) {
          if (index < 0) index = galleryImages.length - 1;
          if (index >= galleryImages.length) index = 0;
          currentIndex = index;
          
          mainImg.src = galleryImages[currentIndex];
          
          // Sync thumbs
          document.querySelectorAll('.car-gallery-thumb').forEach((t, i) => {
              t.classList.toggle('is-active', i === currentIndex);
          });

          // Reset color picker if not matched
          document.querySelectorAll('.color-btn').forEach(b => b.classList.remove('is-active'));
          if(currentColorName) currentColorName.innerText = "Mặc định";
      }

      // Prev/Next Buttons
      const prevBtn = document.getElementById('prevBtn');
      const nextBtn = document.getElementById('nextBtn');

      if (prevBtn && nextBtn) {
          prevBtn.addEventListener('click', () => updateMainImage(currentIndex - 1));
          nextBtn.addEventListener('click', () => updateMainImage(currentIndex + 1));
          
          // Hide arrows if only 1 image
          if (galleryImages.length <= 1) {
              prevBtn.style.display = 'none';
              nextBtn.style.display = 'none';
          }
      }
      
      // Gallery Thumbs
      document.querySelectorAll('.car-gallery-thumb').forEach((thumb, index) => {
          thumb.addEventListener('click', function() {
              updateMainImage(index);
          });
      });

      // Color Picker Logic
      document.querySelectorAll('.color-btn').forEach(btn => {
          btn.addEventListener('click', function() {
              const imgSrc = this.dataset.image;
              const name = this.dataset.name;
              
              mainImg.src = imgSrc;
              if(currentColorName) currentColorName.innerText = name;
              
              document.querySelectorAll('.color-btn').forEach(b => b.classList.remove('is-active'));
              this.classList.add('is-active');
              
              // Optional: Highlight corresponding thumb and update currentIndex
              document.querySelectorAll('.car-gallery-thumb').forEach((t, idx) => {
                  t.classList.remove('is-active');
                  if(t.dataset.image === imgSrc) {
                      t.classList.add('is-active');
                      currentIndex = idx;
                  }
              });
          });
      });
    </script>
  </body>
</html>
