<?php
namespace tests\unit;

use PHPUnit\Framework\TestCase;
use app\common\service\PermissionService;
use app\common\model\User;
use app\common\model\Group;
use app\common\model\GroupPermission;
use think\Db;

/**
 * PermissionService 权限验证服务测试
 * 需求: 4.4, 5.1, 5.2, 5.3, 5.4 - 权限验证和授权功能测试
 */
class PermissionServiceTest extends TestCase
{
    private $testUser1;
    private $testUser2;
    private $testGroup;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // 清理测试数据
        $this->cleanupTestData();
        
        // 创建测试用户
        $this->testUser1 = new User();
        $this->testUser1->username = 'test_owner_' . time();
        $this->testUser1->email = 'test_owner_' . time() . '@test.com';
        $this->testUser1->password_hash = password_hash('test123', PASSWORD_DEFAULT);
        $this->testUser1->is_real_name_verified = 1;
        $this->testUser1->is_face_verified = 1;
        $this->testUser1->real_name = '测试用户1';
        $this->testUser1->save();
        
        $this->testUser2 = new User();
        $this->testUser2->username = 'test_member_' . time();
        $this->testUser2->email = 'test_member_' . time() . '@test.com';
        $this->testUser2->password_hash = password_hash('test123', PASSWORD_DEFAULT);
        $this->testUser2->is_real_name_verified = 0;
        $this->testUser2->is_face_verified = 0;
        $this->testUser2->save();
        
        // 创建测试分组
        $this->testGroup = new Group();
        $this->testGroup->owner_id = $this->testUser1->id;
        $this->testGroup->name = 'test_group_' . time();
        $this->testGroup->description = '测试分组';
        $this->testGroup->permission_level = Group::PERMISSION_LOGIN_VIEW;
        $this->testGroup->save();
    }
    
    protected function tearDown(): void
    {
        $this->cleanupTestData();
        parent::tearDown();
    }
    
    private function cleanupTestData()
    {
        try {
            Db::name('group_permissions')->where('1=1')->delete();
            Db::name('groups')->where('name', 'like', 'test_%')->delete();
            Db::name('users')->where('username', 'like', 'test_%')->delete();
        } catch (\Exception $e) {
            // 忽略清理错误
        }
    }
    
    /**
     * 测试权限级别比较功能
     */
    public function testComparePermissionLevels()
    {
        // 测试相同级别
        $result = PermissionService::comparePermissionLevels('login_view', 'login_view');
        $this->assertTrue($result['sufficient']);
        $this->assertEquals(1, $result['user_value']);
        $this->assertEquals(1, $result['required_value']);
        
        // 测试权限不足
        $result = PermissionService::comparePermissionLevels('login_view', 'verify_view');
        $this->assertFalse($result['sufficient']);
        $this->assertEquals(1, $result['user_value']);
        $this->assertEquals(2, $result['required_value']);
        
        // 测试权限充足
        $result = PermissionService::comparePermissionLevels('realname_view', 'login_view');
        $this->assertTrue($result['sufficient']);
        $this->assertEquals(3, $result['user_value']);
        $this->assertEquals(1, $result['required_value']);
        
        // 测试所有者权限
        $result = PermissionService::comparePermissionLevels('owner', 'realname_view');
        $this->assertTrue($result['sufficient']);
        $this->assertEquals(99, $result['user_value']);
        $this->assertEquals(3, $result['required_value']);
    }
    
    /**
     * 测试用户认证级别检查
     */
    public function testCheckUserAuthLevel()
    {
        // 测试登录查看权限（总是通过）
        $result = PermissionService::checkUserAuthLevel($this->testUser1, 'login_view');
        $this->assertTrue($result['success']);
        
        // 测试验证查看权限（需要session验证）
        $result = PermissionService::checkUserAuthLevel($this->testUser1, 'verify_view');
        $this->assertFalse($result['success']);
        $this->assertEquals('VERIFICATION_REQUIRED', $result['error_code']);
        
        // 模拟验证状态
        session('verified_at', time());
        $result = PermissionService::checkUserAuthLevel($this->testUser1, 'verify_view');
        $this->assertTrue($result['success']);
        
        // 测试实名查看权限（已实名认证用户）
        $result = PermissionService::checkUserAuthLevel($this->testUser1, 'realname_view');
        $this->assertTrue($result['success']);
        
        // 测试实名查看权限（未实名认证用户）
        $result = PermissionService::checkUserAuthLevel($this->testUser2, 'realname_view');
        $this->assertFalse($result['success']);
        $this->assertEquals('REALNAME_REQUIRED', $result['error_code']);
        
        // 测试所有者权限
        $result = PermissionService::checkUserAuthLevel($this->testUser1, 'owner');
        $this->assertTrue($result['success']);
        
        // 清理session
        session('verified_at', null);
    }
    
    /**
     * 测试分组访问权限检查 - 分组所有者
     */
    public function testCheckGroupAccessOwner()
    {
        $result = PermissionService::checkGroupAccess($this->testUser1->id, $this->testGroup->id);
        
        $this->assertTrue($result['success']);
        $this->assertTrue($result['has_access']);
        $this->assertEquals('owner', $result['user_level']);
        $this->assertTrue($result['is_owner']);
    }
    
    /**
     * 测试分组访问权限检查 - 无权限用户
     */
    public function testCheckGroupAccessNoPermission()
    {
        $result = PermissionService::checkGroupAccess($this->testUser2->id, $this->testGroup->id);
        
        $this->assertFalse($result['success']);
        $this->assertFalse($result['has_access']);
        $this->assertEquals('NO_PERMISSION', $result['error_code']);
        $this->assertNull($result['user_level']);
        $this->assertFalse($result['is_owner']);
    }
    
    /**
     * 测试分组访问权限检查 - 登录查看权限
     */
    public function testCheckGroupAccessLoginView()
    {
        // 授权用户登录查看权限
        $permission = new GroupPermission();
        $permission->group_id = $this->testGroup->id;
        $permission->user_id = $this->testUser2->id;
        $permission->permission_level = 'login_view';
        $permission->granted_by = $this->testUser1->id;
        $permission->save();
        
        $result = PermissionService::checkGroupAccess($this->testUser2->id, $this->testGroup->id);
        
        $this->assertTrue($result['success']);
        $this->assertTrue($result['has_access']);
        $this->assertEquals('login_view', $result['user_level']);
        $this->assertFalse($result['is_owner']);
    }
    
    /**
     * 测试分组访问权限检查 - 验证查看权限
     */
    public function testCheckGroupAccessVerifyView()
    {
        // 授权用户验证查看权限
        $permission = new GroupPermission();
        $permission->group_id = $this->testGroup->id;
        $permission->user_id = $this->testUser2->id;
        $permission->permission_level = 'verify_view';
        $permission->granted_by = $this->testUser1->id;
        $permission->save();
        
        // 未验证状态
        $result = PermissionService::checkGroupAccess($this->testUser2->id, $this->testGroup->id);
        $this->assertFalse($result['success']);
        $this->assertFalse($result['has_access']);
        $this->assertEquals('VERIFICATION_REQUIRED', $result['error_code']);
        
        // 已验证状态
        session('verified_at', time());
        $result = PermissionService::checkGroupAccess($this->testUser2->id, $this->testGroup->id);
        $this->assertTrue($result['success']);
        $this->assertTrue($result['has_access']);
        $this->assertEquals('verify_view', $result['user_level']);
        
        session('verified_at', null);
    }
    
    /**
     * 测试分组访问权限检查 - 实名查看权限
     */
    public function testCheckGroupAccessRealnameView()
    {
        // 授权用户实名查看权限
        $permission = new GroupPermission();
        $permission->group_id = $this->testGroup->id;
        $permission->user_id = $this->testUser2->id;
        $permission->permission_level = 'realname_view';
        $permission->granted_by = $this->testUser1->id;
        $permission->save();
        
        // 未实名认证用户
        $result = PermissionService::checkGroupAccess($this->testUser2->id, $this->testGroup->id);
        $this->assertFalse($result['success']);
        $this->assertFalse($result['has_access']);
        $this->assertEquals('REALNAME_REQUIRED', $result['error_code']);
        
        // 已实名认证用户
        $this->testUser2->is_real_name_verified = 1;
        $this->testUser2->save();
        
        $result = PermissionService::checkGroupAccess($this->testUser2->id, $this->testGroup->id);
        $this->assertTrue($result['success']);
        $this->assertTrue($result['has_access']);
        $this->assertEquals('realname_view', $result['user_level']);
    }
    
    /**
     * 测试权限级别不足的情况
     */
    public function testCheckGroupAccessInsufficientLevel()
    {
        // 授权用户登录查看权限
        $permission = new GroupPermission();
        $permission->group_id = $this->testGroup->id;
        $permission->user_id = $this->testUser2->id;
        $permission->permission_level = 'login_view';
        $permission->granted_by = $this->testUser1->id;
        $permission->save();
        
        // 要求验证查看权限
        $result = PermissionService::checkGroupAccess($this->testUser2->id, $this->testGroup->id, 'verify_view');
        
        $this->assertFalse($result['success']);
        $this->assertFalse($result['has_access']);
        $this->assertEquals('INSUFFICIENT_PERMISSION', $result['error_code']);
        $this->assertEquals('login_view', $result['user_level']);
        $this->assertEquals('verify_view', $result['required_level']);
    }
    
    /**
     * 测试获取用户可访问分组列表
     */
    public function testGetUserAccessibleGroups()
    {
        // 创建另一个分组
        $testGroup2 = new Group();
        $testGroup2->owner_id = $this->testUser2->id;
        $testGroup2->name = 'test_group2_' . time();
        $testGroup2->description = '测试分组2';
        $testGroup2->permission_level = Group::PERMISSION_VERIFY_VIEW;
        $testGroup2->save();
        
        // 授权用户1访问用户2的分组
        $permission = new GroupPermission();
        $permission->group_id = $testGroup2->id;
        $permission->user_id = $this->testUser1->id;
        $permission->permission_level = 'login_view';
        $permission->granted_by = $this->testUser2->id;
        $permission->save();
        
        $result = PermissionService::getUserAccessibleGroups($this->testUser1->id);
        
        $this->assertTrue($result['success']);
        $this->assertIsArray($result['groups']);
        $this->assertCount(2, $result['groups']); // 拥有的分组 + 被授权的分组
        
        // 检查拥有的分组
        $ownedGroup = array_filter($result['groups'], function($item) {
            return $item['is_owner'] === true;
        });
        $this->assertCount(1, $ownedGroup);
        
        // 检查被授权的分组
        $sharedGroup = array_filter($result['groups'], function($item) {
            return $item['is_owner'] === false;
        });
        $this->assertCount(1, $sharedGroup);
        
        // 清理
        $testGroup2->delete();
    }
    
    /**
     * 测试分组管理权限检查
     */
    public function testCanManageGroup()
    {
        // 分组所有者可以管理
        $result = PermissionService::canManageGroup($this->testUser1->id, $this->testGroup->id);
        $this->assertTrue($result['success']);
        $this->assertTrue($result['can_manage']);
        $this->assertTrue($result['is_owner']);
        
        // 非所有者不能管理
        $result = PermissionService::canManageGroup($this->testUser2->id, $this->testGroup->id);
        $this->assertFalse($result['success']);
        $this->assertFalse($result['can_manage']);
        $this->assertFalse($result['is_owner']);
        $this->assertEquals('NOT_GROUP_OWNER', $result['error_code']);
        
        // 不存在的分组
        $result = PermissionService::canManageGroup($this->testUser1->id, 99999);
        $this->assertFalse($result['success']);
        $this->assertFalse($result['can_manage']);
        $this->assertEquals('GROUP_NOT_FOUND', $result['error_code']);
    }
    
    /**
     * 测试批量权限检查
     */
    public function testBatchCheckGroupAccess()
    {
        // 创建另一个分组
        $testGroup2 = new Group();
        $testGroup2->owner_id = $this->testUser1->id;
        $testGroup2->name = 'test_group2_' . time();
        $testGroup2->description = '测试分组2';
        $testGroup2->permission_level = Group::PERMISSION_LOGIN_VIEW;
        $testGroup2->save();
        
        $groupIds = [$this->testGroup->id, $testGroup2->id];
        $result = PermissionService::batchCheckGroupAccess($this->testUser1->id, $groupIds);
        
        $this->assertTrue($result['success']);
        $this->assertIsArray($result['results']);
        $this->assertCount(2, $result['results']);
        
        // 检查每个分组的权限结果
        foreach ($groupIds as $groupId) {
            $this->assertArrayHasKey($groupId, $result['results']);
            $groupResult = $result['results'][$groupId];
            $this->assertTrue($groupResult['success']);
            $this->assertTrue($groupResult['has_access']);
            $this->assertEquals('owner', $groupResult['user_level']);
        }
        
        // 清理
        $testGroup2->delete();
    }
    
    /**
     * 测试权限级别选项
     */
    public function testGetPermissionLevelOptions()
    {
        $options = PermissionService::getPermissionLevelOptions();
        
        $this->assertIsArray($options);
        $this->assertCount(3, $options);
        
        $expectedLevels = ['login_view', 'verify_view', 'realname_view'];
        foreach ($expectedLevels as $level) {
            $this->assertArrayHasKey($level, $options);
            $this->assertArrayHasKey('value', $options[$level]);
            $this->assertArrayHasKey('text', $options[$level]);
            $this->assertArrayHasKey('description', $options[$level]);
            $this->assertArrayHasKey('level', $options[$level]);
            $this->assertArrayHasKey('auth_required', $options[$level]);
        }
        
        // 检查权限级别数值
        $this->assertEquals(1, $options['login_view']['level']);
        $this->assertEquals(2, $options['verify_view']['level']);
        $this->assertEquals(3, $options['realname_view']['level']);
    }
    
    /**
     * 测试错误情况处理
     */
    public function testErrorHandling()
    {
        // 不存在的用户
        $result = PermissionService::checkGroupAccess(99999, $this->testGroup->id);
        $this->assertFalse($result['success']);
        $this->assertEquals('USER_NOT_FOUND', $result['error_code']);
        
        // 不存在的分组
        $result = PermissionService::checkGroupAccess($this->testUser1->id, 99999);
        $this->assertFalse($result['success']);
        $this->assertEquals('GROUP_NOT_FOUND', $result['error_code']);
        
        // 无效的权限级别
        $result = PermissionService::checkUserAuthLevel($this->testUser1, 'invalid_level');
        $this->assertFalse($result['success']);
        $this->assertEquals('INVALID_PERMISSION_LEVEL', $result['error_code']);
    }
}