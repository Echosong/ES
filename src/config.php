<?php

$config = array(
    'rewrite' => array(
        //设置模块 碰到 http://{host}/admin/ 认为进入了后台模块 数组 0 标识默认 m
        'm' => ['web', 'admin', 'app', 'api'],
        'c' => 'main', //controller 默认值
        'a' => 'index', //action 默认值,
        'isRewrite' => true //是否开启伪静态 .htaccess 文件配置
    ),
    'debug' => false,
    'plugins' => ['include', 'plugin'], //扩展目录
    'static' => "res",
    'appRoot' => '/', // 应用根路径，子目录部署时形如 '/es'
    'logPath' => 'logs', //日志路径，请保证路径权限可写
    'logKeepDays' => 7,
    'startSession' => true, // blog demo 登录需要 session
    'limitMax' => 1000, //保护数据库以免一失误导致大查询
    'baseHost' => '', // 为空时回落 HTTP_HOST；生产建议固定域名，防 Host 头注入
);

$dbb = array(
    'mysql' => [
        //主库
        'master' => [
            'MYSQL_HOST' => '127.0.0.1',
            'MYSQL_PORT' => '3306',
            'MYSQL_USER' => 'root',
            'MYSQL_DB' => 'db_yxbd',
            'MYSQL_PASS' => '',
            'MYSQL_CHARSET' => 'utf8mb4',
        ],
        //从库可以加入多个实例（可选）
        'slave' => [
            'MYSQL_HOST' => '127.0.0.1',
            'MYSQL_PORT' => '3306',
            'MYSQL_USER' => 'root',
            'MYSQL_DB' => 'db_yxbd',
            'MYSQL_PASS' => '123456',
            'MYSQL_CHARSET' => 'utf8mb4',
        ]
    ],
    // blog demo 使用 SQLite，零配置可直接跑；切换 MySQL 时把 DRIVER 改回 mysql
    'db' => [
        'DRIVER' => 'sqlite',
        'SQLITE_PATH' => (defined('APP_DIR') ? APP_DIR : dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'blog.sqlite',
    ],
    'prefix' => 'tb_',
);

return $dbb + $config;
