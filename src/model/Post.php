<?php

/**
 * 文章模型。
 */
class Post extends Model
{
    public function __construct()
    {
        parent::__construct('post');
        $this->fields = [
            'title', 'slug', 'summary', 'content', 'cover', 'tags',
            'author', 'status', 'is_top', 'views', 'created_at', 'updated_at',
        ];
    }

    /**
     * 前台列表：已发布，置顶优先 + 时间倒序，分页。
     *
     * @return array{items:array<int,array<string,mixed>>,pager:array<string,mixed>}
     */
    public function publishedList(int $page = 1, int $size = 10, string $keyword = '', string $tag = ''): array
    {
        $where = 'status = 1';
        $params = [];
        if ($keyword !== '') {
            $where .= ' AND (title LIKE :kw OR summary LIKE :kw2 OR content LIKE :kw3)';
            $like = '%' . $keyword . '%';
            $params['kw'] = $like;
            $params['kw2'] = $like;
            $params['kw3'] = $like;
        }
        if ($tag !== '') {
            $where .= ' AND (tags = :tag0 OR tags LIKE :tag1 OR tags LIKE :tag2 OR tags LIKE :tag3)';
            $params['tag0'] = $tag;
            $params['tag1'] = $tag . ',%';
            $params['tag2'] = '%,' . $tag . ',%';
            $params['tag3'] = '%,' . $tag;
        }
        $count = $this->query('SELECT COUNT(*) AS M_COUNTER FROM ' . $this->table_name . ' WHERE ' . $where, $params);
        $pager = $this->pager($page, $size, 5, (int)($count[0]['M_COUNTER'] ?? 0));
        if ($pager['total_count'] === 0) {
            return ['items' => [], 'pager' => $pager];
        }
        $sql = 'SELECT * FROM ' . $this->table_name . ' WHERE ' . $where
            . ' ORDER BY is_top DESC, created_at DESC, id DESC'
            . ' LIMIT ' . (int)$pager['offset'] . ',' . (int)$pager['limit'];
        $items = $this->query($sql, $params) ?: [];
        return ['items' => $items, 'pager' => $pager];
    }

    public function findPublished(int $id)
    {
        return $this->find(['id' => $id, 'status' => 1]);
    }

    public function increaseViews(int $id): void
    {
        $this->update(['id' => $id], ['+views' => 1]);
    }

    /**
     * 全部已发布文章的标签统计。
     *
     * @return array<int,array{name:string,count:int}>
     */
    public function tagStats(): array
    {
        $rows = $this->query('SELECT tags FROM ' . $this->table_name . ' WHERE status = 1 AND tags <> \'\'') ?: [];
        $counter = [];
        foreach ($rows as $row) {
            foreach (explode(',', (string)$row['tags']) as $t) {
                $t = trim($t);
                if ($t !== '') {
                    $counter[$t] = ($counter[$t] ?? 0) + 1;
                }
            }
        }
        arsort($counter);
        $result = [];
        foreach ($counter as $name => $count) {
            $result[] = ['name' => $name, 'count' => $count];
        }
        return $result;
    }

    /**
     * 归档：按年月分组。
     *
     * @return array<string,array<int,array<string,mixed>>>
     */
    public function archive(): array
    {
        $rows = $this->query(
            'SELECT id, title, tags, created_at FROM ' . $this->table_name
            . ' WHERE status = 1 ORDER BY created_at DESC, id DESC'
        ) ?: [];
        $groups = [];
        foreach ($rows as $row) {
            $month = substr((string)$row['created_at'], 0, 7);
            $groups[$month][] = $row;
        }
        return $groups;
    }

    public function prevNext(int $id, string $createdAt): array
    {
        $prev = $this->query(
            'SELECT id, title FROM ' . $this->table_name
            . ' WHERE status = 1 AND (created_at < :c OR (created_at = :c2 AND id < :i))'
            . ' ORDER BY created_at DESC, id DESC LIMIT 1',
            [':c' => $createdAt, ':c2' => $createdAt, ':i' => $id]
        ) ?: [];
        $next = $this->query(
            'SELECT id, title FROM ' . $this->table_name
            . ' WHERE status = 1 AND (created_at > :c OR (created_at = :c2 AND id > :i))'
            . ' ORDER BY created_at ASC, id ASC LIMIT 1',
            [':c' => $createdAt, ':c2' => $createdAt, ':i' => $id]
        ) ?: [];
        return ['prev' => $prev[0] ?? null, 'next' => $next[0] ?? null];
    }
}
