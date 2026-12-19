<?php $isEdit = !empty($post); ?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $isEdit ? '编辑文章' : '新建文章' ?> · ES Blog</title>
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body class="admin-page">
<header class="site-header">
    <div class="container">
        <a class="logo" href="<?= Helper::url('post', 'index') ?>">ES Blog 后台</a>
        <nav>
            <a href="<?= Helper::url('post', 'index') ?>">文章管理</a>
            <a href="<?= Helper::url('login', 'logout') ?>">退出</a>
        </nav>
    </div>
</header>

<main class="container narrow">
    <h1><?= $isEdit ? '编辑文章' : '新建文章' ?></h1>
    <?php if (!empty($error)): ?>
        <p class="error"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="post" class="form-card"
          action="<?= $isEdit ? Helper::url('post', 'edit', ['id' => $post['id']]) : Helper::url('post', 'create') ?>">
        <?= csrf_field() ?>
        <?php if ($isEdit): ?>
            <input type="hidden" name="id" value="<?= (int)$post['id'] ?>">
        <?php endif; ?>

        <label>标题
            <input type="text" name="title" maxlength="200" required
                   value="<?= e($post['title'] ?? '') ?>">
        </label>

        <label>内容
            <textarea name="content" rows="14" required><?= e($post['content'] ?? '') ?></textarea>
        </label>

        <label>状态
            <select name="status">
                <option value="1" <?= ((int)($post['status'] ?? 1) === 1) ? 'selected' : '' ?>>发布</option>
                <option value="0" <?= ((int)($post['status'] ?? 1) === 0) ? 'selected' : '' ?>>草稿</option>
            </select>
        </label>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">保存</button>
            <a class="btn" href="<?= Helper::url('post', 'index') ?>">取消</a>
        </div>
    </form>
</main>
</body>
</html>
