-- 插件系统数据库迁移脚本
-- 运行此脚本以安装所有插件所需的数据库表

USE php_login_system;

-- =====================================================
-- 插件管理器表
-- =====================================================
CREATE TABLE IF NOT EXISTS plugins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    title VARCHAR(200) NOT NULL,
    version VARCHAR(20) NOT NULL,
    description TEXT,
    author VARCHAR(100),
    status ENUM('uninstalled', 'installed', 'enabled', 'disabled') DEFAULT 'uninstalled',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_name (name),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- API令牌表（用于RESTful API认证）
-- =====================================================
CREATE TABLE IF NOT EXISTS api_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(255) NOT NULL UNIQUE,
    name VARCHAR(100),
    expires_at DATETIME NOT NULL,
    last_used_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_token (token),
    INDEX idx_user_id (user_id),
    INDEX idx_expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- 邮件服务队列表
-- =====================================================
CREATE TABLE IF NOT EXISTS email_queue (
    id INT AUTO_INCREMENT PRIMARY KEY,
    queue_id VARCHAR(100) NOT NULL UNIQUE,
    to_email VARCHAR(255) NOT NULL,
    subject VARCHAR(500) NOT NULL,
    body TEXT NOT NULL,
    headers TEXT,
    status ENUM('pending', 'sent', 'failed', 'cancelled') DEFAULT 'pending',
    attempts INT DEFAULT 0,
    max_retries INT DEFAULT 3,
    last_attempt DATETIME,
    next_retry DATETIME,
    error_message TEXT,
    scheduled_at DATETIME,
    sent_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_queue_id (queue_id),
    INDEX idx_status (status),
    INDEX idx_scheduled_at (scheduled_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- 签到系统表
-- =====================================================
CREATE TABLE IF NOT EXISTS checkin_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    checkin_date DATE NOT NULL,
    points INT DEFAULT 0,
    consecutive_days INT DEFAULT 1,
    is_supplement TINYINT(1) DEFAULT 0,
    supplement_date DATE NULL,
    ip_address VARCHAR(45),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_checkin (user_id, checkin_date),
    INDEX idx_user_id (user_id),
    INDEX idx_checkin_date (checkin_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS checkin_config (
    id INT AUTO_INCREMENT PRIMARY KEY,
    config_key VARCHAR(100) NOT NULL UNIQUE,
    config_value TEXT,
    description VARCHAR(255),
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS checkin_rewards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    consecutive_days INT NOT NULL,
    reward_points INT NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- 等级系统表
-- =====================================================
CREATE TABLE IF NOT EXISTS user_levels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    level_id INT NOT NULL,
    experience_points INT DEFAULT 0,
    total_experience INT DEFAULT 0,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_level_id (level_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS levels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    level_number INT NOT NULL UNIQUE,
    min_experience INT NOT NULL,
    max_experience INT DEFAULT NULL,
    badge_color VARCHAR(20) DEFAULT '#4a90e2',
    icon VARCHAR(50) DEFAULT 'star',
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_level_number (level_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS level_privileges (
    id INT AUTO_INCREMENT PRIMARY KEY,
    level_id INT NOT NULL,
    privilege_key VARCHAR(100) NOT NULL,
    privilege_value TEXT,
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_level_id (level_id),
    UNIQUE KEY unique_privilege (level_id, privilege_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS experience_rules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    action VARCHAR(100) NOT NULL UNIQUE,
    experience_points INT NOT NULL,
    description VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS experience_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    experience_points INT NOT NULL,
    current_level_id INT,
    previous_experience INT,
    new_experience INT,
    source_type VARCHAR(50) DEFAULT 'system',
    source_id VARCHAR(100),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS level_config (
    id INT AUTO_INCREMENT PRIMARY KEY,
    config_key VARCHAR(100) NOT NULL UNIQUE,
    config_value TEXT,
    description VARCHAR(255),
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- 积分系统表
-- =====================================================
CREATE TABLE IF NOT EXISTS user_points (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    points_balance INT DEFAULT 0,
    total_points_earned INT DEFAULT 0,
    total_points_spent INT DEFAULT 0,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS points_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    transaction_type ENUM('earn', 'spend', 'expire', 'adjust') NOT NULL,
    points INT NOT NULL,
    balance_after INT NOT NULL,
    description VARCHAR(255),
    reference_type VARCHAR(50),
    reference_id VARCHAR(100),
    related_user_id INT,
    expires_at DATETIME,
    expired_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_type (transaction_type),
    INDEX idx_created_at (created_at),
    INDEX idx_reference (reference_type, reference_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS points_rules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    action VARCHAR(100) NOT NULL UNIQUE,
    points INT NOT NULL,
    points_type ENUM('fixed', 'percentage', 'multiplier') DEFAULT 'fixed',
    points_value DECIMAL(10,2) DEFAULT 0,
    daily_limit INT DEFAULT 0,
    total_limit INT DEFAULT 0,
    min_amount DECIMAL(10,2) DEFAULT 0,
    max_amount DECIMAL(10,2) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_action (action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS points_rewards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    points_cost INT NOT NULL,
    stock INT DEFAULT -1,
    stock_remaining INT DEFAULT -1,
    reward_type ENUM('coupon', 'gift', 'credit', 'privilege') NOT NULL,
    reward_data JSON,
    is_active TINYINT(1) DEFAULT 1,
    start_date DATE,
    end_date DATE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_reward_type (reward_type),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS points_redemptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    reward_id INT NOT NULL,
    points_spent INT NOT NULL,
    quantity INT DEFAULT 1,
    status ENUM('pending', 'completed', 'cancelled', 'expired') DEFAULT 'pending',
    redemption_code VARCHAR(100),
    redeemed_at DATETIME,
    expires_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_reward_id (reward_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS points_config (
    id INT AUTO_INCREMENT PRIMARY KEY,
    config_key VARCHAR(100) NOT NULL UNIQUE,
    config_value TEXT,
    description VARCHAR(255),
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- VIP付费系统表
-- =====================================================
CREATE TABLE IF NOT EXISTS vip_packages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    package_type ENUM('daily', 'weekly', 'monthly', 'quarterly', 'yearly', 'lifetime') NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    original_price DECIMAL(10,2),
    points_bonus INT DEFAULT 0,
    duration_days INT NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    sort_order INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_package_type (package_type),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS vip_privileges (
    id INT AUTO_INCREMENT PRIMARY KEY,
    package_id INT NOT NULL,
    privilege_key VARCHAR(100) NOT NULL,
    privilege_value TEXT,
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_package_id (package_id),
    UNIQUE KEY unique_privilege (package_id, privilege_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS user_vip (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    package_id INT NOT NULL,
    vip_level VARCHAR(50) DEFAULT 'free',
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    auto_renew TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_package_id (package_id),
    INDEX idx_end_date (end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS vip_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_no VARCHAR(100) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    package_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method VARCHAR(50),
    payment_status ENUM('pending', 'paid', 'failed', 'refunded', 'cancelled') DEFAULT 'pending',
    transaction_id VARCHAR(200),
    paid_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_order_no (order_no),
    INDEX idx_payment_status (payment_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payment_config (
    id INT AUTO_INCREMENT PRIMARY KEY,
    payment_method VARCHAR(50) NOT NULL UNIQUE,
    config_data JSON,
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS vip_config (
    id INT AUTO_INCREMENT PRIMARY KEY,
    config_key VARCHAR(100) NOT NULL UNIQUE,
    config_value TEXT,
    description VARCHAR(255),
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- 插入默认VIP套餐
-- =====================================================
INSERT IGNORE INTO vip_packages (name, description, package_type, price, original_price, duration_days, points_bonus, sort_order) VALUES
('VIP会员（日卡）', '体验VIP特权，有效期1天', 'daily', 5.00, NULL, 1, 10, 1),
('VIP会员（周卡）', '享受一周VIP特权', 'weekly', 25.00, 35.00, 7, 50, 2),
('VIP会员（月卡）', '享受一个月VIP特权', 'monthly', 68.00, 98.00, 30, 200, 3),
('VIP会员（季卡）', '享受三个月VIP特权，更优惠', 'quarterly', 168.00, 258.00, 90, 500, 4),
('VIP会员（年卡）', '享受一年VIP特权，超值优惠', 'yearly', 518.00, 988.00, 365, 1500, 5),
('VIP会员（永久）', '永久享受VIP特权，终身有效', 'lifetime', 1998.00, NULL, 36500, 5000, 6);

-- =====================================================
-- 插入默认等级
-- =====================================================
INSERT IGNORE INTO levels (name, level_number, min_experience, max_experience, badge_color, icon) VALUES
('新手', 1, 0, 100, '#e0e0e0', 'user'),
('初级', 2, 100, 500, '#81c784', 'star'),
('中级', 3, 500, 1500, '#4fc3f7', 'star-half-alt'),
('高级', 4, 1500, 3500, '#ba68c8', 'stars'),
('专家', 5, 3500, 7000, '#ffb74d', 'award'),
('大师', 6, 7000, 15000, '#e57373', 'crown'),
('宗师', 7, 15000, 30000, '#f06292', 'gem'),
('传说', 8, 30000, NULL, '#ffd54f', 'fire');

-- =====================================================
-- 插入默认经验规则
-- =====================================================
INSERT IGNORE INTO experience_rules (action, experience_points, description) VALUES
('login', 5, '每日登录'),
('checkin', 20, '每日签到'),
('post_content', 10, '发布内容'),
('comment', 5, '发表评论'),
('share', 3, '分享内容'),
('purchase', 50, '购买商品（每10元）'),
('referral', 100, '推荐新用户');

-- =====================================================
-- 插入默认积分规则
-- =====================================================
INSERT IGNORE INTO points_rules (action, points, points_type, points_value, description) VALUES
('checkin', 10, 'fixed', 0, '每日签到'),
('purchase', 1, 'percentage', 10.00, '购物返积分（消费金额的10%）'),
('comment', 5, 'fixed', 0, '发表评论'),
('share', 3, 'fixed', 0, '分享内容'),
('referral', 50, 'fixed', 0, '推荐新用户'),
('daily_login', 2, 'fixed', 0, '每日首次登录');

-- =====================================================
-- 插入默认签到奖励规则
-- =====================================================
INSERT IGNORE INTO checkin_rewards (consecutive_days, reward_points) VALUES
(7, 50),
(14, 120),
(30, 300);

-- =====================================================
-- 插入默认签到配置
-- =====================================================
INSERT IGNORE INTO checkin_config (config_key, config_value, description) VALUES
('daily_points', '10', '每日签到积分'),
('consecutive_bonus', '1', '启用连续签到奖励'),
('max_consecutive_days', '30', '最大连续天数'),
('supplement_enabled', '1', '启用补签功能'),
('supplement_cost_points', '50', '补签消耗积分'),
('supplement_days_limit', '3', '每月补签次数限制'),
('supplement_days_before', '3', '补签有效天数');
