<?php
require_once '../config/db_config.php';
require_once 'auth.php';

if (is_logged_in()) {
    header('Location: ' . BASE_URL . 'profile.php');
    exit;
}

$error = '';
$success = '';
$formData = [
    'full_name' => '',
    'email' => '',
    'phone' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $formData['full_name'] = trim($_POST['full_name'] ?? '');
    $formData['email'] = trim($_POST['email'] ?? '');
    $formData['phone'] = trim($_POST['phone'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');

    if ($formData['full_name'] === '' || $formData['email'] === '' || $password === '' || $confirmPassword === '') {
        $error = 'Vui lòng điền đầy đủ thông tin bắt buộc.';
    } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Email không hợp lệ.';
    } elseif (strlen($password) < 6) {
        $error = 'Mật khẩu phải có ít nhất 6 ký tự.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Mật khẩu xác nhận không khớp.';
    } else {
        $checkSql = "SELECT id FROM users WHERE email = ? LIMIT 1";
        $checkStmt = $conn->prepare($checkSql);

        if ($checkStmt) {
            $checkStmt->bind_param('s', $formData['email']);
            $checkStmt->execute();
            $existingUser = $checkStmt->get_result();

            if ($existingUser && $existingUser->num_rows > 0) {
                $error = 'Email đã được sử dụng bởi tài khoản khác.';
            }

            $checkStmt->close();
        } else {
            $error = 'Hệ thống tạm thời không thể kiểm tra tài khoản.';
        }

        if ($error === '') {
            $username = strtolower(preg_replace('/[^a-z0-9]+/i', '.', strstr($formData['email'], '@', true) ?: $formData['email']));
            $username = trim($username, '.');

            if ($username === '') {
                $username = 'user';
            }

            $baseUsername = $username;
            $suffix = 1;

            while (true) {
                $usernameCheckSql = "SELECT id FROM users WHERE username = ? LIMIT 1";
                $usernameCheckStmt = $conn->prepare($usernameCheckSql);

                if (!$usernameCheckStmt) {
                    $error = 'Hệ thống tạm thời không thể tạo tài khoản.';
                    break;
                }

                $usernameCheckStmt->bind_param('s', $username);
                $usernameCheckStmt->execute();
                $usernameResult = $usernameCheckStmt->get_result();
                $exists = $usernameResult && $usernameResult->num_rows > 0;
                $usernameCheckStmt->close();

                if (!$exists) {
                    break;
                }

                $suffix++;
                $username = $baseUsername . $suffix;
            }

            if ($error === '') {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $insertSql = "INSERT INTO users (username, email, password, full_name, phone, role) VALUES (?, ?, ?, ?, ?, 'user')";
                $insertStmt = $conn->prepare($insertSql);

                if ($insertStmt) {
                    $insertStmt->bind_param(
                        'sssss',
                        $username,
                        $formData['email'],
                        $hashedPassword,
                        $formData['full_name'],
                        $formData['phone']
                    );

                    if ($insertStmt->execute()) {
                        $success = 'Đăng ký thành công! Bạn có thể đăng nhập ngay bây giờ.';
                        $formData = [
                            'full_name' => '',
                            'email' => '',
                            'phone' => ''
                        ];
                    } else {
                        $error = 'Không thể tạo tài khoản. Vui lòng thử lại.';
                    }

                    $insertStmt->close();
                } else {
                    $error = 'Hệ thống tạm thời không thể đăng ký. Vui lòng thử lại sau.';
                }
            }
        }
    }
}
?>
<!doctype html>
<html lang="vi">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Đăng ký - <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/images/logoTND.jpg">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/main.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/login.css">
  </head>
  <body class="login-page register-page">
    <main class="login-shell">
      <section class="login-hero">
        <div class="login-hero__backdrop"></div>
        <div class="login-hero__content">
          <a href="<?= BASE_URL ?>index.php" class="login-logo">
            <img src="<?= BASE_URL ?>assets/images/logoTND.jpg" alt="TND Auto">
            <span>TND Auto</span>
          </a>

          <div class="login-copy">
            <p class="eyebrow">Tài khoản mới</p>
            <div class="feature-list">
              <div class="feature-card">
                <strong>Lưu nhu cầu mua xe</strong>
                <span>Giữ lại các dòng xe, giá cả và lựa chọn bạn quan tâm.</span>
              </div>
              <div class="feature-card">
                <strong>Theo dõi báo giá</strong>
                <span>Dễ dàng kết nối lại khi cần cập nhật ưu đãi mới.</span>
              </div>
              <div class="feature-card">
                <strong>Quản lý tài khoản</strong>
                <span>Đồng bộ thông tin cơ bản cho các lần liên hệ tiếp theo.</span>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section class="login-panel">
        <div class="login-card register-card">
          <div class="login-card__header">
            <p class="badge">Tạo tài khoản mới</p>
            <p>Hoàn tất một vài thông tin cơ bản để bắt đầu.</p>
          </div>

          <?php if ($error !== ''): ?>
          <div class="alert alert-error" role="alert">
            <span class="alert-icon">!</span>
            <span><?php echo htmlspecialchars($error); ?></span>
          </div>
          <?php endif; ?>

          <?php if ($success !== ''): ?>
          <div class="alert alert-success" role="status">
            <span class="alert-icon">+</span>
            <span><?php echo htmlspecialchars($success); ?></span>
          </div>
          <?php endif; ?>

          <form class="login-form register-form" method="POST" action="">
            <div class="field">
              <label for="full_name">Họ và tên</label>
              <div class="input-wrap">
                <span class="input-mark">U</span>
                <input
                  type="text"
                  id="full_name"
                  name="full_name"
                  placeholder="Nguyen Van A"
                  value="<?php echo htmlspecialchars($formData['full_name']); ?>"
                  required
                >
              </div>
            </div>

            <div class="field-grid">
              <div class="field">
                <label for="email">Email</label>
                <div class="input-wrap">
                  <span class="input-mark">@</span>
                  <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="tnd@gmal.com"
                    autocomplete="email"
                    value="<?php echo htmlspecialchars($formData['email']); ?>"
                    required
                  >
                </div>
              </div>

              <div class="field">
                <label for="phone">Số điện thoại</label>
                <div class="input-wrap">
                  <span class="input-mark">P</span>
                  <input
                    type="tel"
                    id="phone"
                    name="phone"
                    placeholder="0901 234 567"
                    autocomplete="tel"
                    value="<?php echo htmlspecialchars($formData['phone']); ?>"
                  >
                </div>
              </div>
            </div>

            <div class="field-grid">
              <div class="field">
                <label for="password">Mật khẩu</label>
                <div class="input-wrap">
                  <span class="input-mark">#</span>
                  <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Ít nhất 6 ký tự"
                    autocomplete="new-password"
                    required
                  >
                </div>
              </div>

              <div class="field">
                <label for="confirm_password">Xác nhận mật khẩu</label>
                <div class="input-wrap">
                  <span class="input-mark">#</span>
                  <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    placeholder="Nhập lại mật khẩu"
                    autocomplete="new-password"
                    required
                  >
                </div>
              </div>
            </div>

            <div class="form-meta">
              <label class="checkbox">
                <input type="checkbox" required>
                <span>Tôi đồng ý với các điều khoản và chính sách bảo mật.</span>
              </label>
            </div>

            <button type="submit" name="register" class="submit-btn">
              <span>Xác nhận đăng ký</span>
              <span class="submit-arrow"></span>
            </button>
          </form>

          <div class="login-card__footer">
            <p>Đã có tài khoản? <a href="<?= BASE_URL ?>auth/login.php">Đăng nhập ngay</a></p>
            <a href="<?= BASE_URL ?>index.php" class="back-home">Quay về trang chủ</a>
          </div>
        </div>
      </section>
    </main>

    <script src="<?= BASE_URL ?>assets/js/login.js" defer></script>
    <?php echo render_floating_social_links(); ?>
  </body>
</html>
