<?php

/**
 * Blog 前台控制器。
 * 路由：
 *   /blog/index          首页列表（支持 ?keyword= 搜索 ?tag= 标签 ?page= 分页）
 *   /blog/detail?id=1    文章详情
 *   /blog/tags           标签云
 *   /blog/archive        归档
 *   /blog/search         搜索（同 index，保留别名）
 */
require_once APP_DIR . '/src/db.php';

class BlogController extends BaseController
{
    private $posts;

    public function init()
    {
        parent::init();
        db_bootstrap();
        $this->posts = new Post();
    }

    public function getIndex(): void
    {
        $page = max(1, (int)Helper::request('page', 1));
        $keyword = trim((string)Helper::request('keyword', ''));
        $tag = trim((string)Helper::request('tag', ''));
        $list = $this->posts->publishedList($page, 8, $keyword, $tag);

        $this->assign([
            'posts' => $list['items'],
            'pager' => $list['pager'],
            'keyword' => $keyword,
            'currentTag' => $tag,
            'tags' => $this->posts->tagStats(),
            'totalPosts' => $this->posts->findCount(['status' => 1]),
        ]);
        $this->display('blog/index.php');
    }

    public function getSearch(): void
    {
        $this->getIndex();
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
        $this->posts->increaseViews($id);
        $post['views'] = (int)$post['views'] + 1;

        $tags = $this->splitTags((string)$post['tags']);
        $comments = (new Comment())->findAll(['post_id' => $id, 'status' => 1], 'id asc', '*', null);
        $neighbors = $this->posts->prevNext($id, (string)$post['created_at']);

        $this->assign([
            'post' => $post,
            'postTags' => $tags,
            'comments' => $comments,
            'prevPost' => $neighbors['prev'],
            'nextPost' => $neighbors['next'],
            'tags' => $this->posts->tagStats(),
            'commentSaved' => Helper::request('comment', '') === 'ok',
        ]);
        $this->display('blog/detail.php');
    }

    /**
     * 提交评论（POST）。
     */
    public function postComment(): void
    {
        $postId = (int)Helper::request('post_id', 0);
        $post = $this->posts->findPublished($postId);
        if (!$post) {
            Response::error(404, '文章不存在');
        }
        if (!Security::verifyCsrf()) {
            Response::error(419, 'CSRF token mismatch');
        }
        $author = trim((string)Helper::request('author', ''));
        $email = trim((string)Helper::request('email', ''));
        $content = trim((string)Helper::request('content', ''));
        if ($author === '') {
            $author = '游客';
        }
        if (mb_strlen($author) > 30) {
            $author = mb_substr($author, 0, 30);
        }
        if ($content === '') {
            Response::error(400, '评论内容不能为空');
        }
        if (mb_strlen($content) > 500) {
            Response::error(400, '评论内容不能超过 500 字');
        }
        (new Comment())->create([
            'post_id' => $postId,
            'author' => $author,
            'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '',
            'content' => $content,
            'status' => 1,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        Response::redirect(Helper::url('blog', 'detail', ['id' => $postId, 'comment' => 'ok']) . '#comments');
    }

    /**
     * 标签云。
     */
    public function getTags(): void
    {
        $this->assign([
            'tags' => $this->posts->tagStats(),
            'totalPosts' => $this->posts->findCount(['status' => 1]),
        ]);
        $this->display('blog/tags.php');
    }

    /**
     * 归档。
     */
    public function getArchive(): void
    {
        $this->assign([
            'groups' => $this->posts->archive(),
            'totalPosts' => $this->posts->findCount(['status' => 1]),
        ]);
        $this->display('blog/archive.php');
    }

    /**
     * @return string[]
     */
    private function splitTags(string $tags): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $tags)), static function ($t) {
            return $t !== '';
        }));
    }
}
