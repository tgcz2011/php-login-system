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
$old = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Helper::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = "无效的请求，请刷新页面后重试";
    } else {
        $old = [
            'username' => $_POST['username'] ?? '',
            'email' => $_POST['email'] ?? '',
            'full_name' => $_POST['full_name'] ?? ''
        ];

        $username = Helper::sanitize($_POST['username'] ?? '');
        $email = Helper::sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $fullName = Helper::sanitize($_POST['full_name'] ?? '');

        if (empty($username)) {
            $errors['username'] = "用户名不能为空";
        } elseif (!Helper::validateUsername($username)) {
            $errors['username'] = "用户名必须为3-50位字母、数字或下划线";
        }

        if (empty($email)) {
            $errors['email'] = "邮箱不能为空";
        } elseif (!Helper::validateEmail($email)) {
            $errors['email'] = "请输入有效的邮箱地址";
        }

        if (empty($password)) {
            $errors['password'] = "密码不能为空";
        } elseif (!Helper::validatePassword($password)) {
            $errors['password'] = "密码至少8位，包含大小写字母和数字";
        }

        if ($password !== $confirmPassword) {
            $errors['confirm_password'] = "两次输入的密码不一致";
        }

        if (empty($errors)) {
            try {
                $user = new User();

                if ($user->emailExists($email)) {
                    $errors['email'] = "该邮箱已被注册";
                } elseif ($user->usernameExists($username)) {
                    $errors['username'] = "该用户名已被使用";
                } else {
                    $userData = [
                        'username' => $username,
                        'email' => $email,
                        'password' => $password,
                        'full_name' => $fullName
                    ];

                    if (defined('EMAIL_VERIFICATION_REQUIRED') && EMAIL_VERIFICATION_REQUIRED) {
                        $userData['verification_token'] = Helper::generateToken(64);
                    }

                    $user->create($userData);

                    Helper::setFlashMessage('success', '注册成功！请登录');
                    Helper::redirect('login.php');
                }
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
    <title>注册 - <?php echo defined('SITE_NAME') ? SITE_NAME : 'PHP登录系统'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1><i class="fas fa-user-plus"></i> 用户注册</h1>
                <p>创建您的账户开始使用</p>
            </div>

            <div class="auth-body">
                <?php if (isset($errors['general'])): ?>
                    <div class="alert alert-danger"><?php echo $errors['general']; ?></div>
                <?php endif; ?>

                <form method="POST" action="" id="registerForm" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">

                    <div class="form-group">
                        <label for="username">
                            <i class="fas fa-user"></i> 用户名
                        </label>
                        <input type="text"
                               class="form-control <?php echo isset($errors['username']) ? 'is-invalid' : ''; ?>"
                               id="username"
                               name="username"
                               value="<?php echo $old['username'] ?? ''; ?>"
                               placeholder="请输入用户名"
                               required
                               minlength="3"
                               maxlength="50">
                        <?php if (isset($errors['username'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['username']; ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="email">
                            <i class="fas fa-envelope"></i> 邮箱
                        </label>
                        <input type="email"
                               class="form-control <?php echo isset($errors['email']) ? 'is-invalid' : ''; ?>"
                               id="email"
                               name="email"
                               value="<?php echo $old['email'] ?? ''; ?>"
                               placeholder="请输入邮箱地址"
                               required>
                        <?php if (isset($errors['email'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['email']; ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="full_name">
                            <i class="fas fa-id-card"></i> 姓名（选填）
                        </label>
                        <input type="text"
                               class="form-control"
                               id="full_name"
                               name="full_name"
                               value="<?php echo $old['full_name'] ?? ''; ?>"
                               placeholder="请输入真实姓名（选填）">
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
                            <i class="fas fa-lock"></i> 确认密码
                        </label>
                        <div class="password-wrapper">
                            <input type="password"
                                   class="form-control <?php echo isset($errors['confirm_password']) ? 'is-invalid' : ''; ?>"
                                   id="confirm_password"
                                   name="confirm_password"
                                   placeholder="请再次输入密码"
                                   required>
                            <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <?php if (isset($errors['confirm_password'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['confirm_password']; ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="agree_terms" required>
                        <label class="form-check-label" for="agree_terms">
                            我同意<a href="#">服务条款</a>和<a href="#">隐私政策</a>
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <span class="btn-text">注册</span>
                        <span class="loading hidden"></span>
                    </button>
                </form>
            </div>

            <div class="auth-footer">
                <p>已有账户？ <a href="login.php">立即登录</a></p>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="assets/js/register.js"></script>
</body>
</html>
