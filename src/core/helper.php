<?php

/**
 * 流程核心：路由解析、请求分发、输入处理、日志、错误处理。
 */
Class Helper
{
    const FATAL_ERROR = 'fatal_error';

    /** @var array<string,array<int,string>> 路由上下文 */
    private static array $route = ['m' => 'web', 'c' => 'main', 'a' => 'index'];

    /** @var string[] 默认模块列表（从配置读取后缓存） */
    private static array $modules = ['web'];

    /** @var bool */
    private static bool $booted = false;

    /** @var array<string,string> CLI 显式路由覆盖 */
    private static array $cliOverride = [];

    /**
     * 初始化：把配置灌进 Env，并缓存默认模块。
     */
    public static function boot(): void
    {
        if (self::$booted) {
            return;
        }
        $config = $GLOBALS['ES_CONFIG'] ?? [];
        Env::load(is_array($config) ? $config : []);
        $modules = Env::get('rewrite.m', ['web']);
        if (is_string($modules)) {
            $modules = [$modules];
        }
        self::$modules = array_values(array_filter((array)$modules, 'is_string')) ?: ['web'];
        self::$booted = true;
    }

    /**
     * 校验类名/目录名合法性（严格锚定，防路径穿越）。
     */
    public static function is_available_classname($name): bool
    {
        return is_string($name) && Security::isIdentifier($name);
    }

    /**
     * 生成 URL。
     *
     * @param string $c      控制器
     * @param string $a      动作
     * @param array  $param  查询参数
     * @param string $module 模块（可选，默认当前模块）
     * @return string
     */
    public static function url($c = '', $a = '', array $param = array(), string $module = ''): string
    {
        $rewrite = Env::get('rewrite', array());
        $c = $c === '' || $c === null ? ($rewrite['c'] ?? 'main') : $c;
        $a = $a === '' || $a === null ? ($rewrite['a'] ?? 'index') : $a;
        $query = empty($param) ? '' : http_build_query($param);

        $host = Security::sanitizeHost(Env::get('baseHost') ?: ($_SERVER['HTTP_HOST'] ?? ''));
        $scheme = (($_SERVER['HTTPS'] ?? '') === 'on') ? 'https' : 'http';
        if (!$host) {
            $host = 'localhost';
        }
        $module = $module !== '' ? $module : (self::$route['m'] ?: ($rewrite['m'][0] ?? 'web'));
        $isRewrite = !empty($rewrite['isRewrite']);

        if ($isRewrite) {
            $base = $scheme . '://' . $host;
            if ($module === ($rewrite['m'][0] ?? 'web')) {
                $path = '/' . $c . '/' . $a;
            } else {
                $path = '/' . $module . '/' . $c . '/' . $a;
            }
            return $base . $path . ($query === '' ? '' : '?' . $query);
        }

        $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
        $base = $scheme . '://' . $host . $script;
        $parts = [];
        if ($module !== ($rewrite['m'][0] ?? 'web')) {
            $parts[] = 'm=' . rawurlencode($module);
        }
        $parts[] = 'c=' . rawurlencode($c);
        $parts[] = 'a=' . rawurlencode($a);
        if ($query !== '') {
            $parts[] = $query;
        }
        return $base . '?' . implode('&', $parts);
    }

    /**
     * 显式设置 CLI 路由（测试/脚本用）。
     *
     * @param array<string,string> $route
     */
    public static function setCliRoute(array $route): void
    {
        self::$cliOverride = $route;
        self::setRoute();
    }

    /**
     * 解析路由。兼容：
     *  - Web: /m/c/a、/c/a（默认模块）、?m=&c=&a=
     *  - 子目录部署：/sub/m/c/a
     *  - CLI: php index.php m c a [param]
     */
    public static function setRoute(): void
    {
        self::boot();
        $rewrite = Env::get('rewrite', array());
        $defaults = [
            'm' => $rewrite['m'][0] ?? 'web',
            'c' => $rewrite['c'] ?? 'main',
            'a' => $rewrite['a'] ?? 'index',
        ];
        $parsed = ['m' => $defaults['m'], 'c' => $defaults['c'], 'a' => $defaults['a']];
        $server = $_SERVER;

        if (Env::isCli()) {
            $argv = $GLOBALS['argv'] ?? ($_SERVER['argv'] ?? []);
            if (!is_array($argv)) {
                $argv = [];
            }
            // cli 模式：支持 setRoute(['m'=>..., 'c'=>..., 'a'=>...]) 直接指定，或从 argv 读取
            if (!empty(self::$cliOverride)) {
                $parsed = array_merge($parsed, self::$cliOverride);
            } else {
                if (isset($argv[1])) {
                    $parsed['m'] = $argv[1];
                }
                if (isset($argv[2])) {
                    $parsed['c'] = $argv[2];
                }
                if (isset($argv[3])) {
                    $parsed['a'] = $argv[3];
                }
                $parsed['p'] = $argv[4] ?? '';
            }
        } elseif (!empty($rewrite['isRewrite']) && !empty($server['REQUEST_URI'])) {
            $uri = $server['REQUEST_URI'];
            $qpos = strpos($uri, '?');
            if ($qpos !== false) {
                $uri = substr($uri, 0, $qpos);
            }
            $script = $server['SCRIPT_NAME'] ?? '';
            $scriptDir = ($script !== '' && ($pos = strrpos($script, '/')) !== false) ? substr($script, 0, $pos + 1) : '';
            if ($scriptDir !== '' && strpos($uri, $scriptDir) === 0) {
                $uri = substr($uri, strlen($scriptDir));
            }
            $uri = ltrim($uri, '/');
            $segments = array_values(array_filter(explode('/', $uri), 'strlen'));

            if ($segments && in_array($segments[0], self::$modules, true)) {
                $parsed['m'] = array_shift($segments);
            }
            if ($segments) {
                $parsed['c'] = array_shift($segments);
            }
            if ($segments) {
                $parsed['a'] = array_shift($segments);
            }
            if ($segments) {
                $parsed['p'] = implode('/', $segments);
            }
        } else {
            // 非 rewrite 模式：?m=&c=&a=
            if (isset($_GET['m']) && $_GET['m'] !== '') {
                $parsed['m'] = (string)$_GET['m'];
            }
            if (isset($_GET['c']) && $_GET['c'] !== '') {
                $parsed['c'] = (string)$_GET['c'];
            }
            if (isset($_GET['a']) && $_GET['a'] !== '') {
                $parsed['a'] = (string)$_GET['a'];
            }
        }

        $parsed['m'] = strtolower((string)$parsed['m']);
        $parsed['c'] = strtolower((string)$parsed['c']);
        $parsed['a'] = strtolower((string)$parsed['a']);
        self::$route = $parsed;
    }

    /**
     * 启动程序：校验路由、定位控制器/动作并执行。
     */
    public static function start(): void
    {
        self::boot();
        $module = self::$route['m'];
        $controller = self::$route['c'];
        $action = self::$route['a'];

        if (!self::is_available_classname($module)) {
            self::fail("Err: Module name '$module' is not correct!", 400);
        }
        if (!is_dir(APP_PATH . '../controller' . DS . $module)) {
            self::fail("Err: Module '$module' is not exists!", 404);
        }
        if (!self::is_available_classname($controller)) {
            self::fail("Err: Controller name '$controller' is not correct!", 400);
        }
        if (!self::is_available_classname($action)) {
            self::fail("Err: Action name '$action' is not correct!", 400);
        }

        $controller_name = $controller . 'Controller';
        if (!class_exists($controller_name, true)) {
            self::fail("Err: Controller '$controller_name' is not exists!", 404);
        }
        $controller_obj = new $controller_name();

        // HTTP 方法映射：getXxx / postXxx；找不到时回落 actionXxx
        $httpMethod = strtolower($_SERVER['REQUEST_METHOD'] ?? 'get');
        $methodCandidates = [
            $httpMethod . ucfirst($action),
            'action' . $action,
            $action,
        ];
        $resolved = null;
        foreach ($methodCandidates as $candidate) {
            if (method_exists($controller_obj, $candidate)) {
                $resolved = $candidate;
                break;
            }
        }
        if ($resolved === null) {
            self::fail("Err: Method '$methodCandidates[0]' of '$controller_name' is not exists!", 404);
        }
        $controller_obj->$resolved();
    }

    /**
     * 统一失败输出（可被 Response/Logger 接管）。
     */
    private static function fail(string $message, int $httpStatus): void
    {
        if (class_exists('Response')) {
            Response::json($message, $httpStatus, $httpStatus);
        }
        if (Env::isCli()) {
            fwrite(STDERR, $message . PHP_EOL);
            exit(1);
        }
        http_response_code($httpStatus);
        header('x-powered-by: ES.2.0');
        header('Content-type: application/json');
        exit(json_encode(['code' => $httpStatus, 'message' => $message]));
    }

    /**
     * 输出 JSON（兼容旧签名）。
     *
     * @param mixed $message
     * @param int   $code 业务/HTTP 状态码，非 0 视为错误
     */
    public static function responseJson($message, $code = 0): void
    {
        if (class_exists('Response')) {
            Response::json($message, (int)$code, (int)$code >= 400 ? (int)$code : 200);
        }
        if (Env::isCli()) {
            printf("[%s] %s", date('Y/m/d H:i:s'), is_string($message) ? $message : json_encode($message, JSON_UNESCAPED_UNICODE));
            exit((int)$code >= 400 ? 1 : 0);
        }
        http_response_code((int)$code >= 400 ? (int)$code : 200);
        header('x-powered-by: ES.2.0');
        header('Content-type: application/json');
        exit(json_encode(['code' => $code, 'message' => $message], JSON_UNESCAPED_UNICODE));
    }

    /**
     * 跳转（AJAX 返回 JSON，普通请求返回 JS 页面）。
     */
    public static function redirect($msg, $url = '', $code = 0): void
    {
        $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
        if ($isAjax) {
            if (is_array($msg)) {
                exit(json_encode($msg, JSON_UNESCAPED_UNICODE));
            }
            self::responseJson(['alertStr' => $msg, 'redirect' => $url], $code);
        }
        $msgText = is_string($msg) ? $msg : '';
        $safeMsg = htmlspecialchars($msgText, ENT_QUOTES, 'UTF-8');
        $safeUrl = htmlspecialchars((string)$url, ENT_QUOTES, 'UTF-8');
        $strAlert = $msgText !== '' ? "alert(\"{$safeMsg}\");" : '';
        if ((string)$url === '') {
            exit("<script>{$strAlert}window.history.go(-1);</script>");
        }
        exit("<html><head><meta http-equiv=\"Content-Type\" content=\"text/html; charset=utf-8\"><script>function sptips(){  {$strAlert} location.href=\"{$safeUrl}\";}</script></head><body onload=\"sptips()\"></body></html>");
    }

    /**
     * 获取客户端 IP。
     */
    public static function userIp()
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? getenv('REMOTE_ADDR') ?: 'Unknow';
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $forwarded = explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR']);
            $ip = trim($forwarded[0]) ?: $ip;
        } elseif (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = (string)$_SERVER['HTTP_CLIENT_IP'];
        }
        return $ip;
    }

    /**
     * 日志（兼容旧签名，底层走 Logger）。
     *
     * @param mixed  $errMsg
     * @param string $level debug|info|notice|warning|error|fatal_error
     */
    public static function log($errMsg, $level = 'info'): void
    {
        if (class_exists('Logger')) {
            Logger::log($errMsg, (string)$level);
            if (strtolower(trim((string)$level)) === self::FATAL_ERROR) {
                Logger::fatalOutput($errMsg);
            }
            return;
        }
        // Logger 尚未加载时的最小实现
        if (!is_string($errMsg)) {
            $errMsg = json_encode($errMsg, JSON_UNESCAPED_UNICODE);
        }
        $logDir = APP_DIR . DS . (Env::get('logPath', 'logs')) . DS;
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0777, true);
        }
        $logFile = $logDir . $level . '_' . self::$route['m'] . date('Ymd') . '.log';
        @error_log(date('Ymd H:i:s') . '  ' . $errMsg . PHP_EOL, 3, $logFile);
    }

    /**
     * 自定义错误处理器（PHP 错误 → 日志）。
     */
    public static function customError($errNo, $errStr, $errFile = '', $errLine = 0): void
    {
        if (!(error_reporting() & $errNo)) {
            return;
        }
        $levelMap = [
            E_WARNING => 'warning',
            E_NOTICE => 'notice',
            E_USER_WARNING => 'warning',
            E_USER_NOTICE => 'notice',
            E_DEPRECATED => 'debug',
            E_USER_DEPRECATED => 'debug',
            E_STRICT => 'debug',
            E_RECOVERABLE_ERROR => 'error',
        ];
        $level = $levelMap[$errNo] ?? 'error';
        self::log("[{$errNo}] {$errStr} {$errFile} {$errLine}", $level);
        if (Env::debug()) {
            echo "{$errStr} {$errFile}:{$errLine}<br>";
        }
    }

    /**
     * 获取请求参数（安全版本：仅从 GET/POST 读取，支持类型白名单）。
     *
     * @param string $name
     * @param mixed  $default
     * @param bool   $isSafe 保留兼容参数（不再做 str_replace 伪过滤）
     * @return mixed
     */
    public static function request($name, $default = null, $isSafe = true)
    {
        $value = null;
        if (isset($_POST[$name])) {
            $value = $_POST[$name];
        } elseif (isset($_GET[$name])) {
            $value = $_GET[$name];
        }
        if ($value === null) {
            return $default;
        }
        if ($isSafe && is_string($value)) {
            // 去除空字节等控制字符，防止截断/注入
            $value = str_replace("\0", '', $value);
        }
        return $value;
    }

    /**
     * 字段过滤：按白名单只保留指定字段。
     *
     * @param array  $input
     * @param array  $fields
     */
    public static function filterFields(array &$input, $fields): void
    {
        $operator = ['*', '+', '-', '/', '#'];
        if (empty($fields)) {
            return;
        }
        foreach ($input as $k => $v) {
            $key = $k;
            if (in_array(substr((string)$k, 0, 1), $operator, true)) {
                $key = substr((string)$k, 1);
            }
            if (!in_array($key, $fields, true)) {
                unset($input[$k]);
            }
        }
    }

    /**
     * 当前路由信息。
     */
    public static function route(): array
    {
        return self::$route;
    }

    /**
     * 模块列表。
     */
    public static function modules(): array
    {
        return self::$modules;
    }
}
