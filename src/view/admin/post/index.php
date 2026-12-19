<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>文章管理 · ES Blog</title>
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body class="admin-page">
<header class="site-header">
    <div class="container">
        <a class="logo" href="<?= Helper::url('post', 'index') ?>">ES Blog 后台</a>
        <nav>
            <span>你好，<?= e($adminName) ?></span>
            <a href="<?= Helper::url('post', 'create') ?>">写文章</a>
            <a href="<?= Helper::url('blog', 'index', [], 'web') ?>" target="_blank">查看前台</a>
            <a href="<?= Helper::url('login', 'logout') ?>">退出</a>
        </nav>
    </div>
</header>

<main class="container">
    <div class="toolbar">
        <h1>文章管理</h1>
        <a class="btn btn-primary" href="<?= Helper::url('post', 'create') ?>">+ 新建文章</a>
    </div>

    <?php if (empty($items)): ?>
        <p class="empty">暂时没有文章，<a href="<?= Helper::url('post', 'create') ?>">写第一篇</a>。</p>
    <?php else: ?>
        <table class="table">
            <thead>
            <tr>
                <th>ID</th>
                <th>标题</th>
                <th>作者</th>
                <th>状态</th>
                <th>创建时间</th>
                <th>操作</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $post): ?>
                <tr>
                    <td><?= (int)$post['id'] ?></td>
                    <td><?= e($post['title']) ?></td>
                    <td><?= e($post['author']) ?></td>
                    <td>
                        <?php if ((int)$post['status'] === 1): ?>
                            <span class="tag tag-green">已发布</span>
                        <?php else: ?>
                            <span class="tag tag-gray">草稿</span>
                        <?php endif; ?>
                    </td>
                    <td><?= e($post['created_at']) ?></td>
                    <td class="actions">
                        <a href="<?= Helper::url('post', 'edit', ['id' => $post['id']]) ?>">编辑</a>
                        <form method="post" action="<?= Helper::url('post', 'delete') ?>"
                              onsubmit="return confirm('确定删除这篇文章吗？')">
                            <input type="hidden" name="id" value="<?= (int)$post['id'] ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="link-danger">删除</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <?php if (!empty($pager['all_pages']) && $pager['total_page'] > 1): ?>
            <nav class="pager">
                <?php if ($pager['current_page'] > 1): ?>
                    <a href="<?= Helper::url('post', 'index', ['page' => $pager['current_page'] - 1]) ?>">上一页</a>
                <?php endif; ?>
                <span><?= (int)$pager['current_page'] ?> / <?= (int)$pager['total_page'] ?></span>
                <?php if ($pager['current_page'] < $pager['total_page']): ?>
                    <a href="<?= Helper::url('post', 'index', ['page' => $pager['current_page'] + 1]) ?>">下一页</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</main>
</body>
</html>
