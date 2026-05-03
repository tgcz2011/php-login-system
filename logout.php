<?php
require_once __DIR__ . '/includes/Helper.php';
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/Session.php';
require_once __DIR__ . '/includes/User.php';

Session::start();

$user = new User();
$user->logout();

Helper::setFlashMessage('success', '您已成功退出登录');
Helper::redirect('login.php');
