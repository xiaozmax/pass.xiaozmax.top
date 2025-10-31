<?php

use PHPUnit\Framework\TestCase;
use app\common\model\GroupPermission;
use app\common\model\Group;
use app\common\model\User;

/**
 * 分组权限模型测试
 * 需求: 4.1 - 分组权限设置和授权功能
 */
class GroupPermissionModelTest extends TestCase
{
    protected $owner;
    protected $grantedUser;
    protected $testGroup;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // 清理测试数据
        GroupPermission::where('1=1')->delete();
        Group::where('1=1')->delete();
        User::where('1=1')->delete();
        
        // 创建分组所有者
        $this->owner = new User();
        $this->owner->save([
            'username' => 'owner',
            'email' => 'owner@example.com',
            'password_hash' => 'password123'
        ]);
        
        // 创建被授权用户
        $this->grantedUser = new User();
        $this->grantedUser->save([
            'username' => 'granteduser',
            'email' => 'granted@example.com',
            'password_hash' => 'password123',
            'is_real_name_verified' => 1
        ]);
        
        // 创建测试分组
        $this->testGroup = new Group();
        $this->testGroup->save([
            'owner_id' => $this->owner->id,
            'name' => '测试分组',
            'permission_level' => Group::PERMISSION_LOGIN_VIEW
        ]);
    }
    
    protected function tearDown(): void
    {
        // 清理测试数据
        GroupPermission::where('1=1')->delete();
        Group::where('1=1')->delete();
        User::where('1=1')->delete();
        parent::tearDown();
    }
    
    /**
     * 测试权限记录创建
     */
    public function testPermissionCreation()
    {
        $permissionData = [
            'group_id' => $this->testGroup->id,
            'user_id' => $this->grantedUser->id,
            'permission_level' => GroupPermission::PERMISSION_LOGIN_VIEW,
            'granted_by' => $this->owner->id
        ];
        
        $permission = new GroupPermission();
        $result = $permission->save($permissionData);
        
        $this->assertTrue($result);
        $this->assertNotEmpty($permission->id);
        $this->assertEquals($this->testGroup->id, $permission->group_id);
        $this->assertEquals($this->grantedUser->id, $permission->user_id);
        $this->assertEquals(GroupPermission::PERMISSION_LOGIN_VIEW, $permission->permission_level);
        $this->assertEquals($this->owner->id, $permission->granted_by);
    }
    
    /**
     * 测试权限级别文本获取器
     */
    public function testPermissionLevelTextGetter()
    {
        $permission = new GroupPermission();
        $permission->save([
            'group_id' => $this->testGroup->id,
            'user_id' => $this->grantedUser->id,
            'permission_level' => GroupPermission::PERMISSION_LOGIN_VIEW,
            'granted_by' => $this->owner->id
        ]);
        
        $this->assertEquals('登录查看', $permission->permission_level_text);
        
        $permission->permission_level = GroupPermission::PERMISSION_VERIFY_VIEW;
        $permission->save();
        $this->assertEquals('验证查看', $permission->permission_level_text);
        
        $permission->permission_level = GroupPermission::PERMISSION_REALNAME_VIEW;
        $permission->save();
        $this->assertEquals('实名查看', $permission->permission_level_text);
    }
    
    /**
     * 测试权限描述获取器
     */
    public function testPermissionDescriptionGetter()
    {
        $permission = new GroupPermission();
        $permission->save([
            'group_id' => $this->testGroup->id,
            'user_id' => $this->grantedUser->id,
            'permission_level' => GroupPermission::PERMISSION_LOGIN_VIEW,
            'granted_by' => $this->owner->id
        ]);
        
        $description = $permission->permission_description;
        $this->assertStringContainsString('用户登录后即可查看', $description);
        
        $permission->permission_level = GroupPermission::PERMISSION_REALNAME_VIEW;
        $permission->save();
        $description = $permission->permission_description;
        $this->assertStringContainsString('需要实名认证', $description);
    }
    
    /**
     * 测试权限级别数值获取器
     */
    public function testPermissionLevelValueGetter()
    {
        $permission = new GroupPermission();
        $permission->save([
            'group_id' => $this->testGroup->id,
            'user_id' => $this->grantedUser->id,
            'permission_level' => GroupPermission::PERMISSION_LOGIN_VIEW,
            'granted_by' => $this->owner->id
        ]);
        
        $this->assertEquals(1, $permission->permission_level_value);
        
        $permission->permission_level = GroupPermission::PERMISSION_VERIFY_VIEW;
        $permission->save();
        $this->assertEquals(2, $permission->permission_level_value);
        
        $permission->permission_level = GroupPermission::PERMISSION_REALNAME_VIEW;
        $permission->save();
        $this->assertEquals(3, $permission->permission_level_value);
    }
    
    /**
     * 测试权限对用户的有效性检查
     */
    public function testIsValidForUser()
    {
        // 测试登录查看权限
        $permission = new GroupPermission();
        $permission->save([
            'group_id' => $this->testGroup->id,
            'user_id' => $this->grantedUser->id,
            'permission_level' => GroupPermission::PERMISSION_LOGIN_VIEW,
            'granted_by' => $this->owner->id
        ]);
        
        $this->assertTrue($permission->isValidForUser($this->grantedUser));
        
        // 测试实名查看权限
        $permission->permission_level = GroupPermission::PERMISSION_REALNAME_VIEW;
        $permission->save();
        
        // 用户已实名认证，应该有效
        $this->assertTrue($permission->isValidForUser($this->grantedUser));
        
        // 创建未实名认证的用户
        $unverifiedUser = new User();
        $unverifiedUser->save([
            'username' => 'unverified',
            'email' => 'unverified@example.com',
            'password_hash' => 'password123',
            'is_real_name_verified' => 0
        ]);
        
        // 未实名认证的用户应该无效
        $this->assertFalse($permission->isValidForUser($unverifiedUser));
    }
    
    /**
     * 测试获取用户分组权限
     */
    public function testGetUserGroupPermission()
    {
        // 创建权限记录
        $permission = new GroupPermission();
        $permission->save([
            'group_id' => $this->testGroup->id,
            'user_id' => $this->grantedUser->id,
            'permission_level' => GroupPermission::PERMISSION_VERIFY_VIEW,
            'granted_by' => $this->owner->id
        ]);
        
        // 测试获取存在的权限
        $foundPermission = GroupPermission::getUserGroupPermission(
            $this->testGroup->id, 
            $this->grantedUser->id
        );
        
        $this->assertNotNull($foundPermission);
        $this->assertEquals($permission->id, $foundPermission->id);
        $this->assertEquals(GroupPermission::PERMISSION_VERIFY_VIEW, $foundPermission->permission_level);
        
        // 测试获取不存在的权限
        $notFoundPermission = GroupPermission::getUserGroupPermission(
            $this->testGroup->id, 
            999 // 不存在的用户ID
        );
        
        $this->assertNull($notFoundPermission);
    }
    
    /**
     * 测试检查用户分组权限
     */
    public function testHasGroupPermission()
    {
        // 创建权限记录
        $permission = new GroupPermission();
        $permission->save([
            'group_id' => $this->testGroup->id,
            'user_id' => $this->grantedUser->id,
            'permission_level' => GroupPermission::PERMISSION_VERIFY_VIEW,
            'granted_by' => $this->owner->id
        ]);
        
        // 测试用户有权限
        $this->assertTrue(GroupPermission::hasGroupPermission(
            $this->testGroup->id, 
            $this->grantedUser->id
        ));
        
        // 测试用户没有权限
        $this->assertFalse(GroupPermission::hasGroupPermission(
            $this->testGroup->id, 
            999 // 不存在的用户ID
        ));
        
        // 测试权限级别检查
        $this->assertTrue(GroupPermission::hasGroupPermission(
            $this->testGroup->id, 
            $this->grantedUser->id,
            GroupPermission::PERMISSION_LOGIN_VIEW // 较低级别
        ));
        
        $this->assertTrue(GroupPermission::hasGroupPermission(
            $this->testGroup->id, 
            $this->grantedUser->id,
            GroupPermission::PERMISSION_VERIFY_VIEW // 相同级别
        ));
        
        $this->assertFalse(GroupPermission::hasGroupPermission(
            $this->testGroup->id, 
            $this->grantedUser->id,
            GroupPermission::PERMISSION_REALNAME_VIEW // 较高级别
        ));
    }
    
    /**
     * 测试获取分组权限列表
     */
    public function testGetGroupPermissions()
    {
        // 创建多个权限记录
        $user1 = new User();
        $user1->save([
            'username' => 'user1',
            'email' => 'user1@example.com',
            'password_hash' => 'password123'
        ]);
        
        $user2 = new User();
        $user2->save([
            'username' => 'user2',
            'email' => 'user2@example.com',
            'password_hash' => 'password123'
        ]);
        
        $permission1 = new GroupPermission();
        $permission1->save([
            'group_id' => $this->testGroup->id,
            'user_id' => $user1->id,
            'permission_level' => GroupPermission::PERMISSION_LOGIN_VIEW,
            'granted_by' => $this->owner->id
        ]);
        
        $permission2 = new GroupPermission();
        $permission2->save([
            'group_id' => $this->testGroup->id,
            'user_id' => $user2->id,
            'permission_level' => GroupPermission::PERMISSION_VERIFY_VIEW,
            'granted_by' => $this->owner->id
        ]);
        
        // 获取分组权限列表
        $permissions = GroupPermission::getGroupPermissions($this->testGroup->id);
        
        $this->assertCount(2, $permissions);
    }
    
    /**
     * 测试批量授权用户
     */
    public function testBatchGrantPermissions()
    {
        // 创建多个用户
        $user1 = new User();
        $user1->save([
            'username' => 'user1',
            'email' => 'user1@example.com',
            'password_hash' => 'password123'
        ]);
        
        $user2 = new User();
        $user2->save([
            'username' => 'user2',
            'email' => 'user2@example.com',
            'password_hash' => 'password123'
        ]);
        
        $userIds = [$user1->id, $user2->id];
        
        // 批量授权
        $result = GroupPermission::batchGrantPermissions(
            $this->testGroup->id,
            $userIds,
            GroupPermission::PERMISSION_LOGIN_VIEW,
            $this->owner->id
        );
        
        $this->assertTrue($result);
        
        // 验证权限记录已创建
        $permissions = GroupPermission::getGroupPermissions($this->testGroup->id);
        $this->assertCount(2, $permissions);
        
        foreach ($permissions as $permission) {
            $this->assertEquals(GroupPermission::PERMISSION_LOGIN_VIEW, $permission->permission_level);
            $this->assertEquals($this->owner->id, $permission->granted_by);
        }
    }
    
    /**
     * 测试撤销用户权限
     */
    public function testRevokePermission()
    {
        // 创建权限记录
        $permission = new GroupPermission();
        $permission->save([
            'group_id' => $this->testGroup->id,
            'user_id' => $this->grantedUser->id,
            'permission_level' => GroupPermission::PERMISSION_LOGIN_VIEW,
            'granted_by' => $this->owner->id
        ]);
        
        // 验证权限存在
        $this->assertTrue(GroupPermission::hasGroupPermission(
            $this->testGroup->id, 
            $this->grantedUser->id
        ));
        
        // 撤销权限
        $result = GroupPermission::revokePermission(
            $this->testGroup->id, 
            $this->grantedUser->id
        );
        
        $this->assertTrue($result);
        
        // 验证权限已撤销
        $this->assertFalse(GroupPermission::hasGroupPermission(
            $this->testGroup->id, 
            $this->grantedUser->id
        ));
    }
    
    /**
     * 测试权限级别选项
     */
    public function testGetPermissionLevelOptions()
    {
        $options = GroupPermission::getPermissionLevelOptions();
        
        $this->assertIsArray($options);
        $this->assertCount(3, $options);
        
        // 验证每个选项的结构
        foreach ($options as $key => $option) {
            $this->assertArrayHasKey('value', $option);
            $this->assertArrayHasKey('text', $option);
            $this->assertArrayHasKey('description', $option);
            $this->assertArrayHasKey('level', $option);
            $this->assertEquals($key, $option['value']);
        }
        
        // 验证级别排序
        $this->assertEquals(1, $options[GroupPermission::PERMISSION_LOGIN_VIEW]['level']);
        $this->assertEquals(2, $options[GroupPermission::PERMISSION_VERIFY_VIEW]['level']);
        $this->assertEquals(3, $options[GroupPermission::PERMISSION_REALNAME_VIEW]['level']);
    }
    
    /**
     * 测试字段验证规则
     */
    public function testValidationRules()
    {
        $permission = new GroupPermission();
        
        // 测试必填字段
        $result = $permission->save([]);
        $this->assertFalse($result);
        
        // 测试无效的权限级别
        $result = $permission->save([
            'group_id' => $this->testGroup->id,
            'user_id' => $this->grantedUser->id,
            'permission_level' => 'invalid_level',
            'granted_by' => $this->owner->id
        ]);
        $this->assertFalse($result);
        
        // 测试有效数据
        $result = $permission->save([
            'group_id' => $this->testGroup->id,
            'user_id' => $this->grantedUser->id,
            'permission_level' => GroupPermission::PERMISSION_LOGIN_VIEW,
            'granted_by' => $this->owner->id
        ]);
        $this->assertTrue($result);
    }
}