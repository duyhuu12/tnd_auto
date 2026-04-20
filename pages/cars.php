<?php
require_once '../config/db_config.php';
require_once '../auth/auth.php';
require_once '../includes/helpers.php';

function executeSelect(mysqli $conn, string $sql, array $params = [], string $types = ''): mysqli_result
{
    if (empty($params)) {
        $result = $conn->query($sql);
        if (!$result) {
            throw new RuntimeException($conn->error);
        }
        return $result;
    }

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException($conn->error);
    }

    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    return $stmt->get_result();
}

function buildCarFilters(string $searchQuery, string $brandFilter, string $categoryFilter, string $priceFilter): array
{
    $sql = " FROM cars
        LEFT JOIN categories ON cars.category_id = categories.id
        WHERE 1=1";
    $params = [];
    $types = '';

    if ($searchQuery !== '') {
        $like = "%{$searchQuery}%";
        $sql .= " AND (cars.brand LIKE ? OR cars.model LIKE ? OR cars.description LIKE ?)";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $types .= 'sss';
    }

    if ($brandFilter !== '') {
        $sql .= " AND cars.brand = ?";
        $params[] = $brandFilter;
        $types .= 's';
    }

    if ($categoryFilter !== '') {
        $sql .= " AND categories.name = ?";
        $params[] = $categoryFilter;
        $types .= 's';
    }

    if ($priceFilter !== '') {
        switch ($priceFilter) {
            case 'under-500':
                $sql .= " AND cars.price < 500000000";
                break;
            case '500-800':
                $sql .= " AND cars.price BETWEEN 500000000 AND 800000000";
                break;
            case '800-1000':
                $sql .= " AND cars.price BETWEEN 800000000 AND 1000000000";
                break;
            case 'above-1b':
                $sql .= " AND cars.price >= 1000000000";
                break;
        }
    }

    return [$sql, $params, $types];
}

function renderCarItem(array $car): string
{
    $base_url = BASE_URL;
    $image = fix_image_path($car['image']);
    $name = htmlspecialchars(format_car_name($car['brand'], $car['model']));
    $year = htmlspecialchars((string) $car['year']);
    $id = (int) $car['id'];
    $status_badge = get_status_badge($car['status'] ?? '', $car['stock_quantity'] ?? 1);
    $hot_badge = ($car['featured'] == 1) ? '<div style="background: #fef3c7; color: #d97706; padding: 4px 8px; border-radius: 6px; font-weight: 700; font-size: 11px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); display: flex; align-items: center; gap: 4px; border: 1px solid #fde68a;"><span>🔥</span> HOT</div>' : '';
    
    // Gọi hàm render_price_html để xử lý hiển thị giá
    $price_html = render_price_html((float) $car['price'], (float) ($car['old_price'] ?? 0));

    return <<<HTML
<article class="car-item">
    <div class="car-image">
        <img src="{$image}" alt="{$name}" onerror="this.src='{$base_url}assets/images/img/car.png'" loading="lazy">
        <div style="position: absolute; top: 10px; right: 10px; z-index: 2; display: flex; flex-direction: column; gap: 6px; align-items: flex-end;">
            {$hot_badge}
            {$status_badge}
        </div>
    </div>
    <div class="car-info">
        <h3><a href="car-detail.php?id={$id}" class="stretched-link" style="text-decoration: none; color: inherit;">{$name}</a></h3>
        <p class="car-year">Năm: {$year}</p>
        <div class="car-price">{$price_html}</div>
    </div>
</article>
HTML;
}

$price_filter = trim($_GET['price'] ?? '');
$category_filter = trim($_GET['category'] ?? '');
$search_query = trim($_GET['q'] ?? '');
$brand_filter = trim($_GET['brand'] ?? '');
$offset = max(0, (int) ($_GET['offset'] ?? 0));
$page_size = 100; // Hiển thị nhiều xe cùng lúc, không cần tải thêm
$is_ajax = isset($_GET['ajax']) && $_GET['ajax'] === '1';

[$filter_sql, $params, $types] = buildCarFilters($search_query, $brand_filter, $category_filter, $price_filter);

$count_result = executeSelect($conn, "SELECT COUNT(*) AS total" . $filter_sql, $params, $types);
$total_cars = (int) (($count_result->fetch_assoc()['total'] ?? 0));

$data_params = $params;
$data_params[] = $page_size;
$data_params[] = $offset;
$data_types = $types . 'ii';

$result = executeSelect($conn, "SELECT cars.*, categories.name AS category_name" . $filter_sql . " ORDER BY cars.featured DESC, cars.created_at DESC LIMIT ? OFFSET ?", $data_params, $data_types);

if ($is_ajax) {
    $items = [];
    while ($car = $result->fetch_assoc()) {
        $items[] = $car;
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'html' => implode('', array_map('renderCarItem', $items)),
        'loadedCount' => $offset + count($items),
        'hasMore' => ($offset + count($items)) < $total_cars,
        'total' => $total_cars
    ]);
    exit;
}

$categories = executeSelect($conn, "SELECT categories.*, COUNT(cars.id) AS car_count FROM categories LEFT JOIN cars ON cars.category_id = categories.id GROUP BY categories.id, categories.name ORDER BY categories.name");
$brands = executeSelect($conn, "SELECT DISTINCT brand FROM cars WHERE brand IS NOT NULL AND brand <> '' ORDER BY brand");

$initial_loaded = $offset + $result->num_rows;
$has_more = $initial_loaded < $total_cars;
?>
<!doctype html>
<html lang="vi">
<head>
    <title>Danh sách xe - <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <?php include '../includes/head.php'; ?>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/cars.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <main class="cars-page container">
        <section class="page-head">
            <div class="page-head-content">
                <div class="page-head-text">
                    <h1>Danh sách xe</h1>
                    <p class="muted">Tổng cộng: <span><?= $total_cars ?></span> xe</p>
                </div>
            </div>
        </section>

        <div class="cars-layout">
            <aside class="filters category-sidebar">
                <form action="cars.php" method="GET" class="filter-form">
                    <div class="filter-block">
                        <h3>Tìm kiếm</h3>
                        <div class="search-input-group">
                            <input type="text" name="q" value="<?= htmlspecialchars($search_query) ?>" placeholder="Tên xe, hãng xe...">
                        </div>
                    </div>

                    <div class="filter-block">
                        <h3>Hãng xe</h3>
                        <select name="brand">
                            <option value="">Tất cả hãng</option>
                            <?php while ($b = $brands->fetch_assoc()): ?>
                                <option value="<?= htmlspecialchars($b['brand']) ?>" <?= $brand_filter === $b['brand'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($b['brand']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="filter-block">
                        <h3>Phân loại</h3>
                        <select name="category">
                            <option value="">Tất cả loại xe</option>
                            <?php 
                            $categories->data_seek(0);
                            while ($category = $categories->fetch_assoc()): ?>
                                <option value="<?= htmlspecialchars($category['name']) ?>" <?= $category_filter === $category['name'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($category['name']) ?> (<?= $category['car_count'] ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="filter-block">
                        <h3>Khoảng giá</h3>
                        <select name="price">
                            <option value="">Tất cả mức giá</option>
                            <option value="under-500" <?= $price_filter === 'under-500' ? 'selected' : '' ?>>Dưới 500 triệu</option>
                            <option value="500-800" <?= $price_filter === '500-800' ? 'selected' : '' ?>>500 - 800 triệu</option>
                            <option value="800-1000" <?= $price_filter === '800-1000' ? 'selected' : '' ?>>800 triệu - 1 tỷ</option>
                            <option value="above-1b" <?= $price_filter === 'above-1b' ? 'selected' : '' ?>>Trên 1 tỷ</option>
                        </select>
                    </div>

                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary w-100">Lọc xe</button>
                        <?php if ($search_query !== '' || $brand_filter !== '' || $category_filter !== '' || $price_filter !== ''): ?>
                            <a href="cars.php" class="btn btn-outline w-100" style="margin-top: 10px; text-decoration: none; display: flex; align-items: center; justify-content: center; height: 45px;">Xóa bộ lọc</a>
                        <?php endif; ?>
                    </div>
                </form>
            </aside>

            <div class="cars-content">
                <div class="cars-grid" id="carsGrid">
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($car = $result->fetch_assoc()): ?>
                            <?= renderCarItem($car) ?>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="empty-state">Không tìm thấy xe nào.</p>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>
