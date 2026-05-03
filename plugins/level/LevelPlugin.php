<?php
require_once __DIR__ . '/../PluginManager.php';

class LevelPlugin extends Plugin {
    protected $name = 'level';
    protected $version = '1.0.0';
    protected $description = '用户等级体系，支持可配置的等级规则和特权管理';
    protected $author = 'System';

    public function install() {
        $sql = "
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
        ";

        $this->createTables($sql);

        $this->initializeDefaultLevels();
        $this->initializeDefaultRules();
        $this->initializeDefaultConfig();

        $this->log('等级系统插件安装成功');
        return true;
    }

    public function uninstall() {
        $this->dropTables([
            'user_levels',
            'levels',
            'level_privileges',
            'experience_rules',
            'experience_log',
            'level_config'
        ]);
        $this->log('等级系统插件卸载成功');
        return true;
    }

    public function activate() {
        $this->setConfig('enabled', true);
        $this->log('等级系统插件启用成功');
        return true;
    }

    public function deactivate() {
        $this->setConfig('enabled', false);
        $this->log('等级系统插件禁用成功');
        return true;
    }

    private function initializeDefaultLevels() {
        $levels = [
            ['name' => '新手', 'level_number' => 1, 'min_experience' => 0, 'max_experience' => 100, 'badge_color' => '#e0e0e0', 'icon' => 'user'],
            ['name' => '初级', 'level_number' => 2, 'min_experience' => 100, 'max_experience' => 500, 'badge_color' => '#81c784', 'icon' => 'star'],
            ['name' => '中级', 'level_number' => 3, 'min_experience' => 500, 'max_experience' => 1500, 'badge_color' => '#4fc3f7', 'icon' => 'star-half-alt'],
            ['name' => '高级', 'level_number' => 4, 'min_experience' => 1500, 'max_experience' => 3500, 'badge_color' => '#ba68c8', 'icon' => 'stars'],
            ['name' => '专家', 'level_number' => 5, 'min_experience' => 3500, 'max_experience' => 7000, 'badge_color' => '#ffb74d', 'icon' => 'award'],
            ['name' => '大师', 'level_number' => 6, 'min_experience' => 7000, 'max_experience' => 15000, 'badge_color' => '#e57373', 'icon' => 'crown'],
            ['name' => '宗师', 'level_number' => 7, 'min_experience' => 15000, 'max_experience' => 30000, 'badge_color' => '#f06292', 'icon' => 'gem'],
            ['name' => '传说', 'level_number' => 8, 'min_experience' => 30000, 'max_experience' => NULL, 'badge_color' => '#ffd54f', 'icon' => 'fire']
        ];

        foreach ($levels as $level) {
            $this->db->insert('levels', $level);
        }
    }

    private function initializeDefaultRules() {
        $rules = [
            ['action' => 'login', 'experience_points' => 5, 'description' => '每日登录'],
            ['action' => 'checkin', 'experience_points' => 20, 'description' => '每日签到'],
            ['action' => 'post_content', 'experience_points' => 10, 'description' => '发布内容'],
            ['action' => 'comment', 'experience_points' => 5, 'description' => '发表评论'],
            ['action' => 'share', 'experience_points' => 3, 'description' => '分享内容'],
            ['action' => 'purchase', 'experience_points' => 50, 'description' => '购买商品（每10元）'],
            ['action' => 'referral', 'experience_points' => 100, 'description' => '推荐新用户']
        ];

        foreach ($rules as $rule) {
            $this->db->insert('experience_rules', $rule);
        }
    }

    private function initializeDefaultConfig() {
        $config = [
            'enabled' => true,
            'auto_upgrade' => true,
            'level_display' => 'badge',
            'show_experience_bar' => true,
            'experience_expiry_days' => 0,
            'decay_rate' => 0
        ];

        foreach ($config as $key => $value) {
            $this->db->insert('level_config', [
                'config_key' => $key,
                'config_value' => is_bool($value) ? ($value ? '1' : '0') : $value
            ]);
        }
    }

    public function addExperience($userId, $action, $sourceType = 'system', $sourceId = null) {
        if (!$this->getConfig('enabled', true)) {
            throw new Exception('等级系统已禁用');
        }

        $rule = $this->db->selectOne(
            "SELECT * FROM experience_rules WHERE action = :action AND is_active = 1",
            ['action' => $action]
        );

        if (!$rule) {
            throw new Exception('未找到该经验值规则');
        }

        $userLevel = $this->getUserLevel($userId);
        $previousExp = $userLevel['total_experience'];
        $previousLevelId = $userLevel['level_id'];

        $newExperience = $previousExp + $rule['experience_points'];

        $this->db->insert('experience_log', [
            'user_id' => $userId,
            'action' => $action,
            'experience_points' => $rule['experience_points'],
            'current_level_id' => $previousLevelId,
            'previous_experience' => $previousExp,
            'new_experience' => $newExperience,
            'source_type' => $sourceType,
            'source_id' => $sourceId
        ]);

        $this->updateUserExperience($userId, $newExperience);

        $newLevel = $this->calculateLevel($newExperience);
        $leveledUp = false;

        if ($newLevel['id'] !== $previousLevelId) {
            $this->updateUserLevel($userId, $newLevel['id'], $newExperience);
            $leveledUp = true;
        }

        return [
            'success' => true,
            'experience_gained' => $rule['experience_points'],
            'previous_experience' => $previousExp,
            'new_experience' => $newExperience,
            'previous_level' => $previousLevelId,
            'current_level' => $newLevel['id'],
            'leveled_up' => $leveledUp,
            'level_info' => $newLevel
        ];
    }

    public function getUserLevel($userId) {
        $userLevel = $this->db->selectOne(
            "SELECT ul.*, l.name as level_name, l.level_number, l.badge_color, l.icon,
                    l.min_experience, l.max_experience
             FROM user_levels ul
             JOIN levels l ON ul.level_id = l.id
             WHERE ul.user_id = :user_id",
            ['user_id' => $userId]
        );

        if (!$userLevel) {
            $defaultLevel = $this->db->selectOne(
                "SELECT * FROM levels WHERE level_number = 1"
            );

            $this->db->insert('user_levels', [
                'user_id' => $userId,
                'level_id' => $defaultLevel['id'],
                'experience_points' => 0,
                'total_experience' => 0
            ]);

            return [
                'user_id' => $userId,
                'level_id' => $defaultLevel['id'],
                'level_name' => $defaultLevel['name'],
                'level_number' => $defaultLevel['level_number'],
                'experience_points' => 0,
                'total_experience' => 0,
                'badge_color' => $defaultLevel['badge_color'],
                'icon' => $defaultLevel['icon']
            ];
        }

        return $userLevel;
    }

    public function getAllLevels() {
        return $this->db->select(
            "SELECT * FROM levels WHERE is_active = 1 ORDER BY level_number ASC"
        );
    }

    public function getLevelInfo($levelId) {
        $level = $this->db->selectOne(
            "SELECT * FROM levels WHERE id = :id",
            ['id' => $levelId]
        );

        if ($level) {
            $level['privileges'] = $this->getLevelPrivileges($levelId);
        }

        return $level;
    }

    public function getLevelPrivileges($levelId) {
        return $this->db->select(
            "SELECT * FROM level_privileges WHERE level_id = :level_id AND is_active = 1",
            ['level_id' => $levelId]
        );
    }

    public function getUserPrivileges($userId) {
        $userLevel = $this->getUserLevel($userId);
        $allPrivileges = [];

        $levels = $this->db->select(
            "SELECT * FROM levels WHERE level_number <= :level_number AND is_active = 1 ORDER BY level_number ASC",
            ['level_number' => $userLevel['level_number']]
        );

        foreach ($levels as $level) {
            $privileges = $this->getLevelPrivileges($level['id']);
            foreach ($privileges as $privilege) {
                $allPrivileges[$privilege['privilege_key']] = $privilege['privilege_value'];
            }
        }

        return $allPrivileges;
    }

    public function hasPrivilege($userId, $privilegeKey) {
        $privileges = $this->getUserPrivileges($userId);
        return isset($privileges[$privilegeKey]) && $privileges[$privilegeKey] == '1';
    }

    public function getExperienceRules() {
        return $this->db->select(
            "SELECT * FROM experience_rules WHERE is_active = 1 ORDER BY experience_points DESC"
        );
    }

    public function getExperienceLog($userId, $page = 1, $perPage = 20) {
        $offset = ($page - 1) * $perPage;

        $logs = $this->db->select(
            "SELECT * FROM experience_log WHERE user_id = :user_id ORDER BY created_at DESC LIMIT {$perPage} OFFSET {$offset}",
            ['user_id' => $userId]
        );

        $total = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM experience_log WHERE user_id = :user_id",
            ['user_id' => $userId]
        );

        return [
            'logs' => $logs,
            'total' => $total['count'],
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($total['count'] / $perPage)
        ];
    }

    public function getLeaderboard($limit = 10, $period = 'all') {
        $startDate = date('Y-m-01');

        if ($period === 'month') {
            $startDate = date('Y-m-01');
        } elseif ($period === 'week') {
            $startDate = date('Y-m-d', strtotime('monday this week'));
        }

        $sql = "SELECT ul.user_id, u.username, l.name as level_name, l.level_number,
                       l.badge_color, l.icon, ul.total_experience, ul.experience_points
                FROM user_levels ul
                JOIN users u ON ul.user_id = u.id
                JOIN levels l ON ul.level_id = l.id
                WHERE ul.total_experience > 0";

        if ($period !== 'all') {
            $sql .= " AND ul.updated_at >= '{$startDate}'";
        }

        $sql .= " ORDER BY ul.total_experience DESC LIMIT {$limit}";

        return $this->db->select($sql);
    }

    private function calculateLevel($experience) {
        $level = $this->db->selectOne(
            "SELECT * FROM levels WHERE min_experience <= :experience AND is_active = 1
             ORDER BY level_number DESC LIMIT 1",
            ['experience' => $experience]
        );

        if (!$level) {
            $level = $this->db->selectOne(
                "SELECT * FROM levels WHERE is_active = 1 ORDER BY level_number ASC LIMIT 1"
            );
        }

        return $level;
    }

    private function updateUserExperience($userId, $experience) {
        $level = $this->calculateLevel($experience);
        $pointsInLevel = $experience - $level['min_experience'];
        $maxInLevel = $level['max_experience'] ? ($level['max_experience'] - $level['min_experience']) : 1;

        $this->db->update('user_levels',
            [
                'experience_points' => $pointsInLevel,
                'total_experience' => $experience,
                'updated_at' => date('Y-m-d H:i:s')
            ],
            'user_id = :user_id',
            ['user_id' => $userId]
        );
    }

    private function updateUserLevel($userId, $levelId, $experience) {
        $this->db->update('user_levels',
            [
                'level_id' => $levelId,
                'experience_points' => $experience,
                'total_experience' => $experience,
                'updated_at' => date('Y-m-d H:i:s')
            ],
            'user_id = :user_id',
            ['user_id' => $userId]
        );

        $level = $this->getLevelInfo($levelId);
        $this->log("用户 {$userId} 升级到 {$level['name']}", 'info');
    }

    public function createLevel($data) {
        $this->db->insert('levels', [
            'name' => $data['name'],
            'level_number' => $data['level_number'],
            'min_experience' => $data['min_experience'],
            'max_experience' => $data['max_experience'] ?? null,
            'badge_color' => $data['badge_color'] ?? '#4a90e2',
            'icon' => $data['icon'] ?? 'star',
            'is_active' => $data['is_active'] ?? 1
        ]);

        return $this->db->getConnection()->lastInsertId();
    }

    public function updateLevel($levelId, $data) {
        $this->db->update('levels', $data, 'id = :id', ['id' => $levelId]);
        return true;
    }

    public function addPrivilege($levelId, $key, $value) {
        $this->db->insert('level_privileges', [
            'level_id' => $levelId,
            'privilege_key' => $key,
            'privilege_value' => $value
        ], true);
        return true;
    }

    public function createExperienceRule($data) {
        $this->db->insert('experience_rules', [
            'action' => $data['action'],
            'experience_points' => $data['experience_points'],
            'description' => $data['description'] ?? '',
            'is_active' => $data['is_active'] ?? 1
        ]);
        return true;
    }

    public function getConfigOptions() {
        return [
            'enabled' => [
                'label' => '启用等级系统',
                'type' => 'checkbox',
                'value' => $this->getConfig('enabled', true)
            ],
            'auto_upgrade' => [
                'label' => '自动升级',
                'type' => 'checkbox',
                'value' => $this->getConfig('auto_upgrade', true),
                'description' => '用户经验值达到阈值时自动升级'
            ],
            'level_display' => [
                'label' => '等级显示方式',
                'type' => 'select',
                'value' => $this->getConfig('level_display', 'badge'),
                'options' => [
                    'badge' => '徽章',
                    'title' => '称号',
                    'both' => '两者都显示'
                ]
            ],
            'show_experience_bar' => [
                'label' => '显示经验条',
                'type' => 'checkbox',
                'value' => $this->getConfig('show_experience_bar', true)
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
            'user_login' => 'onUserLogin',
            'checkin_completed' => 'onCheckinCompleted',
            'content_posted' => 'onContentPosted'
        ];
    }

    public function onUserRegister($userId) {
        try {
            $this->addExperience($userId, 'register', 'system', null);
        } catch (Exception $e) {
            $this->log('注册经验值添加失败: ' . $e->getMessage(), 'error');
        }
        return true;
    }

    public function onUserLogin($userId) {
        try {
            $this->addExperience($userId, 'login', 'system', null);
        } catch (Exception $e) {
            $this->log('登录经验值添加失败: ' . $e->getMessage(), 'error');
        }
        return true;
    }

    public function onCheckinCompleted($userId, $data) {
        try {
            $this->addExperience($userId, 'checkin', 'checkin', $data['date'] ?? null);
        } catch (Exception $e) {
            $this->log('签到经验值添加失败: ' . $e->getMessage(), 'error');
        }
        return true;
    }

    public function onContentPosted($userId, $contentId) {
        try {
            $this->addExperience($userId, 'post_content', 'content', $contentId);
        } catch (Exception $e) {
            $this->log('发布内容经验值添加失败: ' . $e->getMessage(), 'error');
        }
        return true;
    }
}
