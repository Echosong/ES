<?php

/**
 * 后台文章管理（CRUD）。
 */
require_once APP_DIR . '/src/db.php';

class PostController extends BaseController
{
    private Post $posts;

    public function init()
    {
        db_bootstrap();
        parent::init();
        $this->posts = new Post();
    }

    public function getIndex(): void
    {
        $page = max(1, (int)Helper::request('page', 1));
        $items = $this->posts->findAll([], 'id desc', '*', [$page, 15, 5]);
        $this->assign(['items' => $items, 'pager' => $this->posts->page, 'adminName' => $this->adminUser()['username']]);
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
            $this->assign(['post' => null, 'error' => $data]);
            $this->display('post/form.php');
            return;
        }
        $now = date('Y-m-d H:i:s');
        $data['author'] = $this->adminUser()['username'];
        $data['created_at'] = $now;
        $data['updated_at'] = $now;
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
            $this->assign([
                'post' => array_merge($post, [
                    'title' => (string)Helper::request('title', ''),
                    'content' => (string)Helper::request('content', ''),
                    'status' => (int)Helper::request('status', 1),
                ]),
                'error' => $data,
            ]);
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
     * 校验表单，成功返回数据数组，失败返回错误消息。
     *
     * @return array<string,mixed>|string
     */
    private function validate()
    {
        $title = trim((string)Helper::request('title', ''));
        $content = trim((string)Helper::request('content', ''));
        $status = (int)Helper::request('status', 1) === 1 ? 1 : 0;
        if ($title === '') {
            return '标题不能为空';
        }
        if (mb_strlen($title) > 200) {
            return '标题不能超过 200 字';
        }
        if ($content === '') {
            return '内容不能为空';
        }
        return ['title' => $title, 'content' => $content, 'status' => $status];
    }
}
