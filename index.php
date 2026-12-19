<?php

define('APP_DIR', realpath(__DIR__) ?: __DIR__);

// 可选加载 Composer
if (is_file(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

require(APP_DIR . '/src/core/es.php');
