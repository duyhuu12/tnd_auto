<?php
require_once '../config/db_config.php';
require_once '../auth/auth.php';
require_once '../includes/helpers.php';

$news_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($news_id === 0) {
    header('Location: ' . BASE_URL . 'news.php');
    exit;
}

$sql = "SELECT news.*, users.full_name as author_name FROM news
        LEFT JOIN users ON news.author_id = users.id
        WHERE news.id = ? AND news.status = 'published'";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $news_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: ' . BASE_URL . 'news.php');
    exit;
}

$news = $result->fetch_assoc();
$news_image = fix_image_path($news['image']);

// Fetch other news for sidebar
$related_news = $conn->query("SELECT id, title, published_date, image FROM news WHERE id != $news_id AND status = 'published' ORDER BY published_date DESC LIMIT 5");
?>
<!doctype html>
<html lang="vi">
<head>
    <title><?php echo htmlspecialchars($news['title']); ?> - <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <?php include '../includes/head.php'; ?>
    <style>
        .news-detail-page { padding: 40px 0 80px; }
        .news-detail-wrap { display: grid; grid-template-columns: minmax(0, 1fr) 350px; gap: 40px; }
        .news-article { background: #fff; border-radius: 20px; overflow: hidden; box-shadow: var(--shadow-md); border: 1px solid var(--border); }
        .news-main-image { width: 100%; height: 450px; object-fit: cover; }
        .news-article-content { padding: 40px; }
        .news-detail-meta { display: flex; align-items: center; gap: 15px; color: var(--muted); font-size: 14px; margin-bottom: 20px; }
        .news-article-content h1 { font-size: 36px; line-height: 1.3; margin-bottom: 25px; color: var(--text-dark); }
        .news-body { line-height: 1.8; color: var(--text-light); font-size: 17px; }
        .news-body p { margin-bottom: 20px; }
        
        .news-sidebar { position: sticky; top: 100px; height: fit-content; }
        .sidebar-widget { background: #fff; border-radius: 20px; padding: 25px; border: 1px solid var(--border); margin-bottom: 25px; box-shadow: var(--shadow-sm); }
        .widget-title { font-size: 18px; font-weight: 700; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 2px solid var(--primary); }
        .related-item { display: flex; gap: 12px; margin-bottom: 18px; text-decoration: none; align-items: center; }
        .related-thumb { width: 80px; height: 60px; border-radius: 8px; object-fit: cover; flex-shrink: 0; }
        .related-info h4 { font-size: 14px; color: var(--text-dark); line-height: 1.4; margin-bottom: 4px; }
        .related-info small { color: var(--muted); font-size: 12px; }

        @media (max-width: 1024px) { .news-detail-wrap { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <main class="container news-detail-page">
        <div class="news-detail-wrap">
            <article class="news-article">
                <?php if ($news['image']): ?>
                <img src="<?php echo $news_image; ?>" alt="<?php echo htmlspecialchars($news['title']); ?>" class="news-main-image">
                <?php endif; ?>
                
                <div class="news-article-content">
                    <div class="news-detail-meta">
                        <span>Bởi <strong><?php echo htmlspecialchars($news['author_name'] ?? 'TND AUTO'); ?></strong></span>
                        <span>•</span>
                        <span><?php echo date('d/m/Y', strtotime($news['published_date'])); ?></span>
                    </div>
                    <h1><?php echo htmlspecialchars($news['title']); ?></h1>
                    
                    <div class="news-body">
                        <?php echo $news['content']; ?>
                    </div>
                </div>
            </article>

            <aside class="news-sidebar">
                <div class="sidebar-widget">
                    <h3 class="widget-title">Tin tức khác</h3>
                    <div class="related-list">
                        <?php if ($related_news && $related_news->num_rows > 0): ?>
                            <?php while ($r = $related_news->fetch_assoc()): ?>
                            <a href="news-detail.php?id=<?php echo $r['id']; ?>" class="related-item">
                                <img src="<?php echo fix_image_path($r['image']); ?>" alt="" class="related-thumb" onerror="this.src='assets/images/img/car.png'">
                                <div class="related-info">
                                    <h4><?php echo htmlspecialchars($r['title']); ?></h4>
                                    <small><?php echo date('d/m/Y', strtotime($r['published_date'])); ?></small>
                                </div>
                            </a>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="muted" style="font-size: 13px;">Chưa có tin tức liên quan.</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="sidebar-widget">
                    <h3 class="widget-title">Hỗ trợ khách hàng</h3>
                    <p style="font-size: 14px; color: var(--muted); margin-bottom: 20px;">Bạn cần tư vấn thêm về sản phẩm hoặc dịch vụ?</p>
                    <a href="contact.php" class="btn btn-primary" style="width: 100%; text-align: center;">Liên hệ ngay</a>
                </div>
            </aside>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>
