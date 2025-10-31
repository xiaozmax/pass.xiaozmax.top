<?php
namespace app\index\controller;

use think\Controller;

/**
 * 测试控制器
 * 用于调试和测试功能
 */
class Test extends Controller
{
    /**
     * URL测试页面
     */
    public function urlTest()
    {
        return $this->fetch('url-test');
    }
    
    /**
     * 路由测试页面
     */
    public function routeTest()
    {
        $this->assign([
            'current_url' => $this->request->url(),
            'current_module' => $this->request->module(),
            'current_controller' => $this->request->controller(),
            'current_action' => $this->request->action(),
            'request_method' => $this->request->method(),
            'path_info' => $this->request->pathinfo()
        ]);
        
        return $this->fetch('route-test');
    }
}