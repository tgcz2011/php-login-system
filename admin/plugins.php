<?php
require_once __DIR__ . '/../includes/Helper.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/Session.php';
require_once __DIR__ . '/../includes/User.php';
require_once __DIR__ . '/../plugins/PluginManager.php';

Session::start();
Session::requireAdmin();

$pluginManager = PluginManager::getInstance();
$csrfToken = Helper::generateCSRFToken();
$flash = Helper::getFlashMessage();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>插件管理 - <?php echo defined('SITE_NAME') ? SITE_NAME : 'PHP Login System'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background: #f5f5f5; }
        .admin-sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: 250px;
            background: #2c3e50;
            color: white;
            padding: 20px 0;
        }
        .admin-content {
            margin-left: 250px;
            padding: 30px;
            min-height: 100vh;
        }
        .nav-link-admin {
            color: #ecf0f1;
            padding: 12px 25px;
            display: block;
            text-decoration: none;
            transition: all 0.3s;
        }
        .nav-link-admin:hover {
            background: #34495e;
            color: #3498db;
        }
        .nav-link-admin.active {
            background: #3498db;
            color: white;
        }
        .plugin-card {
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            background: white;
            transition: all 0.3s;
        }
        .plugin-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .plugin-icon {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: white;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        .status-installed { background: #d4edda; color: #155724; }
        .status-enabled { background: #cce5ff; color: #004085; }
        .status-disabled { background: #e2e3e5; color: #383d41; }
    </style>
</head>
<body>
    <div class="admin-sidebar">
        <div class="text-center mb-4">
            <h4><i class="fas fa-cog"></i> 管理后台</h4>
        </div>
        <nav>
            <a href="index.php" class="nav-link-admin">
                <i class="fas fa-tachometer-alt"></i> 仪表盘
            </a>
            <a href="plugins.php" class="nav-link-admin active">
                <i class="fas fa-puzzle-piece"></i> 插件管理
            </a>
            <a href="../dashboard.php" class="nav-link-admin">
                <i class="fas fa-arrow-left"></i> 返回前台
            </a>
        </nav>
    </div>

    <div class="admin-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-puzzle-piece"></i> 插件管理</h2>
            <a href="plugin_install.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> 安装插件
            </a>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible">
                <?php echo $flash['message']; ?>
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        <?php endif; ?>

        <div class="row">
            <?php
            $plugins = $pluginManager->getAllPlugins();
            foreach ($plugins as $name => $pluginInfo):
                $plugin = $pluginInfo['instance'];
                $status = $plugin->isEnabled() ? 'enabled' : ($pluginManager->getPluginStatus($name) === 'installed' ? 'installed' : 'disabled');
            ?>
                <div class="col-md-6">
                    <div class="plugin-card">
                        <div class="d-flex align-items-start">
                            <div class="plugin-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                <i class="fas fa-puzzle-piece"></i>
                            </div>
                            <div class="ml-3 flex-grow-1">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h5 class="mb-1"><?php echo $plugin->getName(); ?></h5>
                                        <p class="text-muted mb-2"><?php echo $plugin->getDescription(); ?></p>
                                    </div>
                                    <span class="status-badge status-<?php echo $status; ?>">
                                        <?php
                                        switch($status) {
                                            case 'enabled': echo '已启用'; break;
                                            case 'installed': echo '已安装'; break;
                                            default: echo '未安装';
                                        }
                                        ?>
                                    </span>
                                </div>

                                <div class="mb-2">
                                    <small class="text-muted">
                                        版本: <?php echo $plugin->getVersion(); ?> |
                                        作者: <?php echo $plugin->getAuthor(); ?>
                                    </small>
                                </div>

                                <div class="btn-group btn-group-sm">
                                    <?php if ($status === 'installed' || $status === 'disabled'): ?>
                                        <a href="?action=enable&plugin=<?php echo $name; ?>&csrf=<?php echo $csrfToken; ?>"
                                           class="btn btn-success">
                                            <i class="fas fa-play"></i> 启用
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($status === 'enabled'): ?>
                                        <a href="?action=disable&plugin=<?php echo $name; ?>&csrf=<?php echo $csrfToken; ?>"
                                           class="btn btn-warning">
                                            <i class="fas fa-pause"></i> 禁用
                                        </a>
                                    <?php endif; ?>

                                    <a href="plugin_settings.php?plugin=<?php echo $name; ?>"
                                       class="btn btn-info">
                                        <i class="fas fa-cog"></i> 设置
                                    </a>

                                    <?php if ($status !== 'enabled'): ?>
                                        <a href="?action=uninstall&plugin=<?php echo $name; ?>&csrf=<?php echo $csrfToken; ?>"
                                           class="btn btn-danger"
                                           onclick="return confirm('确定要卸载此插件吗？')">
                                            <i class="fas fa-trash"></i> 卸载
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (empty($plugins)): ?>
                <div class="col-12">
                    <div class="text-center py-5">
                        <i class="fas fa-puzzle-piece fa-3x text-muted mb-3"></i>
                        <h4 class="text-muted">暂无插件</h4>
                        <p>点击上方按钮安装插件开始使用</p>
                    </div>
                </div>
            <?php endif; ?>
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
