# ES · 极简 PHP 框架

> **零依赖、单入口、下载即跑**的 PHP MVC 框架（PHP 7.3+）。没有 Composer、没有构建、没有魔法 —— 克隆下来放进目录就能跑。
> 适合：想看懂「一个 Web 框架到底做了什么」的人、内部工具与轻量 Web 服务、教学演示，以及当作小型生产项目的起点。

[![Stars](https://img.shields.io/github/stars/Echosong/ES?style=flat-square&color=e3b341)](https://github.com/Echosong/ES/stargazers)
[![Forks](https://img.shields.io/github/forks/Echosong/ES?style=flat-square)](https://github.com/Echosong/ES/network/members)
[![License](https://img.shields.io/badge/license-MIT-blue?style=flat-square)](LICENSE)
[![PHP](https://img.shields.io/badge/PHP-7.3%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net)
[![Code Size](https://img.shields.io/badge/core-~1300%20lines-brightgreen?style=flat-square)]()

<!-- 建议补一张前台/后台截图，放在 res/ 或 doc/ 下，然后替换下面这行 -->

## 为什么会有 ES

接触 PHP 近二十年，我用过 `laravel`、`yii`、`thinkphp`，也用过 `asp.net mvc`、`django`、`web.py`、`beego`。每个框架都很好，但在**小项目、内部工具、教学演示**这些场景里，它们都太重了。

2015 年给同事分享 MVC 核心思想时我想：**如果把框架里真正必需的部分抽出来，会有多少行？** 于是有了 ES —— 最初是五个核心文件、不到 400 行，把路由、控制器、模型、视图四件事说清楚。后续为生产可用补齐了响应层、日志、安全校验与事务处理，现在的核心约 1300 行，仍然保持零依赖与足够透明。

## 特性

- 🪶 **精简**：核心 11 个文件约 1300 有效行，零外部依赖
- 🚫 **零依赖**：不需要 Composer，不需要 PSR 自动加载器（自带极简 autoload）
- 🧭 **灵活路由**：`index.php/module/controller/action/param` 形式的 pathinfo 路由，支持 Apache / Nginx / 子目录部署；动作自动映射 `getXxx()` / `postXxx()`，并回落 `actionXxx()`
- 🖥 **可跑 CLI**：同一份代码支持 `php index.php module controller action param` 形式的命令行调用（写定时任务很方便）
- 🧱 **MVC 分层**：`controller` / `model` / `view` 目录即约定
- 🔌 **插件机制**：`config.php` 里 `plugins` 数组可挂载自定义目录
- 🛡 **生产可用**：统一响应层（`Response`）、日志系统（`Logger`，按级别/天切分 + 保留轮转）、输入校验与 HTML 转义（`Security`）、CSRF 开关、PDO 异常模式 + 嵌套事务 savepoint、`_where` 多运算符条件构造、分页、防路径穿越/防 Host 头注入
- 🪵 **错误处理**：`set_error_handler` + `register_shutdown_function`，生产模式不回显 SQL/堆栈，debug 模式可定位问题
- 📦 **数据库**：`Model` 支持 MySQL 主从与 SQLite（`db.DRIVER = sqlite`，零配置可直接跑）

## 配置（`src/config.php`）

| 配置项 | 默认 | 说明 |
|---|---|---|
| `rewrite.m` | `['web','admin','app','api']` | 模块白名单，首项为默认模块 |
| `rewrite.isRewrite` | `true` | 是否开启 rewrite（伪静态） |
| `debug` | `false` | 调试模式：为 true 时输出详细错误（生产务必 false） |
| `logPath` / `logKeepDays` | `logs` / `7` | 日志目录与保留天数 |
| `limitMax` | `1000` | 单次查询最大行数保护 |
| `baseHost` | 空 | 固定域名（防 Host 头注入），为空时回落 `HTTP_HOST` |
| `appRoot` | `/` | 应用根路径，子目录部署填 `/es` |
| `startSession` | `true` | 是否自动 `session_start()`（blog demo 登录需要） |
| `db.DRIVER` / `db.SQLITE_PATH` | `sqlite` | 数据库驱动，改回 `mysql` 即用 MySQL |
| `prefix` | `tb_` | 数据表前缀 |
| `plugins` | `['include','plugin']` | 额外自动加载目录 |

## 环境要求

- PHP **7.3+**（基于 7.3 与 8.2 双版本验证；`compat.php` 为 PHP 8 函数提供垫片，7.3 与 8.x 通用）
- Web 服务器：Apache（需 `mod_rewrite`）或 Nginx
- 可选：任意 PDO 支持的数据库（框架本身不绑定数据库）

## 安装

```bash
# 1. 克隆
git clone https://github.com/Echosong/ES.git
cd ES

# 2. 让 logs 可写
mkdir -p logs && chmod 777 logs

# 3. 用 PHP 内置服务器试跑（最快，注意不要带 index.php 作为路由脚本）
php -S 127.0.0.1:8000 -t .
# 浏览器打开 http://127.0.0.1:8000（会自动跳转到 Blog 示例首页）
```

### Apache

确保 `.htaccess` 被允许（`AllowOverride All`）：

```apache
RewriteEngine On
RewriteBase /
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php/$1 [QSA,L]
```

### Nginx

```nginx
location / {
    if (!-e $request_filename) {
        rewrite ^(.*)$ /index.php/$1 last;
    }
}
```

## 目录结构

```
├── index.php          # 唯一入口：定义 APP_DIR → 加载 src/core/es.php
├── src/
│   ├── config.php     # 全局配置（含 plugins 数组）
│   ├── core/
│   │   ├── es.php         # 启动文件：常量、配置、自动加载、路由分发
│   │   ├── compat.php     # PHP 7.x 兼容垫片（str_contains/array_is_list 等）
│   │   ├── env.php        # 配置读取（Env，支持点号路径与环境变量覆盖）
│   │   ├── security.php   # 输入校验、HTML 转义、CSRF、Host 校验
│   │   ├── logger.php     # 日志系统：按级别/天切分，轮转保留
│   │   ├── response.php   # 统一响应层（JSON / HTML / 重定向 / 错误）
│   │   ├── cli.php        # CLI 辅助（参数解析、退出码）
│   │   ├── helper.php     # 流程核心：路由解析、请求分发、错误处理
│   │   ├── functions.php  # 全局助手：e()/csrf_field()/url()/asset()/old()
│   │   ├── controller.php # 控制器基类（assign/display/json/input）
│   │   ├── model.php      # 模型基类（PDO、事务、分页、条件构造）
│   │   └── view.php       # 视图引擎（作用域隔离渲染）
│   ├── controller/    # 业务控制器（按 module 分子目录：web / admin / ...）
│   ├── model/         # 业务模型（小型业务可直接写在 controller 里）
│   ├── view/          # 视图模板（按 module 分子目录）
│   └── db.php         # SQLite 自动建表（blog 示例用）
├── data/schema.sql    # 表结构与种子数据（SQLite）
├── res/               # 静态资源（css / js）
└── logs/              # 日志（需写权限）
```

## 五分钟上手

**1）新建控制器** `src/controller/web/HomeController.php`（按模块分子目录，类名 = `<controller>Controller`）：

```php
<?php

class HomeController extends Controller
{
    public function getIndex()
    {
        $this->assign('title', 'Hello ES');
        $this->display('home/index.php');
    }

    public function getJson()
    {
        $this->json(['code' => 0, 'msg' => 'ok']);
    }
}
```

**2）新建视图** `src/view/web/home/index.php`（视图放 `src/view/{module}/` 下）：

```php
<!DOCTYPE html>
<html>
<head><title><?php echo $title; ?></title></head>
<body>
  <h1><?php echo $title; ?></h1>
  <p>当前时间：<?php echo date('Y-m-d H:i:s'); ?></p>
</body>
</html>
```

**3）访问**

| 访问方式 | URL / 命令 |
|---|---|
| Web | `http://localhost:8000/home/index` |
| CLI | `php index.php web home index` |
| 带参数 | `http://localhost:8000/home/index?id=3` |

> 路由约定：`/{module}/{controller}/{action}`，默认模块 `web` 可省略（即 `/home/index`）。动作会自动映射 `getXxx()` / `postXxx()`，找不到时回落 `actionXxx()`。模块白名单与默认值在 `src/config.php` 的 `rewrite` 中配置。

## Blog 示例（零配置，SQLite）

仓库自带一个完整的现代博客系统，默认使用 SQLite（`data/blog.sqlite`），**不需要装 MySQL**：

```bash
php -S 127.0.0.1:8000 -t .    # 不要带 index.php 作为路由脚本，否则静态资源会被转发
# 打开 http://127.0.0.1:8000/ → 自动跳转到 /blog/index
```

| 页面 | 地址 |
|---|---|
| 前台首页（列表 / 搜索 / 标签筛选） | `/blog/index` |
| 文章详情（评论 / 上一篇下一篇） | `/blog/detail?id=1` |
| 标签云 | `/blog/tags` |
| 归档 | `/blog/archive` |
| 后台登录 | `/admin/login`（默认 `admin / admin123`） |
| 后台仪表盘 | `/admin/dashboard/index` |
| 后台文章管理 | `/admin/post/index` |

特性：文章 CRUD（标签、摘要、封面、置顶、状态、阅读量）、评论、深色模式（右上角 ◐）、响应式布局。

首次访问会自动执行 `data/schema.sql` 建表；也可手动执行 `php index.php web main initdb`。切换 MySQL 时把 `src/config.php` 里 `db.DRIVER` 改回 `mysql`。

## 设计思路

| 文件 | 职责 |
|---|---|
| `es.php` | 启动：常量、载入配置、注册 autoload、错误处理、路由分发 |
| `compat.php` | PHP 7.x 兼容垫片：`str_contains` / `str_starts_with` / `str_ends_with` / `array_is_list` |
| `helper.php` | 路由解析、请求分发、输入读取（框架的心脏） |
| `env.php` | 配置读取（`Env::get('rewrite.m')`，支持环境变量覆盖 `ES_*`） |
| `security.php` | 输入校验、HTML 转义、CSRF、Host 校验 |
| `response.php` | 统一响应：JSON / HTML / 重定向 / 错误 |
| `logger.php` | 日志：按级别/天切分、轮转保留 |
| `cli.php` | CLI 参数解析与输出 |
| `controller.php` | 控制器基类：assign / display / json / input |
| `model.php` | 模型基类：PDO、主从、事务 savepoint、条件构造、分页 |
| `view.php` | 视图引擎：作用域隔离渲染 |
| `functions.php` | 全局助手：`e()` / `csrf_field()` / `url()` / `asset()` / `old()` |

**读源码的顺序建议：`index.php` → `es.php` → `helper.php`**。

## 常见问题（FAQ）

| 问题 | 解法 |
|---|---|
| 所有页面都 404 | 没开 rewrite；Apache 检查 `AllowOverride`，Nginx 检查 `location /` 的 rewrite |
| 提示 logs 不可写 | `chmod -R 777 logs`（生产环境请改成属主为 web 用户） |
| 想用 Composer 管理依赖 | ES 设计上不依赖 Composer，但 `index.php` 会在 `vendor/autoload.php` 存在时自动加载，可自行引入 |
| 支持多语言（i18n）吗 | 暂未内置（对应历史 issue #1），欢迎 PR；思路是在 `helper.php` 的 `start()` 前挂载语言包 |
| 能用于生产吗 | 可以。已内置统一响应、日志轮转、输入校验、CSRF、事务 savepoint 等生产特性；大型项目仍建议用成熟框架。**ES 的定位是"足够小、足够透明"** |
| 支持哪些数据库？ | 默认 MySQL（`mysql.master`，可选 `slave`）；SQLite 只需把配置的 `db.DRIVER` 设为 `sqlite`（`db.SQLITE_PATH` 指向文件或 `:memory:`） |
| 为什么静态资源 400？ | 用 `php -S` 启动时**不要**带 `index.php` 作为路由脚本，应使用 `php -S 127.0.0.1:8000 -t .` |
| 生产环境要改什么？ | `src/config.php` 中 `debug` 必须为 `false`；建议设置 `baseHost` 固定域名；`startSession` 按需开启 |
| 怎么启用 CSRF？ | 控制器加 `protected bool $csrf = true;`，表单里放 `<?= csrf_field() ?>` |

## 相关项目

- **[beego_blog](https://github.com/Echosong/beego_blog)** —— Go + beego 个人博客系统（566★）
- **[轻巧之光 light](https://github.com/Echosong/light)** —— Spring Boot 低代码框架
- **[DSH Desktop](https://github.com/Echosong/dsh-desktop-go)** —— DeepSeek Harness 的 Windows 桌面客户端

## License

[MIT](LICENSE) © Echosong

## 联系

- 邮箱：songfeigang@shhuayi.com
- 博客：[cnblogs.com/echosong](https://www.cnblogs.com/echosong/)

> 用 ES 讲清楚过一次 MVC？欢迎点个 ⭐。
