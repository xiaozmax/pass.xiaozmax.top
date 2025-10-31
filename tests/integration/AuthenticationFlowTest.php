<?php

use PHPUnit\Framework\TestCase;
use app\index\controller\User as UserController;
use app\common\model\User as UserModel;
use app\common\service\TencentAuthService;
use app\common\service\SessionService;
use think\Request;
use think\Session;

/**
 * 认证流程集成测试
 * 需求: 1.1, 1.2, 1.3, 1.4 - 完整的用户认证流程测试
 */
class AuthenticationFlowTest extends TestCase
{
    protected $controller;
    protected $tencentAuth;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // 清理测试数据
        UserModel::where('1=1')->delete();
        Session::clear();
        
        // 初始化服务
        $this->controller = new UserController();
        $this->tencentAuth = new TencentAuthService();
    }
    
    protected function tearDown(): void
    {
        // 清理测试数据
        UserModel::where('1=1')->delete();
        Session::clear();
        
        parent::tearDown();
    }
    
    /**
     * 测试完整的用户注册到登录流程
     */
    public function testCompleteRegistrationAndLoginFlow()
    {
        // 1. 用户注册
        $registrationData = [
            'username' => 'integrationtest',
            'email' => 'integration@test.com',
            'password' => 'testpassword123',
            'confirm_password' => 'testpassword123'
        ];
        
        $request = $this->createMockRequest('POST', $registrationData);
        $result = $this->controller->doRegister($request);
        
        // 验证注册成功
        $user = UserModel::where('username', 'integrationtest')->find();
        $this->assertNotNull($user);
        $this->assertEquals('integration@test.com', $user->email);
        
        // 2. 用户登录
        $loginData = [
            'login' => 'integrationtest',
            'password' => 'testpassword123'
        ];
        
        $request = $this->createMockRequest('POST', $loginData);
        $result = $this->controller->doLogin($request);
        
        // 验证登录成功
        $this->assertEquals($user->id, Session::get('user_id'));
        $this->assertEquals('integrationtest', Session::get('username'));
        $this->assertEquals('integration@test.com', Session::get('email'));
        
        // 3. 检查会话状态
        $sessionStatus = SessionService::checkSessionStatus();
        $this->assertEquals('active', $sessionStatus['status']);
        
        // 4. 用户登出
        $result = $this->controller->logout();
        
        // 验证登出成功
        $this->assertNull(Session::get('user_id'));
    }
    
    /**
     * 测试实名认证流程
     */
    public function testRealNameAuthenticationFlow()
    {
        // 1. 创建并登录用户
        $user = $this->createAndLoginUser();
        
        // 2. 进行实名认证
        $authData = [
            'real_name' => '张三',
            'id_card_number' => '110101199001011234',
            'id_card_front' => base64_encode('mock_front_image'),
            'id_card_back' => base64_encode('mock_back_image')
        ];
        
        $request = $this->createMockRequest('POST', $authData);
        $result = $this->controller->doRealNameAuth($request);
        
        // 验证实名认证结果
        $user->refresh();
        $this->assertTrue($user->is_real_name_verified);
        $this->assertEquals('张三', $user->real_name);
        $this->assertEquals('110101199001011234', $user->id_card_number);
        $this->assertNotEmpty($user->tencent_verify_token);
        
        // 验证会话信息更新
        $this->assertEquals('张三', Session::get('real_name'));
        $this->assertTrue(Session::get('is_real_name_verified'));
    }
    
    /**
     * 测试人脸认证流程
     */
    public function testFaceAuthenticationFlow()
    {
        // 1. 创建已实名认证的用户
        $user = $this->createAndLoginUser();
        $user->save([
            'real_name' => '张三',
            'id_card_number' => '110101199001011234',
            'is_real_name_verified' => true
        ]);
        
        // 更新会话信息
        Session::set('real_name', '张三');
        Session::set('is_real_name_verified', true);
        
        // 2. 进行人脸认证
        $faceData = [
            'face_image' => base64_encode('mock_face_image')
        ];
        
        $request = $this->createMockRequest('POST', $faceData);
        $result = $this->controller->doFaceAuth($request);
        
        // 验证人脸认证结果
        $user->refresh();
        $this->assertTrue($user->is_face_verified);
        $this->assertNotEmpty($user->avatar_image_path);
        
        // 验证会话信息更新
        $this->assertTrue(Session::get('is_face_verified'));
    }
    
    /**
     * 测试权限验证流程
     */
    public function testPermissionVerificationFlow()
    {
        // 1. 创建用户（未认证）
        $user = $this->createAndLoginUser();
        
        // 2. 测试基本权限
        $this->assertTrue(SessionService::hasPermission('default'));
        
        // 3. 测试实名认证权限
        $this->assertFalse(SessionService::hasPermission('real_name_required'));
        
        // 4. 完成实名认证
        $user->save(['is_real_name_verified' => true]);
        Session::set('is_real_name_verified', true);
        
        $this->assertTrue(SessionService::hasPermission('real_name_required'));
        $this->assertFalse(SessionService::hasPermission('face_auth_required'));
        
        // 5. 完成人脸认证
        $user->save(['is_face_verified' => true]);
        Session::set('is_face_verified', true);
        
        $this->assertTrue(SessionService::hasPermission('face_auth_required'));
        $this->assertTrue(SessionService::hasPermission('full_auth_required'));
    }
    
    /**
     * 测试会话超时和自动登出
     */
    public function testSessionTimeoutAndAutoLogout()
    {
        // 1. 创建并登录用户
        $user = $this->createAndLoginUser();
        
        // 2. 验证正常会话状态
        $status = SessionService::checkSessionStatus();
        $this->assertEquals('active', $status['status']);
        
        // 3. 模拟会话即将超时
        Session::set('last_activity', time() - 7000); // 接近2小时
        
        $status = SessionService::checkSessionStatus();
        $this->assertEquals('warning', $status['status']);
        $this->assertLessThanOrEqual(300, $status['remaining_time']);
        
        // 4. 延长会话
        $result = SessionService::extendSession();
        $this->assertTrue($result);
        
        $status = SessionService::checkSessionStatus();
        $this->assertEquals('active', $status['status']);
        
        // 5. 模拟会话超时
        Session::set('last_activity', time() - 8000); // 超过2小时
        
        $status = SessionService::checkSessionStatus();
        $this->assertEquals('expired', $status['status']);
        $this->assertNull(Session::get('user_id')); // 会话应该被清除
    }
    
    /**
     * 测试安全功能
     */
    public function testSecurityFeatures()
    {
        // 1. 创建并登录用户
        $user = $this->createAndLoginUser();
        
        // 2. 测试密码哈希
        $this->assertNotEquals('testpassword123', $user->password_hash);
        $this->assertTrue($user->verifyPassword('testpassword123'));
        $this->assertFalse($user->verifyPassword('wrongpassword'));
        
        // 3. 测试敏感字段隐藏
        $userData = $user->toArray();
        $this->assertArrayNotHasKey('password_hash', $userData);
        $this->assertArrayNotHasKey('tencent_verify_token', $userData);
        
        // 4. 测试验证令牌
        $token = $this->tencentAuth->realNameAuth('张三', '110101199001011234');
        $verifyToken = $token['data']['verify_token'];
        
        $tokenData = $this->tencentAuth->verifyToken($verifyToken);
        $this->assertNotFalse($tokenData);
        $this->assertEquals('张三', $tokenData['name']);
        
        // 5. 测试无效令牌
        $invalidResult = $this->tencentAuth->verifyToken('invalid_token');
        $this->assertFalse($invalidResult);
    }
    
    /**
     * 测试错误处理
     */
    public function testErrorHandling()
    {
        // 1. 测试重复注册
        $user = $this->createAndLoginUser();
        Session::clear(); // 清除会话
        
        $registrationData = [
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password' => 'password123',
            'confirm_password' => 'password123'
        ];
        
        $request = $this->createMockRequest('POST', $registrationData);
        $result = $this->controller->doRegister($request);
        
        // 应该失败，因为用户名已存在
        $userCount = UserModel::where('username', 'testuser')->count();
        $this->assertEquals(1, $userCount);
        
        // 2. 测试错误登录
        $loginData = [
            'login' => 'testuser',
            'password' => 'wrongpassword'
        ];
        
        $request = $this->createMockRequest('POST', $loginData);
        $result = $this->controller->doLogin($request);
        
        // 会话不应该被设置
        $this->assertNull(Session::get('user_id'));
        
        // 3. 测试未实名认证时进行人脸认证
        Session::set('user_id', $user->id);
        
        $faceData = [
            'face_image' => base64_encode('mock_face_image')
        ];
        
        $request = $this->createMockRequest('POST', $faceData);
        $result = $this->controller->doFaceAuth($request);
        
        // 应该失败，因为未完成实名认证
        $user->refresh();
        $this->assertFalse($user->is_face_verified);
    }
    
    /**
     * 创建并登录测试用户
     */
    private function createAndLoginUser()
    {
        $user = new UserModel();
        $user->save([
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password_hash' => 'testpassword123'
        ]);
        
        // 设置登录会话
        Session::set('user_id', $user->id);
        Session::set('username', $user->username);
        Session::set('email', $user->email);
        Session::set('login_time', time());
        Session::set('last_activity', time());
        Session::set('login_ip', '127.0.0.1');
        
        return $user;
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