<?php
require_once '../config/db_config.php';
require_once 'auth.php';
require_once '../config/smtp_config.php';

// Fix paths to vendor at root
require_once dirname(__DIR__) . '/vendor/phpmailer/phpmailer/src/Exception.php';
require_once dirname(__DIR__) . '/vendor/phpmailer/phpmailer/src/PHPMailer.php';
require_once dirname(__DIR__) . '/vendor/phpmailer/phpmailer/src/SMTP.php';

use PHPMailer\PHPMailer\Exception as MailerException;
use PHPMailer\PHPMailer\PHPMailer;

if (is_logged_in()) {
    header('Location: ' . BASE_URL . 'profile.php');
    exit;
}

function ensure_password_reset_requests_table(mysqli $conn): void
{
    $sql = "CREATE TABLE IF NOT EXISTS password_reset_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        email VARCHAR(100) NOT NULL,
        code_hash VARCHAR(255) NOT NULL,
        expires_at DATETIME NOT NULL,
        verified_at DATETIME NULL,
        used_at DATETIME NULL,
        attempt_count INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_password_reset_email (email),
        INDEX idx_password_reset_expires (expires_at),
        CONSTRAINT fk_password_reset_user
            FOREIGN KEY (user_id) REFERENCES users(id)
            ON DELETE CASCADE
    ) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";

    if (!$conn->query($sql)) {
        throw new RuntimeException('Không thể tạo bảng khôi phục mật khẩu: ' . $conn->error);
    }
}

function clear_forgot_password_session(): void
{
    unset(
        $_SESSION['forgot_password_request_id'],
        $_SESSION['forgot_password_user_id'],
        $_SESSION['forgot_password_email'],
        $_SESSION['forgot_password_verified']
    );
}

function current_forgot_password_step(): string
{
    if (!empty($_SESSION['forgot_password_verified']) && !empty($_SESSION['forgot_password_request_id'])) {
        return 'reset';
    }

    if (!empty($_SESSION['forgot_password_request_id'])) {
        return 'verify';
    }

    return 'request';
}

function send_reset_code_email(string $email, string $fullName, string $code): bool
{
    $smtp = smtp_config();
    if (empty($smtp['enabled'])) {
        return false;
    }

    $subject = 'Mã xác nhận khôi phục mật khẩu cho tài khoản TND Auto của bạn';
    $recipientName = $fullName !== '' ? $fullName : $email;
    $html = '
        <div style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.6;">
            <h2 style="color: #0b63f6;">TND Auto</h2>
            <p>Xin chào ' . htmlspecialchars($recipientName) . ',</p>
            <p>Bạn vừa yêu cầu khôi phục mật khẩu tại TND Auto.</p>
            <p>Mã xác nhận của bạn là:</p>
            <div style="font-size: 32px; font-weight: 700; letter-spacing: 6px; color: #0b63f6; margin: 18px 0;">' . htmlspecialchars($code) . '</div>
            <p>Mã có hiệu lực trong <strong>10 phút</strong>.</p>
            <p>Nếu bạn không thực hiện yêu cầu này, vui lòng bỏ qua email này.</p>
        </div>';

    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $smtp['host'];
        $mail->Port = (int) $smtp['port'];
        $mail->SMTPAuth = true;
        $mail->Username = $smtp['username'];
        $mail->Password = $smtp['password'];
        $mail->CharSet = 'UTF-8';
        $mail->setFrom($smtp['from_email'], $smtp['from_name']);
        $mail->addAddress($email, $recipientName);
        $mail->addReplyTo($smtp['from_email'], $smtp['from_name']);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html;
        $mail->AltBody = "Xin chào {$recipientName},\n\nMã xác nhận của bạn là: {$code}\nMã có hiệu lực trong 10 phút.\n\nTND Auto";

        if ($smtp['secure'] === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        }

        return $mail->send();
    } catch (MailerException $exception) {
        return false;
    }
}

function get_active_reset_request(mysqli $conn, int $requestId, int $userId): ?array
{
    $sql = "SELECT * FROM password_reset_requests
        WHERE id = ? AND user_id = ? AND used_at IS NULL
        LIMIT 1";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('ii', $requestId, $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $request = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return $request ?: null;
}

function mark_reset_request_used(mysqli $conn, int $requestId): void
{
    $sql = "UPDATE password_reset_requests
        SET used_at = NOW()
        WHERE id = ? AND used_at IS NULL";
    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $stmt->bind_param('i', $requestId);
        $stmt->execute();
        $stmt->close();
    }
}

ensure_password_reset_requests_table($conn);

$error = '';
$success = '';
$step = current_forgot_password_step();
$formData = [
    'email' => trim($_SESSION['forgot_password_email'] ?? ''),
    'code' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'send_code') {
        clear_forgot_password_session();
        $email = trim($_POST['email'] ?? '');
        $formData['email'] = $email;

        if ($email === '') {
            $error = 'Vui lòng nhập email tài khoản.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Email không hợp lệ.';
        } else {
            $sql = "SELECT id, email, full_name FROM users WHERE email = ? LIMIT 1";
            $stmt = $conn->prepare($sql);

            if (!$stmt) {
                $error = 'Hệ thống tạm thời không thể xử lý yêu cầu.';
            } else {
                $stmt->bind_param('s', $email);
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result ? $result->fetch_assoc() : null;
                $stmt->close();

                if (!$user) {
                    $error = 'Email này chưa được đăng ký trong hệ thống.';
                } else {
                    $updateSql = "UPDATE password_reset_requests
                        SET used_at = NOW()
                        WHERE user_id = ? AND used_at IS NULL AND verified_at IS NULL";
                    $updateStmt = $conn->prepare($updateSql);
                    if ($updateStmt) {
                        $updateStmt->bind_param('i', $user['id']);
                        $updateStmt->execute();
                        $updateStmt->close();
                    }

                    $verificationCode = (string) random_int(100000, 999999);
                    $codeHash = password_hash($verificationCode, PASSWORD_DEFAULT);
                    $insertSql = "INSERT INTO password_reset_requests (user_id, email, code_hash, expires_at)
                        VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE))";
                    $insertStmt = $conn->prepare($insertSql);

                    if (!$insertStmt) {
                        $error = 'Không thể tạo mã xác nhận. Vui lòng thử lại.';
                    } else {
                        $insertStmt->bind_param('iss', $user['id'], $user['email'], $codeHash);

                        if (!$insertStmt->execute()) {
                            $error = 'Không thể tạo mã xác nhận. Vui lòng thử lại.';
                        } else {
                            $requestId = (int) $insertStmt->insert_id;
                            $_SESSION['forgot_password_request_id'] = $requestId;
                            $_SESSION['forgot_password_user_id'] = (int) $user['id'];
                            $_SESSION['forgot_password_email'] = $user['email'];
                            $step = 'verify';

                            if (send_reset_code_email($user['email'], $user['full_name'] ?? '', $verificationCode)) {
                                $success = 'Mã xác nhận đã được gửi về email của bạn. Vui lòng kiểm tra hộp thư.';
                            } else {
                                mark_reset_request_used($conn, $requestId);
                                clear_forgot_password_session();
                                $step = 'request';
                                $error = 'Không thể gửi email xác nhận. Hãy kiểm tra cấu hình SMTP.';
                            }
                        }

                        $insertStmt->close();
                    }
                }
            }
        }
    } elseif ($action === 'verify_code') {
        $step = 'verify';
        $formData['email'] = trim($_SESSION['forgot_password_email'] ?? '');
        $formData['code'] = trim($_POST['code'] ?? '');
        $requestId = (int) ($_SESSION['forgot_password_request_id'] ?? 0);
        $userId = (int) ($_SESSION['forgot_password_user_id'] ?? 0);

        if ($requestId <= 0 || $userId <= 0) {
            clear_forgot_password_session();
            $step = 'request';
            $error = 'Phiên khôi phục mật khẩu đã hết hạn. Vui lòng gửi lại mã mới.';
        } elseif ($formData['code'] === '') {
            $error = 'Vui lòng nhập mã xác nhận đã được gửi qua email.';
        } else {
            $request = get_active_reset_request($conn, $requestId, $userId);

            if (!$request) {
                clear_forgot_password_session();
                $step = 'request';
                $error = 'Yêu cầu khôi phục không còn hợp lệ. Vui lòng thử lại.';
            } elseif (strtotime((string) $request['expires_at']) < time()) {
                mark_reset_request_used($conn, $requestId);
                clear_forgot_password_session();
                $step = 'request';
                $error = 'Mã xác nhận đã hết hạn. Vui lòng gửi lại mã mới.';
            } else {
                if (!password_verify($formData['code'], $request['code_hash'])) {
                    $error = 'Mã xác nhận không đúng.';
                } else {
                    $verifySql = "UPDATE password_reset_requests SET verified_at = NOW() WHERE id = ?";
                    $verifyStmt = $conn->prepare($verifySql);
                    if ($verifyStmt) {
                        $verifyStmt->bind_param('i', $requestId);
                        $verifyStmt->execute();
                        $verifyStmt->close();
                    }

                    $_SESSION['forgot_password_verified'] = true;
                    $step = 'reset';
                    $success = 'Mã xác nhận hợp lệ. Bạn có thể đặt mật khẩu mới ngay bây giờ.';
                }
            }
        }
    } elseif ($action === 'reset_password') {
        $step = 'reset';
        $password = trim($_POST['password'] ?? '');
        $confirmPassword = trim($_POST['confirm_password'] ?? '');
        $userId = (int) ($_SESSION['forgot_password_user_id'] ?? 0);

        if ($password === '' || $confirmPassword === '') {
            $error = 'Vui lòng nhập đầy đủ mật khẩu mới.';
        } elseif (strlen($password) < 6) {
            $error = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Mật khẩu xác nhận không khớp.';
        } else {
            // Kiểm tra xem mật khẩu mới có trùng mật khẩu cũ không
            $stmtCurrent = $conn->prepare("SELECT password FROM users WHERE id = ? LIMIT 1");
            $stmtCurrent->bind_param('i', $userId);
            $stmtCurrent->execute();
            $resOld = $stmtCurrent->get_result();
            $oldUser = $resOld->fetch_assoc();
            $stmtCurrent->close();

            if ($oldUser && (password_verify($password, $oldUser['password']) || $oldUser['password'] === md5($password))) {
                $error = 'Mật khẩu mới không được trùng với mật khẩu cũ của bạn.';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $updateUserSql = "UPDATE users SET password = ? WHERE id = ? LIMIT 1";
                $updateUserStmt = $conn->prepare($updateUserSql);

                if ($updateUserStmt) {
                    $updateUserStmt->bind_param('si', $hashedPassword, $userId);
                    if ($updateUserStmt->execute()) {
                        clear_forgot_password_session();
                        $step = 'request';
                        $success = 'Đặt lại mật khẩu thành công. Bạn có thể đăng nhập bằng mật khẩu mới.';
                    } else {
                        $error = 'Không thể cập nhật mật khẩu. Vui lòng thử lại.';
                    }
                    $updateUserStmt->close();
                }
            }
        }
    } elseif ($action === 'restart') {
        clear_forgot_password_session();
        $step = 'request';
    }
}
?>
<!doctype html>
<html lang="vi">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Quên mật khẩu - <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <?php include '../includes/head.php'; ?>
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
            <p class="eyebrow">Hỗ trợ tài khoản</p>
            <h1>Khôi phục tài khoản</h1>
            <p class="lead">Nhập email, nhận mã xác nhận, sau đó thiết lập mật khẩu mới.</p>
          </div>
        </div>
      </section>

      <section class="login-panel">
        <div class="login-card">
          <div class="login-card__header">
            <p class="badge">Quên mật khẩu</p>
            <h2>
              <?php if ($step === 'request'): ?>Gửi mã xác nhận
              <?php elseif ($step === 'verify'): ?>Xác thực mã
              <?php else: ?>Đặt mật khẩu mới<?php endif; ?>
            </h2>
          </div>

          <?php if ($error !== ''): ?>
          <div class="alert alert-error"><span><?php echo htmlspecialchars($error); ?></span></div>
          <?php endif; ?>

          <?php if ($success !== ''): ?>
          <div class="alert alert-success"><span><?php echo htmlspecialchars($success); ?></span></div>
          <?php endif; ?>

          <?php if ($step === 'request'): ?>
          <form class="login-form" method="POST">
            <input type="hidden" name="action" value="send_code">
            <div class="field">
              <label for="email">Email</label>
              <div class="input-wrap">
                <span class="input-mark">@</span>
                <input type="email" id="email" name="email" placeholder="tnd@gmail.com" required>
              </div>
            </div>
            <button type="submit" class="submit-btn"><span>Xác nhận gửi mã</span></button>
          </form>
          <?php elseif ($step === 'verify'): ?>
          <form class="login-form" method="POST">
            <input type="hidden" name="action" value="verify_code">
            <div class="field">
              <label for="code">Mã xác nhận (6 số)</label>
              <div class="input-wrap">
                <input type="text" id="code" name="code" placeholder="123456" required>
              </div>
            </div>
            <button type="submit" class="submit-btn"><span>Xác nhận</span></button>
          </form>
          <?php else: ?>
          <form class="login-form" method="POST">
            <input type="hidden" name="action" value="reset_password">
            <div class="field">
              <label for="password">Mật khẩu mới</label>
              <input type="password" id="password" name="password" required>
            </div>
            <div class="field">
              <label for="confirm_password">Xác nhận mật khẩu</label>
              <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            <button type="submit" class="submit-btn"><span>Cập nhật mật khẩu</span></button>
          </form>
          <?php endif; ?>

          <div class="login-card__footer">
            <p><a href="<?= BASE_URL ?>auth/login.php">Quay lại đăng nhập</a></p>
          </div>
        </div>
      </section>
    </main>
    <?php echo render_floating_social_links(); ?>
  </body>
</html>
