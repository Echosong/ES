<?php

/**
 * 安全工具：输入校验、HTML 转义、CSRF、Host 校验。
 */
class Security
{
    /**
     * 是否为合法的类名/标识符（用于 module/controller/action 名称校验，防路径穿越）。
     */
    public static function isIdentifier(string $name): bool
    {
        return (bool)preg_match('/^[a-zA-Z_\x7f-\xff][a-zA-Z0-9_\x7f-\xff]*$/', $name);
    }

    /**
     * 是否为合法的数据库标识符（表名/字段名，收紧为 ASCII，避免注入）。
     */
    public static function isColumn(string $name): bool
    {
        return (bool)preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $name);
    }

    /**
     * HTML 转义（模板输出兜底）。
     */
    public static function escape($value): string
    {
        if (is_array($value) || is_object($value)) {
            return htmlspecialchars((string)json_encode($value, JSON_UNESCAPED_UNICODE), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * 校验并过滤 Host（防 Host Header Injection）。
     *
     * @param string|null $host
     * @return string
     */
    public static function sanitizeHost(?string $host): string
    {
        $host = trim((string)$host);
        if ($host === '') {
            return '';
        }
        // 允许域名/IPv4 + 可选端口
        if (!preg_match('/^[a-zA-Z0-9.\-]+(:\d+)?$/', $host)) {
            return '';
        }
        return strtolower($host);
    }

    /**
     * 获取 CSRF Token（未开启 session 时返回空串）。
     */
    public static function csrfToken(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return '';
        }
        if (empty($_SESSION['__csrf_token'])) {
            $_SESSION['__csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string)$_SESSION['__csrf_token'];
    }

    /**
     * 生成表单 CSRF 隐藏域 HTML。
     */
    public static function csrfField(): string
    {
        $token = self::csrfToken();
        if ($token === '') {
            return '';
        }
        return '<input type="hidden" name="_token" value="' . self::escape($token) . '">';
    }

    /**
     * 校验 CSRF Token。
     *
     * @param string|null $token 默认取请求里的 _token
     */
    public static function verifyCsrf(?string $token = null): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return false;
        }
        $expected = (string)($_SESSION['__csrf_token'] ?? '');
        if ($expected === '') {
            return false;
        }
        if ($token === null) {
            $token = $_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        }
        return is_string($token) && hash_equals($expected, $token);
    }
}
