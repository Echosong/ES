<?php

/**
 * 运行环境：统一读取配置，支持数组配置 + 环境变量覆盖。
 *
 * 配置读取优先级：$_ENV / getenv > 数组配置 > 默认值
 */
class Env
{
    /** @var array<string,mixed> */
    private static array $config = [];
    private static bool $loaded = false;

    /**
     * 加载配置数组（合并到已有配置，不覆盖已有键）。
     *
     * @param array<string,mixed> $config
     */
    public static function load(array $config): void
    {
        self::$config = $config + self::$config;
        self::$loaded = true;
    }

    public static function isLoaded(): bool
    {
        return self::$loaded;
    }

    /**
     * 读取配置，支持点号路径（如 'rewrite.m'）。
     *
     * @param string $key
     * @param mixed  $default
     * @return mixed
     */
    public static function get(string $key, $default = null)
    {
        $env = getenv('ES_' . strtoupper(str_replace('.', '_', $key)));
        if ($env !== false && $env !== '') {
            return $env;
        }
        $value = self::$config;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = self::get($key, $default);
        if (is_bool($value)) {
            return $value;
        }
        return in_array(strtolower((string)$value), ['1', 'true', 'on', 'yes'], true);
    }

    public static function int(string $key, int $default = 0): int
    {
        return (int)self::get($key, $default);
    }

    /**
     * 是否为调试模式。
     */
    public static function debug(): bool
    {
        return self::bool('debug', false);
    }

    /**
     * 是否 CLI 运行。
     */
    public static function isCli(): bool
    {
        return PHP_SAPI === 'cli';
    }

    /**
     * 全部配置（调试用）。
     *
     * @return array<string,mixed>
     */
    public static function all(): array
    {
        return self::$config;
    }
}
