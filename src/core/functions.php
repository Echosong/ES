<?php

/**
 * 全局助手函数（`function_exists` 保护，不覆盖用户自定义函数）。
 */

if (!function_exists('e')) {
    /**
     * HTML 转义（模板输出统一入口）。
     */
    function e($value): string
    {
        return Security::escape($value);
    }
}

if (!function_exists('csrf_field')) {
    /**
     * 输出 CSRF 隐藏域。
     */
    function csrf_field(): string
    {
        return Security::csrfField();
    }
}

if (!function_exists('url')) {
    /**
     * 生成 URL。
     *
     * @param array<string,mixed> $param
     */
    function url(string $c = '', string $a = '', array $param = [], string $module = ''): string
    {
        return Helper::url($c, $a, $param, $module);
    }
}

if (!function_exists('asset')) {
    /**
     * 静态资源 URL。
     */
    function asset(string $path): string
    {
        $static = trim((string)Env::get('static', 'res'), '/');
        $prefix = rtrim((string)APP_ROOT, '/');
        return $prefix . '/' . $static . '/' . ltrim($path, '/');
    }
}

if (!function_exists('old')) {
    /**
     * 回填旧表单值（从 POST 读取并转义）。
     */
    function old(string $name, $default = ''): string
    {
        $value = $_POST[$name] ?? $default;
        return Security::escape($value);
    }
}
