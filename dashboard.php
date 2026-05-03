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

$csrfToken = Helper::generateCSRFToken();
$flash = Helper::getFlashMessage();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>仪表板 - <?php echo defined('SITE_NAME') ? SITE_NAME : 'PHP登录系统'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <div class="dashboard-header">
            <h1><i class="fas fa-tachometer-alt"></i> 用户仪表板</h1>

            <div class="user-info">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($userData['username'], 0, 1)); ?>
                </div>
                <div class="user-details">
                    <h4><?php echo htmlspecialchars($userData['username']); ?></h4>
                    <span><?php echo htmlspecialchars($userData['email']); ?></span>
                </div>
                <a href="logout.php" class="btn btn-secondary" style="margin-left: 15px;">
                    <i class="fas fa-sign-out-alt"></i> 退出
                </a>
            </div>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible">
                <?php echo $flash['message']; ?>
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        <?php endif; ?>

        <div class="dashboard-content">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-user"></i> 个人资料</h3>
                </div>
                <div class="card-body">
                    <div class="text-center mb-3">
                        <div class="user-avatar" style="width: 80px; height: 80px; font-size: 2rem; margin: 0 auto;">
                            <?php echo strtoupper(substr($userData['username'], 0, 1)); ?>
                        </div>
                    </div>

                    <table class="table table-borderless">
                        <tr>
                            <td><strong>用户名：</strong></td>
                            <td><?php echo htmlspecialchars($userData['username']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>邮箱：</strong></td>
                            <td><?php echo htmlspecialchars($userData['email']); ?></td>
                        </tr>
                        <?php if (!empty($userData['full_name'])): ?>
                        <tr>
                            <td><strong>姓名：</strong></td>
                            <td><?php echo htmlspecialchars($userData['full_name']); ?></td>
                        </tr>
                        <?php endif; ?>
                        <tr>
                            <td><strong>注册时间：</strong></td>
                            <td><?php echo Helper::formatDate($userData['created_at']); ?></td>
                        </tr>
                        <?php if (!empty($userData['last_login'])): ?>
                        <tr>
                            <td><strong>最后登录：</strong></td>
                            <td><?php echo Helper::formatDate($userData['last_login']); ?></td>
                        </tr>
                        <?php endif; ?>
                    </table>
                </div>
                <div class="card-footer text-center">
                    <a href="profile.php" class="btn btn-primary">
                        <i class="fas fa-edit"></i> 编辑资料
                    </a>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-chart-line"></i> 账户统计</h3>
                </div>
                <div class="card-body">
                    <div class="stat-card">
                        <div class="stat-icon" style="color: #4a90e2;">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="stat-value"><?php echo Helper::timeAgo($userData['created_at']); ?></div>
                        <div class="stat-label">注册于</div>
                    </div>

                    <hr>

                    <div class="stat-card">
                        <div class="stat-icon" style="color: #66bb6a;">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-value">
                            <?php echo $userData['last_login'] ? Helper::timeAgo($userData['last_login']) : '从未'; ?>
                        </div>
                        <div class="stat-label">最后登录</div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-cog"></i> 快速操作</h3>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="profile.php" class="btn btn-outline-primary">
                            <i class="fas fa-user-edit"></i> 编辑个人信息
                        </a>
                        <a href="change_password.php" class="btn btn-outline-warning">
                            <i class="fas fa-key"></i> 修改密码
                        </a>
                        <?php if (Session::isAdmin()): ?>
                        <a href="admin/index.php" class="btn btn-outline-danger">
                            <i class="fas fa-admin"></i> 管理面板
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-shield-alt"></i> 账户安全</h3>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <i class="fas fa-check-circle text-success"></i>
                        <span>密码加密存储</span>
                    </div>
                    <div class="mb-3">
                        <i class="fas fa-check-circle text-success"></i>
                        <span>会话安全管理</span>
                    </div>
                    <div class="mb-3">
                        <i class="fas fa-check-circle text-success"></i>
                        <span>CSRF保护</span>
                    </div>
                    <div class="mb-3">
                        <i class="fas fa-check-circle text-success"></i>
                        <span>SQL注入防护</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            setTimeout(function() {
                $('.alert-dismissible').fadeOut('slow');
            }, 5000);
        });
    </script>
</body>
</html>
