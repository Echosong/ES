<?php

/**
 * 数据库初始化：首次访问 SQLite 时建表并写入种子数据。
 * 也可在 CLI 手动执行：php index.php web main initdb
 */
function db_bootstrap(): void
{
    if (strtolower((string)Env::get('db.DRIVER', 'mysql')) !== 'sqlite') {
        return;
    }
    $path = (string)Env::get('db.SQLITE_PATH', '');
    if ($path === '') {
        return;
    }
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    $pdo = Model::connection();
    $schema = APP_DIR . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'schema.sql';
    if (!is_file($schema)) {
        return;
    }
    $pdo->exec((string)file_get_contents($schema));
}
