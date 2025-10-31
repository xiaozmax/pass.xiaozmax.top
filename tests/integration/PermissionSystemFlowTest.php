<?php
namespace tests\integration;

use PHPUnit\Framework\TestCase;
use app\common\model\User;
use app\common\model\Group;
use app\common\model\GroupPermission;
use app\common\model\Entry;
use app\common\service\PermissionService;
use app\http\middleware\Permission as PermissionMiddleware;
use think\Db;
use think\Request;

/**
 * 权限系统集成测试
 * 需求: 4.4, 5.1, 5.2, 5.3, 5.4 - 跨用户分组访问和权限控制测试
 */
class PermissionSystemFlowTest extends TestCase
{
    private $groupOwner;
    private $normalUser;
    private $realnameUser;
    private $testGroup;
    private $testEntries = [];
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // 清理测试数据
        $this->cleanupTestData();
        
        // 创建测试用户
        $this->createTestUsers();
        
        // 创建测试分组和密码条目
        $this->createTestGroupAndEntries();
    }
    
    protected function tearDown(): void
    {
        $this->cleanupTestData();
        parent::tearDown();
    }
    
    private function cleanupTestData()
    {
        try {
            Db::name('entries')->where('site_name', 'like', 'test_%')->delete();
            Db::name('group_permissions')->where('1=1')->delete();
            Db::name('groups')->where('name', 'like', 'test_%')->delete();
            Db::name('users')->where('username', 'like', 'test_%')->delete();
        } catch (\Exception $e) {
            // 忽略清理错误
        }
    }
    
    private function createTestUsers()
    {
        // 分组所有者（已实名认证）
        $this->groupOwner = new User();
        $this->groupOwner->username = 'test_owner_' . time();
        $this->groupOwner->email = 'test_owner_' . time() . '@test.com';
        $this->groupOwner->password_hash = password_hash('test123', PASSWORD_DEFAULT);
        $this->groupOwner->is_real_name_verified = 1;
        $this->groupOwner->is_face_verified = 1;
        $this->groupOwner->real_name = '测试分组所有者';
        $this->groupOwner->save();
        
        // 普通用户（未实名认证）
        $this->normalUser = new User();
        $this->normalUser->username = 'test_normal_' . time();
        $this->normalUser->email = 'test_normal_' . time() . '@test.com';
        $this->normalUser->password_hash = password_hash('test123', PASSWORD_DEFAULT);
        $this->normalUser->is_real_name_verified = 0;
        $this->normalUser->is_face_verified = 0;
        $this->normalUser->save();
        
        // 实名认证用户
        $this->realnameUser = new User();
        $this->realnameUser->username = 'test_realname_' . time();
        $this->realnameUser->email = 'test_realname_' . time() . '@test.com';
        $this->realnameUser->password_hash = password_hash('test123', PASSWORD_DEFAULT);
        $this->realnameUser->is_real_name_verified = 1;
        $this->realnameUser->is_face_verified = 1;
        $this->realnameUser->real_name = '测试实名用户';
        $this->realnameUser->save();
    }
    
    private function createTestGroupAndEntries()
    {
        // 创建测试分组
        $this->testGroup = new Group();
        $this->testGroup->owner_id = $this->groupOwner->id;
        $this->testGroup->name = 'test_shared_group_' . time();
        $this->testGroup->description = '测试共享分组';
        $this->testGroup->permission_level = Group::PERMISSION_LOGIN_VIEW;
        $this->testGroup->save();
        
        // 创建测试密码条目
        for ($i = 1; $i <= 3; $i++) {
            $entry = new Entry();
            $entry->user_id = $this->groupOwner->id;
            $entry->group_id = $this->testGroup->id;
            $entry->site_name = "test_site_{$i}_" . time();
            $entry->site_url = "https://test{$i}.example.com";
            $entry->username = "testuser{$i}";
            $entry->password_encrypted = "encrypted_password_{$i}";
            $entry->notes = "测试密码条目 {$i}";
            $entry->save();
            
            $this->testEntries[] = $entry;
        }
    }
    
    /**
     * 测试完整的权限授权流程
     */
    public function testCompletePermissionGrantFlow()
    {
        // 1. 初始状态：普通用户无权限访问分组
        $accessCheck = PermissionService::checkGroupAccess($this->normalUser->id, $this->testGroup->id);
        $this->assertFalse($accessCheck['success']);
        $this->assertEquals('NO_PERMISSION', $accessCheck['error_code']);
        
        // 2. 分组所有者授权普通用户登录查看权限
        $grantResult = $this->testGroup->grantUserAccess(
            $this->normalUser->id, 
            Group::PERMISSION_LOGIN_VIEW, 
            $this->groupOwner->id
        );
        $this->assertTrue($grantResult);
        
        // 3. 验证权限授权成功
        $accessCheck = PermissionService::checkGroupAccess($this->normalUser->id, $this->testGroup->id);
        $this->assertTrue($accessCheck['success']);
        $this->assertTrue($accessCheck['has_access']);
        $this->assertEquals('login_view', $accessCheck['user_level']);
        
        // 4. 升级权限到验证查看
        $upgradeResult = $this->testGroup->grantUserAccess(
            $this->normalUser->id, 
            Group::PERMISSION_VERIFY_VIEW, 
            $this->groupOwner->id
        );
        $this->assertTrue($upgradeResult);
        
        // 5. 验证权限升级成功，但需要额外验证
        $accessCheck = PermissionService::checkGroupAccess($this->normalUser->id, $this->testGroup->id);
        $this->assertFalse($accessCheck['success']);
        $this->assertEquals('VERIFICATION_REQUIRED', $accessCheck['error_code']);
        
        // 6. 模拟通过验证
        session('verified_at', time());
        $accessCheck = PermissionService::checkGroupAccess($this->normalUser->id, $this->testGroup->id);
        $this->assertTrue($accessCheck['success']);
        $this->assertTrue($accessCheck['has_access']);
        $this->assertEquals('verify_view', $accessCheck['user_level']);
        
        // 7. 撤销权限
        $revokeResult = $this->testGroup->revokeUserAccess($this->normalUser->id);
        $this->assertTrue($revokeResult);
        
        // 8. 验证权限撤销成功
        $accessCheck = PermissionService::checkGroupAccess($this->normalUser->id, $this->testGroup->id);
        $this->assertFalse($accessCheck['success']);
        $this->assertEquals('NO_PERMISSION', $accessCheck['error_code']);
        
        // 清理session
        session('verified_at', null);
    }
    
    /**
     * 测试实名认证权限流程
     */
    public function testRealnamePermissionFlow()
    {
        // 1. 授权普通用户实名查看权限
        $grantResult = $this->testGroup->grantUserAccess(
            $this->normalUser->id, 
            Group::PERMISSION_REALNAME_VIEW, 
            $this->groupOwner->id
        );
        $this->assertTrue($grantResult);
        
        // 2. 普通用户（未实名认证）无法访问
        $accessCheck = PermissionService::checkGroupAccess($this->normalUser->id, $this->testGroup->id);
        $this->assertFalse($accessCheck['success']);
        $this->assertEquals('REALNAME_REQUIRED', $accessCheck['error_code']);
        
        // 3. 授权实名认证用户相同权限
        $grantResult = $this->testGroup->grantUserAccess(
            $this->realnameUser->id, 
            Group::PERMISSION_REALNAME_VIEW, 
            $this->groupOwner->id
        );
        $this->assertTrue($grantResult);
        
        // 4. 实名认证用户可以访问
        $accessCheck = PermissionService::checkGroupAccess($this->realnameUser->id, $this->testGroup->id);
        $this->assertTrue($accessCheck['success']);
        $this->assertTrue($accessCheck['has_access']);
        $this->assertEquals('realname_view', $accessCheck['user_level']);
        
        // 5. 普通用户完成实名认证后可以访问
        $this->normalUser->is_real_name_verified = 1;
        $this->normalUser->save();
        
        $accessCheck = PermissionService::checkGroupAccess($this->normalUser->id, $this->testGroup->id);
        $this->assertTrue($accessCheck['success']);
        $this->assertTrue($accessCheck['has_access']);
        $this->assertEquals('realname_view', $accessCheck['user_level']);
    }
    
    /**
     * 测试跨用户分组访问流程
     */
    public function testCrossUserGroupAccessFlow()
    {
        // 1. 授权多个用户不同权限级别
        $this->testGroup->grantUserAccess(
            $this->normalUser->id, 
            Group::PERMISSION_LOGIN_VIEW, 
            $this->groupOwner->id
        );
        
        $this->testGroup->grantUserAccess(
            $this->realnameUser->id, 
            Group::PERMISSION_REALNAME_VIEW, 
            $this->groupOwner->id
        );
        
        // 2. 获取分组所有者的可访问分组列表
        $ownerGroups = PermissionService::getUserAccessibleGroups($this->groupOwner->id);
        $this->assertTrue($ownerGroups['success']);
        $this->assertCount(1, $ownerGroups['groups']);
        $this->assertTrue($ownerGroups['groups'][0]['is_owner']);
        
        // 3. 获取普通用户的可访问分组列表
        $normalUserGroups = PermissionService::getUserAccessibleGroups($this->normalUser->id);
        $this->assertTrue($normalUserGroups['success']);
        $this->assertCount(1, $normalUserGroups['groups']);
        $this->assertFalse($normalUserGroups['groups'][0]['is_owner']);
        $this->assertEquals('login_view', $normalUserGroups['groups'][0]['access_level']);
        
        // 4. 获取实名用户的可访问分组列表
        $realnameUserGroups = PermissionService::getUserAccessibleGroups($this->realnameUser->id);
        $this->assertTrue($realnameUserGroups['success']);
        $this->assertCount(1, $realnameUserGroups['groups']);
        $this->assertFalse($realnameUserGroups['groups'][0]['is_owner']);
        $this->assertEquals('realname_view', $realnameUserGroups['groups'][0]['access_level']);
        
        // 5. 测试批量权限检查
        $userIds = [$this->normalUser->id, $this->realnameUser->id];
        $batchResult = PermissionService::batchCheckGroupAccess($this->groupOwner->id, [$this->testGroup->id]);
        $this->assertTrue($batchResult['success']);
        $this->assertArrayHasKey($this->testGroup->id, $batchResult['results']);
        $this->assertTrue($batchResult['results'][$this->testGroup->id]['success']);
    }
    
    /**
     * 测试权限中间件功能
     */
    public function testPermissionMiddleware()
    {
        // 创建模拟请求
        $request = Request::instance();
        $request->setMethod('GET');
        
        // 模拟用户登录
        session('user_id', $this->normalUser->id);
        
        $middleware = new PermissionMiddleware();
        
        // 1. 测试未授权用户访问分组
        $next = function($req) { return 'success'; };
        
        try {
            $response = $middleware->handle($request, $next, 'login_view', $this->testGroup->id);
            // 应该返回错误响应而不是继续执行
            $this->assertNotEquals('success', $response);
        } catch (\Exception $e) {
            // 预期会有重定向或错误
            $this->assertTrue(true);
        }
        
        // 2. 授权用户后测试访问
        $this->testGroup->grantUserAccess(
            $this->normalUser->id, 
            Group::PERMISSION_LOGIN_VIEW, 
            $this->groupOwner->id
        );
        
        $response = $middleware->handle($request, $next, 'login_view', $this->testGroup->id);
        $this->assertEquals('success', $response);
        
        // 3. 测试权限级别不足
        try {
            $response = $middleware->handle($request, $next, 'verify_view', $this->testGroup->id);
            $this->assertNotEquals('success', $response);
        } catch (\Exception $e) {
            $this->assertTrue(true);
        }
        
        // 清理session
        session('user_id', null);
    }
    
    /**
     * 测试权限管理功能
     */
    public function testPermissionManagement()
    {
        // 1. 测试分组管理权限检查
        $canManage = PermissionService::canManageGroup($this->groupOwner->id, $this->testGroup->id);
        $this->assertTrue($canManage['success']);
        $this->assertTrue($canManage['can_manage']);
        
        $cannotManage = PermissionService::canManageGroup($this->normalUser->id, $this->testGroup->id);
        $this->assertFalse($cannotManage['success']);
        $this->assertFalse($cannotManage['can_manage']);
        
        // 2. 测试批量授权
        $userIds = [$this->normalUser->id, $this->realnameUser->id];
        $batchResult = GroupPermission::batchGrantPermissions(
            $this->testGroup->id, 
            $userIds, 
            Group::PERMISSION_VERIFY_VIEW, 
            $this->groupOwner->id
        );
        $this->assertTrue($batchResult);
        
        // 3. 验证批量授权结果
        foreach ($userIds as $userId) {
            $permission = GroupPermission::getUserGroupPermission($this->testGroup->id, $userId);
            $this->assertNotNull($permission);
            $this->assertEquals(Group::PERMISSION_VERIFY_VIEW, $permission->permission_level);
        }
        
        // 4. 测试权限统计
        $groupPermissions = GroupPermission::getGroupPermissions($this->testGroup->id, true);
        $this->assertCount(2, $groupPermissions);
        
        $userPermissions = GroupPermission::getUserPermissions($this->normalUser->id, true);
        $this->assertCount(1, $userPermissions);
    }
    
    /**
     * 测试权限级别验证
     */
    public function testPermissionLevelValidation()
    {
        // 1. 测试权限级别选项
        $options = PermissionService::getPermissionLevelOptions();
        $this->assertIsArray($options);
        $this->assertCount(3, $options);
        
        // 2. 测试权限级别比较
        $comparison = PermissionService::comparePermissionLevels('login_view', 'verify_view');
        $this->assertFalse($comparison['sufficient']);
        
        $comparison = PermissionService::comparePermissionLevels('realname_view', 'login_view');
        $this->assertTrue($comparison['sufficient']);
        
        // 3. 测试权限级别检查
        $hasPermission = GroupPermission::hasGroupPermission(
            $this->testGroup->id, 
            $this->normalUser->id, 
            Group::PERMISSION_LOGIN_VIEW
        );
        $this->assertFalse($hasPermission); // 用户还没有权限
        
        // 授权后再次检查
        $this->testGroup->grantUserAccess(
            $this->normalUser->id, 
            Group::PERMISSION_LOGIN_VIEW, 
            $this->groupOwner->id
        );
        
        $hasPermission = GroupPermission::hasGroupPermission(
            $this->testGroup->id, 
            $this->normalUser->id, 
            Group::PERMISSION_LOGIN_VIEW
        );
        $this->assertTrue($hasPermission);
    }
    
    /**
     * 测试边界情况和错误处理
     */
    public function testEdgeCasesAndErrorHandling()
    {
        // 1. 测试不存在的用户
        $result = PermissionService::checkGroupAccess(99999, $this->testGroup->id);
        $this->assertFalse($result['success']);
        $this->assertEquals('USER_NOT_FOUND', $result['error_code']);
        
        // 2. 测试不存在的分组
        $result = PermissionService::checkGroupAccess($this->normalUser->id, 99999);
        $this->assertFalse($result['success']);
        $this->assertEquals('GROUP_NOT_FOUND', $result['error_code']);
        
        // 3. 测试重复授权
        $this->testGroup->grantUserAccess(
            $this->normalUser->id, 
            Group::PERMISSION_LOGIN_VIEW, 
            $this->groupOwner->id
        );
        
        // 再次授权应该更新权限级别
        $result = $this->testGroup->grantUserAccess(
            $this->normalUser->id, 
            Group::PERMISSION_VERIFY_VIEW, 
            $this->groupOwner->id
        );
        $this->assertTrue($result);
        
        $permission = GroupPermission::getUserGroupPermission($this->testGroup->id, $this->normalUser->id);
        $this->assertEquals(Group::PERMISSION_VERIFY_VIEW, $permission->permission_level);
        
        // 4. 测试撤销不存在的权限
        $result = $this->testGroup->revokeUserAccess(99999);
        $this->assertFalse($result);
        
        // 5. 测试无效权限级别
        $result = $this->testGroup->grantUserAccess(
            $this->normalUser->id, 
            'invalid_level', 
            $this->groupOwner->id
        );
        $this->assertFalse($result);
    }
}