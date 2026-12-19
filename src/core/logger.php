<?php

/**
 * 结构化日志：按级别分文件、按天切分，支持保留天数与 fatal 输出。
 */
class Logger
{
    /** 级别优先级 */
    private const LEVELS = [
        'debug' => 100,
        'info' => 200,
        'notice' => 250,
        'warning' => 300,
        'error' => 400,
        'fatal_error' => 500,
    ];

    /** 低于该级别的日志不写入（生产环境可调到 info 以上） */
    private static string $minLevel = 'debug';

    public static function setMinLevel(string $level): void
    {
        if (isset(self::LEVELS[strtolower($level)])) {
            self::$minLevel = strtolower($level);
        }
    }

    public static function debug($message): void
    {
        self::log($message, 'debug');
    }

    public static function info($message): void
    {
        self::log($message, 'info');
    }

    public static function warning($message): void
    {
        self::log($message, 'warning');
    }

    public static function error($message): void
    {
        self::log($message, 'error');
    }

    /**
     * 写日志。fatal_error 额外负责输出（与旧行为兼容）。
     *
     * @param mixed  $message
     * @param string $level
     */
    public static function log($message, string $level = 'info'): void
    {
        $level = strtolower(trim($level));
        if (!isset(self::LEVELS[$level])) {
            $level = 'info';
        }
        $min = self::LEVELS[self::$minLevel] ?? 100;
        if (self::LEVELS[$level] < $min) {
            return;
        }

        $context = Helper::route();
        $module = $context['m'] ?? 'cli';
        $logDir = APP_DIR . DS . Env::get('logPath', 'logs') . DS;
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0777, true);
        }
        $file = $logDir . $level . '_' . $module . date('Ymd') . '.log';
        $line = date('Ymd H:i:s') . '  ' . self::stringify($message) . PHP_EOL;
        @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);

        self::rotate($logDir);
    }

    /**
     * fatal 错误输出：debug 模式显示详情，否则显示通用错误。
     *
     * @param mixed $message
     */
    public static function fatalOutput($message): void
    {
        $text = is_string($message) ? $message : self::stringify($message);
        if (!Env::debug()) {
            $text = '系统繁忙，请稍后再试';
        }
        if (class_exists('Response')) {
            Response::error(500, $text);
        }
        if (Env::isCli()) {
            fwrite(STDERR, $text . PHP_EOL);
            exit(1);
        }
        Response::json($text, 500, 500);
    }

    /**
     * 日志轮转：删除超过保留天数的日志。
     */
    private static function rotate(string $logDir): void
    {
        $keepDays = Env::int('logKeepDays', 7);
        if ($keepDays <= 0) {
            return;
        }
        $files = glob($logDir . '*.log') ?: [];
        $threshold = time() - $keepDays * 86400;
        foreach ($files as $file) {
            if (@filemtime($file) < $threshold) {
                @unlink($file);
            }
        }
    }

    /**
     * @param mixed $message
     */
    private static function stringify($message): string
    {
        if (is_string($message)) {
            return $message;
        }
        if ($message instanceof \Throwable) {
            return sprintf(
                '%s: %s in %s:%d',
                get_class($message),
                $message->getMessage(),
                $message->getFile(),
                $message->getLine()
            );
        }
        return (string)json_encode($message, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
