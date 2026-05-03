<?php
require_once __DIR__ . '/../PluginManager.php';

class PointsPlugin extends Plugin {
    protected $name = 'points';
    protected $version = '1.0.0';
    protected $description = '积分管理系统，支持积分获取、消费、兑换及明细查询';
    protected $author = 'System';

    public function install() {
        $sql = "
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
        ";

        $this->createTables($sql);

        $this->initializeDefaultRules();
        $this->initializeDefaultConfig();

        $this->log('积分系统插件安装成功');
        return true;
    }

    public function uninstall() {
        $this->dropTables([
            'user_points',
            'points_transactions',
            'points_rules',
            'points_rewards',
            'points_redemptions',
            'points_config'
        ]);
        $this->log('积分系统插件卸载成功');
        return true;
    }

    public function activate() {
        $this->setConfig('enabled', true);
        $this->log('积分系统插件启用成功');
        return true;
    }

    public function deactivate() {
        $this->setConfig('enabled', false);
        $this->log('积分系统插件禁用成功');
        return true;
    }

    private function initializeDefaultRules() {
        $rules = [
            ['action' => 'checkin', 'points' => 10, 'description' => '每日签到'],
            ['action' => 'purchase', 'points' => 1, 'points_type' => 'percentage', 'points_value' => 10, 'description' => '购物返积分（消费金额的10%）'],
            ['action' => 'comment', 'points' => 5, 'description' => '发表评论'],
            ['action' => 'share', 'points' => 3, 'description' => '分享内容'],
            ['action' => 'referral', 'points' => 50, 'description' => '推荐新用户'],
            ['action' => 'daily_login', 'points' => 2, 'daily_limit' => 1, 'description' => '每日首次登录']
        ];

        foreach ($rules as $rule) {
            $this->db->insert('points_rules', $rule);
        }
    }

    private function initializeDefaultConfig() {
        $config = [
            'enabled' => true,
            'points_name' => '积分',
            'exchange_rate' => 1,
            'currency_symbol' => '¥',
            'expiration_days' => 365,
            'minimum_redemption' => 100,
            'maximum_per_transaction' => 10000,
            'allow_negative' => false,
            'show_leaderboard' => true
        ];

        foreach ($config as $key => $value) {
            $this->db->insert('points_config', [
                'config_key' => $key,
                'config_value' => is_bool($value) ? ($value ? '1' : '0') : $value
            ]);
        }
    }

    public function getBalance($userId) {
        $userPoints = $this->db->selectOne(
            "SELECT * FROM user_points WHERE user_id = :user_id",
            ['user_id' => $userId]
        );

        if (!$userPoints) {
            $this->db->insert('user_points', [
                'user_id' => $userId,
                'points_balance' => 0,
                'total_points_earned' => 0,
                'total_points_spent' => 0
            ]);

            return [
                'user_id' => $userId,
                'balance' => 0,
                'total_earned' => 0,
                'total_spent' => 0
            ];
        }

        $validBalance = $this->calculateValidBalance($userId);

        return [
            'user_id' => $userId,
            'balance' => $userPoints['points_balance'],
            'valid_balance' => $validBalance,
            'total_earned' => $userPoints['total_points_earned'],
            'total_spent' => $userPoints['total_points_spent']
        ];
    }

    private function calculateValidBalance($userId) {
        $expirationDays = (int)$this->getConfig('expiration_days', 365);

        if ($expirationDays <= 0) {
            return $this->getBalance($userId)['balance'];
        }

        $expiredDate = date('Y-m-d H:i:s', strtotime("-{$expirationDays} days"));

        $expiredPoints = $this->db->selectOne(
            "SELECT COALESCE(SUM(points), 0) as total FROM points_transactions
             WHERE user_id = :user_id AND expires_at IS NOT NULL AND expires_at < NOW()",
            ['user_id' => $userId]
        );

        $currentBalance = $this->getBalance($userId)['balance'];

        return max(0, $currentBalance - $expiredPoints['total']);
    }

    public function earn($userId, $action, $amount = null, $referenceType = null, $referenceId = null, $description = null) {
        if (!$this->getConfig('enabled', true)) {
            throw new Exception('积分系统已禁用');
        }

        $rule = $this->db->selectOne(
            "SELECT * FROM points_rules WHERE action = :action AND is_active = 1",
            ['action' => $action]
        );

        if (!$rule) {
            throw new Exception('未找到该积分规则');
        }

        $points = $this->calculatePoints($rule, $amount);

        if ($rule['daily_limit'] > 0) {
            $todayStart = date('Y-m-d 00:00:00');
            $todayEarned = $this->db->selectOne(
                "SELECT COALESCE(SUM(points), 0) as total FROM points_transactions
                 WHERE user_id = :user_id AND action = :action AND created_at >= :today",
                ['user_id' => $userId, 'action' => $action, 'today' => $todayStart]
            );

            if ($todayEarned['total'] + $points > $rule['daily_limit']) {
                throw new Exception("今日{$action}积分已达上限");
            }
        }

        if ($rule['total_limit'] > 0) {
            $totalEarned = $this->db->selectOne(
                "SELECT COALESCE(SUM(points), 0) as total FROM points_transactions
                 WHERE user_id = :user_id AND action = :action",
                ['user_id' => $userId, 'action' => $action]
            );

            if ($totalEarned['total'] + $points > $rule['total_limit']) {
                throw new Exception("该操作总积分已达上限");
            }
        }

        $userPoints = $this->getBalance($userId);
        $newBalance = $userPoints['balance'] + $points;

        $expirationDays = (int)$this->getConfig('expiration_days', 365);
        $expiresAt = null;

        if ($expirationDays > 0) {
            $expiresAt = date('Y-m-d H:i:s', strtotime("+{$expirationDays} days"));
        }

        $this->db->beginTransaction();

        try {
            $this->db->update('user_points',
                [
                    'points_balance' => $newBalance,
                    'total_points_earned' => $userPoints['total_earned'] + $points,
                    'updated_at' => date('Y-m-d H:i:s')
                ],
                'user_id = :user_id',
                ['user_id' => $userId]
            );

            $this->db->insert('points_transactions', [
                'user_id' => $userId,
                'transaction_type' => 'earn',
                'points' => $points,
                'balance_after' => $newBalance,
                'description' => $description ?? $rule['description'] ?? "{$action}获得积分",
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'expires_at' => $expiresAt
            ]);

            $this->db->commit();

            return [
                'success' => true,
                'points_earned' => $points,
                'balance' => $newBalance,
                'expires_at' => $expiresAt
            ];
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function spend($userId, $points, $description, $referenceType = null, $referenceId = null) {
        if (!$this->getConfig('enabled', true)) {
            throw new Exception('积分系统已禁用');
        }

        $minimumRedemption = (int)$this->getConfig('minimum_redemption', 100);
        if ($points < $minimumRedemption) {
            throw new Exception("单次消耗积分不能少于{$minimumRedemption}");
        }

        $maximumPerTransaction = (int)$this->getConfig('maximum_per_transaction', 10000);
        if ($points > $maximumPerTransaction) {
            throw new Exception("单次消耗积分不能超过{$maximumPerTransaction}");
        }

        $userPoints = $this->getBalance($userId);
        $validBalance = $this->calculateValidBalance($userId);

        if (!$this->getConfig('allow_negative', false) && $validBalance < $points) {
            throw new Exception("积分余额不足（当前可用积分：{$validBalance}）");
        }

        $newBalance = $userPoints['balance'] - $points;

        $this->db->beginTransaction();

        try {
            $this->db->update('user_points',
                [
                    'points_balance' => $newBalance,
                    'total_points_spent' => $userPoints['total_spent'] + $points,
                    'updated_at' => date('Y-m-d H:i:s')
                ],
                'user_id = :user_id',
                ['user_id' => $userId]
            );

            $this->db->insert('points_transactions', [
                'user_id' => $userId,
                'transaction_type' => 'spend',
                'points' => -$points,
                'balance_after' => $newBalance,
                'description' => $description,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId
            ]);

            $this->db->commit();

            return [
                'success' => true,
                'points_spent' => $points,
                'balance' => $newBalance
            ];
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function redeem($userId, $rewardId, $quantity = 1) {
        $reward = $this->getReward($rewardId);

        if (!$reward || !$reward['is_active']) {
            throw new Exception('该奖励不存在或已下架');
        }

        if ($reward['start_date'] && $reward['start_date'] > date('Y-m-d')) {
            throw new Exception('该奖励尚未开始');
        }

        if ($reward['end_date'] && $reward['end_date'] < date('Y-m-d')) {
            throw new Exception('该奖励已过期');
        }

        if ($reward['stock_remaining'] !== -1 && $reward['stock_remaining'] < $quantity) {
            throw new Exception('库存不足');
        }

        $totalCost = $reward['points_cost'] * $quantity;
        $userPoints = $this->getBalance($userId);

        if ($userPoints['balance'] < $totalCost) {
            throw new Exception("积分不足（需要：{$totalCost}，当前：{$userPoints['balance']}）");
        }

        $this->db->beginTransaction();

        try {
            $spendResult = $this->spend(
                $userId,
                $totalCost,
                "兑换：{$reward['name']} x{$quantity}",
                'reward',
                $rewardId
            );

            $redemptionCode = $this->generateRedemptionCode();

            $this->db->insert('points_redemptions', [
                'user_id' => $userId,
                'reward_id' => $rewardId,
                'points_spent' => $totalCost,
                'quantity' => $quantity,
                'status' => 'completed',
                'redemption_code' => $redemptionCode,
                'redeemed_at' => date('Y-m-d H:i:s')
            ]);

            if ($reward['stock_remaining'] !== -1) {
                $this->db->update('points_rewards',
                    ['stock_remaining' => $reward['stock_remaining'] - $quantity],
                    'id = :id',
                    ['id' => $rewardId]
                );
            }

            $this->db->commit();

            return [
                'success' => true,
                'redemption_code' => $redemptionCode,
                'reward' => $reward,
                'points_spent' => $totalCost
            ];
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getTransactionHistory($userId, $page = 1, $perPage = 20, $type = null) {
        $offset = ($page - 1) * $perPage;
        $where = "WHERE user_id = :user_id";
        $params = ['user_id' => $userId];

        if ($type) {
            $where .= " AND transaction_type = :type";
            $params['type'] = $type;
        }

        $transactions = $this->db->select(
            "SELECT * FROM points_transactions {$where} ORDER BY created_at DESC LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        $total = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM points_transactions {$where}",
            $params
        );

        return [
            'transactions' => $transactions,
            'total' => $total['count'],
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($total['count'] / $perPage)
        ];
    }

    public function getAvailableRewards($page = 1, $perPage = 20) {
        $offset = ($page - 1) * $perPage;

        $now = date('Y-m-d');
        $rewards = $this->db->select(
            "SELECT * FROM points_rewards
             WHERE is_active = 1
             AND (start_date IS NULL OR start_date <= :now)
             AND (end_date IS NULL OR end_date >= :now)
             AND (stock_remaining IS NULL OR stock_remaining > 0)
             ORDER BY points_cost ASC
             LIMIT {$perPage} OFFSET {$offset}",
            ['now' => $now]
        );

        $total = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM points_rewards
             WHERE is_active = 1
             AND (start_date IS NULL OR start_date <= :now)
             AND (end_date IS NULL OR end_date >= :now)
             AND (stock_remaining IS NULL OR stock_remaining > 0)",
            ['now' => $now]
        );

        return [
            'rewards' => $rewards,
            'total' => $total['count'],
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($total['count'] / $perPage)
        ];
    }

    public function getReward($rewardId) {
        return $this->db->selectOne(
            "SELECT * FROM points_rewards WHERE id = :id",
            ['id' => $rewardId]
        );
    }

    public function getRedemptionHistory($userId, $page = 1, $perPage = 20) {
        $offset = ($page - 1) * $perPage;

        $redemptions = $this->db->select(
            "SELECT pr.*, preward.name as reward_name, preward.description as reward_description
             FROM points_redemptions pr
             JOIN points_rewards preward ON pr.reward_id = preward.id
             WHERE pr.user_id = :user_id
             ORDER BY pr.created_at DESC
             LIMIT {$perPage} OFFSET {$offset}",
            ['user_id' => $userId]
        );

        $total = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM points_redemptions WHERE user_id = :user_id",
            ['user_id' => $userId]
        );

        return [
            'redemptions' => $redemptions,
            'total' => $total['count'],
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($total['count'] / $perPage)
        ];
    }

    public function getLeaderboard($limit = 10) {
        return $this->db->select(
            "SELECT up.user_id, u.username, up.points_balance, up.total_points_earned, up.total_points_spent
             FROM user_points up
             JOIN users u ON up.user_id = u.id
             ORDER BY up.points_balance DESC
             LIMIT {$limit}"
        );
    }

    private function calculatePoints($rule, $amount = null) {
        switch ($rule['points_type']) {
            case 'percentage':
                if ($amount !== null) {
                    $points = $amount * ($rule['points_value'] / 100);
                    $minAmount = (float)$rule['min_amount'];
                    $maxAmount = (float)$rule['max_amount'];

                    if ($minAmount > 0 && $amount < $minAmount) {
                        return 0;
                    }

                    if ($maxAmount > 0 && $amount > $maxAmount) {
                        $amount = $maxAmount;
                    }

                    return floor($points);
                }
                return 0;

            case 'multiplier':
                return $rule['points'] * ($amount ?? 1);

            case 'fixed':
            default:
                return $rule['points'];
        }
    }

    private function generateRedemptionCode() {
        return strtoupper(substr(md5(uniqid(rand(), true)), 0, 12));
    }

    public function adjustPoints($userId, $points, $description, $adminId = null) {
        $userPoints = $this->getBalance($userId);
        $newBalance = $userPoints['balance'] + $points;

        if ($newBalance < 0 && !$this->getConfig('allow_negative', false)) {
            throw new Exception('积分调整后不能为负数');
        }

        $this->db->beginTransaction();

        try {
            $updateData = [
                'points_balance' => $newBalance,
                'updated_at' => date('Y-m-d H:i:s')
            ];

            if ($points > 0) {
                $updateData['total_points_earned'] = $userPoints['total_earned'] + $points;
            } else {
                $updateData['total_points_spent'] = $userPoints['total_spent'] + abs($points);
            }

            $this->db->update('user_points', $updateData, 'user_id = :user_id', ['user_id' => $userId]);

            $this->db->insert('points_transactions', [
                'user_id' => $userId,
                'transaction_type' => 'adjust',
                'points' => $points,
                'balance_after' => $newBalance,
                'description' => $description,
                'reference_type' => 'admin_adjustment',
                'reference_id' => $adminId,
                'related_user_id' => $adminId
            ]);

            $this->db->commit();

            return [
                'success' => true,
                'adjusted_points' => $points,
                'new_balance' => $newBalance
            ];
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function expirePoints() {
        $expiredTransactions = $this->db->select(
            "SELECT * FROM points_transactions
             WHERE expires_at IS NOT NULL AND expires_at < NOW() AND expired_at IS NULL"
        );

        $count = 0;

        foreach ($expiredTransactions as $transaction) {
            if ($transaction['points'] > 0) {
                $this->db->update('points_transactions',
                    ['expired_at' => date('Y-m-d H:i:s')],
                    'id = :id',
                    ['id' => $transaction['id']]
                );

                $userPoints = $this->getBalance($transaction['user_id']);
                $newBalance = max(0, $userPoints['balance'] - $transaction['points']);

                $this->db->update('user_points',
                    [
                        'points_balance' => $newBalance,
                        'updated_at' => date('Y-m-d H:i:s')
                    ],
                    'user_id = :user_id',
                    ['user_id' => $transaction['user_id']]
                );

                $this->db->insert('points_transactions', [
                    'user_id' => $transaction['user_id'],
                    'transaction_type' => 'expire',
                    'points' => -$transaction['points'],
                    'balance_after' => $newBalance,
                    'description' => '积分过期',
                    'reference_type' => 'system',
                    'reference_id' => $transaction['id']
                ]);

                $count++;
            }
        }

        return $count;
    }

    public function getRules() {
        return $this->db->select(
            "SELECT * FROM points_rules WHERE is_active = 1 ORDER BY points DESC"
        );
    }

    public function createReward($data) {
        $this->db->insert('points_rewards', [
            'name' => $data['name'],
            'description' => $data['description'] ?? '',
            'points_cost' => $data['points_cost'],
            'stock' => $data['stock'] ?? -1,
            'stock_remaining' => $data['stock'] ?? -1,
            'reward_type' => $data['reward_type'],
            'reward_data' => json_encode($data['reward_data'] ?? []),
            'is_active' => $data['is_active'] ?? 1,
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null
        ]);

        return $this->db->getConnection()->lastInsertId();
    }

    public function updateReward($rewardId, $data) {
        if (isset($data['reward_data'])) {
            $data['reward_data'] = json_encode($data['reward_data']);
        }

        $this->db->update('points_rewards', $data, 'id = :id', ['id' => $rewardId]);
        return true;
    }

    public function getConfigOptions() {
        return [
            'enabled' => [
                'label' => '启用积分系统',
                'type' => 'checkbox',
                'value' => $this->getConfig('enabled', true)
            ],
            'points_name' => [
                'label' => '积分名称',
                'type' => 'text',
                'value' => $this->getConfig('points_name', '积分')
            ],
            'exchange_rate' => [
                'label' => '积分兑换比例',
                'type' => 'number',
                'value' => $this->getConfig('exchange_rate', 1),
                'description' => '积分与人民币的兑换比例（例如：1表示1积分=1元）'
            ],
            'expiration_days' => [
                'label' => '积分有效期（天）',
                'type' => 'number',
                'value' => $this->getConfig('expiration_days', 365),
                'description' => '0表示永不过期'
            ],
            'minimum_redemption' => [
                'label' => '最低兑换积分',
                'type' => 'number',
                'value' => $this->getConfig('minimum_redemption', 100)
            ],
            'maximum_per_transaction' => [
                'label' => '单次最大兑换积分',
                'type' => 'number',
                'value' => $this->getConfig('maximum_per_transaction', 10000)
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
            'checkin_completed' => 'onCheckinCompleted',
            'purchase_completed' => 'onPurchaseCompleted'
        ];
    }

    public function onCheckinCompleted($userId, $data) {
        try {
            $this->earn($userId, 'checkin', null, 'checkin', $data['date'] ?? null);
        } catch (Exception $e) {
            $this->log('签到积分添加失败: ' . $e->getMessage(), 'error');
        }
        return true;
    }

    public function onPurchaseCompleted($userId, $data) {
        try {
            if (isset($data['amount'])) {
                $this->earn($userId, 'purchase', $data['amount'], 'purchase', $data['order_id'] ?? null);
            }
        } catch (Exception $e) {
            $this->log('购物返积分失败: ' . $e->getMessage(), 'error');
        }
        return true;
    }
}
