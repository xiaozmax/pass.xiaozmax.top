<?php

use PHPUnit\Framework\TestCase;
use app\index\controller\User as UserController;
use app\common\model\User as UserModel;
use think\Request;
use think\Session;

/**
 * 用户控制器测试
 * 需求: 1.1, 1.2, 1.3, 1.4 - 用户注册、登录和会话管理功能
 */
class UserControllerTest extends TestCase
{
    protected $controller;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // 清理测试数据
        UserModel::where('1=1')->delete();
        Session::clear();
        
        // 初始化控制器
        $this->controller = new UserController();
    }
    
    protected function tearDown(): void
    {
        // 清理测试数据
        UserModel::where('1=1')->delete();
        Session::clear();
        
        parent::tearDown();
    }
    
    /**
     * 测试用户注册成功
     */
    public function testUserRegistrationSuccess()
    {
        // 模拟POST请求数据
        $postData = [
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password' => 'password123',
            'confirm_password' => 'password123'
        ];
        
        // 模拟Request对象
        $request = $this->createMockRequest('POST', $postData);
        
        // 调用注册方法
        $result = $this->controller->doRegister($request);
        
        // 验证结果
        $this->assertNotNull($result);
        
        // 验证用户是否创建成功
        $user = UserModel::where('username', 'testuser')->find();
        $this->assertNotNull($user);
        $this->assertEquals('test@example.com', $user->email);
    }
    
    /**
     * 测试用户注册失败 - 密码不匹配
     */
    public function testUserRegistrationFailPasswordMismatch()
    {
        $postData = [
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password' => 'password123',
            'confirm_password' => 'password456' // 不匹配
        ];
        
        $request = $this->createMockRequest('POST', $postData);
        $result = $this->controller->doRegister($request);
        
        // 验证用户未创建
        $user = UserModel::where('username', 'testuser')->find();
        $this->assertNull($user);
    }
    
    /**
     * 测试用户注册失败 - 用户名已存在
     */
    public function testUserRegistrationFailUsernameExists()
    {
        // 先创建一个用户
        $existingUser = new UserModel();
        $existingUser->save([
            'username' => 'testuser',
            'email' => 'existing@example.com',
            'password_hash' => 'password123'
        ]);
        
        // 尝试注册相同用户名
        $postData = [
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password' => 'password123',
            'confirm_password' => 'password123'
        ];
        
        $request = $this->createMockRequest('POST', $postData);
        $result = $this->controller->doRegister($request);
        
        // 验证只有一个用户存在
        $userCount = UserModel::where('username', 'testuser')->count();
        $this->assertEquals(1, $userCount);
    }
    
    /**
     * 测试用户登录成功
     */
    public function testUserLoginSuccess()
    {
        // 创建测试用户
        $user = new UserModel();
        $user->save([
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password_hash' => 'password123'
        ]);
        
        // 模拟登录请求
        $postData = [
            'login' => 'testuser',
            'password' => 'password123'
        ];
        
        $request = $this->createMockRequest('POST', $postData);
        $result = $this->controller->doLogin($request);
        
        // 验证会话设置
        $this->assertEquals($user->id, Session::get('user_id'));
        $this->assertEquals('testuser', Session::get('username'));
        $this->assertEquals('test@example.com', Session::get('email'));
        $this->assertNotNull(Session::get('login_time'));
    }
    
    /**
     * 测试用户登录失败 - 用户不存在
     */
    public function testUserLoginFailUserNotExists()
    {
        $postData = [
            'login' => 'nonexistentuser',
            'password' => 'password123'
        ];
        
        $request = $this->createMockRequest('POST', $postData);
        $result = $this->controller->doLogin($request);
        
        // 验证会话未设置
        $this->assertNull(Session::get('user_id'));
    }
    
    /**
     * 测试用户登录失败 - 密码错误
     */
    public function testUserLoginFailWrongPassword()
    {
        // 创建测试用户
        $user = new UserModel();
        $user->save([
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password_hash' => 'password123'
        ]);
        
        // 使用错误密码登录
        $postData = [
            'login' => 'testuser',
            'password' => 'wrongpassword'
        ];
        
        $request = $this->createMockRequest('POST', $postData);
        $result = $this->controller->doLogin($request);
        
        // 验证会话未设置
        $this->assertNull(Session::get('user_id'));
    }
    
    /**
     * 测试邮箱登录
     */
    public function testEmailLogin()
    {
        // 创建测试用户
        $user = new UserModel();
        $user->save([
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password_hash' => 'password123'
        ]);
        
        // 使用邮箱登录
        $postData = [
            'login' => 'test@example.com',
            'password' => 'password123'
        ];
        
        $request = $this->createMockRequest('POST', $postData);
        $result = $this->controller->doLogin($request);
        
        // 验证会话设置
        $this->assertEquals($user->id, Session::get('user_id'));
    }
    
    /**
     * 测试用户登出
     */
    public function testUserLogout()
    {
        // 设置会话
        Session::set('user_id', 1);
        Session::set('username', 'testuser');
        
        // 调用登出方法
        $result = $this->controller->logout();
        
        // 验证会话清除
        $this->assertNull(Session::get('user_id'));
        $this->assertNull(Session::get('username'));
    }
    
    /**
     * 测试会话检查
     */
    public function testSessionCheck()
    {
        // 未登录状态
        $result = $this->controller->checkSession();
        $data = json_decode($result, true);
        
        $this->assertTrue($data['success']);
        $this->assertEquals('not_logged_in', $data['data']['status']);
        
        // 登录状态
        Session::set('user_id', 1);
        Session::set('login_time', time());
        Session::set('last_activity', time());
        
        $result = $this->controller->checkSession();
        $data = json_decode($result, true);
        
        $this->assertTrue($data['success']);
        $this->assertEquals('active', $data['data']['status']);
    }
    
    /**
     * 测试会话延长
     */
    public function testSessionExtend()
    {
        // 未登录状态
        $result = $this->controller->extendSession();
        $data = json_decode($result, true);
        
        $this->assertFalse($data['success']);
        
        // 登录状态
        Session::set('user_id', 1);
        $oldActivity = time() - 100;
        Session::set('last_activity', $oldActivity);
        
        $result = $this->controller->extendSession();
        $data = json_decode($result, true);
        
        $this->assertTrue($data['success']);
        $this->assertGreaterThan($oldActivity, Session::get('last_activity'));
    }
    
    /**
     * 测试获取会话信息
     */
    public function testGetSessionInfo()
    {
        // 未登录状态
        $result = $this->controller->getSessionInfo();
        $data = json_decode($result, true);
        
        $this->assertFalse($data['success']);
        
        // 登录状态
        Session::set('user_id', 1);
        Session::set('username', 'testuser');
        Session::set('email', 'test@example.com');
        
        $result = $this->controller->getSessionInfo();
        $data = json_decode($result, true);
        
        $this->assertTrue($data['success']);
        $this->assertEquals(1, $data['data']['user_id']);
        $this->assertEquals('testuser', $data['data']['username']);
    }
    
    /**
     * 测试用户资料更新
     */
    public function testUpdateProfile()
    {
        // 创建测试用户
        $user = new UserModel();
        $user->save([
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password_hash' => 'password123'
        ]);
        
        // 设置会话
        Session::set('user_id', $user->id);
        
        // 更新邮箱
        $postData = [
            'email' => 'newemail@example.com'
        ];
        
        $request = $this->createMockRequest('POST', $postData);
        $result = $this->controller->updateProfile($request);
        
        // 验证更新
        $user->refresh();
        $this->assertEquals('newemail@example.com', $user->email);
        $this->assertEquals('newemail@example.com', Session::get('email'));
    }
    
    /**
     * 创建模拟Request对象
     */
    private function createMockRequest($method, $data = [])
    {
        $request = $this->createMock(Request::class);
        
        $request->method('isPost')
                ->willReturn($method === 'POST');
        
        $request->method('post')
                ->willReturn($data);
        
        $request->method('ip')
                ->willReturn('127.0.0.1');
        
        $request->method('header')
                ->willReturn('Test User Agent');
        
        return $request;
    }
}