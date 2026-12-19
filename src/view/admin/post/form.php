<?php $isEdit = !empty($post); ?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $isEdit ? '编辑文章' : '新建文章' ?> · ES Blog 后台</title>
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
            <a class="btn" href="<?= Helper::url('login', 'logout') ?>">退出</a>
        </div>
    </div>
</header>

<div class="admin-wrap narrow" style="max-width:860px;">
    <h1 style="font-size:20px;margin:0 0 16px;"><?= $isEdit ? '编辑文章' : '新建文章' ?></h1>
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
            <input type="text" name="title" maxlength="200" required value="<?= e($post['title'] ?? '') ?>">
        </label>

        <label>摘要（可选，列表页展示）
            <textarea name="summary" rows="2" maxlength="300"><?= e($post['summary'] ?? '') ?></textarea>
        </label>

        <label>内容
            <textarea name="content" rows="16" required><?= e($post['content'] ?? '') ?></textarea>
        </label>

        <div class="form-row">
            <label>标签（逗号分隔）
                <input type="text" name="tags" placeholder="PHP, 框架" value="<?= e($post['tags'] ?? '') ?>">
            </label>
            <label>封面图 URL（可选）
                <input type="text" name="cover" placeholder="https://..." value="<?= e($post['cover'] ?? '') ?>">
            </label>
            <label>状态
                <select name="status">
                    <option value="1" <?= ((int)($post['status'] ?? 1) === 1) ? 'selected' : '' ?>>发布</option>
                    <option value="0" <?= ((int)($post['status'] ?? 1) === 0) ? 'selected' : '' ?>>草稿</option>
                </select>
            </label>
        </div>

        <label style="flex-direction:row;align-items:center;gap:8px;">
            <input type="checkbox" name="is_top" value="1" style="width:auto" <?= ((int)($post['is_top'] ?? 0) === 1) ? 'checked' : '' ?>>
            置顶这篇文章
        </label>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">保存</button>
            <a class="btn" href="<?= Helper::url('post', 'index') ?>">取消</a>
        </div>
    </form>
</div>
</body>
</html>
