<?php
require_once __DIR__ . '/../PluginManager.php';

class VipPlugin extends Plugin {
    protected $name = 'vip';
    protected $version = '1.0.0';
    protected $description = 'VIP付费服务，支持多种付费套餐和会员权益管理';
    protected $author = 'System';

    public function install() {
        $sql = "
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
        ";

        $this->createTables($sql);

        $this->initializeDefaultPackages();
        $this->initializeDefaultPrivileges();
        $this->initializeDefaultPaymentMethods();
        $this->initializeDefaultConfig();

        $this->log('VIP付费系统插件安装成功');
        return true;
    }

    public function uninstall() {
        $this->dropTables([
            'vip_packages',
            'vip_privileges',
            'user_vip',
            'vip_orders',
            'payment_config',
            'vip_config'
        ]);
        $this->log('VIP付费系统插件卸载成功');
        return true;
    }

    public function activate() {
        $this->setConfig('enabled', true);
        $this->log('VIP付费系统插件启用成功');
        return true;
    }

    public function deactivate() {
        $this->setConfig('enabled', false);
        $this->log('VIP付费系统插件禁用成功');
        return true;
    }

    private function initializeDefaultPackages() {
        $packages = [
            [
                'name' => 'VIP会员（日卡）',
                'description' => '体验VIP特权，有效期1天',
                'package_type' => 'daily',
                'price' => 5.00,
                'original_price' => NULL,
                'duration_days' => 1,
                'points_bonus' => 10,
                'sort_order' => 1
            ],
            [
                'name' => 'VIP会员（周卡）',
                'description' => '享受一周VIP特权',
                'package_type' => 'weekly',
                'price' => 25.00,
                'original_price' => 35.00,
                'duration_days' => 7,
                'points_bonus' => 50,
                'sort_order' => 2
            ],
            [
                'name' => 'VIP会员（月卡）',
                'description' => '享受一个月VIP特权',
                'package_type' => 'monthly',
                'price' => 68.00,
                'original_price' => 98.00,
                'duration_days' => 30,
                'points_bonus' => 200,
                'sort_order' => 3
            ],
            [
                'name' => 'VIP会员（季卡）',
                'description' => '享受三个月VIP特权，更优惠',
                'package_type' => 'quarterly',
                'price' => 168.00,
                'original_price' => 258.00,
                'duration_days' => 90,
                'points_bonus' => 500,
                'sort_order' => 4
            ],
            [
                'name' => 'VIP会员（年卡）',
                'description' => '享受一年VIP特权，超值优惠',
                'package_type' => 'yearly',
                'price' => 518.00,
                'original_price' => 988.00,
                'duration_days' => 365,
                'points_bonus' => 1500,
                'sort_order' => 5
            ],
            [
                'name' => 'VIP会员（永久）',
                'description' => '永久享受VIP特权，终身有效',
                'package_type' => 'lifetime',
                'price' => 1998.00,
                'original_price' => NULL,
                'duration_days' => 36500,
                'points_bonus' => 5000,
                'sort_order' => 6
            ]
        ];

        foreach ($packages as $package) {
            $this->db->insert('vip_packages', $package);
        }
    }

    private function initializeDefaultPrivileges() {
        $privilegeTemplates = [
            'daily' => [
                'no_ads' => '1',
                'checkin_bonus' => '20',
                'exchange_discount' => '0'
            ],
            'weekly' => [
                'no_ads' => '1',
                'checkin_bonus' => '30',
                'exchange_discount' => '5'
            ],
            'monthly' => [
                'no_ads' => '1',
                'checkin_bonus' => '50',
                'exchange_discount' => '10',
                'exclusive_content' => '1',
                'priority_support' => '1'
            ],
            'quarterly' => [
                'no_ads' => '1',
                'checkin_bonus' => '80',
                'exchange_discount' => '15',
                'exclusive_content' => '1',
                'priority_support' => '1',
                'free_withdrawal' => '1'
            ],
            'yearly' => [
                'no_ads' => '1',
                'checkin_bonus' => '100',
                'exchange_discount' => '20',
                'exclusive_content' => '1',
                'priority_support' => '1',
                'free_withdrawal' => '1',
                'vip_badge' => '1',
                'birthday_bonus' => '1'
            ],
            'lifetime' => [
                'no_ads' => '1',
                'checkin_bonus' => '200',
                'exchange_discount' => '30',
                'exclusive_content' => '1',
                'priority_support' => '1',
                'free_withdrawal' => '1',
                'vip_badge' => '1',
                'birthday_bonus' => '1',
                'referral_bonus' => '1',
                'exclusive_events' => '1'
            ]
        ];

        $packages = $this->db->select("SELECT id, package_type FROM vip_packages");

        foreach ($packages as $package) {
            $type = $package['package_type'];
            if (isset($privilegeTemplates[$type])) {
                foreach ($privilegeTemplates[$type] as $key => $value) {
                    $this->db->insert('vip_privileges', [
                        'package_id' => $package['id'],
                        'privilege_key' => $key,
                        'privilege_value' => $value
                    ]);
                }
            }
        }
    }

    private function initializeDefaultPaymentMethods() {
        $methods = [
            [
                'payment_method' => 'alipay',
                'config_data' => json_encode([
                    'enabled' => false,
                    'app_id' => '',
                    'merchant_private_key' => '',
                    'alipay_public_key' => '',
                    'gateway_url' => 'https://openapi.alipaydev.com/gateway.do'
                ])
            ],
            [
                'payment_method' => 'wechat',
                'config_data' => json_encode([
                    'enabled' => false,
                    'app_id' => '',
                    'mch_id' => '',
                    'api_key' => '',
                    'cert_path' => '',
                    'key_path' => ''
                ])
            ],
            [
                'payment_method' => 'paypal',
                'config_data' => json_encode([
                    'enabled' => false,
                    'client_id' => '',
                    'client_secret' => '',
                    'mode' => 'sandbox'
                ])
            ]
        ];

        foreach ($methods as $method) {
            $this->db->insert('payment_config', $method);
        }
    }

    private function initializeDefaultConfig() {
        $config = [
            'enabled' => true,
            'show_price' => true,
            'allow_gift' => true,
            'gift_message_max_length' => 200,
            'auto_renew_enabled' => true,
            'renew_reminder_days' => 3,
            'grace_period_days' => 7
        ];

        foreach ($config as $key => $value) {
            $this->db->insert('vip_config', [
                'config_key' => $key,
                'config_value' => is_bool($value) ? ($value ? '1' : '0') : $value
            ]);
        }
    }

    public function getPackages($activeOnly = true) {
        $where = $activeOnly ? 'WHERE is_active = 1' : '';
        return $this->db->select(
            "SELECT * FROM vip_packages {$where} ORDER BY sort_order ASC"
        );
    }

    public function getPackage($packageId) {
        $package = $this->db->selectOne(
            "SELECT * FROM vip_packages WHERE id = :id",
            ['id' => $packageId]
        );

        if ($package) {
            $package['privileges'] = $this->getPackagePrivileges($packageId);
        }

        return $package;
    }

    public function getPackagePrivileges($packageId) {
        return $this->db->select(
            "SELECT * FROM vip_privileges WHERE package_id = :package_id AND is_active = 1",
            ['package_id' => $packageId]
        );
    }

    public function getUserVip($userId) {
        $userVip = $this->db->selectOne(
            "SELECT uv.*, vp.name as package_name, vp.package_type, vp.privileges
             FROM user_vip uv
             JOIN vip_packages vp ON uv.package_id = vp.id
             WHERE uv.user_id = :user_id AND uv.is_active = 1 AND uv.end_date >= CURDATE()
             ORDER BY uv.end_date DESC LIMIT 1",
            ['user_id' => $userId]
        );

        if (!$userVip) {
            $userVip = [
                'user_id' => $userId,
                'vip_level' => 'free',
                'package_name' => '免费用户',
                'package_type' => NULL,
                'start_date' => NULL,
                'end_date' => NULL,
                'is_active' => false
            ];
        }

        $userVip['privileges'] = $this->getUserPrivileges($userId);

        return $userVip;
    }

    public function getUserPrivileges($userId) {
        $userVip = $this->db->selectOne(
            "SELECT package_id FROM user_vip
             WHERE user_id = :user_id AND is_active = 1 AND end_date >= CURDATE()
             ORDER BY end_date DESC LIMIT 1",
            ['user_id' => $userId]
        );

        $allPrivileges = [];

        if ($userVip) {
            $packagePrivileges = $this->getPackagePrivileges($userVip['package_id']);

            foreach ($packagePrivileges as $privilege) {
                $allPrivileges[$privilege['privilege_key']] = $privilege['privilege_value'];
            }
        }

        return $allPrivileges;
    }

    public function hasPrivilege($userId, $privilegeKey) {
        if (!$this->getConfig('enabled', true)) {
            return true;
        }

        $privileges = $this->getUserPrivileges($userId);
        return isset($privileges[$privilegeKey]) && $privileges[$privilegeKey] == '1';
    }

    public function createOrder($userId, $packageId, $paymentMethod = 'manual') {
        if (!$this->getConfig('enabled', true)) {
            throw new Exception('VIP系统已禁用');
        }

        $package = $this->getPackage($packageId);

        if (!$package || !$package['is_active']) {
            throw new Exception('该套餐不存在或已下架');
        }

        $orderNo = $this->generateOrderNo();

        $this->db->insert('vip_orders', [
            'order_no' => $orderNo,
            'user_id' => $userId,
            'package_id' => $packageId,
            'amount' => $package['price'],
            'payment_method' => $paymentMethod,
            'payment_status' => 'pending'
        ]);

        return [
            'order_no' => $orderNo,
            'package' => $package,
            'amount' => $package['price']
        ];
    }

    public function processPayment($orderNo, $transactionId, $paymentData = []) {
        $order = $this->getOrderByNo($orderNo);

        if (!$order) {
            throw new Exception('订单不存在');
        }

        if ($order['payment_status'] !== 'pending') {
            throw new Exception('订单状态不允许支付');
        }

        $this->db->update('vip_orders',
            [
                'payment_status' => 'paid',
                'transaction_id' => $transactionId,
                'paid_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ],
            'order_no = :order_no',
            ['order_no' => $orderNo]
        );

        $this->activateVip($order['user_id'], $order['package_id']);

        return true;
    }

    public function activateVip($userId, $packageId) {
        $package = $this->getPackage($packageId);

        if (!$package) {
            throw new Exception('套餐不存在');
        }

        $userVip = $this->getUserVip($userId);

        $startDate = date('Y-m-d');

        if ($userVip['is_active'] && $userVip['package_type'] !== 'lifetime') {
            $startDate = $userVip['end_date'];
        }

        if ($package['package_type'] === 'lifetime') {
            $endDate = '2099-12-31';
        } else {
            $endDate = date('Y-m-d', strtotime($startDate . ' + ' . $package['duration_days'] . ' days'));
        }

        $this->db->update('user_vip',
            ['is_active' => 0],
            'user_id = :user_id',
            ['user_id' => $userId]
        );

        $this->db->insert('user_vip', [
            'user_id' => $userId,
            'package_id' => $packageId,
            'vip_level' => $package['package_type'],
            'start_date' => $startDate,
            'end_date' => $endDate,
            'is_active' => 1
        ]);

        if ($package['points_bonus'] > 0) {
            try {
                require_once __DIR__ . '/../points/PointsPlugin.php';
                $pointsPlugin = new PointsPlugin();
                if ($pointsPlugin->isEnabled()) {
                    $pointsPlugin->earn($userId, 'purchase', $package['points_bonus'], 'vip', $packageId, 'VIP购买赠送积分');
                }
            } catch (Exception $e) {
                $this->log('VIP积分赠送失败: ' . $e->getMessage(), 'error');
            }
        }

        $this->log("用户 {$userId} 开通VIP: {$package['name']}", 'info');

        return [
            'success' => true,
            'package_name' => $package['name'],
            'start_date' => $startDate,
            'end_date' => $endDate,
            'points_bonus' => $package['points_bonus']
        ];
    }

    public function getOrderByNo($orderNo) {
        return $this->db->selectOne(
            "SELECT * FROM vip_orders WHERE order_no = :order_no",
            ['order_no' => $orderNo]
        );
    }

    public function getUserOrders($userId, $page = 1, $perPage = 20) {
        $offset = ($page - 1) * $perPage;

        $orders = $this->db->select(
            "SELECT vo.*, vp.name as package_name, vp.package_type
             FROM vip_orders vo
             JOIN vip_packages vp ON vo.package_id = vp.id
             WHERE vo.user_id = :user_id
             ORDER BY vo.created_at DESC
             LIMIT {$perPage} OFFSET {$offset}",
            ['user_id' => $userId]
        );

        $total = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM vip_orders WHERE user_id = :user_id",
            ['user_id' => $userId]
        );

        return [
            'orders' => $orders,
            'total' => $total['count'],
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($total['count'] / $perPage)
        ];
    }

    public function cancelOrder($orderNo) {
        $order = $this->getOrderByNo($orderNo);

        if (!$order) {
            throw new Exception('订单不存在');
        }

        if ($order['payment_status'] !== 'pending') {
            throw new Exception('只有待支付的订单才能取消');
        }

        $this->db->update('vip_orders',
            [
                'payment_status' => 'cancelled',
                'updated_at' => date('Y-m-d H:i:s')
            ],
            'order_no = :order_no',
            ['order_no' => $orderNo]
        );

        return true;
    }

    public function refundOrder($orderNo) {
        $order = $this->getOrderByNo($orderNo);

        if (!$order) {
            throw new Exception('订单不存在');
        }

        if ($order['payment_status'] !== 'paid') {
            throw new Exception('只有已支付的订单才能退款');
        }

        $this->db->update('vip_orders',
            [
                'payment_status' => 'refunded',
                'updated_at' => date('Y-m-d H:i:s')
            ],
            'order_no = :order_no',
            ['order_no' => $orderNo]
        );

        $this->db->update('user_vip',
            ['is_active' => 0],
            'user_id = :user_id',
            ['user_id' => $order['user_id']]
        );

        return true;
    }

    public function getPaymentConfig($method = null) {
        if ($method) {
            $config = $this->db->selectOne(
                "SELECT * FROM payment_config WHERE payment_method = :method",
                ['method' => $method]
            );

            if ($config && $config['config_data']) {
                $config['config_data'] = json_decode($config['config_data'], true);
            }

            return $config;
        }

        $configs = $this->db->select("SELECT * FROM payment_config");

        $result = [];
        foreach ($configs as $config) {
            if ($config['config_data']) {
                $config['config_data'] = json_decode($config['config_data'], true);
            }
            $result[$config['payment_method']] = $config;
        }

        return $result;
    }

    public function updatePaymentConfig($method, $configData) {
        $existing = $this->db->selectOne(
            "SELECT * FROM payment_config WHERE payment_method = :method",
            ['method' => $method]
        );

        if ($existing) {
            $this->db->update('payment_config',
                [
                    'config_data' => json_encode($configData),
                    'updated_at' => date('Y-m-d H:i:s')
                ],
                'payment_method = :method',
                ['method' => $method]
            );
        } else {
            $this->db->insert('payment_config', [
                'payment_method' => $method,
                'config_data' => json_encode($configData)
            ]);
        }

        return true;
    }

    private function generateOrderNo() {
        return 'VIP' . date('YmdHis') . strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));
    }

    public function checkExpiredVip() {
        $expiredUsers = $this->db->select(
            "SELECT * FROM user_vip WHERE is_active = 1 AND end_date < CURDATE()"
        );

        $count = 0;

        foreach ($expiredUsers as $userVip) {
            $this->db->update('user_vip',
                ['is_active' => 0],
                'id = :id',
                ['id' => $userVip['id']]
            );
            $count++;
        }

        return $count;
    }

    public function createPackage($data) {
        $this->db->insert('vip_packages', [
            'name' => $data['name'],
            'description' => $data['description'] ?? '',
            'package_type' => $data['package_type'],
            'price' => $data['price'],
            'original_price' => $data['original_price'] ?? NULL,
            'points_bonus' => $data['points_bonus'] ?? 0,
            'duration_days' => $data['duration_days'],
            'is_active' => $data['is_active'] ?? 1,
            'sort_order' => $data['sort_order'] ?? 0
        ]);

        return $this->db->getConnection()->lastInsertId();
    }

    public function updatePackage($packageId, $data) {
        $this->db->update('vip_packages', $data, 'id = :id', ['id' => $packageId]);
        return true;
    }

    public function addPrivilege($packageId, $key, $value) {
        $this->db->insert('vip_privileges', [
            'package_id' => $packageId,
            'privilege_key' => $key,
            'privilege_value' => $value
        ], true);
        return true;
    }

    public function getConfigOptions() {
        return [
            'enabled' => [
                'label' => '启用VIP系统',
                'type' => 'checkbox',
                'value' => $this->getConfig('enabled', true)
            ],
            'show_price' => [
                'label' => '显示价格',
                'type' => 'checkbox',
                'value' => $this->getConfig('show_price', true)
            ],
            'allow_gift' => [
                'label' => '允许赠送',
                'type' => 'checkbox',
                'value' => $this->getConfig('allow_gift', true)
            ],
            'auto_renew_enabled' => [
                'label' => '启用自动续费',
                'type' => 'checkbox',
                'value' => $this->getConfig('auto_renew_enabled', true)
            ],
            'renew_reminder_days' => [
                'label' => '续费提醒天数',
                'type' => 'number',
                'value' => $this->getConfig('renew_reminder_days', 3)
            ]
        ];
    }

    public function saveConfigOptions($options) {
        foreach ($options as $key => $value) {
            $this->setConfig($key, $value);
        }
        return true;
    }

    public function getHooks() {
        return [
            'points_redeemed' => 'onPointsRedeemed',
            'user_level_up' => 'onUserLevelUp'
        ];
    }

    public function onPointsRedeemed($userId, $data) {
        return true;
    }

    public function onUserLevelUp($userId, $level) {
        return true;
    }
}
