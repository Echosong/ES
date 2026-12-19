<?php

/**
 * 模型基类：PDO 查询封装，支持条件数组、事务、分页与读写分离。
 */
#[AllowDynamicProperties]
class Model
{
    public ?array $page = null;
    public ?string $table_name = null;
    public ?string $view_name = null;
    /** @var array<int,string>|null 允许写入的字段白名单 */
    public ?array $fields = null;

    private ?PDO $_master_db = null;
    private ?PDO $_slave_db = null;
    /** @var array<int,string> */
    private array $sql = [];
    /** @var array<string,array<string,mixed>> 当前模型行数据的动态属性 */
    private array $_model = [];
    private static int $transLevel = 0;
    private static ?PDO $sharedConn = null;

    public function __construct(?string $table_name = null)
    {
        $prefix = (string)Env::get('prefix', '');
        if ($table_name) {
            $this->table_name = $prefix . $table_name;
        }
        if (empty($this->table_name)) {
            $this->table_name = $this->view_name;
        } elseif ($prefix !== '' && !str_starts_with($this->table_name, $prefix)) {
            $this->table_name = $prefix . $this->table_name;
        }
    }

    public function __get(string $name)
    {
        return $this->_model[$name] ?? null;
    }

    public function __set(string $name, $value): void
    {
        $this->_model[$name] = $value;
    }

    public function __isset(string $name): bool
    {
        return isset($this->_model[$name]);
    }

    /**
     * 事务封装：回调内抛异常自动回滚。
     *
     * @param callable $fn 接收 PDO 连接
     * @return mixed
     */
    public static function transaction(callable $fn)
    {
        $db = self::startTrans();
        try {
            $result = $fn($db);
            self::commitTrans();
            return $result;
        } catch (Throwable $e) {
            self::rollbackTrans();
            throw $e;
        }
    }

    public static function startTrans(): PDO
    {
        $db = self::connection();
        if (self::$transLevel === 0) {
            $db->beginTransaction();
        } else {
            // 嵌套事务使用 savepoint
            $db->exec('SAVEPOINT trans_' . self::$transLevel);
        }
        self::$transLevel++;
        return $db;
    }

    public static function commitTrans(): void
    {
        $db = self::connection();
        self::$transLevel--;
        if (self::$transLevel <= 0) {
            self::$transLevel = 0;
            if ($db->inTransaction()) {
                $db->commit();
            }
        } else {
            $db->exec('RELEASE SAVEPOINT trans_' . self::$transLevel);
        }
    }

    public static function rollbackTrans(): void
    {
        $db = self::connection();
        $level = max(self::$transLevel - 1, 0);
        self::$transLevel = $level;
        if ($level === 0) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
        } else {
            $db->exec('ROLLBACK TO SAVEPOINT trans_' . $level);
        }
    }

    /**
     * 获取共享 master 连接。
     */
    public static function connection(): PDO
    {
        if (self::$sharedConn instanceof PDO) {
            return self::$sharedConn;
        }
        if (strtolower((string)Env::get('db.DRIVER', 'mysql')) === 'sqlite') {
            self::$sharedConn = self::createPdo((array)Env::get('db', []));
            return self::$sharedConn;
        }
        $config = Env::get('mysql.master', []);
        if (empty($config)) {
            throw new RuntimeException('Database master config is missing');
        }
        self::$sharedConn = self::createPdo($config);
        return self::$sharedConn;
    }

    /**
     * 创建 PDO 连接。
     *
     * @param array<string,mixed> $config
     */
    private static function createPdo(array $config): PDO
    {
        $driver = strtolower((string)($config['DRIVER'] ?? 'mysql'));
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];
        if ($driver === 'sqlite') {
            return new PDO('sqlite:' . ($config['SQLITE_PATH'] ?? ':memory:'), null, null, $options);
        }
        $options[PDO::ATTR_EMULATE_PREPARES] = false;
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $config['MYSQL_HOST'] ?? '127.0.0.1',
            $config['MYSQL_PORT'] ?? '3306',
            $config['MYSQL_DB'] ?? '',
            $config['MYSQL_CHARSET'] ?? 'utf8mb4'
        );
        return new PDO(
            $dsn,
            (string)($config['MYSQL_USER'] ?? ''),
            (string)($config['MYSQL_PASS'] ?? ''),
            $options
        );
    }

    /**
     * 注入自定义 PDO 连接（测试或 sqlite 场景用）。
     */
    public static function useConnection(PDO $pdo): void
    {
        self::$sharedConn = $pdo;
    }

    /**
     * 查询列表。
     *
     * @param mixed      $conditions 条件数组/原始 WHERE 字符串/null
     * @param string|null $sort       ORDER BY 子句
     * @param string      $fields     查询字段
     * @param mixed       $limit      整数或 [page, size, scope]
     * @return array<int,array<string,mixed>>
     */
    public function findAll($conditions = [], ?string $sort = null, string $fields = '*', $limit = null): array
    {
        $built = $this->_where($conditions);
        $sql = ' SELECT ' . $fields . ' FROM ' . $this->table_name . $built['_where'];
        if (!empty($sort)) {
            $sql .= ' ORDER BY ' . $sort;
        }
        if (is_array($limit)) {
            $total = $this->query('SELECT COUNT(*) AS M_COUNTER FROM ' . $this->table_name . $built['_where'], $built['_bindParams']);
            $limit = $limit + [1, 20, 10];
            $pager = $this->pager((int)$limit[0], (int)$limit[1], (int)$limit[2], (int)($total[0]['M_COUNTER'] ?? 0));
            if (empty($pager)) {
                return [];
            }
            $sql .= ' LIMIT ' . (int)$pager['offset'] . ',' . (int)$pager['limit'];
        } else {
            $max = Env::int('limitMax', 1000);
            $given = $limit === null || $limit === '' ? null : (int)$limit;
            $sql .= ' LIMIT ' . ($given === null ? $max : min($given, $max));
        }
        $data = $this->query($sql, $built['_bindParams']);
        return $data ?? [];
    }

    /**
     * 查询单条。
     */
    public function find($conditions = [], ?string $sort = null, string $fields = '*')
    {
        $res = $this->findAll($conditions, $sort, $fields, 1);
        if (!empty($res)) {
            $this->_model = array_pop($res);
            return $this->_model;
        }
        return false;
    }

    /**
     * 更新记录。
     *
     * @param mixed $conditions
     * @param array $row 支持 '+field'、'-field'、'*field'、'/field' 运算与 '#field' 原始表达式
     * @return int 影响行数
     */
    public function update($conditions, array $row): int
    {
        Helper::filterFields($row, $this->fields);
        $set = [];
        $values = [];
        foreach ($row as $k => $v) {
            $k = (string)$k;
            $op = substr($k, 0, 1);
            if (in_array($op, ['+', '-', '*', '/'], true)) {
                $col = substr($k, 1);
                if (!Security::isColumn($col)) {
                    throw new InvalidArgumentException("Invalid column: {$col}");
                }
                $num = (float)$v;
                $param = ':M_OP_' . $col;
                $set[] = "`{$col}` = `{$col}` {$op} {$param}";
                $values[$param] = $num;
                continue;
            }
            if ($op === '#') {
                $col = substr($k, 1);
                if (!Security::isColumn($col)) {
                    throw new InvalidArgumentException("Invalid column: {$col}");
                }
                $set[] = "`{$col}` = {$v}";
                continue;
            }
            if (!Security::isColumn($k)) {
                throw new InvalidArgumentException("Invalid column: {$k}");
            }
            $param = ':M_UPDATE_' . $k;
            $values[$param] = $v;
            $set[] = "`{$k}` = {$param}";
        }
        if (empty($set)) {
            return 0;
        }
        $built = $this->_where($conditions);
        return $this->execute('UPDATE ' . $this->table_name . ' SET ' . implode(', ', $set) . $built['_where'], $values + $built['_bindParams']);
    }

    public function delete($conditions): int
    {
        $built = $this->_where($conditions);
        return $this->execute('DELETE FROM ' . $this->table_name . $built['_where'], $built['_bindParams']);
    }

    /**
     * 插入记录，支持单条或批量。返回自增 ID（批量时返回首条插入 ID）。
     *
     * @param array $rows
     * @return string
     */
    public function create(array $rows): string
    {
        if (empty($rows) || !is_array($rows)) {
            return '0';
        }
        if (!isset($rows[0]) || !is_array($rows[0])) {
            $rows = [$rows];
        }
        foreach ($rows as $i => $row) {
            Helper::filterFields($row, $this->fields);
            $rows[$i] = $row;
        }
        $keys = [];
        foreach ($rows[0] as $k => $v) {
            if (str_starts_with((string)$k, '#')) {
                $k = substr((string)$k, 1);
            }
            if (!Security::isColumn($k)) {
                throw new InvalidArgumentException("Invalid column: {$k}");
            }
            $keys[] = "`{$k}`";
        }
        $stack = [];
        $map = [];
        foreach ($rows as $rowIndex => $row) {
            $values = [];
            foreach ($row as $k => $v) {
                if (str_starts_with((string)$k, '#')) {
                    $values[] = $v;
                    continue;
                }
                $param = ':M_' . $k . '_' . $rowIndex;
                $values[] = $param;
                $map[$param] = $v;
            }
            $stack[] = '(' . implode(', ', $values) . ')';
        }
        $sql = 'INSERT INTO ' . $this->table_name . ' (' . implode(', ', $keys) . ') VALUES ' . implode(', ', $stack);
        $this->execute($sql, $map);
        return $this->master()->lastInsertId();
    }

    public function findCount($conditions): int
    {
        $built = $this->_where($conditions);
        $count = $this->query('SELECT COUNT(*) AS M_COUNTER FROM ' . $this->table_name . $built['_where'], $built['_bindParams']);
        return (int)($count[0]['M_COUNTER'] ?? 0);
    }

    public function findSum($conditions, string $field)
    {
        if (!Security::isColumn($field)) {
            throw new InvalidArgumentException("Invalid field: {$field}");
        }
        $built = $this->_where($conditions);
        $sum = $this->query("SELECT SUM(`{$field}`) AS M_COUNTER FROM " . $this->table_name . $built['_where'], $built['_bindParams']);
        return $sum[0]['M_COUNTER'] ?? 0;
    }

    /**
     * @return array<int,string>
     */
    public function dumpSql(): array
    {
        return $this->sql;
    }

    /**
     * 分页计算。
     *
     * @return array<string,mixed>
     */
    public function pager($page, $pageSize = 10, $scope = 10, $total = 0): array
    {
        $page = max(1, (int)$page);
        $pageSize = max(1, (int)$pageSize);
        $scope = max(1, (int)$scope);
        $total = max(0, (int)$total);
        $totalPage = $total > 0 ? (int)ceil($total / $pageSize) : 1;
        $page = min($page, $totalPage);

        $allPages = [];
        if ($totalPage > 1) {
            if ($totalPage <= $scope) {
                $allPages = range(1, $totalPage);
            } elseif ($page <= (int)ceil($scope / 2)) {
                $allPages = range(1, $scope);
            } else {
                $start = max(1, $page - (int)floor($scope / 2));
                $end = min($totalPage, $start + $scope - 1);
                $allPages = range($start, $end);
            }
        }

        $this->page = [
            'total_count' => $total,
            'page_size' => $pageSize,
            'total_page' => $totalPage,
            'first_page' => 1,
            'prev_page' => max(1, $page - 1),
            'next_page' => min($page + 1, $totalPage),
            'last_page' => $totalPage,
            'current_page' => $page,
            'all_pages' => $allPages,
            'offset' => ($page - 1) * $pageSize,
            'limit' => $pageSize,
        ];
        return $this->page;
    }

    /**
     * @param array<string,mixed> $params
     * @return array<int,array<string,mixed>>
     */
    public function query(string $sql, array $params = []): array
    {
        return $this->execute($sql, $params, true);
    }

    /**
     * 执行 SQL。查询走 slave（若已配置），写走 master。
     *
     * @param array<string,mixed> $params
     * @return array<int,array<string,mixed>>|int
     */
    public function execute(string $sql, array $params = [], bool $isQuery = false)
    {
        $this->sql[] = $sql;
        $pdo = ($isQuery && $this->_slave_db instanceof PDO) ? $this->_slave_db : $this->master();

        try {
            $sth = $pdo->prepare($sql);
            foreach ($params as $key => $value) {
                $name = is_int($key) ? $key + 1 : (str_starts_with((string)$key, ':') ? (string)$key : ':' . $key);
                $sth->bindValue($name, $value, $this->pdoType($value));
            }
            $sth->execute();
        } catch (PDOException $e) {
            Logger::log('Database SQL: "' . $sql . '", Error: ' . $e->getMessage(), Helper::FATAL_ERROR);
            throw $e;
        }
        return $isQuery ? $sth->fetchAll(PDO::FETCH_ASSOC) : $sth->rowCount();
    }

    private function pdoType($value): int
    {
        if (is_int($value)) {
            return PDO::PARAM_INT;
        }
        if (is_bool($value)) {
            return PDO::PARAM_BOOL;
        }
        if ($value === null) {
            return PDO::PARAM_NULL;
        }
        return PDO::PARAM_STR;
    }

    private function master(): PDO
    {
        if ($this->_master_db instanceof PDO) {
            return $this->_master_db;
        }
        if (self::$sharedConn instanceof PDO) {
            return $this->_master_db = self::$sharedConn;
        }
        $this->_master_db = self::connection();
        return $this->_master_db;
    }

    /**
     * 切换连接配置。
     *
     * @param string $db_config_key 'default' 或配置中的键
     */
    public function setDB(string $db_config_key = 'default', bool $is_readonly = false): PDO
    {
        if ($db_config_key === 'default') {
            $config = Env::get('mysql.master', []);
        } else {
            $config = Env::get('mysql.' . $db_config_key, []);
        }
        if (empty($config)) {
            throw new RuntimeException("Database config '{$db_config_key}' is not exists");
        }
        $pdo = self::createPdo($config);
        if ($is_readonly) {
            $this->_slave_db = $pdo;
        } else {
            $this->_master_db = $pdo;
        }
        return $pdo;
    }

    /**
     * 构建 WHERE 条件。
     *
     * @param mixed $conditions
     * @return array{_where:string,_bindParams:array<string,mixed>}
     */
    private function _where($conditions): array
    {
        $empty = ['_where' => '', '_bindParams' => []];
        if ($conditions === null || $conditions === '' || $conditions === []) {
            return $empty;
        }
        if (is_string($conditions)) {
            return ['_where' => ' WHERE ' . $conditions, '_bindParams' => []];
        }
        if (!is_array($conditions)) {
            return $empty;
        }

        // [sql, params] 形式（含 WHERE IN 占位替换）
        if (array_is_list($conditions) && count($conditions) >= 2) {
            [$sql, $params] = $conditions;
            [$sql, $params] = $this->_wherein((string)$sql, (array)$params);
            $params = self::normalizeParams($params);
            return ['_where' => ' WHERE ' . $sql, '_bindParams' => $params];
        }

        $join = [];
        $params = [];
        $index = 0;
        foreach ($conditions as $key => $value) {
            $expr = (string)$key;
            $operator = '=';
            if (preg_match('/^(.+?)(>=|<=|<>|!=|>|<|=)$/', $expr, $m)) {
                $expr = $m[1];
                $operator = $m[2] === '!=' ? '<>' : $m[2];
            }
            $format = str_starts_with($expr, '#');
            $column = ltrim(trim($expr), ':#');
            if (!Security::isColumn($column)) {
                throw new InvalidArgumentException("Invalid condition column: {$column}");
            }
            if ($format) {
                // '#field' => 'expr' 形式：表达式由调用方拼好，跳过参数绑定
                $join[] = $column . ' ' . $operator . ' ' . $value;
                continue;
            }
            if (!Security::isColumn($column)) {
                throw new InvalidArgumentException("Invalid condition column: {$column}");
            }
            $placeholder = ':W_' . $column . '_' . $index;
            $index++;
            $join[] = "`{$column}` {$operator} {$placeholder}";
            $params[$placeholder] = $value;
        }
        return ['_where' => ' WHERE ' . implode(' AND ', $join), '_bindParams' => $params];
    }

    /**
     * 规范化参数名：确保都以 ':' 开头。
     *
     * @param array<int|string,mixed> $params
     * @return array<string,mixed>
     */
    private static function normalizeParams(array $params): array
    {
        $out = [];
        foreach ($params as $key => $value) {
            $name = is_int($key) ? (string)$key : (string)$key;
            if (!is_int($key) && !str_starts_with($name, ':')) {
                $name = ':' . $name;
            }
            $out[$name] = $value;
        }
        return $out;
    }

    /**
     * 展开 SQL 中的 WHERE IN 占位数组。
     * 形如: ['id IN (:ids)', [':ids' => [1,2,3]]]
     *
     * @param array<int|string,mixed> $params
     * @return array{0:string,1:array<string,mixed>}
     */
    private function _wherein(string $sql, array $params): array
    {
        foreach ($params as $key => $value) {
            if (!is_array($value)) {
                continue;
            }
            $paramKey = is_int($key) ? (string)$key : ':' . ltrim((string)$key, ':');
            $base = substr($paramKey, 1);
            if ($base === '') {
                continue;
            }
            if (empty($value)) {
                $sql = preg_replace('/(?<![A-Za-z0-9_])' . preg_quote($paramKey, '/') . '(?![A-Za-z0-9_])/', 'NULL', $sql);
                unset($params[$key]);
                continue;
            }
            $placeholders = [];
            foreach (array_values($value) as $i => $item) {
                $newKey = $base . '_' . $i;
                $placeholders[] = ':' . $newKey;
                $params[$newKey] = $item;
            }
            unset($params[$key]);
            $sql = preg_replace('/(?<![A-Za-z0-9_])' . preg_quote($paramKey, '/') . '(?![A-Za-z0-9_])/', implode(',', $placeholders), $sql, 1);
        }
        return [$sql, $params];
    }
}
