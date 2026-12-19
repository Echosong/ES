<?php
defined('DS') or define('DS', DIRECTORY_SEPARATOR);
defined('APP_PATH') or define('APP_PATH', __DIR__ . DS);

date_default_timezone_set('PRC');

$GLOBALS['ES_CONFIG'] = require(APP_PATH . '../config.php');
defined('APP_ROOT') or define('APP_ROOT', (string)($GLOBALS['ES_CONFIG']['appRoot'] ?? '/'));

require_once __DIR__ . '/compat.php';
require_once __DIR__ . '/env.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/logger.php';
require_once __DIR__ . '/response.php';
require_once __DIR__ . '/cli.php';
require_once __DIR__ . '/helper.php';
require_once __DIR__ . '/controller.php';
require_once __DIR__ . '/model.php';
require_once __DIR__ . '/view.php';
require_once __DIR__ . '/functions.php';

Helper::boot();

// 日志级别：非 debug 时只记录 warning 以上
Logger::setMinLevel(Env::debug() ? 'debug' : 'warning');

if (!empty(Env::get('startSession')) && PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// 错误处理：统一走 Logger
set_error_handler(['Helper', 'customError']);
register_shutdown_function(function () {
    $fatal = error_get_last();
    if ($fatal && in_array($fatal['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        Logger::log($fatal, Helper::FATAL_ERROR);
        if (!Env::isCli()) {
            Logger::fatalOutput('系统繁忙，请稍后再试');
        }
    }
});

// 路由默认值
Helper::setRoute();
$route = Helper::route();
$__module = $route['m'];
$__controller = $route['c'];
$__action = $route['a'];

// 自动加载：插件目录 → 模型 → 控制器（按模块）
spl_autoload_register(function (string $class) use ($__module) {
    $plugins = Env::get('plugins', []);
    $dirs = array_merge((array)$plugins, ['model', 'controller' . DS . $__module, './']);
    foreach ($dirs as $dir) {
        $file = APP_PATH . '../' . $dir . DS . $class . '.php';
        if (is_file($file)) {
            include_once $file;
            return;
        }
    }
});

// 运行
Helper::start();
