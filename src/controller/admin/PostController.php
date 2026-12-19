<?php

/**
 * 后台文章管理（CRUD）。
 */
require_once APP_DIR . '/src/db.php';

class PostController extends BaseController
{
    private $posts;

    public function init()
    {
        db_bootstrap();
        parent::init();
        $this->posts = new Post();
    }

    public function getIndex(): void
    {
        $page = max(1, (int)Helper::request('page', 1));
        $keyword = trim((string)Helper::request('keyword', ''));
        $where = '1 = 1';
        $params = [];
        if ($keyword !== '') {
            $where = '(title LIKE :kw OR tags LIKE :kw2)';
            $like = '%' . $keyword . '%';
            $params = ['kw' => $like, 'kw2' => $like];
        }
        $count = $this->posts->query('SELECT COUNT(*) AS M_COUNTER FROM ' . $this->posts->table_name . ' WHERE ' . $where, $params);
        $pager = $this->posts->pager($page, 15, 5, (int)($count[0]['M_COUNTER'] ?? 0));
        $items = $pager['total_count'] > 0
            ? $this->posts->query('SELECT * FROM ' . $this->posts->table_name . ' WHERE ' . $where
                . ' ORDER BY is_top DESC, id DESC LIMIT ' . (int)$pager['offset'] . ',' . (int)$pager['limit'], $params)
            : [];
        $this->assign([
            'items' => $items ?: [],
            'pager' => $pager,
            'keyword' => $keyword,
            'adminName' => $this->adminUser()['username'],
        ]);
        $this->display('post/index.php');
    }

    public function getCreate(): void
    {
        $this->assign(['post' => null, 'error' => '']);
        $this->display('post/form.php');
    }

    public function postCreate(): void
    {
        $data = $this->validate();
        if (is_string($data)) {
            $this->assign(['post' => $this->postedFormData(), 'error' => $data]);
            $this->display('post/form.php');
            return;
        }
        $now = date('Y-m-d H:i:s');
        $data['author'] = $this->adminUser()['username'];
        $data['created_at'] = $now;
        $data['updated_at'] = $now;
        $data['views'] = 0;
        $this->posts->create($data);
        Response::redirect(Helper::url('post', 'index'));
    }

    public function getEdit(): void
    {
        $id = (int)Helper::request('id', 0);
        $post = $this->posts->find(['id' => $id]);
        if (!$post) {
            Response::error(404, '文章不存在');
        }
        $this->assign(['post' => $post, 'error' => '']);
        $this->display('post/form.php');
    }

    public function postEdit(): void
    {
        $id = (int)Helper::request('id', 0);
        $post = $this->posts->find(['id' => $id]);
        if (!$post) {
            Response::error(404, '文章不存在');
        }
        $data = $this->validate();
        if (is_string($data)) {
            $this->assign(['post' => array_merge($post, $this->postedFormData()), 'error' => $data]);
            $this->display('post/form.php');
            return;
        }
        $data['updated_at'] = date('Y-m-d H:i:s');
        $this->posts->update(['id' => $id], $data);
        Response::redirect(Helper::url('post', 'index'));
    }

    public function postDelete(): void
    {
        $id = (int)Helper::request('id', 0);
        $this->posts->delete(['id' => $id]);
        Response::redirect(Helper::url('post', 'index'));
    }

    /**
     * 回填表单数据。
     */
    private function postedFormData(): array
    {
        return [
            'title' => (string)Helper::request('title', ''),
            'summary' => (string)Helper::request('summary', ''),
            'content' => (string)Helper::request('content', ''),
            'cover' => (string)Helper::request('cover', ''),
            'tags' => (string)Helper::request('tags', ''),
            'status' => (int)Helper::request('status', 1),
            'is_top' => (int)Helper::request('is_top', 0),
        ];
    }

    /**
     * 校验表单，成功返回数据数组，失败返回错误消息。
     *
     * @return array<string,mixed>|string
     */
    private function validate()
    {
        $title = trim((string)Helper::request('title', ''));
        $content = trim((string)Helper::request('content', ''));
        if ($title === '') {
            return '标题不能为空';
        }
        if (mb_strlen($title) > 200) {
            return '标题不能超过 200 字';
        }
        if ($content === '') {
            return '内容不能为空';
        }
        $tags = trim((string)Helper::request('tags', ''));
        $tags = implode(',', array_values(array_unique(array_filter(array_map(
            static function ($t) {
                return preg_replace('/[\s,，]+/u', '', trim($t));
            },
            preg_split('/[,，]/u', $tags) ?: []
        )))));
        return [
            'title' => $title,
            'summary' => trim((string)Helper::request('summary', '')),
            'content' => $content,
            'cover' => trim((string)Helper::request('cover', '')),
            'tags' => $tags,
            'status' => (int)Helper::request('status', 1) === 1 ? 1 : 0,
            'is_top' => (int)Helper::request('is_top', 0) === 1 ? 1 : 0,
        ];
    }
}
