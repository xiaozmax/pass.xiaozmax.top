<?php

use PHPUnit\Framework\TestCase;
use app\http\middleware\Auth;
use think\Request;
use think\Session;
use think\Response;

/**
 * 认证中间件测试
 * 需求: 1.2, 1.3, 1.4 - 用户登录验证和会话管理
 */
class AuthMiddlewareTest extends TestCase
{
    protected $middleware;
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->middleware = new Auth();
        Session::clear();
    }
    
    protected function tearDown(): void
    {
        Session::clear();
        parent::tearDown();
    }
    
    /**
     * 测试未登录用户访问 - 普通请求
     */
    public function testUnauthenticatedUserNormalRequest()
    {
        $request = $this->createMockRequest(false); // 非AJAX请求
        
        $next = function($request) {
            return 'success';
        };
        
        $response = $this->middleware->handle($request, $next);
        
        // 应该重定向到登录页面
        $this->assertInstanceOf(Response::class, $response);
    }
    
    /**
     * 测试未登录用户访问 - AJAX请求
     */
    public function testUnauthenticatedUserAjaxRequest()
    {
        $request = $this->createMockRequest(true); // AJAX请求
        
        $next = function($request) {
            return 'success';
        };
        
        $response = $this->middleware->handle($request, $next);
        
        // 应该返回JSON错误响应
        $this->assertInstanceOf(Response::class, $response);
        
        // 检查响应内容
        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertEquals('AUTH_REQUIRED', $data['error_code']);
        $this->assertEquals('请先登录', $data['message']);
    }
    
    /**
     * 测试已登录用户正常访问
     */
    public function testAuthenticatedUserNormalAccess()
    {
        // 设置有效会话
        Session::set('user_id', 1);
        Session::set('login_time', time());
        Session::set('last_activity', time());
        Session::set('login_ip', '127.0.0.1');
        
        $request = $this->createMockRequest(false);
        
        $next = function($request) {
            return 'success';
        };
        
        $response = $this->middleware->handle($request, $next);
        
        // 应该正常通过
        $this->assertEquals('success', $response);
        
        // 验证最后活动时间已更新
        $this->assertGreaterThanOrEqual(time() - 1, Session::get('last_activity'));
    }
    
    /**
     * 测试会话超时 - 普通请求
     */
    public function testSessionTimeoutNormalRequest()
    {
        // 设置超时会话
        Session::set('user_id', 1);
        Session::set('login_time', time() - 8000); // 超过2小时
        Session::set('last_activity', time() - 8000);
        
        $request = $this->createMockRequest(false);
        
        $next = function($request) {
            return 'success';
        };
        
        $response = $this->middleware->handle($request, $next);
        
        // 应该重定向到登录页面
        $this->assertInstanceOf(Response::class, $response);
        
        // 验证会话已清除
        $this->assertNull(Session::get('user_id'));
    }
    
    /**
     * 测试会话超时 - AJAX请求
     */
    public function testSessionTimeoutAjaxRequest()
    {
        // 设置超时会话
        Session::set('user_id', 1);
        Session::set('login_time', time() - 8000);
        Session::set('last_activity', time() - 8000);
        
        $request = $this->createMockRequest(true);
        
        $next = function($request) {
            return 'success';
        };
        
        $response = $this->middleware->handle($request, $next);
        
        // 应该返回JSON错误响应
        $this->assertInstanceOf(Response::class, $response);
        
        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertEquals('SESSION_TIMEOUT', $data['error_code']);
        $this->assertEquals('会话已超时，请重新登录', $data['message']);
        
        // 验证会话已清除
        $this->assertNull(Session::get('user_id'));
    }
    
    /**
     * 测试会话即将超时但仍有效
     */
    public function testSessionNearTimeout()
    {
        // 设置即将超时但仍有效的会话
        Session::set('user_id', 1);
        Session::set('login_time', time() - 6000); // 1小时40分钟
        Session::set('last_activity', time() - 100); // 最近活动
        Session::set('login_ip', '127.0.0.1');
        
        $request = $this->createMockRequest(false);
        
        $next = function($request) {
            return 'success';
        };
        
        $response = $this->middleware->handle($request, $next);
        
        // 应该正常通过
        $this->assertEquals('success', $response);
        
        // 验证会话仍然存在
        $this->assertEquals(1, Session::get('user_id'));
        
        // 验证最后活动时间已更新
        $this->assertGreaterThanOrEqual(time() - 1, Session::get('last_activity'));
    }
    
    /**
     * 测试IP地址变化检测
     */
    public function testIpAddressChange()
    {
        // 设置会话，包含登录IP
        Session::set('user_id', 1);
        Session::set('login_time', time());
        Session::set('last_activity', time());
        Session::set('login_ip', '192.168.1.100');
        
        // 模拟不同IP的请求
        $request = $this->createMockRequest(false, '10.0.0.1');
        
        $next = function($request) {
            return 'success';
        };
        
        $response = $this->middleware->handle($request, $next);
        
        // 应该正常通过（只是记录安全日志）
        $this->assertEquals('success', $response);
        
        // 验证当前IP已更新
        $this->assertEquals('10.0.0.1', Session::get('current_ip'));
    }
    
    /**
     * 测试获取会话剩余时间
     */
    public function testGetSessionRemainingTime()
    {
        // 未设置会话
        $remainingTime = Auth::getSessionRemainingTime();
        $this->assertEquals(0, $remainingTime);
        
        // 设置新会话
        Session::set('last_activity', time());
        
        $remainingTime = Auth::getSessionRemainingTime();
        $this->assertGreaterThan(7000, $remainingTime); // 接近2小时
        
        // 设置较旧的活动时间
        Session::set('last_activity', time() - 3600); // 1小时前
        
        $remainingTime = Auth::getSessionRemainingTime();
        $this->assertLessThan(4000, $remainingTime); // 小于1小时
    }
    
    /**
     * 测试延长会话
     */
    public function testExtendSession()
    {
        // 未登录状态
        Auth::extendSession();
        $this->assertNull(Session::get('last_activity'));
        
        // 登录状态
        Session::set('user_id', 1);
        $oldActivity = time() - 100;
        Session::set('last_activity', $oldActivity);
        
        Auth::extendSession();
        
        $newActivity = Session::get('last_activity');
        $this->assertGreaterThan($oldActivity, $newActivity);
    }
    
    /**
     * 创建模拟Request对象
     */
    private function createMockRequest($isAjax = false, $ip = '127.0.0.1')
    {
        $request = $this->createMock(Request::class);
        
        $request->method('isAjax')
                ->willReturn($isAjax);
        
        $request->method('ip')
                ->willReturn($ip);
        
        $request->method('header')
                ->willReturn('Test User Agent');
        
        return $request;
    }
}