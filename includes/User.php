<?php
class User {
    private $db;
    private $table = 'users';

    public function __construct() {
        require_once __DIR__ . '/Database.php';
        $this->db = Database::getInstance();
    }

    public function create($data) {
        $requiredFields = ['username', 'email', 'password'];

        foreach ($requiredFields as $field) {
            if (empty($data[$field])) {
                throw new Exception("缺少必填字段: {$field}");
            }
        }

        if ($this->emailExists($data['email'])) {
            throw new Exception("该邮箱已被注册");
        }

        if ($this->usernameExists($data['username'])) {
            throw new Exception("该用户名已被使用");
        }

        $userData = [
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => Helper::hashPassword($data['password']),
            'full_name' => $data['full_name'] ?? '',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];

        if (isset($data['verification_token'])) {
            $userData['verification_token'] = $data['verification_token'];
        }

        return $this->db->insert($this->table, $userData);
    }

    public function getById($id) {
        return $this->db->selectOne(
            "SELECT id, username, email, full_name, role, created_at, updated_at,
                    email_verified_at, last_login FROM {$this->table} WHERE id = :id",
            ['id' => $id]
        );
    }

    public function getByEmail($email) {
        return $this->db->selectOne(
            "SELECT * FROM {$this->table} WHERE email = :email",
            ['email' => $email]
        );
    }

    public function getByUsername($username) {
        return $this->db->selectOne(
            "SELECT id, username, email, full_name, role, created_at, updated_at,
                    email_verified_at, last_login FROM {$this->table} WHERE username = :username",
            ['username' => $username]
        );
    }

    public function getByEmailOrUsername($login) {
        return $this->db->selectOne(
            "SELECT * FROM {$this->table} WHERE email = :login OR username = :login",
            ['login' => $login]
        );
    }

    public function update($id, $data) {
        if (isset($data['password'])) {
            $data['password'] = Helper::hashPassword($data['password']);
        }

        $data['updated_at'] = date('Y-m-d H:i:s');

        $this->db->update($this->table, $data, 'id = :id', ['id' => $id]);
    }

    public function updateProfile($id, $data) {
        $allowedFields = ['full_name', 'phone', 'bio'];

        $updateData = [];
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }

        if (empty($updateData)) {
            return false;
        }

        $updateData['updated_at'] = date('Y-m-d H:i:s');

        $this->db->update($this->table, $updateData, 'id = :id', ['id' => $id]);
        return true;
    }

    public function changePassword($id, $currentPassword, $newPassword) {
        $user = $this->getById($id);

        if (!$user) {
            throw new Exception("用户不存在");
        }

        if (!Helper::verifyPassword($currentPassword, $user['password'])) {
            throw new Exception("当前密码错误");
        }

        $this->update($id, ['password' => $newPassword]);
        return true;
    }

    public function resetPassword($email, $token, $newPassword) {
        $user = $this->getByEmail($email);

        if (!$user) {
            throw new Exception("该邮箱未注册");
        }

        $resetRecord = $this->db->selectOne(
            "SELECT * FROM password_resets WHERE email = :email AND token = :token AND expires_at > NOW()",
            ['email' => $email, 'token' => hash('sha256', $token)]
        );

        if (!$resetRecord) {
            throw new Exception("重置链接无效或已过期");
        }

        $this->update($user['id'], ['password' => $newPassword]);

        $this->db->delete('password_resets', 'email = :email', ['email' => $email]);

        return true;
    }

    public function createPasswordReset($email) {
        $user = $this->getByEmail($email);

        if (!$user) {
            throw new Exception("该邮箱未注册");
        }

        $token = Helper::generateToken(64);
        $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $this->db->delete('password_resets', 'email = :email', ['email' => $email]);

        $this->db->insert('password_resets', [
            'email' => $email,
            'token' => hash('sha256', $token),
            'expires_at' => $expiresAt,
            'created_at' => date('Y-m-d H:i:s')
        ]);

        return $token;
    }

    public function verifyEmail($token) {
        $user = $this->db->selectOne(
            "SELECT * FROM {$this->table} WHERE verification_token = :token",
            ['token' => $token]
        );

        if (!$user) {
            throw new Exception("无效的验证链接");
        }

        $this->update($user['id'], [
            'email_verified_at' => date('Y-m-d H:i:s'),
            'verification_token' => null
        ]);

        return true;
    }

    public function login($login, $password, $rememberMe = false) {
        $user = $this->getByEmailOrUsername($login);

        if (!$user) {
            throw new Exception("用户名或密码错误");
        }

        if (!Helper::verifyPassword($password, $user['password'])) {
            $this->logFailedLogin($user['id']);
            throw new Exception("用户名或密码错误");
        }

        $this->updateLastLogin($user['id']);

        Session::setUserData($user['id'], $user['username'], $user['email'], $user['role']);

        if ($rememberMe) {
            $token = Helper::generateToken(64);
            $expiry = time() + REMEMBER_ME_LIFETIME;
            Session::setRememberToken($user['id'], $token, $expiry);
        }

        return $user;
    }

    public function logout() {
        Session::clearRememberToken();
        Session::destroy();
    }

    public function updateLastLogin($userId) {
        $this->db->update($this->table,
            ['last_login' => date('Y-m-d H:i:s')],
            'id = :id',
            ['id' => $userId]
        );
    }

    public function emailExists($email) {
        return $this->db->exists($this->table, 'email', $email);
    }

    public function usernameExists($username) {
        return $this->db->exists($this->table, 'username', $username);
    }

    public function getAll($page = 1, $perPage = 20) {
        $offset = ($page - 1) * $perPage;

        $users = $this->db->select(
            "SELECT id, username, email, full_name, role, created_at, last_login, email_verified_at
             FROM {$this->table}
             ORDER BY created_at DESC
             LIMIT {$perPage} OFFSET {$offset}"
        );

        $total = $this->db->selectOne("SELECT COUNT(*) as count FROM {$this->table}");

        return [
            'users' => $users,
            'total' => $total['count'],
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($total['count'] / $perPage)
        ];
    }

    public function delete($id) {
        if ($id == Session::getUserId()) {
            throw new Exception("无法删除当前登录用户");
        }

        $this->db->delete($this->table, 'id = :id', ['id' => $id]);
        return true;
    }

    public function updateRole($id, $role) {
        $allowedRoles = ['user', 'admin'];

        if (!in_array($role, $allowedRoles)) {
            throw new Exception("无效的用户角色");
        }

        $this->db->update($this->table,
            ['role' => $role, 'updated_at' => date('Y-m-d H:i:s')],
            'id = :id',
            ['id' => $id]
        );

        return true;
    }

    private function logFailedLogin($userId) {
        $this->db->insert('login_attempts', [
            'user_id' => $userId,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'attempted_at' => date('Y-m-d H:i:s')
        ]);
    }

    public function isLocked($userId) {
        $oneHourAgo = date('Y-m-d H:i:s', strtotime('-1 hour'));

        $attempts = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM login_attempts
             WHERE user_id = :user_id AND attempted_at > :time",
            ['user_id' => $userId, 'time' => $oneHourAgo]
        );

        return $attempts['count'] >= 5;
    }
}
