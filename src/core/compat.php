<?php

/**
 * PHP 7.x 兼容垫片：为 PHP 8.0 新增函数提供等价实现。
 * 在 PHP 8.0+ 上这些函数已存在，`function_exists` 保护不会重复定义。
 */

if (!function_exists('str_contains')) {
    /**
     * PHP 8.0 str_contains 的 PHP 7 等价实现。
     */
    function str_contains(string $haystack, string $needle): bool
    {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

if (!function_exists('str_starts_with')) {
    /**
     * PHP 8.0 str_starts_with 的 PHP 7 等价实现。
     */
    function str_starts_with(string $haystack, string $needle): bool
    {
        return $needle === '' || strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}

if (!function_exists('str_ends_with')) {
    /**
     * PHP 8.0 str_ends_with 的 PHP 7 等价实现。
     */
    function str_ends_with(string $haystack, string $needle): bool
    {
        if ($needle === '') {
            return true;
        }
        return substr($haystack, -strlen($needle)) === $needle;
    }
}

if (!function_exists('array_is_list')) {
    /**
     * PHP 8.1 array_is_list 的 PHP 7 等价实现。
     */
    function array_is_list(array $array): bool
    {
        if ($array === []) {
            return true;
        }
        return array_keys($array) === range(0, count($array) - 1);
    }
}
