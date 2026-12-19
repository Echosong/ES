<?php

/**
 * CLI 辅助：参数解析与常驻进程支持。
 */
class Cli
{
    /**
     * 解析命令行参数为关联数组：--name=value / --flag / key=value。
     *
     * @param array<int,string> $argv
     * @return array<string,string|bool>
     */
    public static function parse(array $argv): array
    {
        $result = [];
        foreach ($argv as $i => $arg) {
            if ($i === 0) {
                continue;
            }
            if (str_starts_with($arg, '--')) {
                $arg = substr($arg, 2);
                if (str_contains($arg, '=')) {
                    [$k, $v] = explode('=', $arg, 2);
                    $result[trim($k)] = $v;
                } else {
                    $result[trim($arg)] = true;
                }
                continue;
            }
            if (str_contains($arg, '=')) {
                [$k, $v] = explode('=', $arg, 2);
                $result[trim($k)] = $v;
                continue;
            }
            $result[] = $arg;
        }
        return $result;
    }

    /**
     * 输出一行信息。
     */
    public static function line(string $message): void
    {
        echo '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    }

    /**
     * 退出（带退出码）。
     */
    public static function exit(int $code = 0): void
    {
        exit($code);
    }
}
