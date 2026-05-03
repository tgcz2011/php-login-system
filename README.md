# PHP登录注册系统

一个功能完整的PHP用户认证系统，提供用户注册、登录、密码重置、个人资料管理等功能。采用模块化设计，仅需修改配置文件即可快速部署。

## 功能特性

### ✅ 用户认证
- 用户注册（支持用户名/邮箱）
- 用户登录（支持用户名/邮箱登录）
- 记住登录状态
- 安全退出登录
- 密码重置功能

### ✅ 用户管理
- 个人资料查看和编辑
- 密码修改
- 账户安全状态显示

### ✅ 安全特性
- 密码bcrypt加密存储
- CSRF令牌保护
- SQL注入防护（使用PDO预处理语句）
- 会话安全管理
- 登录尝试限制

### ✅ 用户界面
- 响应式设计，适配各种设备
- 现代化的UI/UX
- 实时的表单验证
- 密码强度指示器
- Flash消息提示

## 系统要求

### 环境要求
- **PHP**: 7.4 或更高版本（推荐PHP 8.0+）
- **数据库**: MySQL 5.7+ 或 MariaDB 10.3+
- **Web服务器**: Apache/Nginx（支持mod_rewrite可选）
- **浏览器**: 现代浏览器（Chrome, Firefox, Safari, Edge）

### 依赖项
- PHP扩展：pdo, pdo_mysql, mbstring, json, openssl
- 可选：mcrypt（用于额外的加密功能）

## 目录结构

```
PHP_Login/
├── assets/
│   ├── css/
│   │   └── style.css          # 自定义样式
│   └── js/
│       ├── register.js        # 注册表单验证
│       ├── login.js           # 登录表单处理
│       ├── change_password.js # 修改密码处理
│       └── reset_password.js  # 重置密码处理
├── config/
│   └── database.php           # 配置文件（修改此项部署）
├── database/
│   └── install.sql            # 数据库安装脚本
├── includes/
│   ├── Database.php           # 数据库连接类
│   ├── Helper.php             # 辅助函数
│   ├── Session.php            # 会话管理
│   └── User.php               # 用户操作类
├── templates/                  # 模板目录
├── change_password.php         # 修改密码页面
├── dashboard.php               # 用户仪表板
├── forgot_password.php         # 忘记密码页面
├── login.php                   # 登录页面
├── logout.php                  # 退出登录处理
├── profile.php                 # 个人资料页面
├── register.php                # 注册页面
├── reset_password.php          # 重置密码页面
└── README.md                   # 说明文档
```

## 部署步骤

### 1. 上传文件
将所有文件上传到Web服务器的网站根目录。

### 2. 修改配置文件
编辑 `config/database.php` 文件，修改数据库连接信息：

```php
define('DB_HOST', 'localhost');          // 数据库主机
define('DB_USER', 'your_username');      // 数据库用户名
define('DB_PASS', 'your_password');      // 数据库密码
define('DB_NAME', 'php_login_system');   // 数据库名称
define('DB_PORT', '3306');               // 数据库端口

// 修改安全密钥（生产环境必须修改）
define('SALT', 'your_unique_salt_here_change_this_in_production');
define('ENCRYPTION_KEY', 'your_encryption_key_here_change_this');
```

### 3. 创建数据库
#### 使用phpMyAdmin：
1. 打开phpMyAdmin
2. 点击"导入"标签
3. 选择 `database/install.sql` 文件
4. 点击"执行"

#### 使用命令行：
```bash
mysql -u root -p < database/install.sql
```

### 4. 配置Web服务器（可选）

#### Apache (.htaccess)
确保Apache启用mod_rewrite模块（可选）。

#### Nginx
```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}

location ~ \.php$ {
    fastcgi_pass unix:/run/php/php8.0-fpm.sock;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    include fastcgi_params;
}
```

### 5. 设置目录权限
确保以下目录有写权限：
```bash
chmod 755 logs/
chmod 755 uploads/   # 如果有上传功能
```

## 测试账户

安装脚本会自动创建两个测试账户：

| 用户名 | 邮箱 | 密码 | 角色 |
|--------|------|------|------|
| admin | admin@example.com | Admin@123 | 管理员 |
| testuser | test@example.com | Test@123 | 普通用户 |

**重要**：生产环境请立即修改这些密码！

## 功能说明

### 注册
- 用户名：3-50位字母、数字或下划线
- 邮箱：有效的邮箱格式
- 密码：至少8位，包含大小写字母和数字
- 可选：填写真实姓名

### 登录
- 支持用户名或邮箱登录
- 勾选"记住登录状态"可保持登录7天
- 连续5次登录失败锁定1小时

### 密码重置
1. 点击"忘记密码"
2. 输入注册邮箱
3. 点击邮件中的链接重置密码
4. 设置新密码

### 密码强度要求
- 最少8个字符
- 必须包含大写字母
- 必须包含小写字母
- 必须包含数字

## 配置选项

在 `config/database.php` 中可以修改以下配置：

### 数据库配置
```php
define('DB_HOST', 'localhost');      // 数据库主机
define('DB_USER', 'root');           // 数据库用户名
define('DB_PASS', '');               // 数据库密码
define('DB_NAME', 'php_login_system'); // 数据库名称
define('DB_PORT', '3306');           // 数据库端口
```

### 站点配置
```php
define('SITE_NAME', 'PHP登录系统');      // 网站名称
define('SITE_URL', 'http://localhost');  // 网站URL
define('SITE_EMAIL', 'noreply@example.com'); // 站点邮箱
```

### 会话配置
```php
define('SESSION_LIFETIME', 3600);        // 会话超时时间（秒）
define('REMEMBER_ME_LIFETIME', 604800);  // 记住我超时时间（秒）
```

### 安全配置
```php
define('PASSWORD_MIN_LENGTH', 8);       // 密码最小长度
define('USERNAME_MIN_LENGTH', 3);        // 用户名最小长度
define('USERNAME_MAX_LENGTH', 50);       // 用户名最大长度
```

## 常见问题

### Q: 页面显示空白
**A:** 检查以下几点：
1. PHP版本是否满足要求（7.4+）
2. 是否安装了必要的PHP扩展
3. 检查PHP错误日志
4. 确认数据库连接信息正确

### Q: 无法连接数据库
**A:** 确认以下几点：
1. MySQL服务是否正在运行
2. 数据库凭据是否正确
3. 数据库用户是否有足够的权限
4. 防火墙是否允许数据库连接

### Q: 邮件功能不工作
**A:** 当前版本邮件功能需要配置SMTP。可以：
1. 使用第三方邮件服务
2. 配置php.ini的邮件设置
3. 或禁用邮件验证功能

### Q: 验证码图片不显示
**A:** 确保GD库已安装：
```php
// 检查是否可用
if (extension_loaded('gd')) {
    echo "GD库已安装";
}
```

### Q: 忘记管理员密码怎么办？
**A:** 通过数据库重置：
```sql
UPDATE users SET password = '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TtxMQJqhN8/LewKyNiCXFgkD5.8O' WHERE username = 'admin';
```
这会将admin的密码重置为 `Admin@123`

## 安全建议

1. **修改默认密钥**：在生产环境中，修改 `SALT` 和 `ENCRYPTION_KEY`
2. **使用HTTPS**：生产环境务必使用HTTPS
3. **设置安全Cookie**：确保session cookie使用httponly和secure标志
4. **定期更新**：保持PHP和依赖库的最新版本
5. **日志监控**：定期检查错误日志和访问日志
6. **数据库权限**：为应用程序创建专用的数据库用户，避免使用root

## 开发指南

### 添加新功能
1. 在 `includes/` 目录创建新的类文件
2. 使用现有的Helper和Database类
3. 遵循现有的代码风格
4. 添加适当的错误处理

### 自定义样式
编辑 `assets/css/style.css` 文件来自定义界面样式。

### 添加新页面
```php
<?php
require_once __DIR__ . '/includes/Helper.php';
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/Session.php';
require_once __DIR__ . '/includes/User.php';

Session::start();
Session::requireLogin();

$csrfToken = Helper::generateCSRFToken();
?>
```

## 技术支持

如遇到问题，请检查：
1. PHP错误日志
2. Web服务器错误日志
3. 数据库错误日志
4. 浏览器控制台

## 许可证

本项目仅供学习参考，生产环境使用请自行承担风险。

## 版本历史

### v1.0.0 (2026-05-03)
- 初始版本
- 用户注册和登录
- 密码重置功能
- 用户资料管理
- 响应式界面
