<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'php_login_system');
define('DB_PORT', '3306');

define('SITE_NAME', 'PHP登录系统');
define('SITE_URL', 'http://localhost/PHP_Login');
define('SITE_EMAIL', 'noreply@example.com');

define('SESSION_LIFETIME', 3600);
define('REMEMBER_ME_LIFETIME', 604800);

define('PASSWORD_MIN_LENGTH', 8);
define('USERNAME_MIN_LENGTH', 3);
define('USERNAME_MAX_LENGTH', 50);

define('REGISTER_VERIFICATION', false);
define('EMAIL_VERIFICATION_REQUIRED', false);

define('SALT', 'your_unique_salt_here_change_this_in_production');
define('ENCRYPTION_KEY', 'your_encryption_key_here_change_this');

define('ERROR_LOG', __DIR__ . '/../logs/errors.log');
define('ACCESS_LOG', __DIR__ . '/../logs/access.log');
