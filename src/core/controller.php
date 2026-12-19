<?php

/**
 * 控制器基类。
 */
#[AllowDynamicProperties]
class Controller
{
    /** @var string|null 布局模板（相对模板目录） */
    public $layout = null;
    /** @var bool 是否校验 CSRF（POST 请求） */
    protected $csrf = false;
    /** @var array<string,mixed> 赋值给模板的变量 */
    private $_data = [];
    private $_v = null;
    /** @var array{m:string,c:string,a:string} */
    public $routes;
    public $template_dir = '';

    public function init()
    {
    }

    public function __construct()
    {
        $route = Helper::route();
        $this->routes = ['m' => $route['m'], 'c' => $route['c'], 'a' => $route['a']];
        $this->template_dir = APP_DIR . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'view' . DIRECTORY_SEPARATOR . $this->routes['m'];
        $this->init();
        $this->checkCsrf();
    }

    /**
     * 开启 CSRF 后校验 POST 请求。
     */
    private function checkCsrf(): void
    {
        if (!$this->csrf) {
            return;
        }
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if ($method === 'POST' && !Security::verifyCsrf()) {
            Response::error(419, 'CSRF token mismatch');
        }
    }

    public function __get($name)
    {
        return $this->_data[$name] ?? null;
    }

    public function __set($name, $value): void
    {
        $this->_data[$name] = $value;
    }

    public function __isset($name): bool
    {
        return isset($this->_data[$name]);
    }

    /**
     * 赋值模板变量（兼容 assign($name, $value) 与 assign(['k' => 'v'])）。
     *
     * @param string|array $name
     * @param mixed        $value
     */
    public function assign($name, $value = ''): void
    {
        if (is_array($name)) {
            foreach ($name as $k => $v) {
                $this->_data[$k] = $v;
            }
            return;
        }
        $this->_data[$name] = $value;
    }

    /**
     * 输出 JSON 响应并结束请求。
     *
     * @param mixed $data
     */
    public function json($data = null, int $code = 0, int $httpStatus = 200): void
    {
        Response::json($data, $code, $httpStatus);
    }

    /**
     * 渲染模板。
     *
     * @param string $tpl_name 相对当前模块模板目录的模板路径
     * @param bool   $return   为 true 返回渲染结果而不输出
     */
    public function display(string $tpl_name = '', bool $return = false): ?string
    {
        if ($tpl_name === '') {
            $tpl_name = $this->routes['c'] . DS . $this->routes['a'] . '.php';
        }
        if ($this->_v === null) {
            $this->_v = new View();
        }
        $this->_v->assign($this->_data);

        if ($this->layout) {
            $this->_v->assign('__render_body', $this->template_dir . DS . $tpl_name);
            $tpl_name = $this->layout;
        }
        $content = $this->_v->render($this->template_dir . DS . $tpl_name);
        if ($return) {
            return $content;
        }
        Response::html((string)$content);
        return null;
    }

    /**
     * 获取输入参数（带类型约束）。
     *
     * @param string $name
     * @param mixed  $default
     * @param string $type int|float|float|string|array|bool
     * @return mixed
     */
    protected function input(string $name, $default = null, string $type = 'string')
    {
        $value = Helper::request($name, $default, false);
        if ($value === null) {
            return $default;
        }
        switch ($type) {
            case 'int':
                return (int)$value;
            case 'float':
                return (float)$value;
            case 'bool':
                return (bool)$value;
            case 'array':
                return is_array($value) ? $value : [$value];
            default:
                return is_string($value) ? trim($value) : $value;
        }
    }
}
