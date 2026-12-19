<?php

/**
 * 统一响应层：所有输出的唯一出口。
 */
class Response
{
    /**
     * 输出 JSON 并结束请求。
     *
     * @param mixed $data  数据或错误消息（当 code>=400 且 data 是字符串时作为 message）
     * @param int   $code  业务码
     * @param int   $httpStatus HTTP 状态码
     */
    public static function json($data = null, int $code = 0, int $httpStatus = 200): void
    {
        if (Env::isCli()) {
            $message = is_string($data) ? $data : json_encode($data, JSON_UNESCAPED_UNICODE);
            printf("[%s] %s\n", date('Y/m/d H:i:s'), $message);
            exit($code >= 400 ? 1 : 0);
        }

        http_response_code($httpStatus);
        header('x-powered-by: ES.2.0');
        header('Content-Type: application/json; charset=utf-8');

        if (is_string($data) && $code >= 400) {
            $payload = ['code' => $code, 'message' => $data];
        } elseif ($data === null) {
            $payload = ['code' => $code, 'message' => $code === 0 ? 'ok' : (self::defaultMessage($code))];
        } elseif (is_array($data) && array_key_exists('code', $data)) {
            $payload = $data;
        } else {
            $payload = ['code' => $code, 'message' => $code === 0 ? 'ok' : self::defaultMessage($code), 'data' => $data];
        }
        exit(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * 输出 HTML 并结束请求。
     */
    public static function html(string $content, int $httpStatus = 200): void
    {
        if (Env::isCli()) {
            echo $content . PHP_EOL;
            exit($httpStatus >= 400 ? 1 : 0);
        }
        http_response_code($httpStatus);
        header('x-powered-by: ES.2.0');
        header('Content-Type: text/html; charset=utf-8');
        exit($content);
    }

    /**
     * 重定向。
     */
    public static function redirect(string $url, int $httpStatus = 302): void
    {
        if (Env::isCli()) {
            echo $url . PHP_EOL;
            exit(0);
        }
        http_response_code($httpStatus);
        header('Location: ' . $url);
        exit(0);
    }

    /**
     * 按请求类型统一错误输出（AJAX→JSON，浏览器→HTML）。
     */
    public static function error(int $httpStatus, string $message = ''): void
    {
        $message = $message !== '' ? $message : self::defaultMessage($httpStatus);
        if (Env::isCli()) {
            fwrite(STDERR, '[' . $httpStatus . '] ' . $message . PHP_EOL);
            exit(1);
        }
        $wantsJson = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
            || str_contains(strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json');
        if ($wantsJson) {
            self::json($message, $httpStatus, $httpStatus);
        }
        $safe = Security::escape($message);
        $html = "<!DOCTYPE html><html><head><meta charset=\"utf-8\"><title>{$httpStatus}</title></head><body>"
            . "<h1>{$httpStatus}</h1><p>{$safe}</p></body></html>";
        self::html($html, $httpStatus);
    }

    private static function defaultMessage(int $code): string
    {
        return match (true) {
            $code === 400 => 'Bad Request',
            $code === 401 => 'Unauthorized',
            $code === 403 => 'Forbidden',
            $code === 404 => 'Not Found',
            $code === 405 => 'Method Not Allowed',
            $code === 500 => 'Internal Server Error',
            default => 'Error',
        };
    }
}
