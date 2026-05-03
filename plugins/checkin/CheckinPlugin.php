<?php
require_once __DIR__ . '/../PluginManager.php';

class CheckinPlugin extends Plugin {
    protected $name = 'checkin';
    protected $version = '1.0.0';
    protected $description = '每日签到系统，支持连续签到奖励和补签功能';
    protected $author = 'System';

    public function install() {
        $sql = "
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
        ";

        $this->createTables($sql);

        $defaultConfig = [
            'daily_points' => 10,
            'consecutive_bonus' => true,
            'max_consecutive_days' => 30,
            'supplement_enabled' => true,
            'supplement_cost_points' => 50,
            'supplement_days_limit' => 3,
            'supplement_days_before' => 3,
            'points_name' => '积分'
        ];

        foreach ($defaultConfig as $key => $value) {
            $this->db->insert('checkin_config', [
                'config_key' => $key,
                'config_value' => is_array($value) ? json_encode($value) : $value
            ]);
        }

        $defaultRewards = [
            ['consecutive_days' => 7, 'reward_points' => 50],
            ['consecutive_days' => 14, 'reward_points' => 120],
            ['consecutive_days' => 30, 'reward_points' => 300]
        ];

        foreach ($defaultRewards as $reward) {
            $this->db->insert('checkin_rewards', $reward);
        }

        $this->log('签到系统插件安装成功');
        return true;
    }

    public function uninstall() {
        $this->dropTables(['checkin_records', 'checkin_config', 'checkin_rewards']);
        $this->log('签到系统插件卸载成功');
        return true;
    }

    public function activate() {
        $this->setConfig('enabled', true);
        $this->log('签到系统插件启用成功');
        return true;
    }

    public function deactivate() {
        $this->setConfig('enabled', false);
        $this->log('签到系统插件禁用成功');
        return true;
    }

    public function checkin($userId, $ipAddress = null) {
        if (!$this->getConfig('enabled', false)) {
            throw new Exception('签到功能已禁用');
        }

        $today = date('Y-m-d');

        $existingCheckin = $this->db->selectOne(
            "SELECT * FROM checkin_records WHERE user_id = :user_id AND checkin_date = :date",
            ['user_id' => $userId, 'date' => $today]
        );

        if ($existingCheckin) {
            throw new Exception('今日已签到');
        }

        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $lastCheckin = $this->db->selectOne(
            "SELECT * FROM checkin_records WHERE user_id = :user_id ORDER BY checkin_date DESC LIMIT 1",
            ['user_id' => $userId]
        );

        $consecutiveDays = 1;
        if ($lastCheckin && $lastCheckin['checkin_date'] === $yesterday) {
            $consecutiveDays = $lastCheckin['consecutive_days'] + 1;
        }

        $dailyPoints = (int)$this->getConfig('daily_points', 10);
        $consecutiveBonus = $this->getConsecutiveBonus($consecutiveDays);
        $totalPoints = $dailyPoints + $consecutiveBonus;

        $this->db->insert('checkin_records', [
            'user_id' => $userId,
            'checkin_date' => $today,
            'points' => $totalPoints,
            'consecutive_days' => $consecutiveDays,
            'ip_address' => $ipAddress ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);

        return [
            'success' => true,
            'points' => $totalPoints,
            'consecutive_days' => $consecutiveDays,
            'daily_points' => $dailyPoints,
            'consecutive_bonus' => $consecutiveBonus,
            'checkin_date' => $today
        ];
    }

    public function supplement($userId, $date, $ipAddress = null) {
        if (!$this->getConfig('enabled', false)) {
            throw new Exception('签到功能已禁用');
        }

        if (!$this->getConfig('supplement_enabled', true)) {
            throw new Exception('补签功能已禁用');
        }

        $targetDate = date('Y-m-d', strtotime($date));

        if ($targetDate >= date('Y-m-d')) {
            throw new Exception('不能补签今天或未来的日期');
        }

        $daysBefore = (int)$this->getConfig('supplement_days_before', 3);
        $minDate = date('Y-m-d', strtotime("-{$daysBefore} days"));

        if ($targetDate < $minDate) {
            throw new Exception("只能补签最近{$daysBefore}天的签到");
        }

        $existingCheckin = $this->db->selectOne(
            "SELECT * FROM checkin_records WHERE user_id = :user_id AND checkin_date = :date",
            ['user_id' => $userId, 'date' => $targetDate]
        );

        if ($existingCheckin) {
            throw new Exception('该日期已签到');
        }

        $supplementLimit = (int)$this->getConfig('supplement_days_limit', 3);
        $usedSupplement = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM checkin_records
             WHERE user_id = :user_id AND is_supplement = 1
             AND checkin_date >= :month_start",
            ['user_id' => $userId, 'month_start' => date('Y-m-01')]
        );

        if ($usedSupplement['count'] >= $supplementLimit) {
            throw new Exception("本月补签次数已用完（{$supplementLimit}次）");
        }

        $costPoints = (int)$this->getConfig('supplement_cost_points', 50);

        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $lastCheckin = $this->db->selectOne(
            "SELECT * FROM checkin_records WHERE user_id = :user_id ORDER BY checkin_date DESC LIMIT 1",
            ['user_id' => $userId]
        );

        $consecutiveDays = 1;
        if ($lastCheckin && date('Y-m-d', strtotime($lastCheckin['checkin_date'] . '+1 day')) === $targetDate) {
            $consecutiveDays = $lastCheckin['consecutive_days'] + 1;
        }

        $dailyPoints = (int)$this->getConfig('daily_points', 10);
        $consecutiveBonus = $this->getConsecutiveBonus($consecutiveDays);
        $totalPoints = $dailyPoints + $consecutiveBonus;

        $this->db->insert('checkin_records', [
            'user_id' => $userId,
            'checkin_date' => $targetDate,
            'points' => $totalPoints - $costPoints,
            'consecutive_days' => $consecutiveDays,
            'is_supplement' => 1,
            'supplement_date' => date('Y-m-d'),
            'ip_address' => $ipAddress ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);

        return [
            'success' => true,
            'points' => $totalPoints - $costPoints,
            'cost_points' => $costPoints,
            'consecutive_days' => $consecutiveDays,
            'supplement_date' => $targetDate
        ];
    }

    public function getCheckinStatus($userId) {
        $today = date('Y-m-d');

        $todayCheckin = $this->db->selectOne(
            "SELECT * FROM checkin_records WHERE user_id = :user_id AND checkin_date = :date",
            ['user_id' => $userId, 'date' => $today]
        );

        $lastCheckin = $this->db->selectOne(
            "SELECT * FROM checkin_records WHERE user_id = :user_id ORDER BY checkin_date DESC LIMIT 1",
            ['user_id' => $userId]
        );

        $totalCheckins = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM checkin_records WHERE user_id = :user_id",
            ['user_id' => $userId]
        );

        $consecutiveDays = $lastCheckin ? $lastCheckin['consecutive_days'] : 0;
        $maxConsecutive = $this->getConfig('max_consecutive_days', 30);

        return [
            'checked_in_today' => $todayCheckin !== null,
            'checkin_data' => $todayCheckin,
            'last_checkin_date' => $lastCheckin ? $lastCheckin['checkin_date'] : null,
            'current_consecutive_days' => $consecutiveDays,
            'max_consecutive_days' => $maxConsecutive,
            'total_checkins' => $totalCheckins['count'],
            'can_supplement' => $this->getConfig('supplement_enabled', true),
            'supplement_remaining' => $this->getSupplementRemaining($userId)
        ];
    }

    public function getCheckinHistory($userId, $page = 1, $perPage = 20) {
        $offset = ($page - 1) * $perPage;

        $records = $this->db->select(
            "SELECT * FROM checkin_records WHERE user_id = :user_id ORDER BY checkin_date DESC LIMIT {$perPage} OFFSET {$offset}",
            ['user_id' => $userId]
        );

        $total = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM checkin_records WHERE user_id = :user_id",
            ['user_id' => $userId]
        );

        return [
            'records' => $records,
            'total' => $total['count'],
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($total['count'] / $perPage)
        ];
    }

    public function getRanking($limit = 10, $period = 'month') {
        $startDate = date('Y-m-01');

        if ($period === 'week') {
            $startDate = date('Y-m-d', strtotime('monday this week'));
        } elseif ($period === 'all') {
            $startDate = '1970-01-01';
        }

        $sql = "SELECT cr.user_id, u.username,
                       COUNT(*) as checkin_count,
                       SUM(cr.points) as total_points,
                       MAX(cr.consecutive_days) as max_consecutive
                FROM checkin_records cr
                JOIN users u ON cr.user_id = u.id
                WHERE cr.checkin_date >= :start_date
                GROUP BY cr.user_id, u.username
                ORDER BY total_points DESC, checkin_count DESC
                LIMIT :limit";

        $rankings = $this->db->select($sql, [
            'start_date' => $startDate,
            'limit' => $limit
        ]);

        return $rankings;
    }

    private function getConsecutiveBonus($consecutiveDays) {
        if (!$this->getConfig('consecutive_bonus', true)) {
            return 0;
        }

        $rewards = $this->db->select(
            "SELECT * FROM checkin_rewards WHERE is_active = 1 ORDER BY consecutive_days DESC"
        );

        foreach ($rewards as $reward) {
            if ($consecutiveDays >= $reward['consecutive_days']) {
                return $reward['reward_points'];
            }
        }

        $dailyPoints = (int)$this->getConfig('daily_points', 10);
        $maxConsecutive = (int)$this->getConfig('max_consecutive_days', 30);

        if ($consecutiveDays > $maxConsecutive) {
            return $dailyPoints * 2;
        }

        return 0;
    }

    private function getSupplementRemaining($userId) {
        if (!$this->getConfig('supplement_enabled', true)) {
            return 0;
        }

        $supplementLimit = (int)$this->getConfig('supplement_days_limit', 3);
        $usedSupplement = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM checkin_records
             WHERE user_id = :user_id AND is_supplement = 1
             AND checkin_date >= :month_start",
            ['user_id' => $userId, 'month_start' => date('Y-m-01')]
        );

        return max(0, $supplementLimit - $usedSupplement['count']);
    }

    public function getConfigOptions() {
        return [
            'daily_points' => [
                'label' => '每日签到积分',
                'type' => 'number',
                'value' => $this->getConfig('daily_points', 10),
                'description' => '用户每日签到可获得的积分数'
            ],
            'consecutive_bonus' => [
                'label' => '启用连续签到奖励',
                'type' => 'checkbox',
                'value' => $this->getConfig('consecutive_bonus', true),
                'description' => '连续签到达到特定天数时额外奖励积分'
            ],
            'max_consecutive_days' => [
                'label' => '最大连续天数',
                'type' => 'number',
                'value' => $this->getConfig('max_consecutive_days', 30),
                'description' => '连续签到天数上限，超出后重置为1'
            ],
            'supplement_enabled' => [
                'label' => '启用补签功能',
                'type' => 'checkbox',
                'value' => $this->getConfig('supplement_enabled', true),
                'description' => '允许用户补签过去的日期'
            ],
            'supplement_cost_points' => [
                'label' => '补签消耗积分',
                'type' => 'number',
                'value' => $this->getConfig('supplement_cost_points', 50),
                'description' => '每次补签需要消耗的积分数'
            ],
            'supplement_days_limit' => [
                'label' => '每月补签次数限制',
                'type' => 'number',
                'value' => $this->getConfig('supplement_days_limit', 3),
                'description' => '每个月允许的补签次数'
            ],
            'supplement_days_before' => [
                'label' => '补签有效天数',
                'type' => 'number',
                'value' => $this->getConfig('supplement_days_before', 3),
                'description' => '允许补签最近多少天内的日期'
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
            'user_register' => 'onUserRegister',
            'daily_cron' => 'onDailyCron'
        ];
    }

    public function onUserRegister($userId) {
        return true;
    }

    public function onDailyCron() {
        return true;
    }
}
