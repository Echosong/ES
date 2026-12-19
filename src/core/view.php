<?php

/**
 * 视图引擎：把模板变量注入到模板作用域并渲染。
 */
class View
{
    /** @var array<string,mixed> */
    private array $template_vals = [];

    /**
     * 渲染模板文件。
     *
     * @param string $template 模板绝对路径
     */
    public function render(string $template): string
    {
        if (!is_file($template)) {
            throw new RuntimeException("Template not found: {$template}");
        }
        $level = ob_get_level();
        ob_start();
        try {
            (function (string $__template): void {
                extract($this->template_vals, EXTR_SKIP);
                include $__template;
            })($template);
        } catch (Throwable $e) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
            throw $e;
        }
        return (string)ob_get_clean();
    }

    /**
     * 赋值。
     *
     * @param string|array $mixed
     * @param mixed        $val
     */
    public function assign($mixed, $val = ''): void
    {
        if (is_array($mixed)) {
            foreach ($mixed as $k => $v) {
                if ($k !== '') {
                    $this->template_vals[$k] = $v;
                }
            }
        } elseif ($mixed !== '') {
            $this->template_vals[$mixed] = $val;
        }
    }
}
