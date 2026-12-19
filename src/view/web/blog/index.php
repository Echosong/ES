<header class="site-header">
    <div class="container">
        <a class="logo" href="<?= Helper::url('blog', 'index') ?>">ES Blog</a>
        <nav>
            <a href="<?= Helper::url('blog', 'index') ?>">首页</a>
            <a href="<?= Helper::url('admin', 'login') ?>">登录</a>
        </nav>
    </div>
</header>

<main class="container">
    <h1>文章列表</h1>

    <?php if (empty($posts)): ?>
        <p class="empty">还没有文章。</p>
    <?php else: ?>
        <?php foreach ($posts as $post): ?>
            <article class="post-card">
                <h2>
                    <a href="<?= Helper::url('blog', 'detail', ['id' => $post['id']]) ?>">
                        <?= e($post['title']) ?>
                    </a>
                </h2>
                <div class="meta">
                    <span><?= e($post['author']) ?></span>
                    <time><?= e($post['created_at']) ?></time>
                </div>
                <p class="excerpt"><?= e(mb_substr($post['content'], 0, 120)) ?></p>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if (!empty($pager['all_pages']) && $pager['total_page'] > 1): ?>
        <nav class="pager">
            <?php if ($pager['current_page'] > 1): ?>
                <a href="<?= Helper::url('blog', 'index', ['page' => $pager['current_page'] - 1]) ?>">上一页</a>
            <?php endif; ?>
            <span><?= (int)$pager['current_page'] ?> / <?= (int)$pager['total_page'] ?></span>
            <?php if ($pager['current_page'] < $pager['total_page']): ?>
                <a href="<?= Helper::url('blog', 'index', ['page' => $pager['current_page'] + 1]) ?>">下一页</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</main>
