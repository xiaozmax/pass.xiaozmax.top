<?php
namespace app\index\controller;

use think\Controller;
use think\Request;

class Index extends Controller
{
    /**
     * 首页
     */
    public function index()
    {
        // 检查用户是否已登录
        if (session('user_id')) {
            // 已登录，跳转到仪表板
            return $this->redirect('/dashboard');
        }
        
        return $this->fetch();
    }

    /**
     * 用户仪表板
     */
    public function dashboard()
    {
        // 检查用户登录状态
        if (!session('user_id')) {
            return $this->redirect('/auth/login');
        }

        // 获取用户基本信息
        $userId = session('user_id');
        
        // 这里后续会添加统计数据
        $data = [
            'user_id' => $userId,
            'username' => session('username'),
            'total_entries' => 0,
            'total_groups' => 0,
            'shared_groups' => 0
        ];

        $this->assign('data', $data);
        return $this->fetch();
    }
}