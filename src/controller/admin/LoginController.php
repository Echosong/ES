<?php

/**
 * 后台登录。默认账号 admin / admin123。
 */
class LoginController extends BaseController
{
    public function init()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        $this->csrf = false;
    }

    public function getIndex(): void
    {
        $this->assign('error', '');
        $this->display('login.php');
    }

    public function postIndex(): void
    {
        $username = trim((string)Helper::request('username', ''));
        $password = (string)Helper::request('password', '');
        $row = (new Model('admin'))->find(['username' => $username]);
        if (!$row || !password_verify($password, $row['password'])) {
            $this->assign('error', '用户名或密码错误');
            $this->display('login.php');
            return;
        }
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$row['id'];
        $_SESSION['admin_name'] = $row['username'];
        Response::redirect(Helper::url('dashboard', 'index'));
    }

    public function getLogout(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        Response::redirect(Helper::url('login', 'index'));
    }
}
