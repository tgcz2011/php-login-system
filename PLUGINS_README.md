# PHP登录系统插件扩展开发文档

## 📋 目录

1. [系统架构](#系统架构)
2. [插件系统核心](#插件系统核心)
3. [邮件服务模块](#邮件服务模块)
4. [签到系统插件](#签到系统插件)
5. [等级体系插件](#等级体系插件)
6. [积分管理插件](#积分管理插件)
7. [VIP付费系统插件](#vip付费系统插件)
8. [RESTful API接口](#restful-api接口)
9. [前端嵌入组件](#前端嵌入组件)
10. [数据库结构](#数据库结构)
11. [部署指南](#部署指南)
12. [API参考](#api参考)

---

## 系统架构

### 架构概览

```
┌─────────────────────────────────────────────────────────┐
│                     应用层 (Application)                  │
├─────────────────────────────────────────────────────────┤
│  前端界面  │  管理后台  │  RESTful API  │  嵌入组件     │
├─────────────────────────────────────────────────────────┤
│                    插件系统 (Plugins)                    │
├──────────────┬──────────────┬──────────────┬────────────┤
│   签到系统   │   等级体系   │   积分管理   │  VIP付费   │
├──────────────┴──────────────┴──────────────┴────────────┤
│                   核心类库 (Core)                       │
├─────────────────────────────────────────────────────────┤
│  PluginManager  │  Database  │  Session  │  Helper     │
├─────────────────────────────────────────────────────────┤
│                    数据库层 (Database)                   │
└─────────────────────────────────────────────────────────┘
```

### 目录结构

```
PHP_Login/
├── plugins/                      # 插件系统核心
│   ├── PluginManager.php         # 插件管理器
│   ├── services/                 # 服务模块
│   │   └── EmailService.php     # 邮件服务
│   ├── checkin/                 # 签到插件
│   │   └── CheckinPlugin.php
│   ├── level/                   # 等级插件
│   │   └── LevelPlugin.php
│   ├── points/                  # 积分插件
│   │   └── PointsPlugin.php
│   └── vip/                     # VIP插件
│       └── VipPlugin.php
├── api/                         # RESTful API
│   └── index.php
├── embed/                       # 嵌入组件
│   ├── widget.php              # 组件主文件
│   └── demo.html               # 嵌入演示
├── admin/                       # 管理后台
│   └── plugins.php             # 插件管理
├── database/                    # 数据库
│   ├── install.sql             # 基础安装
│   └── migration.sql          # 插件迁移
└── config/                     # 配置
    └── database.php
```

---

## 插件系统核心

### PluginManager

插件管理器是整个插件系统的核心，负责插件的注册、加载、启用/禁用等操作。

#### 核心功能

```php
// 获取插件管理器实例
$pluginManager = PluginManager::getInstance();

// 获取所有插件
$plugins = $pluginManager->getAllPlugins();

// 获取已启用的插件
$enabledPlugins = $pluginManager->getEnabledPlugins();

// 启用插件
$pluginManager->enablePlugin('checkin');

// 禁用插件
$pluginManager->disablePlugin('checkin');

// 安装插件
$pluginManager->installPlugin('checkin');

// 卸载插件
$pluginManager->uninstallPlugin('checkin');

// 检查插件是否启用
$isEnabled = $pluginManager->isPluginEnabled('checkin');

// 获取插件实例
$plugin = $pluginManager->getPlugin('checkin');
```

### 插件基类 (Plugin)

所有插件必须继承自 `Plugin` 基类：

```php
require_once __DIR__ . '/../PluginManager.php';

class MyPlugin extends Plugin {
    protected $name = 'my_plugin';
    protected $version = '1.0.0';
    protected $description = '我的自定义插件';
    protected $author = 'Developer';

    public function install() {
        // 创建数据库表
        $sql = "CREATE TABLE IF NOT EXISTS my_table (...)";
        $this->createTables($sql);
        return true;
    }

    public function uninstall() {
        // 删除数据库表
        $this->dropTables(['my_table']);
        return true;
    }

    public function activate() {
        // 启用时的逻辑
        $this->setConfig('enabled', true);
        return true;
    }

    public function deactivate() {
        // 禁用时的逻辑
        $this->setConfig('enabled', false);
        return true;
    }

    public function getHooks() {
        return [
            'user_register' => 'onUserRegister',
            'user_login' => 'onUserLogin'
        ];
    }
}
```

### 钩子系统

```php
// 注册钩子
$hookManager = HookManager::getInstance();
$hookManager->register('user_register', [$myPlugin, 'onUserRegister']);

// 触发钩子
$results = $hookManager->trigger('user_register', [$userId, $data]);
```

---

## 邮件服务模块

### EmailService

邮件服务支持 SMTP 协议发送邮件，包含发送队列和失败重试机制。

#### 配置

```php
$emailService = new EmailService();

// 配置SMTP
$emailService->saveConfig([
    'smtp' => [
        'host' => 'smtp.gmail.com',
        'port' => 587,
        'secure' => 'tls',
        'auth' => true,
        'username' => 'your-email@gmail.com',
        'password' => 'your-app-password'
    ],
    'from' => [
        'email' => 'noreply@example.com',
        'name' => 'Your Website'
    ],
    'queue' => [
        'enabled' => true,
        'max_retries' => 3,
        'retry_delay' => 300
    ]
]);
```

#### 发送邮件

```php
// 直接发送
$emailService->sendSMTP(
    'user@example.com',
    '邮件主题',
    '邮件内容（HTML）'
);

// 加入队列发送
$queueId = $emailService->send(
    'user@example.com',
    '邮件主题',
    '邮件内容'
);

// 发送验证邮件
$emailService->sendVerificationEmail('user@example.com', $token);

// 发送密码重置邮件
$emailService->sendPasswordResetEmail('user@example.com', $token);
```

#### 处理队列

```php
// 处理待发送邮件
$result = $emailService->processQueue();
// 返回: ['processed' => 5, 'failed' => 1, 'total' => 6]

// 获取队列状态
$status = $emailService->getQueueStatus();
// 返回: ['pending' => 10, 'sent' => 100, 'failed' => 2]

// 重试失败邮件
$emailService->retryFailed($queueId);
```

---

## 签到系统插件

### 功能特性

- 每日签到
- 连续签到奖励
- 补签功能
- 签到记录查询
- 签到排行榜

### CheckinPlugin

```php
require_once __DIR__ . '/../plugins/checkin/CheckinPlugin.php';
$checkin = new CheckinPlugin();

// 用户签到
$result = $checkin->checkin($userId);
// 返回: [
//     'success' => true,
//     'points' => 15,
//     'consecutive_days' => 3,
//     'daily_points' => 10,
//     'consecutive_bonus' => 5
// ]

// 补签
$result = $checkin->supplement($userId, '2026-04-28');

// 获取签到状态
$status = $checkin->getCheckinStatus($userId);
// 返回: [
//     'checked_in_today' => true,
//     'current_consecutive_days' => 5,
//     'total_checkins' => 30,
//     'can_supplement' => true,
//     'supplement_remaining' => 2
// ]

// 获取签到历史
$history = $checkin->getCheckinHistory($userId, 1, 20);

// 获取排行榜
$rankings = $checkin->getRanking(10, 'month'); // period: week/month/all
```

#### 配置选项

```php
// 获取配置
$config = $checkin->getConfigOptions();

// 保存配置
$checkin->saveConfigOptions([
    'daily_points' => 10,
    'consecutive_bonus' => true,
    'max_consecutive_days' => 30,
    'supplement_enabled' => true,
    'supplement_cost_points' => 50,
    'supplement_days_limit' => 3
]);
```

---

## 等级体系插件

### 功能特性

- 8个等级分类（新手到传说）
- 可配置的经验规则
- 等级特权管理
- 经验值日志
- 等级排行榜

### LevelPlugin

```php
require_once __DIR__ . '/../plugins/level/LevelPlugin.php';
$level = new LevelPlugin();

// 添加经验值
$result = $level->addExperience($userId, 'checkin');
// 返回: [
//     'success' => true,
//     'experience_gained' => 20,
//     'new_experience' => 150,
//     'leveled_up' => true,
//     'level_info' => [...]
// ]

// 获取用户等级
$userLevel = $level->getUserLevel($userId);
// 返回: [
//     'user_id' => 1,
//     'level_id' => 2,
//     'level_name' => '初级',
//     'level_number' => 2,
//     'experience_points' => 50,
//     'total_experience' => 150,
//     'badge_color' => '#81c784'
// ]

// 获取用户特权
$privileges = $level->getUserPrivileges($userId);

// 检查特权
$hasPrivilege = $level->hasPrivilege($userId, 'no_ads');

// 获取经验规则
$rules = $level->getExperienceRules();

// 获取经验日志
$logs = $level->getExperienceLog($userId, 1, 20);

// 获取排行榜
$leaderboard = $level->getLeaderboard(10, 'month');
```

#### 预设等级

| 等级 | 名称 | 最小经验 | 最大经验 | 徽章颜色 |
|------|------|---------|---------|---------|
| 1 | 新手 | 0 | 100 | #e0e0e0 |
| 2 | 初级 | 100 | 500 | #81c784 |
| 3 | 中级 | 500 | 1500 | #4fc3f7 |
| 4 | 高级 | 1500 | 3500 | #ba68c8 |
| 5 | 专家 | 3500 | 7000 | #ffb74d |
| 6 | 大师 | 7000 | 15000 | #e57373 |
| 7 | 宗师 | 15000 | 30000 | #f06292 |
| 8 | 传说 | 30000 | 无上限 | #ffd54f |

---

## 积分管理插件

### 功能特性

- 积分获取/消费
- 积分兑换商城
- 积分规则配置
- 积分过期机制
- 积分排行榜

### PointsPlugin

```php
require_once __DIR__ . '/../plugins/points/PointsPlugin.php';
$points = new PointsPlugin();

// 获取积分余额
$balance = $points->getBalance($userId);
// 返回: [
//     'user_id' => 1,
//     'balance' => 500,
//     'valid_balance' => 480,
//     'total_earned' => 1000,
//     'total_spent' => 500
// ]

// 获得积分
$result = $points->earn($userId, 'checkin');
// 或指定金额（用于百分比返利）
$result = $points->earn($userId, 'purchase', 100);

// 消耗积分
$result = $points->spend($userId, 100, '兑换商品');

// 兑换奖励
$result = $points->redeem($userId, $rewardId, 1);

// 获取交易历史
$history = $points->getTransactionHistory($userId, 1, 20, 'earn');

// 获取可用奖励
$rewards = $points->getAvailableRewards(1, 20);

// 获取兑换记录
$redemptions = $points->getRedemptionHistory($userId, 1, 20);

// 获取排行榜
$leaderboard = $points->getLeaderboard(10);

// 管理员调整积分
$result = $points->adjustPoints($userId, 100, '管理员调整', $adminId);

// 积分过期处理
$count = $points->expirePoints();
```

---

## VIP付费系统插件

### 功能特性

- 多种套餐（日/周/月/季/年/永久）
- 支付接口集成（支付宝、微信、PayPal）
- 会员权益管理
- 自动续费
- 订单管理

### VipPlugin

```php
require_once __DIR__ . '/../plugins/vip/VipPlugin.php';
$vip = new VipPlugin();

// 获取VIP套餐列表
$packages = $vip->getPackages();
// 返回: [
//     [
//         'id' => 1,
//         'name' => 'VIP会员（月卡）',
//         'description' => '享受一个月VIP特权',
//         'package_type' => 'monthly',
//         'price' => 68.00,
//         'original_price' => 98.00,
//         'duration_days' => 30,
//         'points_bonus' => 200,
//         'privileges' => [...]
//     ]
// ]

// 获取用户VIP状态
$status = $vip->getUserVip($userId);
// 返回: [
//     'user_id' => 1,
//     'vip_level' => 'monthly',
//     'package_name' => 'VIP会员（月卡）',
//     'start_date' => '2026-05-01',
//     'end_date' => '2026-05-31',
//     'is_active' => true,
//     'privileges' => [...]
// ]

// 创建订单
$order = $vip->createOrder($userId, $packageId, 'alipay');

// 处理支付
$vip->processPayment($orderNo, $transactionId);

// 获取用户订单
$orders = $vip->getUserOrders($userId, 1, 20);

// 取消订单
$vip->cancelOrder($orderNo);

// 退款
$vip->refundOrder($orderNo);

// 检查用户特权
$canDownload = $vip->hasPrivilege($userId, 'no_ads');
```

---

## RESTful API接口

### 基础信息

- **基础URL**: `/api/v1`
- **认证方式**: Bearer Token
- **返回格式**: JSON
- **速率限制**: 100请求/分钟

### 认证接口

#### POST /auth/login - 用户登录

**请求**
```json
{
    "login": "user@example.com",
    "password": "your_password"
}
```

**响应**
```json
{
    "success": true,
    "token": "abc123...",
    "user": {
        "id": 1,
        "username": "testuser",
        "email": "user@example.com"
    }
}
```

#### POST /auth/register - 用户注册

**请求**
```json
{
    "username": "testuser",
    "email": "user@example.com",
    "password": "Test@123"
}
```

### 签到接口

#### GET /checkin/status - 获取签到状态

**响应**
```json
{
    "success": true,
    "data": {
        "checked_in_today": true,
        "current_consecutive_days": 5,
        "total_checkins": 30,
        "can_supplement": true,
        "supplement_remaining": 2
    }
}
```

#### POST /checkin/daily - 执行签到

**响应**
```json
{
    "success": true,
    "message": "签到成功",
    "data": {
        "points": 15,
        "consecutive_days": 6,
        "daily_points": 10,
        "consecutive_bonus": 5
    }
}
```

### 积分接口

#### GET /points/balance - 获取积分余额

**响应**
```json
{
    "success": true,
    "data": {
        "balance": 500,
        "valid_balance": 480,
        "total_earned": 1000,
        "total_spent": 500
    }
}
```

#### POST /points/redeem - 兑换奖励

**请求**
```json
{
    "reward_id": 1,
    "quantity": 1
}
```

### VIP接口

#### GET /vip/packages - 获取套餐列表

**响应**
```json
{
    "success": true,
    "data": [
        {
            "id": 1,
            "name": "VIP会员（月卡）",
            "price": 68.00,
            "duration_days": 30,
            "points_bonus": 200
        }
    ]
}
```

#### POST /vip/purchase - 购买VIP

**请求**
```json
{
    "package_id": 3,
    "payment_method": "alipay"
}
```

### 排行榜接口

#### GET /leaderboard/points - 积分排行榜

**参数**
- `limit`: 返回数量（默认10）
- `period`: 时间范围（week/month/all）

---

## 前端嵌入组件

### iframe嵌入

```html
<iframe
    src="http://your-domain.com/embed/widget.php"
    width="100%"
    height="600"
    frameborder="0"
    allowtransparency="true">
</iframe>
```

### JavaScript API

```javascript
// 初始化组件
LoginWidget.init({
    container: '#login-widget',
    apiBase: 'http://your-domain.com/api/v1',
    theme: 'light',
    features: ['checkin', 'level', 'points', 'vip']
});

// 调用签到
LoginWidget.checkin();

// 获取积分余额
LoginWidget.getPointsBalance(function(balance) {
    console.log('积分余额:', balance);
});
```

---

## 数据库结构

### 核心表

- `plugins` - 插件注册表
- `api_tokens` - API认证令牌
- `email_queue` - 邮件发送队列

### 签到系统表

- `checkin_records` - 签到记录
- `checkin_config` - 签到配置
- `checkin_rewards` - 连续签到奖励

### 等级系统表

- `user_levels` - 用户等级
- `levels` - 等级定义
- `level_privileges` - 等级特权
- `experience_rules` - 经验规则
- `experience_log` - 经验日志

### 积分系统表

- `user_points` - 用户积分
- `points_transactions` - 积分交易
- `points_rules` - 积分规则
- `points_rewards` - 积分奖励
- `points_redemptions` - 积分兑换

### VIP系统表

- `vip_packages` - VIP套餐
- `vip_privileges` - VIP特权
- `user_vip` - 用户VIP状态
- `vip_orders` - VIP订单
- `payment_config` - 支付配置

---

## 部署指南

### 1. 环境要求

- PHP 7.4+ 或 PHP 8.0+
- MySQL 5.7+ 或 MariaDB 10.3+
- Apache/Nginx
- Composer（用于依赖管理）

### 2. 安装步骤

1. **上传文件**
   ```bash
   cd /var/www/html
   git clone https://github.com/your-repo/php-login-system.git
   ```

2. **创建数据库**
   ```bash
   mysql -u root -p < database/install.sql
   mysql -u root -p < database/migration.sql
   ```

3. **配置**
   编辑 `config/database.php` 修改数据库连接信息

4. **设置权限**
   ```bash
   chmod 755 -R /var/www/html/php-login-system
   chmod 777 /var/www/html/php-login-system/logs
   ```

5. **配置Web服务器**
   - Apache: 使用 `.htaccess`
   - Nginx: 配置 location 块

### 3. 配置插件

1. 登录管理后台 `/admin/plugins.php`
2. 安装需要的插件
3. 配置各插件参数
4. 启用插件

---

## API参考

### 完整端点列表

| 方法 | 端点 | 描述 | 认证 |
|------|------|------|------|
| GET | / | API信息 | 否 |
| GET | /health | 健康检查 | 否 |
| GET | /auth/status | 认证状态 | 可选 |
| POST | /auth/login | 用户登录 | 否 |
| POST | /auth/register | 用户注册 | 否 |
| POST | /auth/logout | 用户登出 | 是 |
| GET | /user/profile | 用户资料 | 是 |
| PUT | /user/profile | 更新资料 | 是 |
| PUT | /user/password | 修改密码 | 是 |
| GET | /user/level | 用户等级 | 是 |
| GET | /checkin/status | 签到状态 | 是 |
| POST | /checkin/daily | 每日签到 | 是 |
| POST | /checkin/supplement | 补签 | 是 |
| GET | /checkin/history | 签到历史 | 是 |
| GET | /points/balance | 积分余额 | 是 |
| GET | /points/history | 积分历史 | 是 |
| GET | /points/rewards | 可用奖励 | 是 |
| POST | /points/redeem | 兑换奖励 | 是 |
| GET | /vip/packages | VIP套餐 | 否 |
| GET | /vip/status | VIP状态 | 是 |
| POST | /vip/purchase | 购买VIP | 是 |
| GET | /vip/orders | VIP订单 | 是 |
| GET | /leaderboard/checkin | 签到排行 | 否 |
| GET | /leaderboard/level | 等级排行 | 否 |
| GET | /leaderboard/points | 积分排行 | 否 |

### 错误代码

| 代码 | 说明 |
|------|------|
| 200 | 成功 |
| 400 | 请求参数错误 |
| 401 | 未认证 |
| 403 | 无权限 |
| 404 | 资源不存在 |
| 429 | 速率限制 |
| 500 | 服务器错误 |

---

## 开发指南

### 创建新插件

1. 在 `plugins/` 下创建插件目录
2. 创建插件类文件
3. 实现必需方法
4. 添加到插件管理器
5. 安装并测试

### 钩子列表

可用钩子：
- `user_register` - 用户注册后
- `user_login` - 用户登录后
- `checkin_completed` - 签到完成后
- `purchase_completed` - 购买完成后
- `user_level_up` - 用户升级后

---

## 许可证

本系统仅供学习参考，生产环境使用请自行承担风险。
