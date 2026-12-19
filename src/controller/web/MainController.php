<?php

/**
 * 前台默认控制器：首页跳转到博客列表。
 */
class MainController extends BaseController
{
    public function getIndex(): void
    {
        Response::redirect(Helper::url('blog', 'index'));
    }

    /**
     * 初始化 SQLite 数据（CLI：php index.php web main initdb）。
     */
    public function getInitdb(): void
    {
        require_once APP_DIR . '/src/db.php';
        db_bootstrap();
        $count = (new Post())->findCount([]);
        Cli::line("blog db ready, posts={$count}");
    }
}
