<?php

use PHPUnit\Framework\TestCase;
use app\index\controller\Group as GroupController;
use app\common\model\Group;
use app\common\model\User;
use app\common\model\Entry;
use app\common\model\GroupPermission;
use think\Request;
use think\Session;
use think\Db;

/**
 * 分组控制器测试
 * 需求: 3.1, 3.2, 3.3, 3.4, 4.1, 4.2, 4.3 - 分组CRUD和权限设置功能测试
 */
class GroupControllerTest extends TestCase
{
    protected $controller;
    protected $testUser;
    protected $otherUser;
    protected $testGroup;
    protected $testEntry;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // 清理测试数据
        GroupPermission::where('1=1')->delete();
        Entry::where('1=1')->delete();
        Group::where('1=1')->delete();
        User::where('1=1')->delete();
        
        // 创建测试用户
        $this->testUser = new User();
        $this->testUser->save([
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password_hash' => 'password123',
            'is_real_name_verified' => 1
        ]);
        
        $this->otherUser = new User();
        $this->otherUser->save([
            'username' => 'otheruser',
            'email' => 'other@example.com',
            'password_hash' => 'password123',
            'is_real_name_verified' => 0
        ]);
        
        // 创建测试分组
        $this->testGroup = new Group();
        $this->testGroup->save([
            'owner_id' => $this->testUser->id,
            'name' => '测试分组',
            'description' => '测试分组描述',
            'permission_level' => Group::PERMISSION_LOGIN_VIEW
        ]);
        
        // 创建测试密码条目
        $this->testEntry = new Entry();
        $this->testEntry->save([
            'user_id' => $this->testUser->id,
            'group_id' => null,
            'site_name' => '测试网站',
            'site_url' => 'https://test.com',
            'username' => 'testuser',
            'password_encrypted' => 'encrypted_password',
            'notes' => '测试备注'
        ]);
        
        // 模拟用户登录
        Session::set('user_id', $this->testUser->id);
        
        // 创建控制器实例
        $this->controller = new GroupController();
    }
    
    protected function tearDown(): void
    {
        // 清理测试数据
        GroupPermission::where('1=1')->delete();
        Entry::where('1=1')->delete();
        Group::where('1=1')->delete();
        User::where('1=1')->delete();
        
        // 清理会话
        Session::clear();
        
        parent::tearDown();
    }
    
    /**
     * 测试分组列表功能
     * 需求: 3.1 - 查看分组列表
     */
    public function testIndex()
    {
        // 创建多个测试分组
        $group2 = new Group();
        $group2->save([
            'owner_id' => $this->testUser->id,
            'name' => '工作分组',
            'description' => '工作相关密码',
            'permission_level' => Group::PERMISSION_VERIFY_VIEW
        ]);
        
        // 模拟请求
        $request = Request::instance();
        $request->bind(['keyword' => '', 'page' => 1]);
        
        // 执行控制器方法
        ob_start();
        $result = $this->controller->index();
        ob_end_clean();
        
        // 验证分组数据被正确获取
        $groups = $this->controller->view->groups ?? null;
        $this->assertNotNull($groups);
        
        // 验证统计信息
        $stats = $this->controller->view->stats ?? null;
        $this->assertNotNull($stats);
        $this->assertArrayHasKey('total', $stats);
        $this->assertEquals(2, $stats['total']);
    }
    
    /**
     * 测试分组创建功能
     * 需求: 3.1 - 创建分组
     */
    public function testStore()
    {
        // 模拟POST请求数据
        $postData = [
            'name' => '新建分组',
            'description' => '新建分组描述',
            'permission_level' => Group::PERMISSION_LOGIN_VIEW
        ];
        
        // 模拟请求
        $request = Request::instance();
        $request->method('POST');
        foreach ($postData as $key => $value) {
            $request->post([$key => $value]);
        }
        
        // 获取创建前的分组数量
        $beforeCount = Group::where('owner_id', $this->testUser->id)->count();
        
        // 执行控制器方法
        try {
            ob_start();
            $this->controller->store();
            ob_end_clean();
        } catch (\Exception $e) {
            // 捕获重定向异常
        }
        
        // 验证分组是否创建成功
        $afterCount = Group::where('owner_id', $this->testUser->id)->count();
        $this->assertEquals($beforeCount + 1, $afterCount);
        
        // 验证分组数据
        $newGroup = Group::where('owner_id', $this->testUser->id)
                        ->where('name', '新建分组')
                        ->find();
        $this->assertNotNull($newGroup);
        $this->assertEquals('新建分组描述', $newGroup->description);
        $this->assertEquals(Group::PERMISSION_LOGIN_VIEW, $newGroup->permission_level);
    }
    
    /**
     * 测试分组创建时名称重复验证
     * 需求: 3.1 - 创建分组验证
     */
    public function testStoreDuplicateName()
    {
        // 模拟POST请求数据（使用已存在的分组名称）
        $postData = [
            'name' => $this->testGroup->name,
            'description' => '重复名称测试',
            'permission_level' => Group::PERMISSION_LOGIN_VIEW
        ];
        
        // 模拟请求
        $request = Request::instance();
        $request->method('POST');
        foreach ($postData as $key => $value) {
            $request->post([$key => $value]);
        }
        
        // 获取创建前的分组数量
        $beforeCount = Group::where('owner_id', $this->testUser->id)->count();
        
        // 执行控制器方法，应该抛出异常
        $this->expectException(\Exception::class);
        $this->controller->store();
        
        // 验证分组数量没有增加
        $afterCount = Group::where('owner_id', $this->testUser->id)->count();
        $this->assertEquals($beforeCount, $afterCount);
    }
    
    /**
     * 测试分组更新功能
     * 需求: 3.2 - 编辑分组
     */
    public function testUpdate()
    {
        // 模拟POST请求数据
        $postData = [
            'name' => '更新后的分组名',
            'description' => '更新后的描述',
            'permission_level' => Group::PERMISSION_VERIFY_VIEW
        ];
        
        // 模拟请求
        $request = Request::instance();
        $request->method('POST');
        $request->param(['id' => $this->testGroup->id]);
        foreach ($postData as $key => $value) {
            $request->post([$key => $value]);
        }
        
        // 执行控制器方法
        try {
            ob_start();
            $this->controller->update();
            ob_end_clean();
        } catch (\Exception $e) {
            // 捕获重定向异常
        }
        
        // 重新获取分组数据
        $updatedGroup = Group::find($this->testGroup->id);
        
        // 验证分组数据是否更新
        $this->assertEquals('更新后的分组名', $updatedGroup->name);
        $this->assertEquals('更新后的描述', $updatedGroup->description);
        $this->assertEquals(Group::PERMISSION_VERIFY_VIEW, $updatedGroup->permission_level);
    }
    
    /**
     * 测试分组查看功能
     * 需求: 3.3 - 查看分组内容
     */
    public function testView()
    {
        // 将测试条目分配到分组
        $this->testEntry->group_id = $this->testGroup->id;
        $this->testEntry->save();
        
        // 模拟请求
        $request = Request::instance();
        $request->param(['id' => $this->testGroup->id]);
        
        // 执行控制器方法
        ob_start();
        $result = $this->controller->view();
        ob_end_clean();
        
        // 验证分组数据
        $group = $this->controller->view->group ?? null;
        $this->assertNotNull($group);
        $this->assertEquals($this->testGroup->id, $group->id);
        
        // 验证条目数据
        $entries = $this->controller->view->entries ?? null;
        $this->assertNotNull($entries);
        $this->assertCount(1, $entries);
        
        // 验证访问权限
        $accessLevel = $this->controller->view->accessLevel ?? null;
        $this->assertEquals('owner', $accessLevel);
        
        $isOwner = $this->controller->view->isOwner ?? null;
        $this->assertTrue($isOwner);
    }
    
    /**
     * 测试分组删除功能
     * 需求: 3.4 - 删除分组
     */
    public function testDelete()
    {
        // 模拟请求
        $request = Request::instance();
        $request->param(['id' => $this->testGroup->id]);
        
        // 执行控制器方法
        try {
            ob_start();
            $this->controller->delete();
            ob_end_clean();
        } catch (\Exception $e) {
            // 捕获重定向异常
        }
        
        // 验证分组是否被删除
        $deletedGroup = Group::find($this->testGroup->id);
        $this->assertNull($deletedGroup);
    }
    
    /**
     * 测试删除包含条目的分组
     * 需求: 3.4 - 删除分组验证
     */
    public function testDeleteGroupWithEntries()
    {
        // 将测试条目分配到分组
        $this->testEntry->group_id = $this->testGroup->id;
        $this->testEntry->save();
        
        // 模拟请求
        $request = Request::instance();
        $request->param(['id' => $this->testGroup->id]);
        
        // 执行控制器方法，应该抛出异常
        $this->expectException(\Exception::class);
        $this->controller->delete();
        
        // 验证分组仍然存在
        $group = Group::find($this->testGroup->id);
        $this->assertNotNull($group);
    }
    
    /**
     * 测试用户搜索功能
     * 需求: 4.4 - 用户搜索功能
     */
    public function testSearchUsers()
    {
        // 模拟AJAX请求
        $request = Request::instance();
        $request->method('GET');
        $request->param([
            'keyword' => 'other',
            'group_id' => $this->testGroup->id
        ]);
        
        // 模拟AJAX请求
        $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
        
        // 执行控制器方法
        $result = $this->controller->searchUsers();
        
        // 验证返回结果
        $this->assertIsArray($result);
        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('users', $result);
        $this->assertCount(1, $result['users']);
        $this->assertEquals('otheruser', $result['users'][0]['username']);
    }
    
    /**
     * 测试授予用户权限功能
     * 需求: 4.4 - 授权用户访问
     */
    public function testGrantAccess()
    {
        // 模拟POST请求
        $request = Request::instance();
        $request->method('POST');
        $request->param([
            'group_id' => $this->testGroup->id,
            'user_id' => $this->otherUser->id,
            'permission_level' => Group::PERMISSION_LOGIN_VIEW
        ]);
        
        // 执行控制器方法
        try {
            ob_start();
            $this->controller->grantAccess();
            ob_end_clean();
        } catch (\Exception $e) {
            // 捕获重定向异常
        }
        
        // 验证权限是否授予成功
        $permission = GroupPermission::where('group_id', $this->testGroup->id)
                                    ->where('user_id', $this->otherUser->id)
                                    ->find();
        
        $this->assertNotNull($permission);
        $this->assertEquals(Group::PERMISSION_LOGIN_VIEW, $permission->permission_level);
        $this->assertEquals($this->testUser->id, $permission->granted_by);
    }
    
    /**
     * 测试撤销用户权限功能
     * 需求: 4.4 - 撤销用户权限
     */
    public function testRevokeAccess()
    {
        // 先授予权限
        $this->testGroup->grantUserAccess(
            $this->otherUser->id, 
            Group::PERMISSION_LOGIN_VIEW, 
            $this->testUser->id
        );
        
        // 验证权限存在
        $this->assertTrue(GroupPermission::hasGroupPermission(
            $this->testGroup->id, 
            $this->otherUser->id
        ));
        
        // 模拟POST请求
        $request = Request::instance();
        $request->method('POST');
        $request->param([
            'group_id' => $this->testGroup->id,
            'user_id' => $this->otherUser->id
        ]);
        
        // 执行控制器方法
        try {
            ob_start();
            $this->controller->revokeAccess();
            ob_end_clean();
        } catch (\Exception $e) {
            // 捕获重定向异常
        }
        
        // 验证权限是否撤销成功
        $this->assertFalse(GroupPermission::hasGroupPermission(
            $this->testGroup->id, 
            $this->otherUser->id
        ));
    }
    
    /**
     * 测试更新分组权限级别功能
     * 需求: 4.1, 4.2, 4.3 - 分组权限级别设置
     */
    public function testUpdatePermissionLevel()
    {
        // 模拟POST请求
        $request = Request::instance();
        $request->method('POST');
        $request->param([
            'group_id' => $this->testGroup->id,
            'permission_level' => Group::PERMISSION_REALNAME_VIEW
        ]);
        
        // 执行控制器方法
        try {
            ob_start();
            $this->controller->updatePermissionLevel();
            ob_end_clean();
        } catch (\Exception $e) {
            // 捕获重定向异常
        }
        
        // 重新获取分组数据
        $updatedGroup = Group::find($this->testGroup->id);
        
        // 验证权限级别是否更新
        $this->assertEquals(Group::PERMISSION_REALNAME_VIEW, $updatedGroup->permission_level);
    }
    
    /**
     * 测试批量设置用户权限功能
     * 需求: 4.1, 4.2, 4.3 - 批量权限设置
     */
    public function testBatchSetPermissions()
    {
        // 创建另一个测试用户
        $user3 = new User();
        $user3->save([
            'username' => 'user3',
            'email' => 'user3@example.com',
            'password_hash' => 'password123'
        ]);
        
        // 模拟POST请求
        $request = Request::instance();
        $request->method('POST');
        $request->param([
            'group_id' => $this->testGroup->id,
            'user_ids' => [$this->otherUser->id, $user3->id],
            'permission_level' => Group::PERMISSION_VERIFY_VIEW
        ]);
        
        // 执行控制器方法
        try {
            ob_start();
            $this->controller->batchSetPermissions();
            ob_end_clean();
        } catch (\Exception $e) {
            // 捕获重定向异常
        }
        
        // 验证权限是否批量设置成功
        $permission1 = GroupPermission::where('group_id', $this->testGroup->id)
                                     ->where('user_id', $this->otherUser->id)
                                     ->find();
        
        $permission2 = GroupPermission::where('group_id', $this->testGroup->id)
                                     ->where('user_id', $user3->id)
                                     ->find();
        
        $this->assertNotNull($permission1);
        $this->assertNotNull($permission2);
        $this->assertEquals(Group::PERMISSION_VERIFY_VIEW, $permission1->permission_level);
        $this->assertEquals(Group::PERMISSION_VERIFY_VIEW, $permission2->permission_level);
    }
    
    /**
     * 测试将密码条目移入分组功能
     * 需求: 3.2 - 密码条目分组分配
     */
    public function testMoveEntriesToGroup()
    {
        // 创建另一个未分组的条目
        $entry2 = new Entry();
        $entry2->save([
            'user_id' => $this->testUser->id,
            'group_id' => null,
            'site_name' => '另一个网站',
            'site_url' => 'https://another.com',
            'username' => 'testuser2',
            'password_encrypted' => 'encrypted_password2',
            'notes' => '另一个备注'
        ]);
        
        // 模拟POST请求
        $request = Request::instance();
        $request->method('POST');
        $request->param([
            'group_id' => $this->testGroup->id,
            'entry_ids' => [$this->testEntry->id, $entry2->id]
        ]);
        
        // 执行控制器方法
        try {
            ob_start();
            $this->controller->moveEntriesToGroup();
            ob_end_clean();
        } catch (\Exception $e) {
            // 捕获重定向异常
        }
        
        // 验证条目是否移入分组成功
        $updatedEntry1 = Entry::find($this->testEntry->id);
        $updatedEntry2 = Entry::find($entry2->id);
        
        $this->assertEquals($this->testGroup->id, $updatedEntry1->group_id);
        $this->assertEquals($this->testGroup->id, $updatedEntry2->group_id);
    }
    
    /**
     * 测试从分组中移出密码条目功能
     * 需求: 3.2 - 密码条目分组管理
     */
    public function testRemoveFromGroup()
    {
        // 将条目分配到分组
        $this->testEntry->group_id = $this->testGroup->id;
        $this->testEntry->save();
        
        // 模拟POST请求
        $request = Request::instance();
        $request->method('POST');
        $request->param([
            'entry_id' => $this->testEntry->id,
            'group_id' => $this->testGroup->id
        ]);
        
        // 执行控制器方法
        try {
            ob_start();
            $this->controller->removeFromGroup();
            ob_end_clean();
        } catch (\Exception $e) {
            // 捕获重定向异常
        }
        
        // 验证条目是否从分组中移出
        $updatedEntry = Entry::find($this->testEntry->id);
        $this->assertNull($updatedEntry->group_id);
    }
    
    /**
     * 测试获取可移入分组的密码条目功能
     * 需求: 3.2 - 密码条目分组分配
     */
    public function testGetAvailableEntries()
    {
        // 创建多个条目，一些分配到分组，一些未分配
        $entry2 = new Entry();
        $entry2->save([
            'user_id' => $this->testUser->id,
            'group_id' => $this->testGroup->id,
            'site_name' => '已分组网站',
            'site_url' => 'https://grouped.com',
            'username' => 'grouped',
            'password_encrypted' => 'encrypted_password',
            'notes' => '已分组'
        ]);
        
        $entry3 = new Entry();
        $entry3->save([
            'user_id' => $this->testUser->id,
            'group_id' => null,
            'site_name' => '未分组网站',
            'site_url' => 'https://ungrouped.com',
            'username' => 'ungrouped',
            'password_encrypted' => 'encrypted_password',
            'notes' => '未分组'
        ]);
        
        // 模拟AJAX请求
        $request = Request::instance();
        $request->param(['group_id' => $this->testGroup->id]);
        $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
        
        // 执行控制器方法
        $result = $this->controller->getAvailableEntries();
        
        // 验证返回结果
        $this->assertIsArray($result);
        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('entries', $result);
        
        // 应该返回未分组的条目和其他分组的条目，但不包括当前分组的条目
        $entryIds = array_column($result['entries'], 'id');
        $this->assertContains($this->testEntry->id, $entryIds); // 未分组条目
        $this->assertContains($entry3->id, $entryIds); // 未分组条目
        $this->assertNotContains($entry2->id, $entryIds); // 已在当前分组的条目
    }
    
    /**
     * 测试非所有者访问分组的权限控制
     * 需求: 4.4 - 权限控制
     */
    public function testNonOwnerAccess()
    {
        // 切换到其他用户
        Session::set('user_id', $this->otherUser->id);
        
        // 尝试编辑分组（应该失败）
        $request = Request::instance();
        $request->param(['id' => $this->testGroup->id]);
        
        $this->expectException(\Exception::class);
        $this->controller->edit();
    }
    
    /**
     * 测试权限验证 - 实名认证要求
     * 需求: 4.3 - 实名查看权限
     */
    public function testRealNamePermissionValidation()
    {
        // 设置分组为实名查看权限
        $this->testGroup->permission_level = Group::PERMISSION_REALNAME_VIEW;
        $this->testGroup->save();
        
        // 授予未实名认证用户权限
        $this->testGroup->grantUserAccess(
            $this->otherUser->id, 
            Group::PERMISSION_REALNAME_VIEW, 
            $this->testUser->id
        );
        
        // 切换到未实名认证用户
        Session::set('user_id', $this->otherUser->id);
        
        // 尝试查看分组（应该失败，因为用户未实名认证）
        $request = Request::instance();
        $request->param(['id' => $this->testGroup->id]);
        
        $this->expectException(\Exception::class);
        $this->controller->view();
    }
}