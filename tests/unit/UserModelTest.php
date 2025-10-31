<?php

use PHPUnit\Framework\TestCase;
use app\common\model\User;

/**
 * 用户模型测试
 * 需求: 1.1 - 用户注册和登录功能
 */
class UserModelTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // 清理测试数据
        User::where('1=1')->delete();
    }
    
    protected function tearDown(): void
    {
        // 清理测试数据
        User::where('1=1')->delete();
        parent::tearDown();
    }
    
    /**
     * 测试用户创建
     */
    public function testUserCreation()
    {
        $userData = [
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password_hash' => 'testpassword123'
        ];
        
        $user = new User();
        $result = $user->save($userData);
        
        $this->assertTrue($result);
        $this->assertNotEmpty($user->id);
        $this->assertEquals('testuser', $user->username);
        $this->assertEquals('test@example.com', $user->email);
        // 密码应该被哈希处理
        $this->assertNotEquals('testpassword123', $user->password_hash);
    }
    
    /**
     * 测试用户名唯一性验证
     */
    public function testUsernameUniqueness()
    {
        // 创建第一个用户
        $user1 = new User();
        $user1->save([
            'username' => 'testuser',
            'email' => 'test1@example.com',
            'password_hash' => 'password123'
        ]);
        
        // 尝试创建相同用户名的用户
        $user2 = new User();
        $result = $user2->save([
            'username' => 'testuser',
            'email' => 'test2@example.com',
            'password_hash' => 'password456'
        ]);
        
        $this->assertFalse($result);
    }
    
    /**
     * 测试邮箱唯一性验证
     */
    public function testEmailUniqueness()
    {
        // 创建第一个用户
        $user1 = new User();
        $user1->save([
            'username' => 'testuser1',
            'email' => 'test@example.com',
            'password_hash' => 'password123'
        ]);
        
        // 尝试创建相同邮箱的用户
        $user2 = new User();
        $result = $user2->save([
            'username' => 'testuser2',
            'email' => 'test@example.com',
            'password_hash' => 'password456'
        ]);
        
        $this->assertFalse($result);
    }
    
    /**
     * 测试密码验证功能
     */
    public function testPasswordVerification()
    {
        $user = new User();
        $user->save([
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password_hash' => 'testpassword123'
        ]);
        
        // 测试正确密码
        $this->assertTrue($user->verifyPassword('testpassword123'));
        
        // 测试错误密码
        $this->assertFalse($user->verifyPassword('wrongpassword'));
    }
    
    /**
     * 测试实名认证状态检查
     */
    public function testRealNameVerificationStatus()
    {
        $user = new User();
        $user->save([
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password_hash' => 'password123',
            'is_real_name_verified' => 1
        ]);
        
        $this->assertTrue($user->isRealNameVerified());
        
        $user->is_real_name_verified = 0;
        $this->assertFalse($user->isRealNameVerified());
    }
    
    /**
     * 测试人脸认证状态检查
     */
    public function testFaceVerificationStatus()
    {
        $user = new User();
        $user->save([
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password_hash' => 'password123',
            'is_face_verified' => 1
        ]);
        
        $this->assertTrue($user->isFaceVerified());
        
        $user->is_face_verified = 0;
        $this->assertFalse($user->isFaceVerified());
    }
    
    /**
     * 测试认证状态获取器
     */
    public function testAuthStatusGetter()
    {
        $user = new User();
        $user->save([
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password_hash' => 'password123',
            'is_real_name_verified' => 0,
            'is_face_verified' => 0
        ]);
        
        $this->assertEquals('unverified', $user->auth_status);
        
        $user->is_real_name_verified = 1;
        $user->save();
        $this->assertEquals('real_name_verified', $user->auth_status);
        
        $user->is_face_verified = 1;
        $user->save();
        $this->assertEquals('fully_verified', $user->auth_status);
    }
    
    /**
     * 测试头像URL获取器
     */
    public function testAvatarUrlGetter()
    {
        $user = new User();
        $user->save([
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password_hash' => 'password123'
        ]);
        
        // 没有头像时返回默认头像
        $this->assertEquals('/static/images/default-avatar.png', $user->avatar_url);
        
        // 有头像时返回头像路径
        $user->avatar_image_path = 'user123.jpg';
        $user->save();
        $this->assertEquals('/uploads/avatars/user123.jpg', $user->avatar_url);
    }
    
    /**
     * 测试字段验证规则
     */
    public function testValidationRules()
    {
        $user = new User();
        
        // 测试必填字段
        $result = $user->save([]);
        $this->assertFalse($result);
        
        // 测试用户名长度
        $result = $user->save([
            'username' => 'ab', // 太短
            'email' => 'test@example.com',
            'password_hash' => 'password123'
        ]);
        $this->assertFalse($result);
        
        // 测试邮箱格式
        $result = $user->save([
            'username' => 'testuser',
            'email' => 'invalid-email', // 格式错误
            'password_hash' => 'password123'
        ]);
        $this->assertFalse($result);
    }
    
    /**
     * 测试隐藏字段
     */
    public function testHiddenFields()
    {
        $user = new User();
        $user->save([
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password_hash' => 'password123',
            'tencent_verify_token' => 'secret_token'
        ]);
        
        $userData = $user->toArray();
        
        // 敏感字段应该被隐藏
        $this->assertArrayNotHasKey('password_hash', $userData);
        $this->assertArrayNotHasKey('tencent_verify_token', $userData);
        
        // 其他字段应该存在
        $this->assertArrayHasKey('username', $userData);
        $this->assertArrayHasKey('email', $userData);
    }
}