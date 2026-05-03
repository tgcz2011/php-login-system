<?php
require_once __DIR__ . '/includes/Helper.php';
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/Session.php';
require_once __DIR__ . '/includes/User.php';

Session::start();

if (Session::isLoggedIn()) {
    Helper::redirect('dashboard.php');
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Helper::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = "无效的请求，请刷新页面后重试";
    } else {
        $email = Helper::sanitize($_POST['email'] ?? '');

        if (empty($email)) {
            $errors['email'] = "请输入邮箱地址";
        } elseif (!Helper::validateEmail($email)) {
            $errors['email'] = "请输入有效的邮箱地址";
        }

        if (empty($errors)) {
            try {
                $user = new User();
                $token = $user->createPasswordReset($email);

                $resetLink = defined('SITE_URL') ? SITE_URL : 'http://localhost';
                $resetLink .= "/reset_password.php?token=" . $token . "&email=" . urlencode($email);

                $success = true;

            } catch (Exception $e) {
                $errors['general'] = $e->getMessage();
            }
        }
    }
}

$csrfToken = Helper::generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>忘记密码 - <?php echo defined('SITE_NAME') ? SITE_NAME : 'PHP登录系统'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1><i class="fas fa-key"></i> 忘记密码</h1>
                <p>输入您的注册邮箱，我们将发送密码重置链接</p>
            </div>

            <div class="auth-body">
                <?php if (isset($errors['general'])): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $errors['general']; ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        密码重置链接已发送到您的邮箱，请查收。
                    </div>
                    <div class="text-center mt-3">
                        <a href="login.php" class="btn btn-secondary">返回登录</a>
                    </div>
                <?php else: ?>
                    <form method="POST" action="" id="forgotForm" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">

                        <div class="form-group">
                            <label for="email">
                                <i class="fas fa-envelope"></i> 注册邮箱
                            </label>
                            <input type="email"
                                   class="form-control <?php echo isset($errors['email']) ? 'is-invalid' : ''; ?>"
                                   id="email"
                                   name="email"
                                   value="<?php echo $_POST['email'] ?? ''; ?>"
                                   placeholder="请输入注册时的邮箱地址"
                                   required
                                   autofocus>
                            <?php if (isset($errors['email'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['email']; ?></div>
                            <?php endif; ?>
                        </div>

                        <button type="submit" class="btn btn-primary" id="submitBtn">
                            <span class="btn-text">发送重置链接</span>
                            <span class="loading hidden"></span>
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="auth-footer">
                <p>想起密码了？ <a href="login.php">返回登录</a></p>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#forgotForm').on('submit', function() {
                $('#submitBtn .btn-text').text('发送中...');
                $('#submitBtn .loading').removeClass('hidden');
                $('#submitBtn').prop('disabled', true);
            });
        });
    </script>
</body>
</html>
