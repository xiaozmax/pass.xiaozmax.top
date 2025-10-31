<?php
namespace app\index\controller;

use think\Controller;
use think\Route;

/**
 * 调试控制器
 * 用于调试路由和其他问题
 */
class Debug extends Controller
{
    /**
     * 路由调试页面
     */
    public function route()
    {
        // 获取当前请求信息
        $requestInfo = [
            'url' => $this->request->url(),
            'baseUrl' => $this->request->baseUrl(),
            'pathinfo' => $this->request->pathinfo(),
            'module' => $this->request->module(),
            'controller' => $this->request->controller(),
            'action' => $this->request->action(),
            'method' => $this->request->method(),
            'param' => $this->request->param(),
            'route' => $this->request->route(),
        ];
        
        // 获取路由信息
        $routeInfo = [
            'current_route' => $this->request->routeInfo(),
            'dispatch' => $this->request->dispatch(),
        ];
        
        $this->assign([
            'requestInfo' => $requestInfo,
            'routeInfo' => $routeInfo,
            'serverInfo' => $_SERVER
        ]);
        
        return $this->fetch('route-debug');
    }
    
    /**
     * 测试特定路由
     */
    public function testRoute()
    {
        $testUrl = $this->request->param('url', '/entry/create');
        
        // 模拟路由解析
        $result = [
            'test_url' => $testUrl,
            'parsed' => 'Route parsing would happen here'
        ];
        
        $this->assign('result', $result);
        return $this->fetch('test-route');
    }
}