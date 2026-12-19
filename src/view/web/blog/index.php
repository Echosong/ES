<header class="nav">
    <div class="nav-inner">
        <a class="brand" href="<?= Helper::url('blog', 'index') ?>">ES Blog</a>
        <nav class="nav-links">
            <a class="active" href="<?= Helper::url('blog', 'index') ?>">首页</a>
            <a href="<?= Helper::url('blog', 'archive') ?>">归档</a>
            <a href="<?= Helper::url('blog', 'tags') ?>">标签</a>
        </nav>
        <form class="nav-search" method="get" action="<?= Helper::url('blog', 'index') ?>">
            <input type="text" name="keyword" placeholder="搜索文章..." value="<?= e($keyword) ?>">
            <button class="icon-btn" type="submit" title="搜索">⌕</button>
            <button class="icon-btn" type="button" onclick="toggleTheme()" title="切换主题">◐</button>
            <a class="icon-btn" href="<?= Helper::url('login', 'index', [], 'admin') ?>" title="后台">⚙</a>
        </form>
    </div>
</header>

<section class="hero">
    <div class="hero-inner">
        <h1>写点有意思的东西</h1>
        <p>一个基于 ES 框架构建的现代博客系统，支持标签、归档、搜索、评论与深色模式。</p>
        <div class="hero-stats">
            <div><b><?= (int)$totalPosts ?></b><span>篇文章</span></div>
            <div><b><?= count($tags) ?></b><span>个标签</span></div>
        </div>
    </div>
</section>

<div class="wrap">
    <div class="layout">
        <main>
            <?php if ($keyword !== ''): ?>
                <p class="post-meta" style="margin-bottom:14px;">搜索「<?= e($keyword) ?>」的结果，共 <?= (int)$pager['total_count'] ?> 篇</p>
            <?php endif; ?>
            <?php if ($currentTag !== ''): ?>
                <p class="post-meta" style="margin-bottom:14px;">标签「<?= e($currentTag) ?>」下的文章，共 <?= (int)$pager['total_count'] ?> 篇</p>
            <?php endif; ?>

            <?php if (empty($posts)): ?>
                <div class="empty">没有找到相关文章。</div>
            <?php else: ?>
                <?php foreach ($posts as $post): ?>
                    <article class="post-card">
                        <?php if (!empty($post['cover'])): ?>
                            <img class="card-cover" src="<?= e($post['cover']) ?>" alt="<?= e($post['title']) ?>" loading="lazy">
                        <?php endif; ?>
                        <h2>
                            <?php if ((int)$post['is_top'] === 1): ?><span class="badge-top">置顶</span><?php endif; ?>
                            <a href="<?= Helper::url('blog', 'detail', ['id' => $post['id']]) ?>"><?= e($post['title']) ?></a>
                        </h2>
                        <div class="post-meta">
                            <span>✎ <?= e($post['author']) ?></span>
                            <span>◷ <?= e(substr((string)$post['created_at'], 0, 10)) ?></span>
                            <span>👁 <?= (int)$post['views'] ?></span>
                        </div>
                        <p class="excerpt"><?= e($post['summary'] !== '' ? $post['summary'] : mb_substr($post['content'], 0, 120)) ?></p>
                        <div class="post-tags">
                            <?php foreach (array_filter(array_map('trim', explode(',', (string)$post['tags']))) as $t): ?>
                                <a class="tag-chip" href="<?= Helper::url('blog', 'index', ['tag' => $t]) ?>"># <?= e($t) ?></a>
                            <?php endforeach; ?>
                        </div>
                    </article>
                <?php endforeach; ?>

                <?php if ($pager['total_page'] > 1): ?>
                    <nav class="pager">
                        <?php
                        $base = Helper::url('blog', 'index');
                        $qs = [];
                        if ($keyword !== '') $qs['keyword'] = $keyword;
                        if ($currentTag !== '') $qs['tag'] = $currentTag;
                        $link = static function (int $p) use ($base, $qs): string {
                            return $base . '?' . http_build_query($qs + ['page' => $p]);
                        };
                        ?>
                        <?php if ($pager['current_page'] > 1): ?>
                            <a href="<?= e($link($pager['current_page'] - 1)) ?>">上一页</a>
                        <?php endif; ?>
                        <?php foreach ($pager['all_pages'] as $p): ?>
                            <?php if ($p === $pager['current_page']): ?>
                                <span class="current"><?= (int)$p ?></span>
                            <?php else: ?>
                                <a href="<?= e($link((int)$p)) ?>"><?= (int)$p ?></a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <?php if ($pager['current_page'] < $pager['total_page']): ?>
                            <a href="<?= e($link($pager['current_page'] + 1)) ?>">下一页</a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </main>

        <aside class="sidebar">
            <div class="side-card">
                <h3>标签云</h3>
                <div class="side-tags">
                    <?php foreach (array_slice($tags, 0, 12) as $t): ?>
                        <a class="tag-chip" href="<?= Helper::url('blog', 'index', ['tag' => $t['name']]) ?>"># <?= e($t['name']) ?> (<?= (int)$t['count'] ?>)</a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="side-card">
                <h3>快捷入口</h3>
                <ul class="side-list">
                    <li><a href="<?= Helper::url('blog', 'archive') ?>">文章归档</a></li>
                    <li><a href="<?= Helper::url('blog', 'tags') ?>">全部标签</a></li>
                    <li><a href="<?= Helper::url('login', 'index', [], 'admin') ?>">进入后台</a></li>
                </ul>
            </div>
        </aside>
    </div>
</div>

<footer class="footer">© <?= date('Y') ?> ES Blog · Powered by ES Framework</footer>
