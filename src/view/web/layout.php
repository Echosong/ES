<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="ES Blog - 用 ES 框架构建的现代博客">
    <title>ES Blog</title>
    <link rel="stylesheet" href="<?= asset('css/blog.css') ?>">
    <script>
        (function () {
            var t = localStorage.getItem('es-theme');
            if (t) document.documentElement.setAttribute('data-theme', t);
        })();
    </script>
</head>
<body>
<?php include $__render_body ?>
<script>
    function toggleTheme() {
        var cur = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', cur);
        localStorage.setItem('es-theme', cur);
    }
</script>
</body>
</html>
