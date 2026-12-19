<?php
/**
 * CLI 示例控制器：
 *   php index.php shell main index "自定义参数"
 */

class MainController extends BaseController
{
    public function actionIndex(): void
    {
        $args = Cli::parse($GLOBALS['argv'] ?? []);
        Cli::line('shell main index started, args=' . json_encode($args, JSON_UNESCAPED_UNICODE));
        Cli::line('exit');
    }
}
