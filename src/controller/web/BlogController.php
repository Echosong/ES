<?php

/**
 * Blog 前台控制器。
 * 路由：/ → /blog/index，/blog/detail?id=1，/blog/category?name=xxx
 */
require_once APP_DIR . '/src/db.php';

class BlogController extends BaseController
{
    private Post $posts;

    public function init()
    {
        parent::init();
        db_bootstrap();
        $this->posts = new Post();
    }

    /**
     * 首页：文章列表。
     */
    public function getIndex(): void
    {
        $page = max(1, (int)Helper::request('page', 1));
        $list = $this->posts->publishedList($page, 10);
        $this->assign([
            'posts' => $list['items'],
            'pager' => $list['pager'],
        ]);
        $this->display('blog/index.php');
    }

    /**
     * 文章详情。
     */
    public function getDetail(): void
    {
        $id = (int)Helper::request('id', 0);
        $post = $this->posts->findPublished($id);
        if (!$post) {
            Response::error(404, '文章不存在');
        }
        $this->assign('post', $post);
        $this->display('blog/detail.php');
    }
}
