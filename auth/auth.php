<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in()
{
    return !empty($_SESSION['user_id']);
}

function current_user()
{
    static $user = null;
    static $loaded = false;

    if ($loaded) {
        return $user;
    }

    $loaded = true;

    if (!is_logged_in()) {
        return null;
    }

    if (!isset($GLOBALS['conn']) || !($GLOBALS['conn'] instanceof mysqli)) {
        $user = [
            'id' => $_SESSION['user_id'],
            'email' => $_SESSION['user_email'] ?? '',
            'full_name' => $_SESSION['user_name'] ?? 'Tài khoản ' . $_SESSION['user_id']
        ];
        return $user;
    }

    $stmt = $GLOBALS['conn']->prepare("SELECT id, username, email, password, full_name, phone, address, role, created_at FROM users WHERE id = ? LIMIT 1");

    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('i', $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if ($user) {
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['user_role'] = $user['role'] ?? 'user';
    }

    return $user;
}

function require_login($redirect = null)
{
    if ($redirect === null) $redirect = BASE_URL . 'auth/login.php';
    if (!is_logged_in()) {
        header('Location: ' . $redirect);
        exit;
    }
}

function is_admin()
{
    $user = current_user();
    return !empty($user) && (($user['role'] ?? 'user') === 'admin');
}

function require_admin($redirect = null, $asJson = false)
{
    if ($redirect === null) $redirect = BASE_URL . 'auth/login.php';
    if (!is_logged_in()) {
        if ($asJson) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'unauthenticated']);
            exit;
        }

        header('Location: ' . $redirect);
        exit;
    }

    if (!is_admin()) {
        if ($asJson) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'forbidden']);
            exit;
        }

        header('Location: ' . BASE_URL . 'index.php');
        exit;
    }
}

function render_admin_link()
{
    if (!is_admin()) {
        return '';
    }

    return '<a class="auth auth-user auth-admin" href="' . BASE_URL . 'admin/admin.php">Quản trị</a>';
}

function render_auth_links()
{
    $user = current_user();

    if (!$user) {
        return '<a class="auth auth-user auth-login" href="' . BASE_URL . 'auth/login.php">Đăng nhập</a>';
    }

    $name = htmlspecialchars($user['full_name'] ?: $user['email']);

    return '
      <div class="auth-menu">
        <a class="auth auth-sub" href="' . BASE_URL . 'orders.php">
          <img src="' . BASE_URL . 'assets/images/icons8-shopping-bag-100.png" class="icon" alt="Đơn hàng">
        </a>
        ' . render_admin_link() . '
        <a class="auth auth-user" href="' . BASE_URL . 'profile.php">' . $name . '</a>
      </div>';
}

function render_logout_link()
{
    if (!is_logged_in()) {
        return '';
    }

    return '
      <a class="auth auth-sub auth-logout" href="' . BASE_URL . 'auth/logout.php">
        <img src="' . BASE_URL . 'assets/images/icons8-log-out-100.png" class="icon" alt="Đăng xuất">
      </a>';
}

function render_floating_social_links(): string
{
    $zaloPhone = '0329731142';
    $facebookUrl = 'https://web.facebook.com/dinhhuuduy46';
    $hotline = '0329.731.142';
    $baseUrl = BASE_URL;

    return '
      <style>
        .fixed-sidebar {
            position: fixed;
            right: 20px;
            bottom: 30px;
            z-index: 999999;
            display: flex;
            flex-direction: column;
            gap: 12px;
            align-items: flex-end;
            font-family: "Inter", sans-serif;
        }
        .sidebar-btn {
            display: flex;
            align-items: center;
            background: #fff;
            border-radius: 50px;
            text-decoration: none !important;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            overflow: hidden;
            max-width: 48px;
            height: 48px;
            white-space: nowrap;
            border: none;
            padding: 0;
        }
        .sidebar-btn:hover {
            max-width: 300px;
            padding-right: 20px;
        }
        .sidebar-btn__icon {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            background: #fff;
        }
        .sidebar-btn__icon img {
            width: 28px;
            height: 28px;
            object-fit: contain;
        }
        .sidebar-btn__text {
            font-size: 14px;
            font-weight: 700;
            color: #fff;
            margin-left: 0;
            opacity: 0;
            transition: opacity 0.3s ease;
            padding-left: 5px;
        }
        .sidebar-btn:hover .sidebar-btn__text {
            opacity: 1;
        }
        .sidebar-btn--zalo { background: linear-gradient(135deg, #0068ff, #0056d2); }
        .sidebar-btn--facebook { background: linear-gradient(135deg, #1877f2, #0f5fcc); }
        .sidebar-btn--phone { background: linear-gradient(135deg, #ff4d4d, #cc0000); }
        
        .sidebar-btn--zalo .sidebar-btn__icon { background: #fff; }
        .sidebar-btn--facebook .sidebar-btn__icon { background: #fff; }
        .sidebar-btn--phone .sidebar-btn__icon { background: #ff4d4d; color: #fff; }

        @media (max-width: 768px) {
            .fixed-sidebar { right: 15px; bottom: 20px; gap: 10px; }
            .sidebar-btn:hover { max-width: 48px; padding-right: 0; }
            .sidebar-btn__text { display: none; }
        }
      </style>
      <div class="fixed-sidebar" aria-label="Liên hệ nhanh">
        <a class="sidebar-btn sidebar-btn--zalo" href="https://zalo.me/' . htmlspecialchars($zaloPhone) . '" target="_blank" rel="noopener noreferrer">
          <div class="sidebar-btn__icon">
            <img src="' . $baseUrl . 'assets/images/icons8-zalo-34.png" alt="Zalo">
          </div>
          <span class="sidebar-btn__text">Zalo: ' . htmlspecialchars($zaloPhone) . '</span>
        </a>
        <a class="sidebar-btn sidebar-btn--facebook" href="' . htmlspecialchars($facebookUrl) . '" target="_blank" rel="noopener noreferrer">
          <div class="sidebar-btn__icon">
            <img src="' . $baseUrl . 'assets/images/icons8-facebook-34.png" alt="Facebook">
          </div>
          <span class="sidebar-btn__text">Facebook Cá nhân</span>
        </a>
        <a class="sidebar-btn sidebar-btn--phone" href="tel:' . str_replace('.', '', $hotline) . '">
          <div class="sidebar-btn__icon">
            <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor"><path d="M6.62,10.79C8.06,13.62 10.38,15.94 13.21,17.38L15.41,15.18C15.69,14.9 16.08,14.82 16.43,14.93C17.55,15.3 18.75,15.5 20,15.5A1,1 0 0,1 21,16.5V20A1,1 0 0,1 20,21A17,17 0 0,1 3,4A1,1 0 0,1 4,3H7.5A1,1 0 0,1 8.5,4C8.5,5.25 8.7,6.45 9.07,7.57C9.18,7.92 9.1,8.31 8.82,8.59L6.62,10.79Z"/></svg>
          </div>
          <span class="sidebar-btn__text">Hotline: ' . htmlspecialchars($hotline) . '</span>
        </a>
      </div>';
}
?>
