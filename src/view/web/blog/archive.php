<header class="nav">
    <div class="nav-inner">
        <a class="brand" href="<?= Helper::url('blog', 'index') ?>">ES Blog</a>
        <nav class="nav-links">
            <a href="<?= Helper::url('blog', 'index') ?>">首页</a>
            <a class="active" href="<?= Helper::url('blog', 'archive') ?>">归档</a>
            <a href="<?= Helper::url('blog', 'tags') ?>">标签</a>
        </nav>
        <div class="nav-search">
            <button class="icon-btn" type="button" onclick="toggleTheme()" title="切换主题">◐</button>
            <a class="icon-btn" href="<?= Helper::url('login', 'index', [], 'admin') ?>" title="后台">⚙</a>
        </div>
    </div>
</header>

<div class="wrap">
    <h1 style="font-size:22px;margin:0 0 16px;">文章归档 <span style="font-size:13px;color:var(--text-mute);font-weight:400">共 <?= (int)$totalPosts ?> 篇</span></h1>
    <?php if (empty($groups)): ?>
        <div class="empty">还没有文章。</div>
    <?php else: ?>
        <?php foreach ($groups as $month => $posts): ?>
            <div class="archive-month">
                <h2><?= e($month) ?></h2>
                <ul class="archive-list">
                    <?php foreach ($posts as $p): ?>
                        <li>
                            <span class="date"><?= e(substr((string)$p['created_at'], 8, 2)) ?></span>
                            <a href="<?= Helper::url('blog', 'detail', ['id' => $p['id']]) ?>"><?= e($p['title']) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<footer class="footer">© <?= date('Y') ?> ES Blog · Powered by ES Framework</footer>
