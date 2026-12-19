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
    <article class="post-detail">
        <h1><?= e($post['title']) ?></h1>
        <div class="meta">
            <span><?= e($post['author']) ?></span>
            <time><?= e($post['created_at']) ?></time>
        </div>
        <div class="content"><?= nl2br(e($post['content'])) ?></div>
    </article>
    <p><a href="<?= Helper::url('blog', 'index') ?>">← 返回列表</a></p>
</main>
