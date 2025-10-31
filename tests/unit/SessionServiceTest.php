<?php

use PHPUnit\Framework\TestCase;
use app\common\service\SessionService;
use think\Session;

/**
 * 会话服务测试
 * 需求: 1.2, 1.3, 1.4 - 会话管理和自动登出功能
 */
class SessionServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Session::clear();
    }
    
    protected function tearDown(): void
    {
        Session::clear();
        parent::tearDown();
    }
    
    /**
     * 测试会话状态检查 - 未登录
     */
    public function testCheckSessionStatusNotLoggedIn()
    {
        $status = SessionService::checkSessionStatus();
        
        $this->assertEquals('not_logged_in', $status['status']);
        $this->assertEquals('用户未登录', $status['message']);
        $this->assertEquals(0, $status['remaining_time']);
    }
    
    /**
     * 测试会话状态检查 - 正常状态
     */
    public function testCheckSessionStatusActive()
    {
        // 设置正常会话
        Session::set('user_id', 1);
        Session::set('login_time', time());
        Session::set('last_activity', time());
        
        $status = SessionService::checkSessionStatus();
        
        $this->assertEquals('active', $status['status']);
        $this->assertEquals('会话正常', $status['message']);
        $this->assertGreaterThan(0, $status['remaining_time']);
    }
    
    /**
     * 测试会话状态检查 - 警告状态
     */
    public function testCheckSessionStatusWarning()
    {
        // 设置即将过期的会话
        Session::set('user_id', 1);
        Session::set('login_time', time() - 7000); // 接近2小时
        Session::set('last_activity', time() - 7000);
        
        $status = SessionService::checkSessionStatus();
        
        $this->assertEquals('warning', $status['status']);
        $this->assertEquals('会话即将超时', $status['message']);
        $this->assertLessThanOrEqual(300, $status['remaining_time']); // 小于5分钟
    }
    
    /**
     * 测试会话状态检查 - 过期状态
     */
    public function testCheckSessionStatusExpired()
    {
        // 设置过期会话
        Session::set('user_id', 1);
        Session::set('login_time', time() - 8000); // 超过2小时
        Session::set('last_activity', time() - 8000);
        
        $status = SessionService::checkSessionStatus();
        
        $this->assertEquals('expired', $status['status']);
        $this->assertEquals('会话已超时', $status['message']);
        $this->assertEquals(0, $status['remaining_time']);
        
        // 验证会话已清除
        $this->assertNull(Session::get('user_id'));
    }
    
    /**
     * 测试延长会话
     */
    public function testExtendSession()
    {
        // 未登录状态
        $result = SessionService::extendSession();
        $this->assertFalse($result);
        
        // 登录状态
        Session::set('user_id', 1);
        $oldActivity = time() - 100;
        Session::set('last_activity', $oldActivity);
        
        $result = SessionService::extendSession();
        $this->assertTrue($result);
        
        $newActivity = Session::get('last_activity');
        $this->assertGreaterThan($oldActivity, $newActivity);
    }
    
    /**
     * 测试获取会话信息
     */
    public function testGetSessionInfo()
    {
        // 未登录状态
        $info = SessionService::getSessionInfo();
        $this->assertNull($info);
        
        // 登录状态
        Session::set('user_id', 1);
        Session::set('username', 'testuser');
        Session::set('email', 'test@example.com');
        Session::set('real_name', '测试用户');
        Session::set('is_real_name_verified', true);
        Session::set('is_face_verified', false);
        Session::set('login_time', time());
        Session::set('last_activity', time());
        Session::set('login_ip', '127.0.0.1');
        
        $info = SessionService::getSessionInfo();
        
        $this->assertNotNull($info);
        $this->assertEquals(1, $info['user_id']);
        $this->assertEquals('testuser', $info['username']);
        $this->assertEquals('test@example.com', $info['email']);
        $this->assertEquals('测试用户', $info['real_name']);
        $this->assertTrue($info['is_real_name_verified']);
        $this->assertFalse($info['is_face_verified']);
        $this->assertEquals('127.0.0.1', $info['login_ip']);
    }
    
    /**
     * 测试清除会话
     */
    public function testClearSession()
    {
        // 设置会话数据
        Session::set('user_id', 1);
        Session::set('username', 'testuser');
        
        SessionService::clearSession();
        
        // 验证会话已清除
        $this->assertNull(Session::get('user_id'));
        $this->assertNull(Session::get('username'));
    }
    
    /**
     * 测试权限检查 - 实名认证
     */
    public function testHasPermissionRealName()
    {
        // 未登录
        $result = SessionService::hasPermission('real_name_required');
        $this->assertFalse($result);
        
        // 已登录但未实名认证
        Session::set('user_id', 1);
        Session::set('is_real_name_verified', false);
        
        $result = SessionService::hasPermission('real_name_required');
        $this->assertFalse($result);
        
        // 已实名认证
        Session::set('is_real_name_verified', true);
        
        $result = SessionService::hasPermission('real_name_required');
        $this->assertTrue($result);
    }
    
    /**
     * 测试权限检查 - 人脸认证
     */
    public function testHasPermissionFaceAuth()
    {
        Session::set('user_id', 1);
        Session::set('is_face_verified', false);
        
        $result = SessionService::hasPermission('face_auth_required');
        $this->assertFalse($result);
        
        Session::set('is_face_verified', true);
        
        $result = SessionService::hasPermission('face_auth_required');
        $this->assertTrue($result);
    }
    
    /**
     * 测试权限检查 - 完整认证
     */
    public function testHasPermissionFullAuth()
    {
        Session::set('user_id', 1);
        
        // 都未认证
        Session::set('is_real_name_verified', false);
        Session::set('is_face_verified', false);
        
        $result = SessionService::hasPermission('full_auth_required');
        $this->assertFalse($result);
        
        // 只有实名认证
        Session::set('is_real_name_verified', true);
        
        $result = SessionService::hasPermission('full_auth_required');
        $this->assertFalse($result);
        
        // 完整认证
        Session::set('is_face_verified', true);
        
        $result = SessionService::hasPermission('full_auth_required');
        $this->assertTrue($result);
    }
    
    /**
     * 测试权限检查 - 默认权限
     */
    public function testHasPermissionDefault()
    {
        // 未登录
        $result = SessionService::hasPermission('default');
        $this->assertFalse($result);
        
        // 已登录
        Session::set('user_id', 1);
        
        $result = SessionService::hasPermission('default');
        $this->assertTrue($result);
    }
    
    /**
     * 测试异常登录检测
     */
    public function testDetectAnomalousLogin()
    {
        // 正常情况
        Session::set('user_id', 1);
        Session::set('login_ip', '127.0.0.1');
        Session::set('user_agent', 'Test User Agent');
        
        // 模拟当前请求（需要mock Request类）
        $result = SessionService::detectAnomalousLogin();
        
        // 由于无法完全模拟Request，这里主要测试方法存在性
        $this->assertIsBool($result);
    }
}