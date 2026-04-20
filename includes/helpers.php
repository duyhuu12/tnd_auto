<?php
/**
 * Super Path Resolver for TND Auto
 * Normalizes image paths from database to display correctly on front-end
 */
function fix_image_path($path) {
    if (empty($path)) {
        return BASE_URL . 'assets/images/img/car.png';
    }
    
    // Normalize slashes and trim dots/slashes
    $p = str_replace('\\', '/', $path);
    $p = trim($p, ' ./'); 
    
    // Remove redundant base prefixes but keep subfolders
    $redundant_prefixes = [
        'assets/images/', 'assets/Image/', 'Assers/images/', 'Assers/Image/',
        'assets/', 'Assers/'
    ];
    
    $clean_p = $p;
    foreach ($redundant_prefixes as $pref) {
        if (stripos($clean_p, $pref) === 0) {
            $clean_p = substr($clean_p, strlen($pref));
            break;
        }
    }
    
    // Now re-prefix correctly
    if (stripos($p, 'web/') === 0) {
        // Keep web/ at root
        $p = $p;
    } else {
        // Everything else goes to assets/images/
        $p = 'assets/images/' . $clean_p;
    }
    
    // Fix case where common folder might be doubled up
    $p = str_ireplace('assets/images/assets/images/', 'assets/images/', $p);
    $p = str_ireplace('assets/images/images/', 'assets/images/', $p);
    
    // Handle full URLs
    if (strpos($p, 'http') === 0) {
        return $p;
    }
    
    // Concatenate with BASE_URL
    $final_url = BASE_URL . ltrim($p, '/');
    
    // URL-encode parts but keep slashes
    $parts = explode('/', $final_url);
    $encoded_parts = array_map('rawurlencode', $parts);
    
    // Special case: if it accidentally encoded the colon in http:// (though handled above)
    return implode('/', $encoded_parts);
}

/**
 * Get status badge HTML
 */
function get_status_badge($status, $stock = 1) {
    if ($stock <= 0 && (empty($status) || $status == 'Còn hàng')) {
        $status = 'Hết hàng';
    }
    
    $stt = !empty($status) ? $status : 'Còn hàng';
    $style = 'background-color: #e8f5e9; color: #1c6f20; border: 1px solid #c8e6c9;'; // Còn hàng - xanh
    
    if ($stt == 'Đã đặt cọc') {
        $style = 'background-color: #fff8e1; color: #ffb300; border: 1px solid #ffecb3;'; // Vàng
    } elseif ($stt == 'Đã bán' || $stt == 'Hết hàng') {
        $style = 'background-color: #fdeaea; color: #eb5757; border: 1px solid #ffcdd2;'; // Đỏ
    } elseif ($stt == 'Đang sửa') {
        $style = 'background-color: #f4f4f5; color: #909399; border: 1px solid #e4e4e7;'; // Xám
    }
    
    return '<span class="status-badge" style="padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 700; display: inline-flex; align-items: center; gap: 5px; text-transform: uppercase; ' . $style . '"><i style="font-size: 8px;">●</i> ' . htmlspecialchars($stt) . '</span>';
}

/**
 * Format Currency for Vietnam
 */
function format_price($price) {
    if (empty($price) || $price == 0) return 'Liên hệ';
    return number_format($price, 0, ',', '.') . ' ₫';
}

/**
 * Render Price HTML block (handles discount / old price)
 */
function render_price_html($price, $old_price = null) {
    if (empty($price) || $price == 0) return '<span class="price-val">Liên hệ</span>';
    
    $html = '<span class="price-block" style="display:inline-flex; align-items:center; gap:6px; flex-wrap:wrap;">';
    if ($old_price > $price) {
        $html .= '<span class="old-price" style="text-decoration: line-through; color: #94a3b8; font-size: 0.85em; margin-right: 8px;">' . format_price($old_price) . '</span>';
        $html .= '<span class="price-val" style="color: #ef4444; font-weight: 700;">' . format_price($price) . '</span>';
    } else {
        $html .= '<span class="price-val" style="font-weight: 700;">' . format_price($price) . '</span>';
    }
    $html .= '</span>';
    return $html;
}
/**
 * Format Currency Short (Tiền Việt vắn tắt: tỷ, triệu)
 */
function format_currency_short($price) {
    if (empty($price) || $price == 0) return 'Liên hệ';
    
    if ($price >= 1000000000) {
        return round($price / 1000000000, 1) . ' tỷ';
    } elseif ($price >= 1000000) {
        return round($price / 1000000, 0) . ' triệu';
    }
    
    return number_format($price, 0, ',', '.') . ' ₫';
}

/**
 * Log activity to database
 */
function log_activity($action) {
    global $conn;
    
    // Get current user data
    $user = (function_exists('current_user')) ? current_user() : null;
    $username = 'Khách';
    
    if ($user) {
        $username = $user['username'] ?? $user['email'] ?? 'User-' . $user['id'];
    }
    
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'N/A';
    if ($ip === '::1') {
        $ip = '127.0.0.1';
    }
    
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'N/A';
    
    $stmt = $conn->prepare("INSERT INTO activity_logs (username, action, ip_address, user_agent) VALUES (?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("ssss", $username, $action, $ip, $ua);
        $stmt->execute();
        $stmt->close();
    }
}

/**
 * Format Car Name (Prevents Brand Duplication)
 */
function format_car_name($brand, $model) {
    if (empty($brand)) return $model;
    if (empty($model)) return $brand;
    
    // If model already starts with brand, return just model
    if (stripos($model, $brand) === 0) {
        return $model;
    }
    
    return $brand . ' ' . $model;
}

