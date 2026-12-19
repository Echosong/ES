-- ES Blog 表结构（SQLite）
CREATE TABLE IF NOT EXISTS tb_post (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    title       TEXT     NOT NULL,
    slug        TEXT     NOT NULL DEFAULT '',
    summary     TEXT     NOT NULL DEFAULT '',
    content     TEXT     NOT NULL DEFAULT '',
    cover       TEXT     NOT NULL DEFAULT '',
    tags        TEXT     NOT NULL DEFAULT '',   -- 逗号分隔，如 "PHP,框架"
    author      TEXT     NOT NULL DEFAULT 'admin',
    status      INTEGER  NOT NULL DEFAULT 1,    -- 1 发布 / 0 草稿
    is_top      INTEGER  NOT NULL DEFAULT 0,    -- 1 置顶
    views       INTEGER  NOT NULL DEFAULT 0,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS tb_admin (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    username    TEXT     NOT NULL UNIQUE,
    password    TEXT     NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS tb_comment (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    post_id     INTEGER  NOT NULL,
    author      TEXT     NOT NULL DEFAULT '游客',
    email       TEXT     NOT NULL DEFAULT '',
    content     TEXT     NOT NULL,
    status      INTEGER  NOT NULL DEFAULT 1,    -- 1 显示 / 0 待审
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_post_status ON tb_post(status, created_at);
CREATE INDEX IF NOT EXISTS idx_comment_post ON tb_comment(post_id, status);

-- 默认管理员 admin / admin123
INSERT OR IGNORE INTO tb_admin (id, username, password)
VALUES (1, 'admin', '$2y$10$kGEofxYNYYCXhBwl.LXyte922PHpjYX1d0r5Tyn0KitXwdegE2jJu');
