<header class="nav">
    <div class="nav-inner">
        <a class="brand" href="<?= Helper::url('blog', 'index') ?>">ES Blog</a>
        <nav class="nav-links">
            <a href="<?= Helper::url('blog', 'index') ?>">首页</a>
            <a href="<?= Helper::url('blog', 'archive') ?>">归档</a>
            <a href="<?= Helper::url('blog', 'tags') ?>">标签</a>
        </nav>
        <form class="nav-search" method="get" action="<?= Helper::url('blog', 'index') ?>">
            <input type="text" name="keyword" placeholder="搜索文章...">
            <button class="icon-btn" type="submit" title="搜索">⌕</button>
            <button class="icon-btn" type="button" onclick="toggleTheme()" title="切换主题">◐</button>
            <a class="icon-btn" href="<?= Helper::url('login', 'index', [], 'admin') ?>" title="后台">⚙</a>
        </form>
    </div>
</header>

<div class="wrap">
    <div class="layout">
        <main>
            <article class="article" id="top">
                <h1><?= e($post['title']) ?></h1>
                <div class="post-meta">
                    <span>✎ <?= e($post['author']) ?></span>
                    <span>◷ <?= e($post['created_at']) ?></span>
                    <span>👁 <?= (int)$post['views'] ?></span>
                </div>
                <div class="article-content" id="article-content">
                    <?= nl2br(e($post['content'])) ?>
                </div>
                <div class="post-tags" style="margin-top:18px;">
                    <?php foreach ($postTags as $t): ?>
                        <a class="tag-chip" href="<?= Helper::url('blog', 'index', ['tag' => $t]) ?>"># <?= e($t) ?></a>
                    <?php endforeach; ?>
                </div>
            </article>

            <div class="neighbors">
                <?php if (!empty($prevPost)): ?>
                    <a class="neighbor" href="<?= Helper::url('blog', 'detail', ['id' => $prevPost['id']]) ?>">
                        <span>← 上一篇</span><strong><?= e($prevPost['title']) ?></strong>
                    </a>
                <?php else: ?>
                    <div class="neighbor empty"><span>← 上一篇</span><strong>没有了</strong></div>
                <?php endif; ?>
                <?php if (!empty($nextPost)): ?>
                    <a class="neighbor" href="<?= Helper::url('blog', 'detail', ['id' => $nextPost['id']]) ?>" style="text-align:right">
                        <span>下一篇 →</span><strong><?= e($nextPost['title']) ?></strong>
                    </a>
                <?php else: ?>
                    <div class="neighbor empty" style="text-align:right"><span>下一篇 →</span><strong>没有了</strong></div>
                <?php endif; ?>
            </div>

            <section class="comments" id="comments">
                <h2 style="font-size:18px;margin:0 0 12px;">评论（<?= count($comments) ?>）</h2>
                <?php if ($commentSaved): ?>
                    <div class="notice-ok">评论已发布！</div>
                <?php endif; ?>
                <?php if (empty($comments)): ?>
                    <p style="color:var(--text-mute);font-size:14px;">还没有评论，来抢沙发吧。</p>
                <?php else: ?>
                    <?php foreach ($comments as $c): ?>
                        <div class="comment-item">
                            <div class="comment-avatar"><?= e(mb_substr($c['author'], 0, 1)) ?></div>
                            <div class="comment-body">
                                <div class="c-head">
                                    <span class="c-name"><?= e($c['author']) ?></span>
                                    <span class="c-time"><?= e($c['created_at']) ?></span>
                                </div>
                                <p><?= nl2br(e($c['content'])) ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <form class="comment-form" method="post" action="<?= Helper::url('blog', 'comment') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="post_id" value="<?= (int)$post['id'] ?>">
                    <h3>发表评论</h3>
                    <div class="row">
                        <input type="text" name="author" placeholder="昵称（可选）" maxlength="30">
                        <input type="email" name="email" placeholder="邮箱（可选，不公开）">
                    </div>
                    <textarea name="content" placeholder="说点什么..." maxlength="500" required></textarea>
                    <button class="btn btn-primary" type="submit">提交评论</button>
                </form>
            </section>
        </main>

        <aside class="sidebar">
            <div class="side-card">
                <h3>标签云</h3>
                <div class="side-tags">
                    <?php foreach (array_slice($tags, 0, 12) as $t): ?>
                        <a class="tag-chip" href="<?= Helper::url('blog', 'index', ['tag' => $t['name']]) ?>"># <?= e($t['name']) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="side-card">
                <h3>返回</h3>
                <ul class="side-list">
                    <li><a href="<?= Helper::url('blog', 'index') ?>">← 返回文章列表</a></li>
                    <li><a href="#top">↑ 回到顶部</a></li>
                </ul>
            </div>
        </aside>
    </div>
</div>

<footer class="footer">© <?= date('Y') ?> ES Blog · Powered by ES Framework</footer>
