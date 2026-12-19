<?php

/**
 * 文章模型。
 */
class Post extends Model
{
    public function __construct()
    {
        parent::__construct('post');
        $this->fields = ['title', 'content', 'author', 'status', 'created_at', 'updated_at'];
    }

    /**
     * 前台列表：只取已发布，分页。
     *
     * @return array{items:array<int,array<string,mixed>>,pager:array<string,mixed>}
     */
    public function publishedList(int $page = 1, int $size = 10): array
    {
        $items = $this->findAll(['status' => 1], 'created_at desc, id desc', '*', [$page, $size, 5]);
        return ['items' => $items, 'pager' => $this->page];
    }

    public function findPublished(int $id)
    {
        return $this->find(['id' => $id, 'status' => 1]);
    }
}
