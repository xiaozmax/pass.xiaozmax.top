<?php

use PHPUnit\Framework\TestCase;

/**
 * 简化的分组功能测试
 * 使用简化的测试环境，避免ThinkPHP autoloader冲突
 */
class SimpleGroupTest extends TestCase
{
    protected $testUser;
    protected $otherUser;
    protected $testGroup;
    
    protected function setUp()
    {
        parent::setUp();
        
        // 清理测试数据
        TestDb::delete('pm_group_permissions', '1=1');
        TestDb::delete('pm_entries', '1=1');
        TestDb::delete('pm_groups', '1=1');
        TestDb::delete('pm_users', '1=1');
        
        // 创建测试用户
        $this->testUser = new TestUser();
        $this->testUser->save([
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password_hash' => 'password123',
            'is_real_name_verified' => 1,
            'is_face_verified' => 1
        ]);
        
        $this->otherUser = new TestUser();
        $this->otherUser->save([
            'username' => 'otheruser',
            'email' => 'other@example.com',
            'password_hash' => 'password123',
            'is_real_name_verified' => 0,
            'is_face_verified' => 0
        ]);
        
        // 创建测试分组
        $this->testGroup = new TestGroup();
        $this->testGroup->save([
            'owner_id' => $this->testUser->id,
            'name' => '测试分组',
            'description' => '测试分组描述',
            'permission_level' => TestGroup::PERMISSION_LOGIN_VIEW
        ]);
    }
    
    protected function tearDown()
    {
        // 清理测试数据
        TestDb::delete('pm_group_permissions', '1=1');
        TestDb::delete('pm_entries', '1=1');
        TestDb::delete('pm_groups', '1=1');
        TestDb::delete('pm_users', '1=1');
        
        parent::tearDown();
    }
    
    /**
     * 测试分组创建
     */
    public function testGroupCreation()
    {
        $group = new TestGroup();
        $result = $group->save([
            'owner_id' => $this->testUser->id,
            'name' => '新分组',
            'description' => '新分组描述',
            'permission_level' => TestGroup::PERMISSION_LOGIN_VIEW
        ]);
        
        $this->assertTrue($result);
        $this->assertNotEmpty($group->id);
        $this->assertEquals('新分组', $group->name);
        $this->assertEquals($this->testUser->id, $group->owner_id);
    }
    
    /**
     * 测试分组所有者检查
     */
    public function testIsOwner()
    {
        $this->assertTrue($this->testGroup->isOwner($this->testUser->id));
        $this->assertFalse($this->testGroup->isOwner($this->otherUser->id));
    }
    
    /**
     * 测试用户权限授予
     */
    public function testGrantUserAccess()
    {
        $result = $this->testGroup->grantUserAccess(
            $this->otherUser->id,
            TestGroup::PERMISSION_LOGIN_VIEW,
            $this->testUser->id
        );
        
        $this->assertTrue($result);
        
        // 验证权限记录是否创建
        $permission = TestGroupPermission::getUserGroupPermission(
            $this->testGroup->id,
            $this->otherUser->id
        );
        
        $this->assertNotNull($permission);
        $this->assertEquals(TestGroup::PERMISSION_LOGIN_VIEW, $permission->permission_level);
    }
    
    /**
     * 测试用户访问权限检查
     */
    public function testCheckUserAccess()
    {
        // 所有者应该有访问权限
        $this->assertEquals('owner', $this->testGroup->checkUserAccess($this->testUser->id));
        
        // 没有权限的用户应该被拒绝
        $this->assertFalse($this->testGroup->checkUserAccess($this->otherUser->id));
        
        // 授权用户访问
        $this->testGroup->grantUserAccess(
            $this->otherUser->id,
            TestGroup::PERMISSION_LOGIN_VIEW,
            $this->testUser->id
        );
        
        $this->assertEquals(
            TestGroup::PERMISSION_LOGIN_VIEW,
            $this->testGroup->checkUserAccess($this->otherUser->id)
        );
    }
    
    /**
     * 测试实名认证权限验证
     */
    public function testRealNamePermissionValidation()
    {
        // 创建一个已实名认证的用户
        $verifiedUser = new TestUser();
        $verifiedUser->save([
            'username' => 'verified_user',
            'email' => 'verified@example.com',
            'password_hash' => 'password123',
            'is_real_name_verified' => 1,
            'is_face_verified' => 1
        ]);
        
        // 授予未实名认证用户实名查看权限
        $this->testGroup->grantUserAccess(
            $this->otherUser->id,
            TestGroup::PERMISSION_REALNAME_VIEW,
            $this->testUser->id
        );
        
        // 授予已实名认证用户实名查看权限
        $this->testGroup->grantUserAccess(
            $verifiedUser->id,
            TestGroup::PERMISSION_REALNAME_VIEW,
            $this->testUser->id
        );
        
        // 未实名认证用户应该无法访问
        $this->assertFalse($this->testGroup->checkUserAccess($this->otherUser->id, $this->otherUser));
        
        // 已实名认证用户应该可以访问
        $this->assertEquals(
            TestGroup::PERMISSION_REALNAME_VIEW,
            $this->testGroup->checkUserAccess($verifiedUser->id, $verifiedUser)
        );
    }
    
    /**
     * 测试权限撤销
     */
    public function testRevokeUserAccess()
    {
        // 先授权
        $this->testGroup->grantUserAccess(
            $this->otherUser->id,
            TestGroup::PERMISSION_LOGIN_VIEW,
            $this->testUser->id
        );
        
        // 验证权限存在
        $this->assertTrue(TestGroupPermission::hasGroupPermission(
            $this->testGroup->id,
            $this->otherUser->id
        ));
        
        // 撤销权限
        $result = $this->testGroup->revokeUserAccess($this->otherUser->id);
        $this->assertTrue($result);
        
        // 验证权限已撤销
        $this->assertFalse(TestGroupPermission::hasGroupPermission(
            $this->testGroup->id,
            $this->otherUser->id
        ));
    }
    
    /**
     * 测试批量权限设置
     */
    public function testBatchSetPermissions()
    {
        // 创建另一个测试用户
        $user3 = new TestUser();
        $user3->save([
            'username' => 'user3',
            'email' => 'user3@example.com',
            'password_hash' => 'password123'
        ]);
        
        // 批量设置权限
        $result = TestGroupPermission::batchGrantPermissions(
            $this->testGroup->id,
            [$this->otherUser->id, $user3->id],
            TestGroup::PERMISSION_VERIFY_VIEW,
            $this->testUser->id
        );
        
        $this->assertTrue($result);
        
        // 验证权限是否批量设置成功
        $permission1 = TestGroupPermission::getUserGroupPermission(
            $this->testGroup->id,
            $this->otherUser->id
        );
        
        $permission2 = TestGroupPermission::getUserGroupPermission(
            $this->testGroup->id,
            $user3->id
        );
        
        $this->assertNotNull($permission1);
        $this->assertNotNull($permission2);
        $this->assertEquals(TestGroup::PERMISSION_VERIFY_VIEW, $permission1->permission_level);
        $this->assertEquals(TestGroup::PERMISSION_VERIFY_VIEW, $permission2->permission_level);
    }
    
    /**
     * 测试分组删除
     */
    public function testGroupDeletion()
    {
        $groupId = $this->testGroup->id;
        
        $result = $this->testGroup->delete();
        $this->assertTrue($result);
        
        // 验证分组是否被删除
        $deletedGroup = TestGroup::find($groupId);
        $this->assertNull($deletedGroup);
    }
    
    /**
     * 测试密码条目与分组关联
     */
    public function testEntryGroupAssociation()
    {
        // 创建密码条目
        $entry = new TestEntry();
        $entry->save([
            'user_id' => $this->testUser->id,
            'group_id' => $this->testGroup->id,
            'site_name' => '测试网站',
            'site_url' => 'https://test.com',
            'username' => 'testuser',
            'password_encrypted' => 'encrypted_password',
            'notes' => '测试备注'
        ]);
        
        // 验证条目是否关联到分组
        $entries = $this->testGroup->entries();
        $this->assertCount(1, $entries);
        $this->assertEquals('测试网站', $entries[0]['site_name']);
        
        // 测试条目从分组中移出
        TestDb::update('pm_entries', ['group_id' => null], 'id = :id', ['id' => $entry->id]);
        
        $entriesAfterRemove = $this->testGroup->entries();
        $this->assertCount(0, $entriesAfterRemove);
    }
}