<?php
require_once '../config/db_config.php';
require_once 'auth.php';

// Removed auto-redirect to allow switching accounts via the login form.

$error = '';
$success = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Vui lòng nhập đầy đủ email và mật khẩu.';
    } else {
        $sql = "SELECT * FROM users WHERE email = ? LIMIT 1";
        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $result = $stmt->get_result();

                if ($result && $result->num_rows > 0) {
                    $user = $result->fetch_assoc();
                    $isValidPassword = password_verify($password, $user['password']) || $user['password'] === md5($password);
                    
                    if ($isValidPassword) {
                    if (($user['status'] ?? 'active') === 'locked') {
                        $error = 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.';
                    } else {
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['user_name'] = $user['full_name'];
                        $_SESSION['user_role'] = $user['role'] ?? 'user';

                        require_once '../includes/helpers.php';
                        log_activity("Đăng nhập vào hệ thống");

                        header('Location: ' . (($user['role'] ?? 'user') === 'admin' ? BASE_URL . 'admin/admin.php' : BASE_URL . 'index.php'));
                        exit;
                    }
                }

                $error = 'Email hoặc mật khẩu không đúng.';
            } else {
                $error = 'Tài khoản không tồn tại.';
            }

            $stmt->close();
        } else {
            $error = 'Hệ thống tạm thời không thể đăng nhập. Vui lòng thử lại sau.';
        }
    }
}
?>
<!doctype html>
<html lang="vi">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Đăng nhập - <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/images/logoTND.jpg">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/main.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/login.css">
  </head>
  <body class="login-page">
    <main class="login-shell">
      <section class="login-hero">
        <div class="login-hero__backdrop"></div>
        <div class="login-hero__content">
          <a href="<?= BASE_URL ?>index.php" class="login-logo">
            <img src="<?= BASE_URL ?>assets/images/logoTND.jpg" alt="TND Auto">
            <span>TND Auto</span>
          </a>

          <div class="login-copy">
            <p class="lead">Đăng nhập để quản lý danh sách xe yêu thích và nhận được tư vấn tốt nhất từ đội ngũ chuyên gia của TND Auto.</p>
            
            <div class="feature-list">
              <div class="feature-card">
                <div class="feature-icon"></div>
                <strong>Ưu quyền</strong>
                <span>Tiếp cận mẫu xe sớm nhất</span>
              </div>
              <div class="feature-card">
                <div class="feature-icon"></div>
                <strong>Bảo mật</strong>
                <span>Dữ liệu cá nhân an toàn</span>
              </div>
              <div class="feature-card">
                <div class="feature-icon"></div>
                <strong>Nhanh chóng</strong>
                <span>Hỗ trợ tư vấn trong 5 phút</span>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section class="login-panel">
        <div class="login-card">
          <div class="login-card__header">
            <p class="badge">Đăng nhập tài khoản</p>
            <p>Nhập thông tin tài khoản để đăng nhập vào hệ thống.</p>
          </div>

          <?php if ($error !== ''): ?>
          <div class="alert alert-error" role="alert">
            <span class="alert-icon">!</span>
            <span><?php echo htmlspecialchars($error); ?></span>
          </div>
          <?php endif; ?>

          <form class="login-form" method="POST" action="">
            <div class="field">
              <label for="email">Email</label>
              <div class="input-wrap">
                <span class="input-mark">@</span>
                <input
                  type="email"
                  id="email"
                  name="email"
                  placeholder="tnd@gmail.com"
                  autocomplete="email"
                  value="<?php echo htmlspecialchars($email); ?>"
                  required
                >
              </div>
            </div>

            <div class="field">
              <div class="field-row">
                <label for="password">Mật khẩu</label>
                <a href="<?= BASE_URL ?>auth/forgot-password.php" class="helper-link">Quên mật khẩu</a>
              </div>
              <div class="input-wrap">
                <span class="input-mark">#</span>
                  <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Nhập mật khẩu của bạn"
                    autocomplete="current-password"
                    required
                  >
                  <button type="button" class="toggle-password" aria-label="Hiện thị mật khẩu">
                    <span data-show-text="Ẩn" data-hide-text="Hiện">Hiện</span>
                  </button>
                </div>
            </div>

            <div class="form-meta">
              <label class="checkbox">
                <input type="checkbox" name="remember">
                <span>Ghi nhớ</span>
              </label>
              <span class="meta-note">Bảo mật bằng phiên đăng nhập riêng.</span>
            </div>

            <button type="submit" name="login" class="submit-btn">
              <span>Đăng nhập</span>
              <span class="submit-arrow"></span>
            </button>
          </form>

          <div class="login-card__footer">
            <p>Chưa có tài khoản? <a href="<?= BASE_URL ?>auth/register.php">Đăng ký ngay</a></p>
            <a href="<?= BASE_URL ?>index.php" class="back-home">Quay về trang chủ</a>
          </div>
        </div>
      </section>
    </main>

    <script src="<?= BASE_URL ?>assets/js/login.js" defer></script>
    <?php echo render_floating_social_links(); ?>
  </body>
</html>
