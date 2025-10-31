<?php

use PHPUnit\Framework\TestCase;
use app\common\model\Group;
use app\common\model\User;
use app\common\model\GroupPermission;

/**
 * 分组模型测试
 * 需求: 3.1 - 分组创建和管理功能
 */
class GroupModelTest extends TestCase
{
    protected $testUser;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // 清理测试数据
        Group::where('1=1')->delete();
        User::where('1=1')->delete();
        GroupPermission::where('1=1')->delete();
        
        // 创建测试用户
        $this->testUser = new User();
        $this->testUser->save([
            'username' => 'testowner',
            'email' => 'owner@example.com',
            'password_hash' => 'password123'
        ]);
    }
    
    protected function tearDown(): void
    {
        // 清理测试数据
        Group::where('1=1')->delete();
        User::where('1=1')->delete();
        GroupPermission::where('1=1')->delete();
        parent::tearDown();
    }
    
    /**
     * 测试分组创建
     */
    public function testGroupCreation()
    {
        $groupData = [
            'owner_id' => $this->testUser->id,
            'name' => '工作密码',
            'description' => '工作相关的密码',
            'permission_level' => Group::PERMISSION_LOGIN_VIEW
        ];
        
        $group = new Group();
        $result = $group->save($groupData);
        
        $this->assertTrue($result);
        $this->assertNotEmpty($group->id);
        $this->assertEquals('工作密码', $group->name);
        $this->assertEquals($this->testUser->id, $group->owner_id);
        $this->assertEquals(Group::PERMISSION_LOGIN_VIEW, $group->permission_level);
    }
    
    /**
     * 测试分组所有者检查
     */
    public function testIsOwner()
    {
        $group = new Group();
        $group->save([
            'owner_id' => $this->testUser->id,
            'name' => '测试分组',
            'permission_level' => Group::PERMISSION_LOGIN_VIEW
        ]);
        
        $this->assertTrue($group->isOwner($this->testUser->id));
        $this->assertFalse($group->isOwner(999)); // 不存在的用户ID
    }
    
    /**
     * 测试权限级别文本获取器
     */
    public function testPermissionLevelTextGetter()
    {
        $group = new Group();
        $group->save([
            'owner_id' => $this->testUser->id,
            'name' => '测试分组',
            'permission_level' => Group::PERMISSION_LOGIN_VIEW
        ]);
        
        $this->assertEquals('登录查看', $group->permission_level_text);
        
        $group->permission_level = Group::PERMISSION_VERIFY_VIEW;
        $group->save();
        $this->assertEquals('验证查看', $group->permission_level_text);
        
        $group->permission_level = Group::PERMISSION_REALNAME_VIEW;
        $group->save();
        $this->assertEquals('实名查看', $group->permission_level_text);
    }
    
    /**
     * 测试用户访问权限检查
     */
    public function testCheckUserAccess()
    {
        $group = new Group();
        $group->save([
            'owner_id' => $this->testUser->id,
            'name' => '测试分组',
            'permission_level' => Group::PERMISSION_LOGIN_VIEW
        ]);
        
        // 所有者应该有访问权限
        $this->assertEquals('owner', $group->checkUserAccess($this->testUser->id));
        
        // 创建另一个用户
        $otherUser = new User();
        $otherUser->save([
            'username' => 'otheruser',
            'email' => 'other@example.com',
            'password_hash' => 'password123'
        ]);
        
        // 没有权限的用户应该被拒绝
        $this->assertFalse($group->checkUserAccess($otherUser->id));
        
        // 授权用户访问
        $group->grantUserAccess($otherUser->id, Group::PERMISSION_LOGIN_VIEW, $this->testUser->id);
        $this->assertEquals(Group::PERMISSION_LOGIN_VIEW, $group->checkUserAccess($otherUser->id));
    }
    
    /**
     * 测试用户权限授予
     */
    public function testGrantUserAccess()
    {
        $group = new Group();
        $group->save([
            'owner_id' => $this->testUser->id,
            'name' => '测试分组',
            'permission_level' => Group::PERMISSION_LOGIN_VIEW
        ]);
        
        // 创建被授权用户
        $grantedUser = new User();
        $grantedUser->save([
            'username' => 'granteduser',
            'email' => 'granted@example.com',
            'password_hash' => 'password123'
        ]);
        
        // 授权用户访问
        $result = $group->grantUserAccess(
            $grantedUser->id, 
            Group::PERMISSION_VERIFY_VIEW, 
            $this->testUser->id
        );
        
        $this->assertTrue($result);
        
        // 验证权限记录是否创建
        $permission = GroupPermission::where('group_id', $group->id)
                                    ->where('user_id', $grantedUser->id)
                                    ->find();
        
        $this->assertNotNull($permission);
        $this->assertEquals(Group::PERMISSION_VERIFY_VIEW, $permission->permission_level);
        $this->assertEquals($this->testUser->id, $permission->granted_by);
    }
    
    /**
     * 测试用户权限撤销
     */
    public function testRevokeUserAccess()
    {
        $group = new Group();
        $group->save([
            'owner_id' => $this->testUser->id,
            'name' => '测试分组',
            'permission_level' => Group::PERMISSION_LOGIN_VIEW
        ]);
        
        // 创建被授权用户
        $grantedUser = new User();
        $grantedUser->save([
            'username' => 'granteduser',
            'email' => 'granted@example.com',
            'password_hash' => 'password123'
        ]);
        
        // 先授权
        $group->grantUserAccess(
            $grantedUser->id, 
            Group::PERMISSION_LOGIN_VIEW, 
            $this->testUser->id
        );
        
        // 验证权限存在
        $this->assertEquals(Group::PERMISSION_LOGIN_VIEW, $group->checkUserAccess($grantedUser->id));
        
        // 撤销权限
        $result = $group->revokeUserAccess($grantedUser->id);
        $this->assertTrue($result);
        
        // 验证权限已撤销
        $this->assertFalse($group->checkUserAccess($grantedUser->id));
    }
    
    /**
     * 测试获取授权用户列表
     */
    public function testGetAuthorizedUsers()
    {
        $group = new Group();
        $group->save([
            'owner_id' => $this->testUser->id,
            'name' => '测试分组',
            'permission_level' => Group::PERMISSION_LOGIN_VIEW
        ]);
        
        // 创建多个被授权用户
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
        
        // 授权用户
        $group->grantUserAccess($user1->id, Group::PERMISSION_LOGIN_VIEW, $this->testUser->id);
        $group->grantUserAccess($user2->id, Group::PERMISSION_VERIFY_VIEW, $this->testUser->id);
        
        // 获取授权用户列表
        $authorizedUsers = $group->getAuthorizedUsers();
        
        $this->assertCount(2, $authorizedUsers);
    }
    
    /**
     * 测试权限级别选项
     */
    public function testGetPermissionLevelOptions()
    {
        $options = Group::getPermissionLevelOptions();
        
        $this->assertIsArray($options);
        $this->assertArrayHasKey(Group::PERMISSION_LOGIN_VIEW, $options);
        $this->assertArrayHasKey(Group::PERMISSION_VERIFY_VIEW, $options);
        $this->assertArrayHasKey(Group::PERMISSION_REALNAME_VIEW, $options);
        
        $this->assertStringContainsString('登录查看', $options[Group::PERMISSION_LOGIN_VIEW]);
        $this->assertStringContainsString('验证查看', $options[Group::PERMISSION_VERIFY_VIEW]);
        $this->assertStringContainsString('实名查看', $options[Group::PERMISSION_REALNAME_VIEW]);
    }
    
    /**
     * 测试字段验证规则
     */
    public function testValidationRules()
    {
        $group = new Group();
        
        // 测试必填字段
        $result = $group->save([]);
        $this->assertFalse($result);
        
        // 测试无效的权限级别
        $result = $group->save([
            'owner_id' => $this->testUser->id,
            'name' => '测试分组',
            'permission_level' => 'invalid_level'
        ]);
        $this->assertFalse($result);
        
        // 测试有效数据
        $result = $group->save([
            'owner_id' => $this->testUser->id,
            'name' => '测试分组',
            'permission_level' => Group::PERMISSION_LOGIN_VIEW
        ]);
        $this->assertTrue($result);
    }
}