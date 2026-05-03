<?php
class Session {
    private static $started = false;

    public static function start() {
        if (self::$started === false) {
            if (session_status() === PHP_SESSION_NONE) {
                ini_set('session.cookie_httponly', 1);
                ini_set('session.use_only_cookies', 1);
                ini_set('session.cookie_samesite', 'Strict');
                session_start();
                self::$started = true;
            }
        }
    }

    public static function set($key, $value) {
        self::start();
        $_SESSION[$key] = $value;
    }

    public static function get($key, $default = null) {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    public static function has($key) {
        self::start();
        return isset($_SESSION[$key]);
    }

    public static function remove($key) {
        self::start();
        if (isset($_SESSION[$key])) {
            unset($_SESSION[$key]);
        }
    }

    public static function destroy() {
        self::start();
        $_SESSION = [];

        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }

        session_destroy();
        self::$started = false;
    }

    public static function regenerate() {
        self::start();
        session_regenerate_id(true);
    }

    public static function setUserData($userId, $username, $email, $role = 'user') {
        self::start();
        self::regenerate();

        $_SESSION['user_id'] = $userId;
        $_SESSION['username'] = $username;
        $_SESSION['email'] = $email;
        $_SESSION['role'] = $role;
        $_SESSION['logged_in'] = true;
        $_SESSION['login_time'] = time();
    }

    public static function getUserId() {
        return self::get('user_id');
    }

    public static function getUsername() {
        return self::get('username');
    }

    public static function getEmail() {
        return self::get('email');
    }

    public static function getRole() {
        return self::get('role');
    }

    public static function isLoggedIn() {
        return self::get('logged_in') === true;
    }

    public static function isAdmin() {
        return self::get('role') === 'admin';
    }

    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            Helper::setFlashMessage('error', '请先登录');
            Helper::redirect('login.php');
        }
    }

    public static function requireAdmin() {
        self::requireLogin();
        if (!self::isAdmin()) {
            Helper::setFlashMessage('error', '您没有权限访问此页面');
            Helper::redirect('dashboard.php');
        }
    }

    public static function setRememberToken($userId, $token, $expiry) {
        require_once __DIR__ . '/Database.php';
        $db = Database::getInstance();

        $hashedToken = hash('sha256', $token);

        $db->delete('remember_tokens', 'user_id = :user_id', ['user_id' => $userId]);

        $db->insert('remember_tokens', [
            'user_id' => $userId,
            'token' => $hashedToken,
            'expires_at' => date('Y-m-d H:i:s', $expiry),
            'created_at' => date('Y-m-d H:i:s')
        ]);

        setcookie('remember_token', $token, $expiry, '/', '', true, true);
    }

    public static function validateRememberToken($token) {
        if (empty($token)) {
            return false;
        }

        require_once __DIR__ . '/Database.php';
        $db = Database::getInstance();

        $hashedToken = hash('sha256', $token);

        $sql = "SELECT rt.*, u.id, u.username, u.email, u.role
                FROM remember_tokens rt
                JOIN users u ON rt.user_id = u.id
                WHERE rt.token = :token AND rt.expires_at > NOW()";

        $result = $db->selectOne($sql, ['token' => $hashedToken]);

        if ($result) {
            self::setUserData($result['id'], $result['username'], $result['email'], $result['role']);
            return true;
        }

        return false;
    }

    public static function clearRememberToken() {
        if (isset($_COOKIE['remember_token'])) {
            $token = $_COOKIE['remember_token'];
            $hashedToken = hash('sha256', $token);

            require_once __DIR__ . '/Database.php';
            $db = Database::getInstance();

            $db->delete('remember_tokens', 'token = :token', ['token' => $hashedToken]);

            setcookie('remember_token', '', time() - 3600, '/', '', true, true);
        }
    }

    public static function lastActivity() {
        return self::get('last_activity', 0);
    }

    public static function updateActivity() {
        self::set('last_activity', time());
    }

    public static function isInactive() {
        $lastActivity = self::lastActivity();
        if ($lastActivity === 0) {
            return false;
        }
        return (time() - $lastActivity) > SESSION_LIFETIME;
    }
}
