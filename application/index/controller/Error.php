<?php
namespace app\index\controller;

use think\Controller;
use think\Request;

/**
 * 错误处理控制器
 */
class Error extends Controller
{
    /**
     * 404错误页面
     */
    public function index()
    {
        $this->assign('title', '页面未找到');
        $this->assign('message', '抱歉，您访问的页面不存在。');
        return $this->fetch('error/404');
    }

    /**
     * 403权限错误页面
     */
    public function _403()
    {
        $this->assign('title', '访问被拒绝');
        $this->assign('message', '抱歉，您没有权限访问此页面。');
        return $this->fetch('error/403');
    }

    /**
     * 500服务器错误页面
     */
    public function _500()
    {
        $this->assign('title', '服务器错误');
        $this->assign('message', '服务器内部错误，请稍后再试。');
        return $this->fetch('error/500');
    }
}