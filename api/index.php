<?php
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/Helper.php';
require_once __DIR__ . '/../includes/Session.php';
require_once __DIR__ . '/../plugins/PluginManager.php';

class APIRouter {
    private $basePath = '/api/v1';
    private $routes = [];
    private $db;
    private $authToken = null;
    private $currentUser = null;
    private $rateLimit = [
        'requests' => 100,
        'window' => 60
    ];
    private $rateLimitLog = [];

    public function __construct() {
        require_once __DIR__ . '/../includes/Database.php';
        $this->db = Database::getInstance();
        $this->registerRoutes();
    }

    private function registerRoutes() {
        $this->routes = [
            'GET' => [
                '/' => 'handleIndex',
                '/health' => 'handleHealth',
                '/auth/status' => 'handleAuthStatus',
                '/user/profile' => 'handleUserProfile',
                '/user/level' => 'handleUserLevel',
                '/checkin/status' => 'handleCheckinStatus',
                '/checkin/history' => 'handleCheckinHistory',
                '/points/balance' => 'handlePointsBalance',
                '/points/history' => 'handlePointsHistory',
                '/points/rewards' => 'handlePointsRewards',
                '/vip/packages' => 'handleVipPackages',
                '/vip/status' => 'handleVipStatus',
                '/vip/orders' => 'handleVipOrders',
                '/leaderboard/checkin' => 'handleCheckinLeaderboard',
                '/leaderboard/level' => 'handleLevelLeaderboard',
                '/leaderboard/points' => 'handlePointsLeaderboard'
            ],
            'POST' => [
                '/auth/login' => 'handleAuthLogin',
                '/auth/register' => 'handleAuthRegister',
                '/auth/logout' => 'handleAuthLogout',
                '/checkin/daily' => 'handleCheckin',
                '/checkin/supplement' => 'handleCheckinSupplement',
                '/points/earn' => 'handlePointsEarn',
                '/points/spend' => 'handlePointsSpend',
                '/points/redeem' => 'handlePointsRedeem',
                '/vip/purchase' => 'handleVipPurchase'
            ],
            'PUT' => [
                '/user/profile' => 'handleUpdateProfile',
                '/user/password' => 'handleChangePassword'
            ],
            'DELETE' => [
                '/auth/logout' => 'handleAuthLogout'
            ]
        ];
    }

    public function handle() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }

        try {
            $this->checkRateLimit();
            $this->authenticate();

            $requestMethod = $_SERVER['REQUEST_METHOD'];
            $requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
            $path = str_replace($this->basePath, '', $requestPath);

            if (!isset($this->routes[$requestMethod])) {
                $this->sendError('Method not allowed', 405);
            }

            $handler = null;
            foreach ($this->routes[$requestMethod] as $route => $callback) {
                if ($this->matchRoute($route, $path)) {
                    $handler = $callback;
                    break;
                }
            }

            if (!$handler) {
                $this->sendError('Endpoint not found', 404);
            }

            $this->$handler();

        } catch (Exception $e) {
            $this->sendError($e->getMessage(), 500);
        }
    }

    private function matchRoute($route, $path) {
        if ($route === $path) {
            return true;
        }

        $routeParts = explode('/', trim($route, '/'));
        $pathParts = explode('/', trim($path, '/'));

        if (count($routeParts) !== count($pathParts)) {
            return false;
        }

        for ($i = 0; $i < count($routeParts); $i++) {
            if ($routeParts[$i] !== $pathParts[$i] && !preg_match('/^\{.*\}$/', $routeParts[$i])) {
                return false;
            }
        }

        return true;
    }

    private function authenticate() {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

        if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            $this->authToken = $matches[1];
            $this->currentUser = $this->validateToken($this->authToken);
        } elseif (Session::isLoggedIn()) {
            $this->currentUser = [
                'id' => Session::getUserId(),
                'username' => Session::getUsername(),
                'email' => Session::getEmail()
            ];
        }
    }

    private function validateToken($token) {
        $hashedToken = hash('sha256', $token);

        $apiToken = $this->db->selectOne(
            "SELECT at.*, u.id as user_id, u.username, u.email
             FROM api_tokens at
             JOIN users u ON at.user_id = u.id
             WHERE at.token = :token AND at.expires_at > NOW()",
            ['token' => $hashedToken]
        );

        if (!$apiToken) {
            return null;
        }

        return [
            'id' => $apiToken['user_id'],
            'username' => $apiToken['username'],
            'email' => $apiToken['email']
        ];
    }

    private function requireAuth() {
        if (!$this->currentUser) {
            $this->sendError('Authentication required', 401);
        }
    }

    private function checkRateLimit() {
        $clientIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $now = time();

        if (!isset($this->rateLimitLog[$clientIp])) {
            $this->rateLimitLog[$clientIp] = [];
        }

        $this->rateLimitLog[$clientIp] = array_filter(
            $this->rateLimitLog[$clientIp],
            function($timestamp) use ($now) {
                return ($now - $timestamp) < $this->rateLimit['window'];
            }
        );

        if (count($this->rateLimitLog[$clientIp]) >= $this->rateLimit['requests']) {
            $this->sendError('Rate limit exceeded', 429);
        }

        $this->rateLimitLog[$clientIp][] = $now;
    }

    private function sendResponse($data, $statusCode = 200) {
        http_response_code($statusCode);
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit();
    }

    private function sendError($message, $statusCode = 400) {
        http_response_code($statusCode);
        echo json_encode([
            'success' => false,
            'error' => [
                'code' => $statusCode,
                'message' => $message
            ]
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit();
    }

    private function getRequestBody() {
        $input = file_get_contents('php://input');
        return json_decode($input, true) ?? [];
    }

    private function handleIndex() {
        $this->sendResponse([
            'name' => 'PHP Login System API',
            'version' => '1.0.0',
            'endpoints' => [
                'auth' => '/auth/login, /auth/register, /auth/logout, /auth/status',
                'user' => '/user/profile, /user/level',
                'checkin' => '/checkin/daily, /checkin/status, /checkin/history',
                'points' => '/points/balance, /points/history, /points/rewards, /points/redeem',
                'vip' => '/vip/packages, /vip/status, /vip/purchase',
                'leaderboard' => '/leaderboard/checkin, /leaderboard/level, /leaderboard/points'
            ]
        ]);
    }

    private function handleHealth() {
        $this->sendResponse([
            'status' => 'healthy',
            'timestamp' => date('Y-m-d H:i:s'),
            'database' => $this->checkDatabase() ? 'connected' : 'disconnected'
        ]);
    }

    private function checkDatabase() {
        try {
            $this->db->query("SELECT 1");
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    private function handleAuthStatus() {
        if ($this->currentUser) {
            $this->sendResponse([
                'authenticated' => true,
                'user' => $this->currentUser
            ]);
        } else {
            $this->sendResponse([
                'authenticated' => false
            ]);
        }
    }

    private function handleAuthLogin() {
        $body = $this->getRequestBody();
        $login = $body['login'] ?? '';
        $password = $body['password'] ?? '';

        if (empty($login) || empty($password)) {
            $this->sendError('用户名/邮箱和密码不能为空', 400);
        }

        require_once __DIR__ . '/../includes/User.php';
        $user = new User();

        try {
            $user->login($login, $password);
            $userData = $user->getByEmailOrUsername($login);

            $token = Helper::generateToken(64);
            $hashedToken = hash('sha256', $token);
            $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));

            $this->db->insert('api_tokens', [
                'user_id' => $userData['id'],
                'token' => $hashedToken,
                'expires_at' => $expiresAt,
                'created_at' => date('Y-m-d H:i:s')
            ]);

            $this->sendResponse([
                'success' => true,
                'message' => '登录成功',
                'token' => $token,
                'user' => [
                    'id' => $userData['id'],
                    'username' => $userData['username'],
                    'email' => $userData['email']
                ]
            ]);
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), 401);
        }
    }

    private function handleAuthRegister() {
        $body = $this->getRequestBody();
        $username = $body['username'] ?? '';
        $email = $body['email'] ?? '';
        $password = $body['password'] ?? '';

        if (empty($username) || empty($email) || empty($password)) {
            $this->sendError('用户名、邮箱和密码不能为空', 400);
        }

        require_once __DIR__ . '/../includes/User.php';
        $user = new User();

        try {
            $user->create([
                'username' => $username,
                'email' => $email,
                'password' => $password
            ]);

            $this->sendResponse([
                'success' => true,
                'message' => '注册成功'
            ], 201);
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), 400);
        }
    }

    private function handleAuthLogout() {
        if ($this->authToken) {
            $hashedToken = hash('sha256', $this->authToken);
            $this->db->delete('api_tokens', 'token = :token', ['token' => $hashedToken]);
        }

        $this->sendResponse([
            'success' => true,
            'message' => '退出登录成功'
        ]);
    }

    private function handleUserProfile() {
        $this->requireAuth();
        $userId = $this->currentUser['id'];

        $user = $this->db->selectOne(
            "SELECT id, username, email, full_name, created_at, last_login FROM users WHERE id = :id",
            ['id' => $userId]
        );

        $this->sendResponse([
            'success' => true,
            'user' => $user
        ]);
    }

    private function handleUpdateProfile() {
        $this->requireAuth();
        $userId = $this->currentUser['id'];
        $body = $this->getRequestBody();

        require_once __DIR__ . '/../includes/User.php';
        $user = new User();

        try {
            $user->updateProfile($userId, [
                'full_name' => $body['full_name'] ?? ''
            ]);

            $this->sendResponse([
                'success' => true,
                'message' => '资料更新成功'
            ]);
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), 400);
        }
    }

    private function handleChangePassword() {
        $this->requireAuth();
        $userId = $this->currentUser['id'];
        $body = $this->getRequestBody();

        require_once __DIR__ . '/../includes/User.php';
        $user = new User();

        try {
            $user->changePassword(
                $userId,
                $body['current_password'] ?? '',
                $body['new_password'] ?? ''
            );

            $this->sendResponse([
                'success' => true,
                'message' => '密码修改成功'
            ]);
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), 400);
        }
    }

    private function handleCheckinStatus() {
        $this->requireAuth();
        $userId = $this->currentUser['id'];

        require_once __DIR__ . '/../plugins/checkin/CheckinPlugin.php';
        $checkin = new CheckinPlugin();

        if (!$checkin->isEnabled()) {
            $this->sendError('签到功能已禁用', 403);
        }

        try {
            $status = $checkin->getCheckinStatus($userId);
            $this->sendResponse([
                'success' => true,
                'data' => $status
            ]);
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), 400);
        }
    }

    private function handleCheckin() {
        $this->requireAuth();
        $userId = $this->currentUser['id'];

        require_once __DIR__ . '/../plugins/checkin/CheckinPlugin.php';
        $checkin = new CheckinPlugin();

        if (!$checkin->isEnabled()) {
            $this->sendError('签到功能已禁用', 403);
        }

        try {
            $result = $checkin->checkin($userId);
            $this->sendResponse([
                'success' => true,
                'message' => '签到成功',
                'data' => $result
            ]);
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), 400);
        }
    }

    private function handleCheckinSupplement() {
        $this->requireAuth();
        $userId = $this->currentUser['id'];
        $body = $this->getRequestBody();
        $date = $body['date'] ?? '';

        require_once __DIR__ . '/../plugins/checkin/CheckinPlugin.php';
        $checkin = new CheckinPlugin();

        if (!$checkin->isEnabled()) {
            $this->sendError('签到功能已禁用', 403);
        }

        try {
            $result = $checkin->supplement($userId, $date);
            $this->sendResponse([
                'success' => true,
                'message' => '补签成功',
                'data' => $result
            ]);
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), 400);
        }
    }

    private function handleCheckinHistory() {
        $this->requireAuth();
        $userId = $this->currentUser['id'];
        $page = (int)($_GET['page'] ?? 1);
        $perPage = (int)($_GET['per_page'] ?? 20);

        require_once __DIR__ . '/../plugins/checkin/CheckinPlugin.php';
        $checkin = new CheckinPlugin();

        if (!$checkin->isEnabled()) {
            $this->sendError('签到功能已禁用', 403);
        }

        try {
            $history = $checkin->getCheckinHistory($userId, $page, $perPage);
            $this->sendResponse([
                'success' => true,
                'data' => $history
            ]);
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), 400);
        }
    }

    private function handleUserLevel() {
        $this->requireAuth();
        $userId = $this->currentUser['id'];

        require_once __DIR__ . '/../plugins/level/LevelPlugin.php';
        $level = new LevelPlugin();

        if (!$level->isEnabled()) {
            $this->sendError('等级系统已禁用', 403);
        }

        try {
            $userLevel = $level->getUserLevel($userId);
            $this->sendResponse([
                'success' => true,
                'data' => $userLevel
            ]);
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), 400);
        }
    }

    private function handlePointsBalance() {
        $this->requireAuth();
        $userId = $this->currentUser['id'];

        require_once __DIR__ . '/../plugins/points/PointsPlugin.php';
        $points = new PointsPlugin();

        if (!$points->isEnabled()) {
            $this->sendError('积分系统已禁用', 403);
        }

        try {
            $balance = $points->getBalance($userId);
            $this->sendResponse([
                'success' => true,
                'data' => $balance
            ]);
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), 400);
        }
    }

    private function handlePointsHistory() {
        $this->requireAuth();
        $userId = $this->currentUser['id'];
        $page = (int)($_GET['page'] ?? 1);
        $perPage = (int)($_GET['per_page'] ?? 20);
        $type = $_GET['type'] ?? null;

        require_once __DIR__ . '/../plugins/points/PointsPlugin.php';
        $points = new PointsPlugin();

        if (!$points->isEnabled()) {
            $this->sendError('积分系统已禁用', 403);
        }

        try {
            $history = $points->getTransactionHistory($userId, $page, $perPage, $type);
            $this->sendResponse([
                'success' => true,
                'data' => $history
            ]);
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), 400);
        }
    }

    private function handlePointsRewards() {
        $this->requireAuth();
        $page = (int)($_GET['page'] ?? 1);
        $perPage = (int)($_GET['per_page'] ?? 20);

        require_once __DIR__ . '/../plugins/points/PointsPlugin.php';
        $points = new PointsPlugin();

        if (!$points->isEnabled()) {
            $this->sendError('积分系统已禁用', 403);
        }

        try {
            $rewards = $points->getAvailableRewards($page, $perPage);
            $this->sendResponse([
                'success' => true,
                'data' => $rewards
            ]);
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), 400);
        }
    }

    private function handlePointsSpend() {
        $this->requireAuth();
        $userId = $this->currentUser['id'];
        $body = $this->getRequestBody();
        $points = (int)($body['points'] ?? 0);
        $description = $body['description'] ?? '';

        require_once __DIR__ . '/../plugins/points/PointsPlugin.php';
        $pointsPlugin = new PointsPlugin();

        if (!$pointsPlugin->isEnabled()) {
            $this->sendError('积分系统已禁用', 403);
        }

        try {
            $result = $pointsPlugin->spend($userId, $points, $description);
            $this->sendResponse([
                'success' => true,
                'message' => '积分消耗成功',
                'data' => $result
            ]);
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), 400);
        }
    }

    private function handlePointsRedeem() {
        $this->requireAuth();
        $userId = $this->currentUser['id'];
        $body = $this->getRequestBody();
        $rewardId = (int)($body['reward_id'] ?? 0);
        $quantity = (int)($body['quantity'] ?? 1);

        require_once __DIR__ . '/../plugins/points/PointsPlugin.php';
        $points = new PointsPlugin();

        if (!$points->isEnabled()) {
            $this->sendError('积分系统已禁用', 403);
        }

        try {
            $result = $points->redeem($userId, $rewardId, $quantity);
            $this->sendResponse([
                'success' => true,
                'message' => '兑换成功',
                'data' => $result
            ]);
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), 400);
        }
    }

    private function handleVipPackages() {
        require_once __DIR__ . '/../plugins/vip/VipPlugin.php';
        $vip = new VipPlugin();

        if (!$vip->isEnabled()) {
            $this->sendError('VIP系统已禁用', 403);
        }

        try {
            $packages = $vip->getPackages();
            $this->sendResponse([
                'success' => true,
                'data' => $packages
            ]);
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), 400);
        }
    }

    private function handleVipStatus() {
        $this->requireAuth();
        $userId = $this->currentUser['id'];

        require_once __DIR__ . '/../plugins/vip/VipPlugin.php';
        $vip = new VipPlugin();

        if (!$vip->isEnabled()) {
            $this->sendError('VIP系统已禁用', 403);
        }

        try {
            $status = $vip->getUserVip($userId);
            $this->sendResponse([
                'success' => true,
                'data' => $status
            ]);
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), 400);
        }
    }

    private function handleVipPurchase() {
        $this->requireAuth();
        $userId = $this->currentUser['id'];
        $body = $this->getRequestBody();
        $packageId = (int)($body['package_id'] ?? 0);
        $paymentMethod = $body['payment_method'] ?? 'manual';

        require_once __DIR__ . '/../plugins/vip/VipPlugin.php';
        $vip = new VipPlugin();

        if (!$vip->isEnabled()) {
            $this->sendError('VIP系统已禁用', 403);
        }

        try {
            $order = $vip->createOrder($userId, $packageId, $paymentMethod);
            $this->sendResponse([
                'success' => true,
                'message' => '订单创建成功',
                'data' => $order
            ], 201);
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), 400);
        }
    }

    private function handleVipOrders() {
        $this->requireAuth();
        $userId = $this->currentUser['id'];
        $page = (int)($_GET['page'] ?? 1);
        $perPage = (int)($_GET['per_page'] ?? 20);

        require_once __DIR__ . '/../plugins/vip/VipPlugin.php';
        $vip = new VipPlugin();

        if (!$vip->isEnabled()) {
            $this->sendError('VIP系统已禁用', 403);
        }

        try {
            $orders = $vip->getUserOrders($userId, $page, $perPage);
            $this->sendResponse([
                'success' => true,
                'data' => $orders
            ]);
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), 400);
        }
    }

    private function handleCheckinLeaderboard() {
        $limit = (int)($_GET['limit'] ?? 10);
        $period = $_GET['period'] ?? 'month';

        require_once __DIR__ . '/../plugins/checkin/CheckinPlugin.php';
        $checkin = new CheckinPlugin();

        if (!$checkin->isEnabled()) {
            $this->sendError('签到系统已禁用', 403);
        }

        try {
            $ranking = $checkin->getRanking($limit, $period);
            $this->sendResponse([
                'success' => true,
                'data' => $ranking
            ]);
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), 400);
        }
    }

    private function handleLevelLeaderboard() {
        $limit = (int)($_GET['limit'] ?? 10);
        $period = $_GET['period'] ?? 'all';

        require_once __DIR__ . '/../plugins/level/LevelPlugin.php';
        $level = new LevelPlugin();

        if (!$level->isEnabled()) {
            $this->sendError('等级系统已禁用', 403);
        }

        try {
            $leaderboard = $level->getLeaderboard($limit, $period);
            $this->sendResponse([
                'success' => true,
                'data' => $leaderboard
            ]);
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), 400);
        }
    }

    private function handlePointsLeaderboard() {
        $limit = (int)($_GET['limit'] ?? 10);

        require_once __DIR__ . '/../plugins/points/PointsPlugin.php';
        $points = new PointsPlugin();

        if (!$points->isEnabled()) {
            $this->sendError('积分系统已禁用', 403);
        }

        try {
            $leaderboard = $points->getLeaderboard($limit);
            $this->sendResponse([
                'success' => true,
                'data' => $leaderboard
            ]);
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), 400);
        }
    }
}

$api = new APIRouter();
$api->handle();
