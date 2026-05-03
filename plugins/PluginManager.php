<?php
abstract class Plugin {
    protected $name;
    protected $version;
    protected $description;
    protected $author;
    protected $enabled;
    protected $config;
    protected $db;

    abstract public function install();
    abstract public function uninstall();
    abstract public function activate();
    abstract public function deactivate();

    public function __construct() {
        require_once __DIR__ . '/../includes/Database.php';
        $this->db = Database::getInstance();
        $this->loadConfig();
    }

    public function getName() {
        return $this->name;
    }

    public function getVersion() {
        return $this->version;
    }

    public function getDescription() {
        return $this->description;
    }

    public function getAuthor() {
        return $this->author;
    }

    public function isEnabled() {
        return $this->enabled;
    }

    public function getConfig($key = null, $default = null) {
        if ($key === null) {
            return $this->config;
        }
        return $this->config[$key] ?? $default;
    }

    public function setConfig($key, $value = null) {
        if (is_array($key)) {
            $this->config = array_merge($this->config ?? [], $key);
        } else {
            $this->config[$key] = $value;
        }
        $this->saveConfig();
    }

    public function loadConfig() {
        $configFile = $this->getConfigFile();

        if (file_exists($configFile)) {
            $this->config = json_decode(file_get_contents($configFile), true) ?? [];
        } else {
            $this->config = [];
        }
    }

    public function saveConfig() {
        $configFile = $this->getConfigFile();
        $configDir = dirname($configFile);

        if (!file_exists($configDir)) {
            mkdir($configDir, 0755, true);
        }

        file_put_contents($configFile, json_encode($this->config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    protected function getConfigFile() {
        return __DIR__ . '/../config/plugins/' . $this->name . '.json';
    }

    protected function createTables($sql) {
        $this->db->query($sql);
    }

    protected function dropTables($tables) {
        foreach ($tables as $table) {
            $this->db->query("DROP TABLE IF EXISTS {$table}");
        }
    }

    protected function insertDefaultData($data) {
        foreach ($data as $table => $records) {
            foreach ($records as $record) {
                $this->db->insert($table, $record);
            }
        }
    }

    public function run() {
        if (!$this->enabled) {
            return false;
        }
        return true;
    }

    protected function log($message, $level = 'info') {
        $logDir = __DIR__ . '/../logs/plugins';
        if (!file_exists($logDir)) {
            mkdir($logDir, 0755, true);
        }

        $logFile = $logDir . '/' . $this->name . '.log';
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[{$timestamp}] [{$level}] {$message}\n";

        file_put_contents($logFile, $logEntry, FILE_APPEND);
    }

    public function getHooks() {
        return [];
    }

    public function registerHooks($hookManager) {
        $hooks = $this->getHooks();
        foreach ($hooks as $hook => $callback) {
            $hookManager->register($hook, [$this, $callback]);
        }
    }
}

class PluginManager {
    private static $instance = null;
    private $plugins = [];
    private $enabledPlugins = [];
    private $hooks = [];
    private $db;

    private function __construct() {
        require_once __DIR__ . '/../includes/Database.php';
        $this->db = Database::getInstance();
        $this->loadPlugins();
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function loadPlugins() {
        $pluginsDir = __DIR__;

        if (!is_dir($pluginsDir)) {
            return;
        }

        $directories = glob($pluginsDir . '/*', GLOB_ONLYDIR);

        foreach ($directories as $dir) {
            $pluginName = basename($dir);
            $pluginFile = $dir . '/' . $pluginName . '.php';

            if (file_exists($pluginFile)) {
                require_once $pluginFile;

                $className = $this->getPluginClassName($pluginName);

                if (class_exists($className)) {
                    $plugin = new $className();
                    $this->plugins[$pluginName] = [
                        'instance' => $plugin,
                        'info' => [
                            'name' => $plugin->getName(),
                            'version' => $plugin->getVersion(),
                            'description' => $plugin->getDescription(),
                            'author' => $plugin->getAuthor()
                        ]
                    ];

                    $status = $this->getPluginStatus($pluginName);
                    $plugin->enabled = ($status === 'enabled');

                    if ($plugin->enabled) {
                        $this->enabledPlugins[$pluginName] = $plugin;
                    }
                }
            }
        }
    }

    private function getPluginClassName($pluginName) {
        $parts = explode('_', $pluginName);
        $parts = array_map('ucfirst', $parts);
        return implode('', $parts) . 'Plugin';
    }

    public function registerPlugin($name, $className) {
        if (class_exists($className)) {
            $plugin = new $className();
            $this->plugins[$name] = [
                'instance' => $plugin,
                'info' => [
                    'name' => $plugin->getName(),
                    'version' => $plugin->getVersion(),
                    'description' => $plugin->getDescription(),
                    'author' => $plugin->getAuthor()
                ]
            ];

            $status = $this->getPluginStatus($name);
            $plugin->enabled = ($status === 'enabled');

            if ($plugin->enabled) {
                $this->enabledPlugins[$name] = $plugin;
            }

            return true;
        }
        return false;
    }

    public function enablePlugin($name) {
        if (!isset($this->plugins[$name])) {
            throw new Exception("插件不存在: {$name}");
        }

        $plugin = $this->plugins[$name]['instance'];
        $plugin->activate();

        $this->setPluginStatus($name, 'enabled');
        $plugin->enabled = true;
        $this->enabledPlugins[$name] = $plugin;

        $this->log("插件已启用: {$name}", 'info');
        return true;
    }

    public function disablePlugin($name) {
        if (!isset($this->plugins[$name])) {
            throw new Exception("插件不存在: {$name}");
        }

        $plugin = $this->plugins[$name]['instance'];
        $plugin->deactivate();

        $this->setPluginStatus($name, 'disabled');
        $plugin->enabled = false;
        unset($this->enabledPlugins[$name]);

        $this->log("插件已禁用: {$name}", 'info');
        return true;
    }

    public function installPlugin($name) {
        if (!isset($this->plugins[$name])) {
            throw new Exception("插件不存在: {$name}");
        }

        $plugin = $this->plugins[$name]['instance'];
        $plugin->install();

        $this->setPluginStatus($name, 'installed');

        $this->log("插件已安装: {$name}", 'info');
        return true;
    }

    public function uninstallPlugin($name) {
        if (!isset($this->plugins[$name])) {
            throw new Exception("插件不存在: {$name}");
        }

        $plugin = $this->plugins[$name]['instance'];

        if ($plugin->enabled) {
            $this->disablePlugin($name);
        }

        $plugin->uninstall();
        $this->setPluginStatus($name, 'uninstalled');

        $this->log("插件已卸载: {$name}", 'info');
        return true;
    }

    private function getPluginStatus($name) {
        $result = $this->db->selectOne(
            "SELECT status FROM plugins WHERE name = :name",
            ['name' => $name]
        );
        return $result ? $result['status'] : 'uninstalled';
    }

    private function setPluginStatus($name, $status) {
        $existing = $this->db->selectOne(
            "SELECT id FROM plugins WHERE name = :name",
            ['name' => $name]
        );

        if ($existing) {
            $this->db->update('plugins',
                ['status' => $status, 'updated_at' => date('Y-m-d H:i:s')],
                'name = :name',
                ['name' => $name]
            );
        } else {
            $info = $this->plugins[$name]['info'];
            $this->db->insert('plugins', [
                'name' => $name,
                'title' => $info['name'],
                'version' => $info['version'],
                'description' => $info['description'],
                'author' => $info['author'],
                'status' => $status,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ]);
        }
    }

    public function getPlugin($name) {
        return $this->plugins[$name]['instance'] ?? null;
    }

    public function getPluginInfo($name) {
        return $this->plugins[$name]['info'] ?? null;
    }

    public function getAllPlugins() {
        return $this->plugins;
    }

    public function getEnabledPlugins() {
        return $this->enabledPlugins;
    }

    public function isPluginEnabled($name) {
        return isset($this->enabledPlugins[$name]);
    }

    public function register($hook, $callback) {
        if (!isset($this->hooks[$hook])) {
            $this->hooks[$hook] = [];
        }
        $this->hooks[$hook][] = $callback;
    }

    public function trigger($hook, $params = []) {
        $results = [];

        if (isset($this->hooks[$hook])) {
            foreach ($this->hooks[$hook] as $callback) {
                if (is_callable($callback)) {
                    $results[] = call_user_func_array($callback, $params);
                }
            }
        }

        return $results;
    }

    public function getHooks() {
        return $this->hooks;
    }

    private function log($message, $level = 'info') {
        $logDir = __DIR__ . '/../logs';
        if (!file_exists($logDir)) {
            mkdir($logDir, 0755, true);
        }

        $logFile = $logDir . '/plugin_manager.log';
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[{$timestamp}] [{$level}] {$message}\n";

        file_put_contents($logFile, $logEntry, FILE_APPEND);
    }
}

class HookManager {
    private static $instance = null;
    private $hooks = [];

    private function __construct() {}

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function register($hook, $callback, $priority = 10) {
        if (!isset($this->hooks[$hook])) {
            $this->hooks[$hook] = [];
        }

        $this->hooks[$hook][$priority][] = $callback;
        ksort($this->hooks[$hook]);
    }

    public function trigger($hook, $params = []) {
        $results = [];

        if (isset($this->hooks[$hook])) {
            foreach ($this->hooks[$hook] as $priority => $callbacks) {
                foreach ($callbacks as $callback) {
                    if (is_callable($callback)) {
                        $result = call_user_func_array($callback, $params);
                        $results[] = $result;
                    }
                }
            }
        }

        return $results;
    }

    public function hasHook($hook) {
        return isset($this->hooks[$hook]) && !empty($this->hooks[$hook]);
    }

    public function removeHook($hook, $callback = null) {
        if ($callback === null) {
            unset($this->hooks[$hook]);
        } else {
            foreach ($this->hooks[$hook] ?? [] as $priority => $callbacks) {
                foreach ($callbacks as $index => $cb) {
                    if ($cb === $callback) {
                        unset($this->hooks[$hook][$priority][$index]);
                    }
                }
            }
        }
    }
}
