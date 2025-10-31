<?php

use PHPUnit\Framework\TestCase;
use app\common\model\User;
use app\common\model\Entry;
use app\common\model\Group;
use app\common\model\GroupPermission;
use app\common\model\OperationLog;
use app\common\model\SecurityAlert;
use app\common\service\SecurityMonitorService;
use app\common\service\EncryptionService;
use app\common\service\PermissionService;
use app\http\middleware\Auth;
use app\http\middleware\Permission;
use think\Session;
use think\Request;

/**
 * 安全功能集成测试
 * 需求: 6.1, 6.2, 6.3, 6.4 - 完整的安全功能集成测试
 */
class SecurityIntegrationTest extends TestCase
{
    protected $normalUser;
    protected $adminUser;
    protected $testGroup;
    protected $securityMonitor;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // 清理测试数据
        SecurityAlert::where('1=1')->delete();
        OperationLog::where('1=1')->delete();
        GroupPermission::where('1=1')->delete();
        Entry::where('1=1')->delete();
        Group::where('1=1')->delete();
        User::where('1=1')->delete();
        
        // 创建普通用户
        $this->normalUser = new User();
        $this->normalUser->save([
            'username' => 'normal_user',
            'email' => 'normal@test.com',
            'password_hash' => password_hash('NormalPass123!', PASSWORD_DEFAULT),
            'is_real_name_verified' => false,
            'is_face_verified' => false,
        ]);
        
        // 创建管理员用户
        $this->adminUser = new User();
        $this->adminUser->save([
            'username' => 'admin_user',
            'email' => 'admin@test.com',
            'password_hash' => password_hash('AdminPass123!', PASSWORD_DEFAULT),
            'is_real_name_verified' => true,
            'is_face_verified' => true,
        ]);
        
        // 创建测试分组
        $this->testGroup = new Group();
        $this->testGroup->save([
            'owner_id' => $this->adminUser->id,
            'name' => 'Security Test Group',
            'description' => 'Group for security integration testing',
            'permission_level' => 'realname_view',
        ]);
        
        $this->securityMonitor = SecurityMonitorService::getInstance();
    }
    
    protected function tearDown(): void
    {
        // 清理测试数据
        SecurityAlert::where('1=1')->delete();
        OperationLog::where('1=1')->delete();
        GroupPermission::where('1=1')->delete();
        Entry::where('1=1')->delete();
        Group::where('1=1')->delete();
        User::where('1=1')->delete();
        Session::clear();
        parent::tearDown();
    }
    
    /**
     * 测试完整的用户认证流程安全性
     */
    public function testCompleteAuthenticationFlowSecurity()
    {
        // 1. 测试登录前的安全检查
        Session::clear();
        
        // 2. 模拟正常登录流程
        $loginSuccess = $this->simulateUserLogin($this->normalUser, 'NormalPass123!');
        $this->assertTrue($loginSuccess, "正常登录失败");
        
        // 3. 验证会话安全性
        $this->assertEquals($this->normalUser->id, Session::get('user_id'), "会话用户ID不正确");
        $this->assertNotEmpty(Session::get('login_time'), "登录时间未记录");
        $this->assertNotEmpty(Session::get('last_activity'), "最后活动时间未记录");
        
        // 4. 测试认证中间件
        $authMiddleware = new Auth();
        $request = $this->createMockRequest();
        
        $middlewareResult = null;
        $next = function($req) use (&$middlewareResult) {
            $middlewareResult = 'authenticated';
            return $middlewareResult;
        };
        
        $response = $authMiddleware->handle($request, $next);
        $this->assertEquals('authenticated', $response, "认证中间件验证失败");
        
        // 5. 测试会话超时
        Session::set('last_activity', time() - 8000); // 超过2小时
        $response = $authMiddleware->handle($request, $next);
        $this->assertNotEquals('authenticated', $response, "会话超时检测失败");
        
        // 6. 验证登录日志记录
        $loginLogs = OperationLog::where('user_id', $this->normalUser->id)
                                ->where('action', OperationLog::ACTION_LOGIN)
                                ->select();
        $this->assertGreaterThan(0, count($loginLogs), "登录日志未记录");
    }
    
    /**
     * 测试权限控制完整流程
     */
    public function testCompletePermissionControlFlow()
    {
        // 1. 设置用户会话
        Session::set('user_id', $this->normalUser->id);
        Session::set('login_time', time());
        Session::set('last_activity', time());
        
        // 2. 测试访问自己的数据（应该成功）
        $ownEntry = new Entry();
        $ownEntry->save([
            'user_id' => $this->normalUser->id,
            'site_name' => 'Own Site',
            'site_url' => 'https://own.com',
            'username' => 'ownuser',
            'password_encrypted' => EncryptionService::encrypt('OwnPassword123'),
        ]);
        
        $hasOwnAccess = $this->checkEntryAccess($this->normalUser->id, $ownEntry->id);
        $this->assertTrue($hasOwnAccess, "用户无法访问自己的数据");
        
        // 3. 测试访问他人数据（应该失败）
        $otherEntry = new Entry();
        $otherEntry->save([
            'user_id' => $this->adminUser->id,
            'site_name' => 'Admin Site',
            'site_url' => 'https://admin.com',
            'username' => 'adminuser',
            'password_encrypted' => EncryptionService::encrypt('AdminPassword123'),
        ]);
        
        $hasOtherAccess = $this->checkEntryAccess($this->normalUser->id, $otherEntry->id);
        $this->assertFalse($hasOtherAccess, "用户能够访问他人数据");
        
        // 4. 测试分组权限
        $groupPermission = new GroupPermission();
        $groupPermission->save([
            'group_id' => $this->testGroup->id,
            'user_id' => $this->normalUser->id,
            'permission_level' => 'login_view',
            'granted_by' => $this->adminUser->id,
        ]);
        
        // 5. 测试权限中间件
        $permissionMiddleware = new Permission();
        $request = $this->createMockRequest();
        
        $middlewareResult = null;
        $next = function($req) use (&$middlewareResult) {
            $middlewareResult = 'authorized';
            return $middlewareResult;
        };
        
        // 测试登录级别权限（应该成功）
        $response = $permissionMiddleware->handle($request, $next, 'login_view', $this->testGroup->id);
        $this->assertEquals('authorized', $response, "登录级别权限验证失败");
        
        // 测试实名级别权限（应该失败，因为用户未实名认证）
        $response = $permissionMiddleware->handle($request, $next, 'realname_view', $this->testGroup->id);
        $this->assertNotEquals('authorized', $response, "实名级别权限验证应该失败");
        
        // 清理测试数据
        $ownEntry->delete();
        $otherEntry->delete();
        $groupPermission->delete();
    }
    
    /**
     * 测试安全监控完整流程
     */
    public function testCompleteSecurityMonitoringFlow()
    {
        $attackerIp = '192.168.1.200';
        $userId = $this->normalUser->id;
        
        // 1. 测试正常操作（不应该触发警报）
        for ($i = 0; $i < 3; $i++) {
            OperationLog::record(
                $userId,
                OperationLog::ACTION_VIEW,
                OperationLog::RESOURCE_ENTRY,
                1,
                ['normal_operation' => true],
                '192.168.1.100'
            );
        }
        
        $normalAlerts = SecurityAlert::where('user_id', $userId)->count();
        $this->assertEquals(0, $normalAlerts, "正常操作触发了安全警报");
        
        // 2. 测试暴力破解检测
        for ($i = 0; $i < 6; $i++) {
            OperationLog::record(
                $userId,
                'login_failed',
                OperationLog::RESOURCE_SYSTEM,
                null,
                ['attempt' => $i + 1],
                $attackerIp
            );
        }
        
        $bruteForceDetected = $this->securityMonitor->detectLoginAbnormality($userId, $attackerIp, false);
        $this->assertTrue($bruteForceDetected, "暴力破解攻击未被检测到");
        
        // 3. 验证IP被阻止
        $this->assertTrue($this->securityMonitor->isIpBlocked($attackerIp), "攻击IP未被阻止");
        
        // 4. 测试快速操作检测
        for ($i = 0; $i < 25; $i++) {
            OperationLog::record(
                $userId,
                OperationLog::ACTION_DECRYPT_PASSWORD,
                OperationLog::RESOURCE_ENTRY,
                $i + 1,
                ['rapid_operation' => true],
                '192.168.1.150'
            );
        }
        
        $rapidOperationDetected = $this->securityMonitor->detectOperationAbnormality(
            $userId,
            OperationLog::ACTION_DECRYPT_PASSWORD,
            OperationLog::RESOURCE_ENTRY
        );
        $this->assertTrue($rapidOperationDetected, "快速操作异常未被检测到");
        
        // 5. 验证安全警报创建
        $alerts = SecurityAlert::where('user_id', $userId)->select();
        $this->assertGreaterThan(0, count($alerts), "安全警报未创建");
        
        // 6. 测试安全检查功能
        $securityCheckResults = $this->securityMonitor->performSecurityCheck();
        $this->assertIsArray($securityCheckResults, "安全检查结果格式错误");
        $this->assertArrayHasKey('checks', $securityCheckResults, "安全检查结果缺少检查项");
    }
    
    /**
     * 测试数据加密完整流程
     */
    public function testCompleteDataEncryptionFlow()
    {
        $sensitiveData = [
            'password1' => 'SuperSecretPassword123!',
            'password2' => '这是一个中文密码456',
            'password3' => 'Complex!P@ssw0rd#With$pecial&Characters',
        ];
        
        $encryptedEntries = [];
        
        // 1. 创建加密条目
        foreach ($sensitiveData as $key => $password) {
            $entry = new Entry();
            $entry->save([
                'user_id' => $this->normalUser->id,
                'site_name' => "Test Site {$key}",
                'site_url' => "https://test{$key}.com",
                'username' => "user{$key}",
                'password_encrypted' => EncryptionService::encrypt($password),
                'notes' => "Test notes for {$key}",
            ]);
            
            $encryptedEntries[$key] = $entry;
        }
        
        // 2. 验证数据库中的数据已加密
        foreach ($encryptedEntries as $key => $entry) {
            $dbEntry = Entry::find($entry->id);
            $this->assertNotEquals($sensitiveData[$key], $dbEntry->password_encrypted, 
                "密码未在数据库中加密");
        }
        
        // 3. 测试数据解密
        foreach ($encryptedEntries as $key => $entry) {
            $decryptedPassword = EncryptionService::decrypt($entry->password_encrypted);
            $this->assertEquals($sensitiveData[$key], $decryptedPassword, 
                "密码解密失败: {$key}");
            
            // 记录解密操作日志
            OperationLog::record(
                $this->normalUser->id,
                OperationLog::ACTION_DECRYPT_PASSWORD,
                OperationLog::RESOURCE_ENTRY,
                $entry->id,
                ['decryption_test' => true]
            );
        }
        
        // 4. 验证解密操作被记录
        $decryptLogs = OperationLog::where('user_id', $this->normalUser->id)
                                 ->where('action', OperationLog::ACTION_DECRYPT_PASSWORD)
                                 ->select();
        $this->assertEquals(3, count($decryptLogs), "解密操作日志记录不完整");
        
        // 5. 测试批量数据处理的安全性
        $batchDecryptCount = 0;
        foreach ($encryptedEntries as $entry) {
            try {
                $decrypted = EncryptionService::decrypt($entry->password_encrypted);
                if (!empty($decrypted)) {
                    $batchDecryptCount++;
                }
            } catch (Exception $e) {
                $this->fail("批量解密失败: " . $e->getMessage());
            }
        }
        
        $this->assertEquals(3, $batchDecryptCount, "批量解密处理失败");
        
        // 清理测试数据
        foreach ($encryptedEntries as $entry) {
            $entry->delete();
        }
    }
    
    /**
     * 测试跨功能安全集成
     */
    public function testCrossFunctionalSecurityIntegration()
    {
        // 1. 设置复杂的测试场景
        Session::set('user_id', $this->normalUser->id);
        Session::set('login_time', time());
        Session::set('last_activity', time());
        
        // 2. 创建分层权限结构
        $loginGroup = new Group();
        $loginGroup->save([
            'owner_id' => $this->adminUser->id,
            'name' => 'Login Level Group',
            'permission_level' => 'login_view',
        ]);
        
        $verifyGroup = new Group();
        $verifyGroup->save([
            'owner_id' => $this->adminUser->id,
            'name' => 'Verify Level Group',
            'permission_level' => 'verify_view',
        ]);
        
        $realnameGroup = new Group();
        $realnameGroup->save([
            'owner_id' => $this->adminUser->id,
            'name' => 'Realname Level Group',
            'permission_level' => 'realname_view',
        ]);
        
        // 3. 为每个分组创建条目
        $groups = [$loginGroup, $verifyGroup, $realnameGroup];
        $entries = [];
        
        foreach ($groups as $group) {
            $entry = new Entry();
            $entry->save([
                'user_id' => $this->adminUser->id,
                'group_id' => $group->id,
                'site_name' => "Site for {$group->name}",
                'site_url' => "https://{$group->id}.com",
                'username' => "user{$group->id}",
                'password_encrypted' => EncryptionService::encrypt("Password{$group->id}"),
            ]);
            $entries[] = $entry;
        }
        
        // 4. 授予普通用户不同级别的权限
        $permissions = [
            ['group_id' => $loginGroup->id, 'level' => 'login_view'],
            ['group_id' => $verifyGroup->id, 'level' => 'verify_view'],
            ['group_id' => $realnameGroup->id, 'level' => 'realname_view'],
        ];
        
        foreach ($permissions as $perm) {
            $groupPermission = new GroupPermission();
            $groupPermission->save([
                'group_id' => $perm['group_id'],
                'user_id' => $this->normalUser->id,
                'permission_level' => $perm['level'],
                'granted_by' => $this->adminUser->id,
            ]);
        }
        
        // 5. 测试权限级别访问
        $accessResults = [];
        
        foreach ($groups as $group) {
            $accessCheck = PermissionService::checkGroupAccess(
                $this->normalUser->id,
                $group->id,
                $group->permission_level
            );
            $accessResults[$group->permission_level] = $accessCheck;
        }
        
        // 6. 验证权限控制结果
        $this->assertTrue($accessResults['login_view']['has_access'], 
            "登录级别权限访问失败");
        $this->assertFalse($accessResults['verify_view']['has_access'], 
            "验证级别权限应该被拒绝（用户未验证）");
        $this->assertFalse($accessResults['realname_view']['has_access'], 
            "实名级别权限应该被拒绝（用户未实名认证）");
        
        // 7. 模拟用户认证升级
        $this->normalUser->is_real_name_verified = true;
        $this->normalUser->is_face_verified = true;
        $this->normalUser->save();
        
        // 8. 重新测试权限访问
        foreach ($groups as $group) {
            $accessCheck = PermissionService::checkGroupAccess(
                $this->normalUser->id,
                $group->id,
                $group->permission_level
            );
            $this->assertTrue($accessCheck['has_access'], 
                "认证升级后权限访问失败: {$group->permission_level}");
        }
        
        // 9. 测试安全监控在复杂场景下的表现
        for ($i = 0; $i < 10; $i++) {
            foreach ($entries as $entry) {
                OperationLog::record(
                    $this->normalUser->id,
                    OperationLog::ACTION_DECRYPT_PASSWORD,
                    OperationLog::RESOURCE_ENTRY,
                    $entry->id
                );
            }
        }
        
        $abnormalityDetected = $this->securityMonitor->detectOperationAbnormality(
            $this->normalUser->id,
            OperationLog::ACTION_DECRYPT_PASSWORD,
            OperationLog::RESOURCE_ENTRY
        );
        
        $this->assertTrue($abnormalityDetected, "复杂场景下的异常检测失败");
        
        // 清理测试数据
        foreach ($entries as $entry) {
            $entry->delete();
        }
        foreach ($groups as $group) {
            $group->delete();
        }
    }
    
    /**
     * 模拟用户登录
     */
    private function simulateUserLogin($user, $password)
    {
        // 验证密码
        if (!password_verify($password, $user->password_hash)) {
            return false;
        }
        
        // 设置会话
        Session::set('user_id', $user->id);
        Session::set('login_time', time());
        Session::set('last_activity', time());
        Session::set('login_ip', '192.168.1.100');
        
        // 记录登录日志
        OperationLog::record(
            $user->id,
            OperationLog::ACTION_LOGIN,
            OperationLog::RESOURCE_SYSTEM,
            null,
            ['login_success' => true],
            '192.168.1.100'
        );
        
        return true;
    }
    
    /**
     * 检查条目访问权限
     */
    private function checkEntryAccess($userId, $entryId)
    {
        $entry = Entry::find($entryId);
        if (!$entry) {
            return false;
        }
        
        return $entry->user_id == $userId;
    }
    
    /**
     * 创建模拟Request对象
     */
    private function createMockRequest($ip = '192.168.1.100')
    {
        $request = $this->createMock(Request::class);
        
        $request->method('ip')
                ->willReturn($ip);
        
        $request->method('header')
                ->willReturn('Mozilla/5.0 (Test Browser)');
        
        $request->method('isAjax')
                ->willReturn(false);
        
        return $request;
    }
}