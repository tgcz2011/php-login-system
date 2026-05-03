<?php
require_once __DIR__ . '/includes/Helper.php';
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/Session.php';
require_once __DIR__ . '/includes/User.php';

Session::start();

if (Session::isLoggedIn()) {
    Helper::redirect('dashboard.php');
}

if (isset($_COOKIE['remember_token'])) {
    if (Session::validateRememberToken($_COOKIE['remember_token'])) {
        Helper::setFlashMessage('success', '欢迎回来！');
        Helper::redirect('dashboard.php');
    }
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Helper::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = "无效的请求，请刷新页面后重试";
    } else {
        $login = Helper::sanitize($_POST['login'] ?? '');
        $password = $_POST['password'] ?? '';
        $rememberMe = isset($_POST['remember_me']);

        if (empty($login)) {
            $errors['login'] = "请输入用户名或邮箱";
        }

        if (empty($password)) {
            $errors['password'] = "请输入密码";
        }

        if (empty($errors)) {
            try {
                $user = new User();
                $user->login($login, $password, $rememberMe);

                Helper::setFlashMessage('success', '登录成功！');
                Helper::redirect('dashboard.php');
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
    <title>登录 - <?php echo defined('SITE_NAME') ? SITE_NAME : 'PHP登录系统'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1><i class="fas fa-sign-in-alt"></i> 用户登录</h1>
                <p>欢迎回来，请登录您的账户</p>
            </div>

            <div class="auth-body">
                <?php if (isset($errors['general'])): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $errors['general']; ?>
                    </div>
                <?php endif; ?>

                <?php
                $flash = Helper::getFlashMessage();
                if ($flash): ?>
                    <div class="alert alert-<?php echo $flash['type']; ?>">
                        <?php echo $flash['message']; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" id="loginForm" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">

                    <div class="form-group">
                        <label for="login">
                            <i class="fas fa-user"></i> 用户名 / 邮箱
                        </label>
                        <input type="text"
                               class="form-control <?php echo isset($errors['login']) ? 'is-invalid' : ''; ?>"
                               id="login"
                               name="login"
                               value="<?php echo $_POST['login'] ?? ''; ?>"
                               placeholder="请输入用户名或邮箱"
                               required
                               autofocus>
                        <?php if (isset($errors['login'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['login']; ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="password">
                            <i class="fas fa-lock"></i> 密码
                        </label>
                        <div class="password-wrapper">
                            <input type="password"
                                   class="form-control <?php echo isset($errors['password']) ? 'is-invalid' : ''; ?>"
                                   id="password"
                                   name="password"
                                   placeholder="请输入密码"
                                   required>
                            <button type="button" class="password-toggle" onclick="togglePassword('password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <?php if (isset($errors['password'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['password']; ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="remember_me" name="remember_me" value="1">
                        <label class="form-check-label" for="remember_me">
                            记住登录状态
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <span class="btn-text">登录</span>
                        <span class="loading hidden"></span>
                    </button>

                    <div class="text-center mt-3">
                        <a href="forgot_password.php" class="btn-link">忘记密码？</a>
                    </div>
                </form>

                <div class="divider">
                    <span>或</span>
                </div>

                <div class="text-center">
                    <p style="color: #6c757d; font-size: 0.9rem;">
                        还没有账户？ <a href="register.php">立即注册</a>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="assets/js/login.js"></script>
</body>
</html>
