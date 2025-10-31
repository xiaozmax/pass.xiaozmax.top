<?php

use PHPUnit\Framework\TestCase;
use app\common\model\Entry;
use app\common\model\User;
use app\common\model\Group;
use app\common\service\EncryptionService;

/**
 * 密码管理完整流程集成测试
 * 需求: 2.1, 2.2, 2.3, 2.4, 6.1 - 完整的密码管理功能测试
 */
class PasswordManagementFlowTest extends TestCase
{
    protected $testUser;
    protected $testGroup;
    protected $encryptionService;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // 清理测试数据
        Entry::where('1=1')->delete();
        Group::where('1=1')->delete();
        User::where('1=1')->delete();
        
        // 创建测试用户
        $this->testUser = new User();
        $this->testUser->save([
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password_hash' => password_hash('password123', PASSWORD_DEFAULT),
            'is_real_name_verified' => 1
        ]);
        
        // 创建测试分组
        $this->testGroup = new Group();
        $this->testGroup->save([
            'owner_id' => $this->testUser->id,
            'name' => '工作账号',
            'description' => '工作相关的密码',
            'permission_level' => 'login_view'
        ]);
        
        $this->encryptionService = new EncryptionService();
    }
    
    protected function tearDown(): void
    {
        // 清理测试数据
        Entry::where('1=1')->delete();
        Group::where('1=1')->delete();
        User::where('1=1')->delete();
        parent::tearDown();
    }
    
    /**
     * 测试完整的密码条目生命周期
     */
    public function testCompleteEntryLifecycle()
    {
        // 1. 创建密码条目
        $originalPassword = 'MySecurePassword123!@#';
        $encryptedPassword = $this->encryptionService->encrypt($originalPassword);
        
        $entry = new Entry();
        $result = $entry->save([
            'user_id' => $this->testUser->id,
            'group_id' => $this->testGroup->id,
            'site_name' => 'GitHub',
            'site_url' => 'https://github.com',
            'username' => 'developer@company.com',
            'password_encrypted' => $encryptedPassword,
            'notes' => '公司开发账号，包含私有仓库访问权限'
        ]);
        
        $this->assertTrue($result);
        $this->assertNotEmpty($entry->id);
        
        // 2. 验证条目创建成功
        $createdEntry = Entry::find($entry->id);
        $this->assertNotNull($createdEntry);
        $this->assertEquals('GitHub', $createdEntry->site_name);
        $this->assertEquals('https://github.com', $createdEntry->site_url);
        $this->assertEquals('developer@company.com', $createdEntry->username);
        $this->assertEquals($this->testGroup->id, $createdEntry->group_id);
        
        // 3. 验证密码加密和解密
        $decryptedPassword = $this->encryptionService->decrypt($createdEntry->password_encrypted);
        $this->assertEquals($originalPassword, $decryptedPassword);
        
        // 4. 测试条目搜索
        $searchResults = Entry::search('GitHub', $this->testUser->id)->select();
        $this->assertCount(1, $searchResults);
        $this->assertEquals($entry->id, $searchResults[0]->id);
        
        // 5. 更新密码条目
        $newPassword = 'UpdatedPassword456!@#';
        $newEncryptedPassword = $this->encryptionService->encrypt($newPassword);
        
        $createdEntry->site_name = 'GitHub Enterprise';
        $createdEntry->username = 'senior.developer@company.com';
        $createdEntry->password_encrypted = $newEncryptedPassword;
        $createdEntry->notes = '升级为高级开发账号';
        
        $updateResult = $createdEntry->save();
        $this->assertTrue($updateResult);
        
        // 6. 验证更新结果
        $updatedEntry = Entry::find($entry->id);
        $this->assertEquals('GitHub Enterprise', $updatedEntry->site_name);
        $this->assertEquals('senior.developer@company.com', $updatedEntry->username);
        
        $updatedDecryptedPassword = $this->encryptionService->decrypt($updatedEntry->password_encrypted);
        $this->assertEquals($newPassword, $updatedDecryptedPassword);
        
        // 7. 测试条目访问权限
        $this->assertTrue($updatedEntry->checkUserAccess($this->testUser->id));
        
        // 8. 删除条目
        $deleteResult = $updatedEntry->delete();
        $this->assertTrue($deleteResult);
        
        // 9. 验证删除结果
        $deletedEntry = Entry::find($entry->id);
        $this->assertNull($deletedEntry);
    }
} 
   
    /**
     * 测试多用户密码分享场景
     */
    public function testMultiUserPasswordSharing()
    {
        // 创建第二个用户
        $secondUser = new User();
        $secondUser->save([
            'username' => 'seconduser',
            'email' => 'second@example.com',
            'password_hash' => password_hash('password123', PASSWORD_DEFAULT),
            'is_real_name_verified' => 1
        ]);
        
        // 创建共享密码条目
        $sharedPassword = 'SharedTeamPassword123!';
        $encryptedPassword = $this->encryptionService->encrypt($sharedPassword);
        
        $sharedEntry = new Entry();
        $sharedEntry->save([
            'user_id' => $this->testUser->id,
            'group_id' => $this->testGroup->id,
            'site_name' => '团队共享服务',
            'site_url' => 'https://team-service.com',
            'username' => 'team@company.com',
            'password_encrypted' => $encryptedPassword,
            'notes' => '团队共享账号，所有成员可访问'
        ]);
        
        // 授权第二个用户访问分组
        $this->testGroup->grantUserAccess(
            $secondUser->id,
            'login_view',
            $this->testUser->id
        );
        
        // 验证第二个用户可以访问共享条目
        $this->assertTrue($sharedEntry->checkUserAccess($secondUser->id, $secondUser));
        
        // 验证第二个用户可以解密密码
        $decryptedBySecondUser = $this->encryptionService->decrypt($sharedEntry->password_encrypted);
        $this->assertEquals($sharedPassword, $decryptedBySecondUser);
    }
    
    /**
     * 测试批量密码管理操作
     */
    public function testBatchPasswordManagement()
    {
        // 创建多个密码条目
        $passwords = [
            ['site' => 'Service A', 'password' => 'PasswordA123!'],
            ['site' => 'Service B', 'password' => 'PasswordB456!'],
            ['site' => 'Service C', 'password' => 'PasswordC789!']
        ];
        
        $entryIds = [];
        
        foreach ($passwords as $pwd) {
            $encryptedPassword = $this->encryptionService->encrypt($pwd['password']);
            
            $entry = new Entry();
            $entry->save([
                'user_id' => $this->testUser->id,
                'site_name' => $pwd['site'],
                'username' => 'user@company.com',
                'password_encrypted' => $encryptedPassword
            ]);
            
            $entryIds[] = $entry->id;
        }
        
        // 测试批量移动到分组
        $moveResult = Entry::batchMoveToGroup($entryIds, $this->testGroup->id, $this->testUser->id);
        $this->assertTrue($moveResult);
        
        // 验证所有条目都移动到了分组
        foreach ($entryIds as $entryId) {
            $entry = Entry::find($entryId);
            $this->assertEquals($this->testGroup->id, $entry->group_id);
        }
        
        // 测试批量删除
        $deleteCount = Entry::where('id', 'in', $entryIds)
                           ->where('user_id', $this->testUser->id)
                           ->delete();
        
        $this->assertEquals(3, $deleteCount);
        
        // 验证所有条目都被删除
        foreach ($entryIds as $entryId) {
            $entry = Entry::find($entryId);
            $this->assertNull($entry);
        }
    }
    
    /**
     * 测试密码安全性和加密强度
     */
    public function testPasswordSecurityAndEncryption()
    {
        $testPasswords = [
            'simple123',
            'ComplexPassword123!@#',
            '超级复杂的中文密码123!@#',
            str_repeat('VeryLongPassword', 10) // 长密码
        ];
        
        foreach ($testPasswords as $password) {
            // 加密密码
            $encrypted = $this->encryptionService->encrypt($password);
            $this->assertNotFalse($encrypted);
            $this->assertNotEquals($password, $encrypted);
            
            // 验证加密数据格式
            $this->assertTrue($this->encryptionService->validateEncryptedData($encrypted));
            
            // 解密验证
            $decrypted = $this->encryptionService->decrypt($encrypted);
            $this->assertEquals($password, $decrypted);
            
            // 创建条目并验证存储安全性
            $entry = new Entry();
            $entry->save([
                'user_id' => $this->testUser->id,
                'site_name' => 'Security Test',
                'username' => 'testuser',
                'password_encrypted' => $encrypted
            ]);
            
            // 验证密码字段被隐藏
            $entryArray = $entry->toArray();
            $this->assertArrayNotHasKey('password_encrypted', $entryArray);
            
            // 但可以通过模型方法访问
            $storedDecrypted = $this->encryptionService->decrypt($entry->password_encrypted);
            $this->assertEquals($password, $storedDecrypted);
        }
    }
    
    /**
     * 测试用户统计和搜索功能
     */
    public function testUserStatsAndSearch()
    {
        // 创建不同类型的条目
        $entries = [
            ['name' => 'GitHub', 'group' => true, 'notes' => '开发平台'],
            ['name' => 'Gmail', 'group' => true, 'notes' => '邮箱服务'],
            ['name' => 'Facebook', 'group' => false, 'notes' => '社交媒体'],
            ['name' => 'Twitter', 'group' => false, 'notes' => '微博平台']
        ];
        
        foreach ($entries as $entryData) {
            $entry = new Entry();
            $entry->save([
                'user_id' => $this->testUser->id,
                'group_id' => $entryData['group'] ? $this->testGroup->id : null,
                'site_name' => $entryData['name'],
                'username' => 'user@example.com',
                'password_encrypted' => $this->encryptionService->encrypt('password123'),
                'notes' => $entryData['notes']
            ]);
        }
        
        // 测试用户统计
        $stats = Entry::getUserStats($this->testUser->id);
        $this->assertEquals(4, $stats['total']);
        $this->assertEquals(2, $stats['grouped']);
        $this->assertEquals(2, $stats['ungrouped']);
        
        // 测试搜索功能
        $searchResults = Entry::search('GitHub', $this->testUser->id)->select();
        $this->assertCount(1, $searchResults);
        $this->assertEquals('GitHub', $searchResults[0]->site_name);
        
        // 测试按备注搜索
        $searchResults = Entry::search('开发', $this->testUser->id)->select();
        $this->assertCount(1, $searchResults);
        $this->assertEquals('GitHub', $searchResults[0]->site_name);
        
        // 测试分组过滤
        $groupedResults = Entry::search('', $this->testUser->id, $this->testGroup->id)->select();
        $this->assertCount(2, $groupedResults);
        
        $ungroupedResults = Entry::search('', $this->testUser->id, 0)->select();
        $this->assertCount(2, $ungroupedResults);
    }
    
    /**
     * 测试错误处理和边界情况
     */
    public function testErrorHandlingAndEdgeCases()
    {
        // 测试无效用户ID
        $entry = new Entry();
        $result = $entry->save([
            'user_id' => 99999, // 不存在的用户ID
            'site_name' => 'Test Site',
            'username' => 'testuser',
            'password_encrypted' => 'encrypted'
        ]);
        $this->assertFalse($result);
        
        // 测试无效分组ID
        $entry = new Entry();
        $result = $entry->save([
            'user_id' => $this->testUser->id,
            'group_id' => 99999, // 不存在的分组ID
            'site_name' => 'Test Site',
            'username' => 'testuser',
            'password_encrypted' => 'encrypted'
        ]);
        $this->assertFalse($result);
        
        // 测试空的必填字段
        $entry = new Entry();
        $result = $entry->save([
            'user_id' => $this->testUser->id,
            'site_name' => '', // 空的网站名称
            'username' => 'testuser',
            'password_encrypted' => 'encrypted'
        ]);
        $this->assertFalse($result);
        
        // 测试无效的URL格式
        $entry = new Entry();
        $result = $entry->save([
            'user_id' => $this->testUser->id,
            'site_name' => 'Test Site',
            'site_url' => 'invalid-url-format',
            'username' => 'testuser',
            'password_encrypted' => 'encrypted'
        ]);
        $this->assertFalse($result);
    }
}