<?php
require_once '../config/db_config.php';
require_once '../auth/auth.php';

$news_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($news_id === 0) {
    die('Bài viết không tồn tại!');
}

$sql = "SELECT news.*, users.full_name as author_name FROM news
        LEFT JOIN users ON news.author_id = users.id
        WHERE news.id = ? AND news.status = 'published'";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $news_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die('Bài viết không tồn tại!');
}

$article = $result->fetch_assoc();

$related_sql = "SELECT * FROM news WHERE status = 'published' AND id != ? ORDER BY published_date DESC LIMIT 4";
$related_stmt = $conn->prepare($related_sql);
$related_stmt->bind_param('i', $news_id);
$related_stmt->execute();
$related_articles = $related_stmt->get_result();
?>
<!doctype html>
<html lang="vi">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?php echo htmlspecialchars($article['title']); ?> - <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/news-detail.css">
  </head>
  <body>
    <header class="site-header">
      <div class="container header-inner">
        <a class="logo" href="index.php">
          <img src="../assets/images/Image/logoTND.jpg" alt="TND Auto">
        </a>
        <nav class="main-nav">
          <ul>
            <li><a href="index.php">Trang chủ</a></li>
            <li><a href="cars.php">Danh sách xe</a></li>
            <li><a href="news.php">Tin tức</a></li>
            <li><a href="contact.php">Liên hệ</a></li>
          </ul>
        </nav>
        <div class="header-actions">
          <?php echo render_auth_links(); ?>
        </div>
      </div>
    </header>

    <main class="container">
      <nav class="breadcrumb">
        <a href="index.php">Trang chủ</a> /
        <a href="news.php">Tin tức</a> /
        <span><?php echo htmlspecialchars(substr($article['title'], 0, 50)); ?></span>
      </nav>

      <header class="article-header">
        <h1><?php echo htmlspecialchars($article['title']); ?></h1>
        <div class="article-meta">
          <div class="author-info">
            <div class="author-avatar">
              <?php echo strtoupper(substr($article['author_name'] ?? 'A', 0, 1)); ?>
            </div>
            <div class="author-details">
              <p class="author-name"><?php echo htmlspecialchars($article['author_name'] ?? 'Admin'); ?></p>
              <p class="publish-date"><?php echo date('d/m/Y - H:i', strtotime($article['published_date'])); ?></p>
            </div>
          </div>
          <div class="article-share">
            <button class="share-btn" title="Chia sẲ»">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="18" cy="5" r="3"></circle>
                <circle cx="6" cy="12" r="3"></circle>
                <circle cx="18" cy="19" r="3"></circle>
                <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line>
                <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line>
              </svg>
            </button>
          </div>
        </div>
      </header>

      <?php if ($article['image']): ?>
      <div class="article-image">
        <img src="<?php echo htmlspecialchars($article['image']); ?>" alt="<?php echo htmlspecialchars($article['title']); ?>">
      </div>
      <?php endif; ?>

      <article class="article-content">
        <?php echo nl2br(htmlspecialchars($article['content'])); ?>
      </article>

      <footer class="article-footer">
        <div class="article-tags">
          <span class="tag">Tin tức</span>
          <span class="tag">TND Auto</span>
        </div>
        <div class="article-actions">
          <a href="news.php" class="btn btn-outline">â† Quay lại tin tức</a>
        </div>
      </footer>

      <?php if ($related_articles && $related_articles->num_rows > 0): ?>
      <section class="related-articles">
        <h2>Bài viết liên quan</h2>
        <div class="articles-grid">
          <?php while ($related = $related_articles->fetch_assoc()): ?>
          <article class="article-card">
            <?php if ($related['image']): ?>
            <div class="article-card-image">
              <img src="<?php echo htmlspecialchars($related['image']); ?>" alt="<?php echo htmlspecialchars($related['title']); ?>">
            </div>
            <?php endif; ?>
            <div class="article-card-content">
              <h3><?php echo htmlspecialchars($related['title']); ?></h3>
              <p class="article-card-date"><?php echo date('d/m/Y', strtotime($related['published_date'])); ?></p>
              <p class="article-card-excerpt"><?php echo htmlspecialchars(substr($related['content'], 0, 80)); ?>...</p>
              <a href="news-detail.php?id=<?php echo $related['id']; ?>" class="read-more">ĐỐc thêm â†’</a>
            </div>
          </article>
          <?php endwhile; ?>
        </div>
      </section>
      <?php endif; ?>
    </main>

    <script src="../assets/js/news-detail.js" defer></script>
  <?php echo render_floating_social_links(); ?>
  </body>
</html>
