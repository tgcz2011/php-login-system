<?php
require_once __DIR__ . '/includes/Helper.php';
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/Session.php';
require_once __DIR__ . '/includes/User.php';

Session::start();
Session::requireLogin();

$user = new User();
$userId = Session::getUserId();
$userData = $user->getById($userId);

if (!$userData) {
    Session::destroy();
    Helper::redirect('login.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Helper::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = "无效的请求，请刷新页面后重试";
    } else {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($currentPassword)) {
            $errors['current_password'] = "请输入当前密码";
        }

        if (empty($newPassword)) {
            $errors['new_password'] = "请输入新密码";
        } elseif (!Helper::validatePassword($newPassword)) {
            $errors['new_password'] = "密码至少8位，包含大小写字母和数字";
        }

        if ($newPassword !== $confirmPassword) {
            $errors['confirm_password'] = "两次输入的密码不一致";
        }

        if ($currentPassword === $newPassword) {
            $errors['new_password'] = "新密码不能与当前密码相同";
        }

        if (empty($errors)) {
            try {
                $user->changePassword($userId, $currentPassword, $newPassword);
                Helper::setFlashMessage('success', '密码修改成功！');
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
    <title>修改密码 - <?php echo defined('SITE_NAME') ? SITE_NAME : 'PHP登录系统'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="auth-container" style="max-width: 500px;">
        <div class="auth-card">
            <div class="auth-header">
                <h1><i class="fas fa-key"></i> 修改密码</h1>
                <p>确保使用强密码保护您的账户</p>
            </div>

            <div class="auth-body">
                <?php if (isset($errors['general'])): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $errors['general']; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" id="changePasswordForm" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">

                    <div class="form-group">
                        <label for="current_password">
                            <i class="fas fa-lock"></i> 当前密码
                        </label>
                        <div class="password-wrapper">
                            <input type="password"
                                   class="form-control <?php echo isset($errors['current_password']) ? 'is-invalid' : ''; ?>"
                                   id="current_password"
                                   name="current_password"
                                   placeholder="请输入当前密码"
                                   required>
                            <button type="button" class="password-toggle" onclick="togglePassword('current_password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <?php if (isset($errors['current_password'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['current_password']; ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="new_password">
                            <i class="fas fa-lock-open"></i> 新密码
                        </label>
                        <div class="password-wrapper">
                            <input type="password"
                                   class="form-control <?php echo isset($errors['new_password']) ? 'is-invalid' : ''; ?>"
                                   id="new_password"
                                   name="new_password"
                                   placeholder="请输入新密码"
                                   required
                                   minlength="8">
                            <button type="button" class="password-toggle" onclick="togglePassword('new_password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="password-strength">
                            <div class="password-strength-bar" id="passwordStrengthBar"></div>
                        </div>
                        <small class="form-text text-muted">至少8位，包含大小写字母和数字</small>
                        <?php if (isset($errors['new_password'])): ?>
                            <div class="invalid-feedback d-block"><?php echo $errors['new_password']; ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">
                            <i class="fas fa-lock-open"></i> 确认新密码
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

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary" id="submitBtn">
                            <span class="btn-text"><i class="fas fa-save"></i> 修改密码</span>
                            <span class="loading hidden"></span>
                        </button>
                        <a href="dashboard.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> 返回仪表板
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="assets/js/change_password.js"></script>
</body>
</html>
