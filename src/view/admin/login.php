<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>登录 · ES Blog 后台</title>
    <link rel="stylesheet" href="<?= asset('css/blog.css') ?>">
</head>
<body class="login-page">
    <div class="login-box">
        <h1>ES Blog 后台</h1>
        <div class="sub">用管理员账号登录，管理文章与评论。</div>
        <?php if (!empty($error)): ?>
            <p class="error"><?= e($error) ?></p>
        <?php endif; ?>
        <form method="post" action="<?= Helper::url('login', 'index') ?>">
            <label>用户名
                <input type="text" name="username" value="<?= old('username', 'admin') ?>" required autofocus>
            </label>
            <label>密码
                <input type="password" name="password" value="" required>
            </label>
            <button type="submit" class="btn btn-primary">登录</button>
        </form>
        <p class="hint">默认账号：admin / admin123</p>
        <p style="margin:8px 0 0;"><a href="<?= Helper::url('blog', 'index') ?>">← 返回博客首页</a></p>
    </div>
</body>
</html>
