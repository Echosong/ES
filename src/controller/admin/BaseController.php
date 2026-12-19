<?php

/**
 * 后台控制器基类：登录态校验。
 */
class BaseController extends Controller
{
    protected bool $csrf = true;

    public function init()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        // 登录页 / 登录提交不需要登录态
        if (in_array($this->routes['a'] ?? '', ['login', 'doLogin'], true)) {
            $this->csrf = false;
            return;
        }
        if (empty($_SESSION['admin_id'])) {
            Response::redirect(Helper::url('login', 'index'));
        }
    }

    /**
     * 当前登录管理员。
     */
    protected function adminUser(): array
    {
        return ['id' => (int)($_SESSION['admin_id'] ?? 0), 'username' => (string)($_SESSION['admin_name'] ?? '')];
    }
}
