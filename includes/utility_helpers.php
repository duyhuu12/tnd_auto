<?php
// Ensure required configs and auth are loaded
require_once __DIR__ . '/../config/db_config.php';
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/helpers.php';

function ensure_utility_requests_table($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS utility_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        request_type VARCHAR(50) NOT NULL,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NULL,
        phone VARCHAR(20) NOT NULL,
        car_model VARCHAR(100) NULL,
        preferred_date DATE NULL,
        metadata JSON NULL,
        status VARCHAR(20) DEFAULT 'new',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )";
    $conn->query($sql);
    
    // Đảm bảo cột status tồn tại (Trường hợp bảng đã được tạo từ trước đó thiếu cột này)
    $checkStatus = $conn->query("SHOW COLUMNS FROM utility_requests LIKE 'status'");
    if ($checkStatus->num_rows === 0) {
        $conn->query("ALTER TABLE utility_requests ADD COLUMN status VARCHAR(20) DEFAULT 'new' AFTER metadata");
    }
}

function utility_insert_request($conn, $payload) {
    ensure_utility_requests_table($conn);
    
    $sql = "INSERT INTO utility_requests (user_id, request_type, name, email, phone, car_model, preferred_date, metadata, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'new')";
    $stmt = $conn->prepare($sql);
    
    $user_id = $payload['user_id'] ?? null;
    $request_type = $payload['request_type'] ?? '';
    $name = $payload['name'] ?? '';
    $email = $payload['email'] ?? null;
    $phone = $payload['phone'] ?? '';
    $car_model = $payload['car_model'] ?? null;
    $preferred_date = $payload['preferred_date'] ?? null;
    $metadata = $payload['metadata'] ?? null;
    
    $stmt->bind_param('isssssss', $user_id, $request_type, $name, $email, $phone, $car_model, $preferred_date, $metadata);
    return $stmt->execute();
}

function utility_prefill_value($currentUser, $key) {
    if (isset($_POST[$key]) && $_POST[$key] !== '') {
        return htmlspecialchars($_POST[$key]);
    }
    if ($currentUser) {
        if ($key === 'name' && isset($currentUser['full_name'])) {
            return htmlspecialchars($currentUser['full_name']);
        }
        if (isset($currentUser[$key])) {
            return htmlspecialchars($currentUser[$key]);
        }
    }
    return '';
}

function render_utility_header($title = 'Tiện ích') {
    echo '<!DOCTYPE html>
<html lang="vi">
<head>
    <title>' . htmlspecialchars($title) . ' - TND Auto</title>' . "\n";
    require_once __DIR__ . '/head.php';
    echo '<link rel="stylesheet" href="' . BASE_URL . 'assets/css/utility-pages.css?v=' . time() . '">' . "\n";
    echo '</head>
<body>' . "\n";
    require_once __DIR__ . '/header.php';
}

function render_utility_nav($activeTab = '') {
    $nav_items = [
        'quote' => ['url' => 'quote-request.php', 'label' => 'Báo giá xe', 'icon' => 'assets/images/img/report.png'],
        'compare' => ['url' => 'compare.php', 'label' => 'So sánh xe', 'icon' => 'assets/images/img/dashboard.png'],
        'loan' => ['url' => 'loan-calculator.php', 'label' => 'Tính lãi vay', 'icon' => 'assets/images/img/price.png'],
        'installment' => ['url' => 'installment.php', 'label' => 'Mua trả góp', 'icon' => 'assets/images/img/sale.png'],
        'insurance' => ['url' => 'insurance.php', 'label' => 'Bảo hiểm', 'icon' => 'assets/images/img/content.png'],
        'service' => ['url' => 'service.php', 'label' => 'Dịch vụ & Bảo dưỡng', 'icon' => 'assets/images/img/settings.png'],
        'contact' => ['url' => 'contact.php', 'label' => 'Liên hệ', 'icon' => 'assets/images/img/profile.png']
    ];

    echo '<div class="container utility-main-container">';
    echo '<aside class="utility-sidebar"><div class="sidebar-block">';
    echo '<h3>Tiện ích</h3>';
    echo '<nav class="sidebar-nav">';
    foreach ($nav_items as $key => $item) {
        $activeClass = ($key === $activeTab) ? ' active' : '';
        echo '<a href="' . BASE_URL . $item['url'] . '" class="' . $activeClass . '">';
        echo '<img src="' . BASE_URL . $item['icon'] . '" alt="" onerror="this.src=\'' . BASE_URL . 'assets/images/img/dashboard.png\'">';
        echo '<span>' . htmlspecialchars($item['label']) . '</span>';
        echo '</a>';
    }
    echo '</nav></div></aside>';
}

function render_utility_footer() {
    echo '</div>'; // .utility-main-container
    require_once __DIR__ . '/footer.php';
    echo '</body>
</html>';
}
