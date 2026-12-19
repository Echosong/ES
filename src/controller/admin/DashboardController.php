<?php

/**
 * 后台仪表盘：文章/评论/标签统计。
 */
require_once APP_DIR . '/src/db.php';

class DashboardController extends BaseController
{
    public function init()
    {
        db_bootstrap();
        parent::init();
    }

    public function getIndex(): void
    {
        $posts = new Post();
        $comments = new Comment();
        $stats = [
            'posts' => $posts->findCount([]),
            'published' => $posts->findCount(['status' => 1]),
            'drafts' => $posts->findCount(['status' => 0]),
            'comments' => $comments->findCount([]),
            'tags' => count($posts->tagStats()),
            'views' => (int)($posts->query('SELECT COALESCE(SUM(views),0) AS v FROM ' . $posts->table_name)[0]['v'] ?? 0),
        ];
        $recentPosts = $posts->findAll([], 'id desc', '*', 5);
        $recentComments = $comments->findAll([], 'id desc', '*', 5);
        $this->assign([
            'stats' => $stats,
            'recentPosts' => $recentPosts,
            'recentComments' => $recentComments,
            'adminName' => $this->adminUser()['username'],
        ]);
        $this->display('dashboard.php');
    }
}
