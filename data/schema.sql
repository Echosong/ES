-- Blog demo 表结构（SQLite）
CREATE TABLE IF NOT EXISTS tb_post (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    title       TEXT     NOT NULL,
    content     TEXT     NOT NULL DEFAULT '',
    author      TEXT     NOT NULL DEFAULT 'admin',
    status      INTEGER  NOT NULL DEFAULT 1,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS tb_admin (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    username    TEXT     NOT NULL UNIQUE,
    password    TEXT     NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- 默认管理员 admin / admin123
INSERT OR IGNORE INTO tb_admin (id, username, password)
VALUES (1, 'admin', '$2y$10$kGEofxYNYYCXhBwl.LXyte922PHpjYX1d0r5Tyn0KitXwdegE2jJu');
