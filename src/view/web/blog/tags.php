<header class="nav">
    <div class="nav-inner">
        <a class="brand" href="<?= Helper::url('blog', 'index') ?>">ES Blog</a>
        <nav class="nav-links">
            <a href="<?= Helper::url('blog', 'index') ?>">首页</a>
            <a href="<?= Helper::url('blog', 'archive') ?>">归档</a>
            <a class="active" href="<?= Helper::url('blog', 'tags') ?>">标签</a>
        </nav>
        <div class="nav-search">
            <button class="icon-btn" type="button" onclick="toggleTheme()" title="切换主题">◐</button>
            <a class="icon-btn" href="<?= Helper::url('login', 'index', [], 'admin') ?>" title="后台">⚙</a>
        </div>
    </div>
</header>

<div class="wrap">
    <h1 style="font-size:22px;margin:0 0 16px;">全部标签</h1>
    <?php if (empty($tags)): ?>
        <div class="empty">还没有标签，去后台给文章打上标签吧。</div>
    <?php else: ?>
        <div class="tag-cloud">
            <?php foreach ($tags as $t): ?>
                <a class="tag-item" href="<?= Helper::url('blog', 'index', ['tag' => $t['name']]) ?>">
                    # <?= e($t['name']) ?> <b><?= (int)$t['count'] ?></b>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<footer class="footer">© <?= date('Y') ?> ES Blog · Powered by ES Framework</footer>
