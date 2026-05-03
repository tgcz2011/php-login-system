<?php
require_once __DIR__ . '/includes/Helper.php';
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/Session.php';
require_once __DIR__ . '/includes/User.php';

Session::start();

if (Session::isLoggedIn()) {
    Helper::redirect('dashboard.php');
}

$token = $_GET['token'] ?? '';
$email = $_GET['email'] ?? '';

if (empty($token) || empty($email)) {
    Helper::setFlashMessage('error', '无效的重置链接');
    Helper::redirect('forgot_password.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Helper::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = "无效的请求，请刷新页面后重试";
    } else {
        $newPassword = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($newPassword)) {
            $errors['password'] = "请输入新密码";
        } elseif (!Helper::validatePassword($newPassword)) {
            $errors['password'] = "密码至少8位，包含大小写字母和数字";
        }

        if ($newPassword !== $confirmPassword) {
            $errors['confirm_password'] = "两次输入的密码不一致";
        }

        if (empty($errors)) {
            try {
                $user = new User();
                $user->resetPassword($email, $token, $newPassword);

                Helper::setFlashMessage('success', '密码重置成功！请使用新密码登录');
                Helper::redirect('login.php');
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
    <title>重置密码 - <?php echo defined('SITE_NAME') ? SITE_NAME : 'PHP登录系统'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1><i class="fas fa-lock-open"></i> 设置新密码</h1>
                <p>请输入您的新密码</p>
            </div>

            <div class="auth-body">
                <?php if (isset($errors['general'])): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $errors['general']; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" id="resetForm" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">

                    <div class="form-group">
                        <label for="password">
                            <i class="fas fa-lock"></i> 新密码
                        </label>
                        <div class="password-wrapper">
                            <input type="password"
                                   class="form-control <?php echo isset($errors['password']) ? 'is-invalid' : ''; ?>"
                                   id="password"
                                   name="password"
                                   placeholder="请输入新密码"
                                   required
                                   minlength="8">
                            <button type="button" class="password-toggle" onclick="togglePassword('password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="password-strength">
                            <div class="password-strength-bar" id="passwordStrengthBar"></div>
                        </div>
                        <small class="form-text text-muted">至少8位，包含大小写字母和数字</small>
                        <?php if (isset($errors['password'])): ?>
                            <div class="invalid-feedback d-block"><?php echo $errors['password']; ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">
                            <i class="fas fa-lock"></i> 确认新密码
                        </label>
                        <div class="password-wrapper">
                            <input type="password"
                                   class="form-control <?php echo isset($errors['confirm_password']) ? 'is-invalid' : ''; ?>"
                                   id="confirm_password"
                                   name="confirm_password"
                                   placeholder="请再次输入新密码"
                                   required>
                            <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <?php if (isset($errors['confirm_password'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['confirm_password']; ?></div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <span class="btn-text">重置密码</span>
                        <span class="loading hidden"></span>
                    </button>
                </form>
            </div>

            <div class="auth-footer">
                <p>想起密码了？ <a href="login.php">返回登录</a></p>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="assets/js/reset_password.js"></script>
</body>
</html>
