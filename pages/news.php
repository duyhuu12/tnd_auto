<?php
require_once '../config/db_config.php';
require_once '../auth/auth.php';
require_once '../includes/helpers.php';

$sql = "SELECT news.*, users.full_name as author_name FROM news
        LEFT JOIN users ON news.author_id = users.id
        WHERE news.status = 'published'
        ORDER BY news.published_date DESC LIMIT 12";
$result = $conn->query($sql);
?>
<!doctype html>
<html lang="vi">
  <head>
    <title>Tin tức - <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <?php include '../includes/head.php'; ?>
    <link rel="stylesheet" href="assets/css/news.css">
  </head>
  <body>
    <?php include '../includes/header.php'; ?>

    <main class="container">
      <section class="news-page-head">
        <h1>Tin tức & Khuyến mãi</h1>
        <p class="muted">Cập nhật những tin tức mới nhất về xe hơi, khuyến mãi và chương trình đặc biệt từ TND Auto.</p>
      </section>

      <?php if ($result && $result->num_rows > 0): ?>
          <?php $featured = $result->fetch_assoc(); 
            $featured_image = fix_image_path($featured['image']);
          ?>
          <article class="featured-news" style="margin-bottom: 48px;">
            <div class="featured-image">
              <?php if ($featured_image): ?>
                <img src="<?php echo htmlspecialchars($featured_image); ?>" alt="<?php echo htmlspecialchars($featured['title']); ?>">
              <?php endif; ?>
            </div>
            <div class="featured-content">
              <h2><?php echo htmlspecialchars($featured['title']); ?></h2>
              <p class="featured-meta">
                <span class="date"><?php echo date('d/m/Y', strtotime($featured['published_date'])); ?></span>
              </p>
              <p class="featured-excerpt"><?php echo htmlspecialchars(substr(strip_tags(html_entity_decode($featured['content'], ENT_QUOTES | ENT_HTML5, 'UTF-8')), 0, 250)); ?>...</p>
              <a href="news-detail.php?id=<?php echo $featured['id']; ?>" class="btn btn-primary">Đọc thêm</a>
            </div>
          </article>

          <div class="news-grid">
            <?php while ($news = $result->fetch_assoc()): 
              $news_image = fix_image_path($news['image']);
            ?>
            <article class="news-card">
              <?php if ($news_image): ?>
              <div class="news-thumbnail">
                <img src="<?php echo htmlspecialchars($news_image); ?>" alt="<?php echo htmlspecialchars($news['title']); ?>">
                <div class="news-overlay"></div>
              </div>
              <?php endif; ?>
              <div class="news-content">
                <div class="news-header">
                  <h3><?php echo htmlspecialchars($news['title']); ?></h3>
                  <p class="news-meta">
                    <span class="author"><?php echo htmlspecialchars($news['author_name'] ?? 'TND AUTO'); ?></span> •
                    <span class="date"><?php echo date('d/m/Y', strtotime($news['published_date'])); ?></span>
                  </p>
                </div>
                <p class="news-excerpt"><?php echo htmlspecialchars(substr(strip_tags(html_entity_decode($news['content'], ENT_QUOTES | ENT_HTML5, 'UTF-8')), 0, 120)) . '...'; ?></p>
                <a href="news-detail.php?id=<?php echo $news['id']; ?>" class="news-link">Đọc thêm</a>
              </div>
            </article>
            <?php endwhile; ?>
          </div>
      <?php else: ?>
        <div class="no-articles">
          <p class="muted">Chưa có tin tức nào. Vui lòng quay lại sau.</p>
        </div>
      <?php endif; ?>
    </main>
    <?php include '../includes/footer.php'; ?>
  </body>
</html>
