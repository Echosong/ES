<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>仪表盘 · ES Blog 后台</title>
    <link rel="stylesheet" href="<?= asset('css/blog.css') ?>">
</head>
<body>
<header class="nav admin-nav">
    <div class="nav-inner">
        <a class="brand" href="<?= Helper::url('dashboard', 'index') ?>">ES Blog 后台</a>
        <nav class="nav-links">
            <a class="active" href="<?= Helper::url('dashboard', 'index') ?>">仪表盘</a>
            <a href="<?= Helper::url('post', 'index') ?>">文章管理</a>
            <a href="<?= Helper::url('blog', 'index', [], 'web') ?>" target="_blank">查看前台</a>
        </nav>
        <div class="nav-search">
            <span style="font-size:13px;color:var(--text-soft)">你好，<?= e($adminName) ?></span>
            <a class="btn" href="<?= Helper::url('login', 'logout') ?>">退出</a>
        </div>
    </div>
</header>

<div class="admin-wrap">
    <h1 style="font-size:22px;margin:0 0 18px;">仪表盘</h1>
    <div class="stat-grid">
        <div class="stat-card"><b><?= (int)$stats['posts'] ?></b><span>文章总数</span></div>
        <div class="stat-card"><b><?= (int)$stats['published'] ?></b><span>已发布</span></div>
        <div class="stat-card"><b><?= (int)$stats['drafts'] ?></b><span>草稿</span></div>
        <div class="stat-card"><b><?= (int)$stats['comments'] ?></b><span>评论总数</span></div>
        <div class="stat-card"><b><?= (int)$stats['tags'] ?></b><span>标签数</span></div>
        <div class="stat-card"><b><?= (int)$stats['views'] ?></b><span>总阅读</span></div>
    </div>

    <div class="toolbar">
        <h1 style="font-size:17px">最近文章</h1>
        <a class="btn btn-primary" href="<?= Helper::url('post', 'create') ?>">+ 写文章</a>
    </div>
    <?php if (empty($recentPosts)): ?>
        <div class="empty">还没有文章。</div>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>标题</th><th>状态</th><th>阅读</th><th>发布时间</th><th>操作</th></tr></thead>
            <tbody>
            <?php foreach ($recentPosts as $p): ?>
                <tr>
                    <td><?php if ((int)$p['is_top'] === 1): ?><span class="badge badge-blue">置顶</span> <?php endif; ?><?= e($p['title']) ?></td>
                    <td><?= (int)$p['status'] === 1 ? '<span class="badge badge-green">已发布</span>' : '<span class="badge badge-gray">草稿</span>' ?></td>
                    <td><?= (int)$p['views'] ?></td>
                    <td><?= e(substr((string)$p['created_at'], 0, 16)) ?></td>
                    <td class="actions"><a href="<?= Helper::url('post', 'edit', ['id' => $p['id']]) ?>">编辑</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <div class="toolbar" style="margin-top:28px;">
        <h1 style="font-size:17px">最近评论</h1>
    </div>
    <?php if (empty($recentComments)): ?>
        <div class="empty">还没有评论。</div>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>作者</th><th>内容</th><th>时间</th></tr></thead>
            <tbody>
            <?php foreach ($recentComments as $c): ?>
                <tr>
                    <td><?= e($c['author']) ?></td>
                    <td><?= e(mb_substr($c['content'], 0, 60)) ?></td>
                    <td><?= e($c['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
</body>
</html>
