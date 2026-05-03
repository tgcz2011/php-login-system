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
        $fullName = Helper::sanitize($_POST['full_name'] ?? '');

        if (strlen($fullName) > 100) {
            $errors['full_name'] = "姓名不能超过100个字符";
        }

        if (empty($errors)) {
            try {
                $user->updateProfile($userId, ['full_name' => $fullName]);
                Helper::setFlashMessage('success', '个人信息更新成功！');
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
    <title>编辑资料 - <?php echo defined('SITE_NAME') ? SITE_NAME : 'PHP登录系统'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="auth-container" style="max-width: 600px;">
        <div class="auth-card">
            <div class="auth-header">
                <h1><i class="fas fa-user-edit"></i> 编辑个人资料</h1>
                <p>更新您的个人信息</p>
            </div>

            <div class="auth-body">
                <?php if (isset($errors['general'])): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $errors['general']; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" id="profileForm" class="profile-form" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">

                    <div class="form-group">
                        <label for="username">
                            <i class="fas fa-user"></i> 用户名
                        </label>
                        <input type="text"
                               class="form-control"
                               id="username"
                               value="<?php echo htmlspecialchars($userData['username']); ?>"
                               readonly>
                        <small class="form-text text-muted">用户名不可修改</small>
                    </div>

                    <div class="form-group">
                        <label for="email">
                            <i class="fas fa-envelope"></i> 邮箱
                        </label>
                        <input type="email"
                               class="form-control"
                               id="email"
                               value="<?php echo htmlspecialchars($userData['email']); ?>"
                               readonly>
                        <small class="form-text text-muted">邮箱不可修改</small>
                    </div>

                    <div class="form-group">
                        <label for="full_name">
                            <i class="fas fa-id-card"></i> 姓名
                        </label>
                        <input type="text"
                               class="form-control <?php echo isset($errors['full_name']) ? 'is-invalid' : ''; ?>"
                               id="full_name"
                               name="full_name"
                               value="<?php echo htmlspecialchars($userData['full_name'] ?? ''); ?>"
                               placeholder="请输入您的姓名"
                               maxlength="100">
                        <?php if (isset($errors['full_name'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['full_name']; ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary" id="submitBtn">
                            <span class="btn-text"><i class="fas fa-save"></i> 保存更改</span>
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
    <script>
        $(document).ready(function() {
            $('#profileForm').on('submit', function() {
                $('#submitBtn .btn-text').html('<span class="loading"></span> 保存中...');
                $('#submitBtn').prop('disabled', true);
            });
        });
    </script>
</body>
</html>
