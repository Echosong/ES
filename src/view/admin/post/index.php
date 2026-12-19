<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>文章管理 · ES Blog 后台</title>
    <link rel="stylesheet" href="<?= asset('css/blog.css') ?>">
</head>
<body>
<header class="nav admin-nav">
    <div class="nav-inner">
        <a class="brand" href="<?= Helper::url('dashboard', 'index') ?>">ES Blog 后台</a>
        <nav class="nav-links">
            <a href="<?= Helper::url('dashboard', 'index') ?>">仪表盘</a>
            <a class="active" href="<?= Helper::url('post', 'index') ?>">文章管理</a>
            <a href="<?= Helper::url('blog', 'index', [], 'web') ?>" target="_blank">查看前台</a>
        </nav>
        <div class="nav-search">
            <span style="font-size:13px;color:var(--text-soft)">你好，<?= e($adminName) ?></span>
            <a class="btn" href="<?= Helper::url('login', 'logout') ?>">退出</a>
        </div>
    </div>
</header>

<div class="admin-wrap">
    <div class="toolbar">
        <h1>文章管理</h1>
        <div style="display:flex;gap:10px;align-items:center;">
            <form method="get" action="<?= Helper::url('post', 'index') ?>">
                <input type="text" name="keyword" placeholder="搜索标题/标签" value="<?= e($keyword) ?>">
                <button class="btn" type="submit">搜索</button>
            </form>
            <a class="btn btn-primary" href="<?= Helper::url('post', 'create') ?>">+ 新建文章</a>
        </div>
    </div>

    <?php if (empty($items)): ?>
        <div class="empty">没有文章，<a href="<?= Helper::url('post', 'create') ?>">写第一篇</a>。</div>
    <?php else: ?>
        <table class="table">
            <thead>
            <tr>
                <th>ID</th>
                <th>标题</th>
                <th>标签</th>
                <th>状态</th>
                <th>阅读</th>
                <th>创建时间</th>
                <th>操作</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $post): ?>
                <tr>
                    <td><?= (int)$post['id'] ?></td>
                    <td>
                        <?php if ((int)$post['is_top'] === 1): ?><span class="badge badge-blue">置顶</span> <?php endif; ?>
                        <?= e($post['title']) ?>
                    </td>
                    <td><?= e($post['tags']) ?></td>
                    <td><?= (int)$post['status'] === 1 ? '<span class="badge badge-green">已发布</span>' : '<span class="badge badge-gray">草稿</span>' ?></td>
                    <td><?= (int)$post['views'] ?></td>
                    <td><?= e(substr((string)$post['created_at'], 0, 16)) ?></td>
                    <td class="actions">
                        <a href="<?= Helper::url('post', 'edit', ['id' => $post['id']]) ?>">编辑</a>
                        <form method="post" action="<?= Helper::url('post', 'delete') ?>" onsubmit="return confirm('确定删除这篇文章吗？')">
                            <input type="hidden" name="id" value="<?= (int)$post['id'] ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-danger">删除</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($pager['total_page'] > 1): ?>
            <nav class="pager">
                <?php
                $link = static function (int $p) use ($keyword): string {
                    $qs = ['page' => $p];
                    if ($keyword !== '') $qs['keyword'] = $keyword;
                    return Helper::url('post', 'index') . '?' . http_build_query($qs);
                };
                ?>
                <?php if ($pager['current_page'] > 1): ?><a href="<?= e($link($pager['current_page'] - 1)) ?>">上一页</a><?php endif; ?>
                <?php foreach ($pager['all_pages'] as $p): ?>
                    <?php if ($p === $pager['current_page']): ?><span class="current"><?= (int)$p ?></span><?php else: ?><a href="<?= e($link((int)$p)) ?>"><?= (int)$p ?></a><?php endif; ?>
                <?php endforeach; ?>
                <?php if ($pager['current_page'] < $pager['total_page']): ?><a href="<?= e($link($pager['current_page'] + 1)) ?>">下一页</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
</body>
</html>
