<?php

use PHPUnit\Framework\TestCase;
use app\common\model\Group;
use app\common\model\User;
use app\common\model\Entry;
use app\common\model\GroupPermission;
use think\Db;

/**
 * 分组管理功能集成测试
 * 需求: 3.1, 3.2, 3.3, 3.4, 4.1, 4.2, 4.3 - 分组管理和权限设置完整流程测试
 */
class GroupManagementFlowTest extends TestCase
{
    protected $owner;
    protected $member1;
    protected $member2;
    protected $testGroup;
    protected $entries = [];
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // 清理测试数据
        GroupPermission::where('1=1')->delete();
        Entry::where('1=1')->delete();
        Group::where('1=1')->delete();
        User::where('1=1')->delete();
        
        // 创建测试用户
        $this->owner = new User();
        $this->owner->save([
            'username' => 'group_owner',
            'email' => 'owner@test.com',
            'password_hash' => password_hash('password123', PASSWORD_DEFAULT),
            'real_name' => '分组所有者',
            'is_real_name_verified' => 1,
            'is_face_verified' => 1
        ]);
        
        $this->member1 = new User();
        $this->member1->save([
            'username' => 'member1',
            'email' => 'member1@test.com',
            'password_hash' => password_hash('password123', PASSWORD_DEFAULT),
            'real_name' => '成员1',
            'is_real_name_verified' => 1,
            'is_face_verified' => 0
        ]);
        
        $this->member2 = new User();
        $this->member2->save([
            'username' => 'member2',
            'email' => 'member2@test.com',
            'password_hash' => password_hash('password123', PASSWORD_DEFAULT),
            'real_name' => '成员2',
            'is_real_name_verified' => 0,
            'is_face_verified' => 0
        ]);
    }
    
    protected function tearDown(): void
    {
        // 清理测试数据
        GroupPermission::where('1=1')->delete();
        Entry::where('1=1')->delete();
        Group::where('1=1')->delete();
        User::where('1=1')->delete();
        
        parent::tearDown();
    }
    
    /**
     * 测试完整的分组管理流程
     * 需求: 3.1, 3.2, 3.3, 3.4 - 分组CRUD完整流程
     */
    public function testCompleteGroupManagementFlow()
    {
        // 1. 创建分组
        $this->testGroup = new Group();
        $result = $this->testGroup->save([
            'owner_id' => $this->owner->id,
            'name' => '工作密码分组',
            'description' => '存储工作相关的密码信息',
            'permission_level' => Group::PERMISSION_LOGIN_VIEW
        ]);
        
        $this->assertTrue($result);
        $this->assertNotEmpty($this->testGroup->id);
        $this->assertEquals('工作密码分组', $this->testGroup->name);
        
        // 2. 创建密码条目
        $entries = [
            [
                'site_name' => '公司邮箱',
                'site_url' => 'https://mail.company.com',
                'username' => 'user@company.com',
                'password_encrypted' => 'encrypted_password_1',
                'notes' => '公司邮箱账户'
            ],
            [
                'site_name' => '项目管理系统',
                'site_url' => 'https://pm.company.com',
                'username' => 'project_user',
                'password_encrypted' => 'encrypted_password_2',
                'notes' => '项目管理系统账户'
            ],
            [
                'site_name' => '代码仓库',
                'site_url' => 'https://git.company.com',
                'username' => 'dev_user',
                'password_encrypted' => 'encrypted_password_3',
                'notes' => '代码仓库账户'
            ]
        ];
        
        foreach ($entries as $entryData) {
            $entry = new Entry();
            $entry->save([
                'user_id' => $this->owner->id,
                'group_id' => null, // 初始未分组
                'site_name' => $entryData['site_name'],
                'site_url' => $entryData['site_url'],
                'username' => $entryData['username'],
                'password_encrypted' => $entryData['password_encrypted'],
                'notes' => $entryData['notes']
            ]);
            $this->entries[] = $entry;
        }
        
        $this->assertCount(3, $this->entries);
        
        // 3. 将密码条目分配到分组
        foreach ($this->entries as $entry) {
            $entry->group_id = $this->testGroup->id;
            $entry->save();
        }
        
        // 验证条目分配
        $groupEntries = Entry::where('group_id', $this->testGroup->id)->select();
        $this->assertCount(3, $groupEntries);
        
        // 4. 验证分组内容查看
        $groupWithEntries = Group::where('id', $this->testGroup->id)
                                ->with(['entries'])
                                ->find();
        
        $this->assertNotNull($groupWithEntries);
        $this->assertCount(3, $groupWithEntries->entries);
        
        // 5. 编辑分组信息
        $this->testGroup->name = '更新后的工作密码分组';
        $this->testGroup->description = '更新后的描述信息';
        $this->testGroup->permission_level = Group::PERMISSION_VERIFY_VIEW;
        $updateResult = $this->testGroup->save();
        
        $this->assertTrue($updateResult);
        
        // 验证更新
        $updatedGroup = Group::find($this->testGroup->id);
        $this->assertEquals('更新后的工作密码分组', $updatedGroup->name);
        $this->assertEquals(Group::PERMISSION_VERIFY_VIEW, $updatedGroup->permission_level);
        
        // 6. 从分组中移出部分条目
        $this->entries[0]->group_id = null;
        $this->entries[0]->save();
        
        // 验证移出结果
        $remainingEntries = Entry::where('group_id', $this->testGroup->id)->select();
        $this->assertCount(2, $remainingEntries);
        
        // 7. 测试分组删除前的验证（包含条目时不能删除）
        try {
            $this->testGroup->delete();
            $this->fail('应该抛出异常，因为分组中还有条目');
        } catch (\Exception $e) {
            $this->assertStringContainsString('条目', $e->getMessage());
        }
        
        // 8. 清空分组后删除
        Entry::where('group_id', $this->testGroup->id)->update(['group_id' => null]);
        
        $deleteResult = $this->testGroup->delete();
        $this->assertTrue($deleteResult);
        
        // 验证删除结果
        $deletedGroup = Group::find($this->testGroup->id);
        $this->assertNull($deletedGroup);
    }
    
    /**
     * 测试分组权限设置和授权完整流程
     * 需求: 4.1, 4.2, 4.3 - 分组权限设置完整流程
     */
    public function testGroupPermissionManagementFlow()
    {
        // 1. 创建测试分组
        $this->testGroup = new Group();
        $this->testGroup->save([
            'owner_id' => $this->owner->id,
            'name' => '权限测试分组',
            'description' => '用于测试权限设置功能',
            'permission_level' => Group::PERMISSION_LOGIN_VIEW
        ]);
        
        // 2. 测试登录查看权限设置
        $grantResult1 = $this->testGroup->grantUserAccess(
            $this->member1->id,
            Group::PERMISSION_LOGIN_VIEW,
            $this->owner->id
        );
        
        $this->assertTrue($grantResult1);
        
        // 验证权限记录
        $permission1 = GroupPermission::getUserGroupPermission(
            $this->testGroup->id,
            $this->member1->id
        );
        
        $this->assertNotNull($permission1);
        $this->assertEquals(Group::PERMISSION_LOGIN_VIEW, $permission1->permission_level);
        
        // 3. 测试验证查看权限设置
        $grantResult2 = $this->testGroup->grantUserAccess(
            $this->member2->id,
            Group::PERMISSION_VERIFY_VIEW,
            $this->owner->id
        );
        
        $this->assertTrue($grantResult2);
        
        // 4. 测试实名查看权限设置
        $grantResult3 = $this->testGroup->grantUserAccess(
            $this->member1->id, // 更新member1的权限
            Group::PERMISSION_REALNAME_VIEW,
            $this->owner->id
        );
        
        $this->assertTrue($grantResult3);
        
        // 验证权限更新
        $updatedPermission = GroupPermission::getUserGroupPermission(
            $this->testGroup->id,
            $this->member1->id
        );
        
        $this->assertEquals(Group::PERMISSION_REALNAME_VIEW, $updatedPermission->permission_level);
        
        // 5. 测试权限访问验证
        
        // 分组所有者应该有完全访问权限
        $ownerAccess = $this->testGroup->checkUserAccess($this->owner->id);
        $this->assertEquals('owner', $ownerAccess);
        
        // member1有实名查看权限，且已实名认证
        $member1Access = $this->testGroup->checkUserAccess($this->member1->id, $this->member1);
        $this->assertEquals(Group::PERMISSION_REALNAME_VIEW, $member1Access);
        
        // member2有验证查看权限
        $member2Access = $this->testGroup->checkUserAccess($this->member2->id, $this->member2);
        $this->assertEquals(Group::PERMISSION_VERIFY_VIEW, $member2Access);
        
        // 6. 测试实名认证要求
        
        // 创建未实名认证用户并授予实名查看权限
        $unverifiedUser = new User();
        $unverifiedUser->save([
            'username' => 'unverified',
            'email' => 'unverified@test.com',
            'password_hash' => password_hash('password123', PASSWORD_DEFAULT),
            'is_real_name_verified' => 0
        ]);
        
        $this->testGroup->grantUserAccess(
            $unverifiedUser->id,
            Group::PERMISSION_REALNAME_VIEW,
            $this->owner->id
        );
        
        // 未实名认证用户应该无法访问实名查看权限的分组
        $unverifiedAccess = $this->testGroup->checkUserAccess($unverifiedUser->id, $unverifiedUser);
        $this->assertFalse($unverifiedAccess);
        
        // 7. 测试权限级别比较和升级
        
        // 测试权限级别数值
        $this->assertEquals(1, GroupPermission::getPermissionLevelValue(Group::PERMISSION_LOGIN_VIEW));
        $this->assertEquals(2, GroupPermission::getPermissionLevelValue(Group::PERMISSION_VERIFY_VIEW));
        $this->assertEquals(3, GroupPermission::getPermissionLevelValue(Group::PERMISSION_REALNAME_VIEW));
        
        // 8. 测试批量权限设置
        
        $user3 = new User();
        $user3->save([
            'username' => 'user3',
            'email' => 'user3@test.com',
            'password_hash' => password_hash('password123', PASSWORD_DEFAULT)
        ]);
        
        $user4 = new User();
        $user4->save([
            'username' => 'user4',
            'email' => 'user4@test.com',
            'password_hash' => password_hash('password123', PASSWORD_DEFAULT)
        ]);
        
        $batchResult = GroupPermission::batchGrantPermissions(
            $this->testGroup->id,
            [$user3->id, $user4->id],
            Group::PERMISSION_LOGIN_VIEW,
            $this->owner->id
        );
        
        $this->assertTrue($batchResult);
        
        // 验证批量设置结果
        $user3Permission = GroupPermission::getUserGroupPermission($this->testGroup->id, $user3->id);
        $user4Permission = GroupPermission::getUserGroupPermission($this->testGroup->id, $user4->id);
        
        $this->assertNotNull($user3Permission);
        $this->assertNotNull($user4Permission);
        $this->assertEquals(Group::PERMISSION_LOGIN_VIEW, $user3Permission->permission_level);
        $this->assertEquals(Group::PERMISSION_LOGIN_VIEW, $user4Permission->permission_level);
        
        // 9. 测试获取授权用户列表
        
        $authorizedUsers = $this->testGroup->getAuthorizedUsers();
        $this->assertGreaterThanOrEqual(4, count($authorizedUsers)); // 至少4个授权用户
        
        // 10. 测试权限撤销
        
        $revokeResult = $this->testGroup->revokeUserAccess($this->member2->id);
        $this->assertTrue($revokeResult);
        
        // 验证撤销结果
        $revokedPermission = GroupPermission::getUserGroupPermission(
            $this->testGroup->id,
            $this->member2->id
        );
        $this->assertNull($revokedPermission);
        
        // 验证撤销后无法访问
        $revokedAccess = $this->testGroup->checkUserAccess($this->member2->id);
        $this->assertFalse($revokedAccess);
        
        // 11. 测试分组默认权限级别更新
        
        $this->testGroup->permission_level = Group::PERMISSION_REALNAME_VIEW;
        $updateResult = $this->testGroup->save();
        $this->assertTrue($updateResult);
        
        // 验证更新结果
        $updatedGroup = Group::find($this->testGroup->id);
        $this->assertEquals(Group::PERMISSION_REALNAME_VIEW, $updatedGroup->permission_level);
    }
    
    /**
     * 测试分组与密码条目的关联关系
     * 需求: 3.2, 3.3 - 分组与密码条目关联关系测试
     */
    public function testGroupEntryRelationships()
    {
        // 1. 创建测试分组
        $group1 = new Group();
        $group1->save([
            'owner_id' => $this->owner->id,
            'name' => '个人分组',
            'description' => '个人密码',
            'permission_level' => Group::PERMISSION_LOGIN_VIEW
        ]);
        
        $group2 = new Group();
        $group2->save([
            'owner_id' => $this->owner->id,
            'name' => '工作分组',
            'description' => '工作密码',
            'permission_level' => Group::PERMISSION_VERIFY_VIEW
        ]);
        
        // 2. 创建密码条目
        $entries = [];
        for ($i = 1; $i <= 5; $i++) {
            $entry = new Entry();
            $entry->save([
                'user_id' => $this->owner->id,
                'group_id' => null,
                'site_name' => "网站{$i}",
                'site_url' => "https://site{$i}.com",
                'username' => "user{$i}",
                'password_encrypted' => "encrypted_password_{$i}",
                'notes' => "备注{$i}"
            ]);
            $entries[] = $entry;
        }
        
        // 3. 测试条目分组分配
        
        // 将前3个条目分配到group1
        for ($i = 0; $i < 3; $i++) {
            $entries[$i]->group_id = $group1->id;
            $entries[$i]->save();
        }
        
        // 将后2个条目分配到group2
        for ($i = 3; $i < 5; $i++) {
            $entries[$i]->group_id = $group2->id;
            $entries[$i]->save();
        }
        
        // 4. 验证分组条目关联
        
        $group1Entries = Entry::where('group_id', $group1->id)->select();
        $group2Entries = Entry::where('group_id', $group2->id)->select();
        $ungroupedEntries = Entry::where('user_id', $this->owner->id)
                                ->whereNull('group_id')
                                ->select();
        
        $this->assertCount(3, $group1Entries);
        $this->assertCount(2, $group2Entries);
        $this->assertCount(0, $ungroupedEntries);
        
        // 5. 测试通过分组模型获取条目
        
        $group1WithEntries = Group::where('id', $group1->id)
                                 ->with(['entries'])
                                 ->find();
        
        $this->assertNotNull($group1WithEntries);
        $this->assertCount(3, $group1WithEntries->entries);
        
        // 6. 测试条目在分组间移动
        
        // 将group1的一个条目移动到group2
        $moveEntry = $entries[0];
        $moveEntry->group_id = $group2->id;
        $moveEntry->save();
        
        // 验证移动结果
        $group1EntriesAfterMove = Entry::where('group_id', $group1->id)->count();
        $group2EntriesAfterMove = Entry::where('group_id', $group2->id)->count();
        
        $this->assertEquals(2, $group1EntriesAfterMove);
        $this->assertEquals(3, $group2EntriesAfterMove);
        
        // 7. 测试条目从分组中移出
        
        // 将一个条目移出分组
        $removeEntry = $entries[1];
        $removeEntry->group_id = null;
        $removeEntry->save();
        
        // 验证移出结果
        $group1EntriesAfterRemove = Entry::where('group_id', $group1->id)->count();
        $ungroupedEntriesAfterRemove = Entry::where('user_id', $this->owner->id)
                                           ->whereNull('group_id')
                                           ->count();
        
        $this->assertEquals(1, $group1EntriesAfterRemove);
        $this->assertEquals(1, $ungroupedEntriesAfterRemove);
        
        // 8. 测试分组删除时的条目处理
        
        // 删除group1前，应该先处理其中的条目
        $group1EntriesBeforeDelete = Entry::where('group_id', $group1->id)->select();
        $this->assertCount(1, $group1EntriesBeforeDelete);
        
        // 将条目移出分组后再删除分组
        Entry::where('group_id', $group1->id)->update(['group_id' => null]);
        
        $deleteResult = $group1->delete();
        $this->assertTrue($deleteResult);
        
        // 验证删除后条目仍然存在但未分组
        $orphanedEntries = Entry::where('id', $group1EntriesBeforeDelete[0]->id)->find();
        $this->assertNotNull($orphanedEntries);
        $this->assertNull($orphanedEntries->group_id);
        
        // 9. 测试批量条目分组操作
        
        // 获取所有未分组的条目
        $ungroupedEntries = Entry::where('user_id', $this->owner->id)
                                ->whereNull('group_id')
                                ->select();
        
        $ungroupedIds = array_column($ungroupedEntries->toArray(), 'id');
        
        // 批量分配到group2
        Entry::where('id', 'in', $ungroupedIds)->update(['group_id' => $group2->id]);
        
        // 验证批量分配结果
        $group2FinalCount = Entry::where('group_id', $group2->id)->count();
        $this->assertEquals(count($ungroupedIds) + 3, $group2FinalCount); // 原有3个 + 新分配的
        
        // 10. 测试分组统计信息
        
        $groupStats = [
            'total_groups' => Group::where('owner_id', $this->owner->id)->count(),
            'groups_with_entries' => Group::where('owner_id', $this->owner->id)
                                         ->where('id', 'in', function($query) {
                                             $query->name('entries')
                                                   ->where('group_id', 'not null')
                                                   ->group('group_id')
                                                   ->field('group_id');
                                         })->count(),
            'total_entries' => Entry::where('user_id', $this->owner->id)->count(),
            'grouped_entries' => Entry::where('user_id', $this->owner->id)
                                     ->where('group_id', 'not null')
                                     ->count(),
            'ungrouped_entries' => Entry::where('user_id', $this->owner->id)
                                       ->whereNull('group_id')
                                       ->count()
        ];
        
        $this->assertEquals(1, $groupStats['total_groups']); // group2还存在
        $this->assertEquals(1, $groupStats['groups_with_entries']);
        $this->assertEquals(5, $groupStats['total_entries']);
        $this->assertGreaterThan(0, $groupStats['grouped_entries']);
        $this->assertGreaterThanOrEqual(0, $groupStats['ungrouped_entries']);
    }
    
    /**
     * 测试跨用户分组访问权限
     * 需求: 5.1, 5.2, 5.3, 5.4 - 跨用户分组访问测试
     */
    public function testCrossUserGroupAccess()
    {
        // 1. 创建分组和条目
        $this->testGroup = new Group();
        $this->testGroup->save([
            'owner_id' => $this->owner->id,
            'name' => '共享分组',
            'description' => '用于测试跨用户访问',
            'permission_level' => Group::PERMISSION_LOGIN_VIEW
        ]);
        
        // 创建一些密码条目
        for ($i = 1; $i <= 3; $i++) {
            $entry = new Entry();
            $entry->save([
                'user_id' => $this->owner->id,
                'group_id' => $this->testGroup->id,
                'site_name' => "共享网站{$i}",
                'site_url' => "https://shared{$i}.com",
                'username' => "shared_user{$i}",
                'password_encrypted' => "encrypted_shared_{$i}",
                'notes' => "共享备注{$i}"
            ]);
        }
        
        // 2. 测试未授权用户访问（应该失败）
        
        $unauthorizedAccess = $this->testGroup->checkUserAccess($this->member1->id);
        $this->assertFalse($unauthorizedAccess);
        
        // 3. 授权用户访问
        
        $this->testGroup->grantUserAccess(
            $this->member1->id,
            Group::PERMISSION_LOGIN_VIEW,
            $this->owner->id
        );
        
        // 4. 测试授权后的访问
        
        $authorizedAccess = $this->testGroup->checkUserAccess($this->member1->id);
        $this->assertEquals(Group::PERMISSION_LOGIN_VIEW, $authorizedAccess);
        
        // 5. 测试不同权限级别的访问控制
        
        // 设置更高的权限要求
        $this->testGroup->grantUserAccess(
            $this->member1->id,
            Group::PERMISSION_REALNAME_VIEW,
            $this->owner->id
        );
        
        // member1已实名认证，应该可以访问
        $realnameAccess = $this->testGroup->checkUserAccess($this->member1->id, $this->member1);
        $this->assertEquals(Group::PERMISSION_REALNAME_VIEW, $realnameAccess);
        
        // member2未实名认证，即使授权也无法访问实名权限
        $this->testGroup->grantUserAccess(
            $this->member2->id,
            Group::PERMISSION_REALNAME_VIEW,
            $this->owner->id
        );
        
        $member2RealnameAccess = $this->testGroup->checkUserAccess($this->member2->id, $this->member2);
        $this->assertFalse($member2RealnameAccess);
        
        // 6. 测试权限继承和降级
        
        // 给member2较低的权限
        $this->testGroup->grantUserAccess(
            $this->member2->id,
            Group::PERMISSION_LOGIN_VIEW,
            $this->owner->id
        );
        
        $member2LoginAccess = $this->testGroup->checkUserAccess($this->member2->id, $this->member2);
        $this->assertEquals(Group::PERMISSION_LOGIN_VIEW, $member2LoginAccess);
        
        // 7. 测试权限撤销后的访问控制
        
        $this->testGroup->revokeUserAccess($this->member1->id);
        
        $revokedAccess = $this->testGroup->checkUserAccess($this->member1->id);
        $this->assertFalse($revokedAccess);
        
        // 8. 测试分组所有者的特殊权限
        
        // 所有者始终有完全访问权限，不受分组权限级别限制
        $ownerAccess = $this->testGroup->checkUserAccess($this->owner->id);
        $this->assertEquals('owner', $ownerAccess);
        
        // 即使分组设置为最高权限级别，所有者仍然可以访问
        $this->testGroup->permission_level = Group::PERMISSION_REALNAME_VIEW;
        $this->testGroup->save();
        
        $ownerAccessAfterUpdate = $this->testGroup->checkUserAccess($this->owner->id);
        $this->assertEquals('owner', $ownerAccessAfterUpdate);
    }
}