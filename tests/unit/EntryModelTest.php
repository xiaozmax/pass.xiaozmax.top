<?php

use PHPUnit\Framework\TestCase;
use app\common\model\Entry;
use app\common\model\User;
use app\common\model\Group;

/**
 * 密码条目模型测试
 * 需求: 2.1 - 密码条目创建和管理功能
 */
class EntryModelTest extends TestCase
{
    protected $testUser;
    protected $testGroup;
    protected $encryptionKey = 'test-encryption-key-32-characters';
    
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
            'password_hash' => 'password123'
        ]);
        
        // 创建测试分组
        $this->testGroup = new Group();
        $this->testGroup->save([
            'owner_id' => $this->testUser->id,
            'name' => '测试分组',
            'permission_level' => Group::PERMISSION_LOGIN_VIEW
        ]);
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
     * 测试密码条目创建
     */
    public function testEntryCreation()
    {
        $entryData = [
            'user_id' => $this->testUser->id,
            'group_id' => $this->testGroup->id,
            'site_name' => 'GitHub',
            'site_url' => 'https://github.com',
            'username' => 'testuser',
            'password_encrypted' => 'encrypted_password_data',
            'notes' => '工作账号'
        ];
        
        $entry = new Entry();
        $result = $entry->save($entryData);
        
        $this->assertTrue($result);
        $this->assertNotEmpty($entry->id);
        $this->assertEquals('GitHub', $entry->site_name);
        $this->assertEquals('https://github.com', $entry->site_url);
        $this->assertEquals($this->testUser->id, $entry->user_id);
        $this->assertEquals($this->testGroup->id, $entry->group_id);
    }
    
    /**
     * 测试密码加密和解密
     */
    public function testPasswordEncryptionDecryption()
    {
        $entry = new Entry();
        $entry->save([
            'user_id' => $this->testUser->id,
            'site_name' => 'Test Site',
            'username' => 'testuser',
            'password_encrypted' => 'temp'
        ]);
        
        $originalPassword = 'MySecretPassword123!';
        
        // 测试密码加密
        $result = $entry->setEncryptedPassword($originalPassword, $this->encryptionKey);
        $this->assertTrue($result);
        $entry->save();
        
        // 验证密码已加密（不等于原始密码）
        $this->assertNotEquals($originalPassword, $entry->password_encrypted);
        
        // 测试密码解密
        $decryptedPassword = $entry->getDecryptedPassword($this->encryptionKey);
        $this->assertEquals($originalPassword, $decryptedPassword);
        
        // 测试错误的密钥
        $wrongDecryption = $entry->getDecryptedPassword('wrong-key');
        $this->assertFalse($wrongDecryption);
    }
    
    /**
     * 测试网站图标获取器
     */
    public function testSiteIconGetter()
    {
        $entry = new Entry();
        $entry->save([
            'user_id' => $this->testUser->id,
            'site_name' => 'GitHub',
            'site_url' => 'https://github.com',
            'username' => 'testuser',
            'password_encrypted' => 'encrypted'
        ]);
        
        $expectedIcon = 'https://www.google.com/s2/favicons?domain=github.com';
        $this->assertEquals($expectedIcon, $entry->site_icon);
        
        // 测试没有URL的情况
        $entry->site_url = '';
        $entry->save();
        $this->assertEquals('/static/images/default-site-icon.png', $entry->site_icon);
    }
    
    /**
     * 测试网站URL格式化获取器
     */
    public function testSiteUrlFormattedGetter()
    {
        $entry = new Entry();
        $entry->save([
            'user_id' => $this->testUser->id,
            'site_name' => 'Test Site',
            'site_url' => 'example.com',
            'username' => 'testuser',
            'password_encrypted' => 'encrypted'
        ]);
        
        // 没有协议的URL应该添加https://
        $this->assertEquals('https://example.com', $entry->site_url_formatted);
        
        // 已有协议的URL不应该改变
        $entry->site_url = 'http://example.com';
        $entry->save();
        $this->assertEquals('http://example.com', $entry->site_url_formatted);
        
        // 空URL应该返回空字符串
        $entry->site_url = '';
        $entry->save();
        $this->assertEquals('', $entry->site_url_formatted);
    }
    
    /**
     * 测试用户访问权限检查
     */
    public function testCheckUserAccess()
    {
        $entry = new Entry();
        $entry->save([
            'user_id' => $this->testUser->id,
            'group_id' => $this->testGroup->id,
            'site_name' => 'Test Site',
            'username' => 'testuser',
            'password_encrypted' => 'encrypted'
        ]);
        
        // 条目所有者应该有访问权限
        $this->assertTrue($entry->checkUserAccess($this->testUser->id));
        
        // 创建另一个用户
        $otherUser = new User();
        $otherUser->save([
            'username' => 'otheruser',
            'email' => 'other@example.com',
            'password_hash' => 'password123'
        ]);
        
        // 其他用户默认没有访问权限
        $this->assertFalse($entry->checkUserAccess($otherUser->id));
        
        // 授权其他用户访问分组
        $this->testGroup->grantUserAccess(
            $otherUser->id, 
            Group::PERMISSION_LOGIN_VIEW, 
            $this->testUser->id
        );
        
        // 现在其他用户应该有访问权限
        $this->assertTrue($entry->checkUserAccess($otherUser->id));
    }
    
    /**
     * 测试条目搜索功能
     */
    public function testEntrySearch()
    {
        // 创建多个测试条目
        $entries = [
            [
                'user_id' => $this->testUser->id,
                'site_name' => 'GitHub',
                'site_url' => 'https://github.com',
                'username' => 'developer',
                'password_encrypted' => 'encrypted1',
                'notes' => '开发平台'
            ],
            [
                'user_id' => $this->testUser->id,
                'site_name' => 'Gmail',
                'site_url' => 'https://gmail.com',
                'username' => 'user@gmail.com',
                'password_encrypted' => 'encrypted2',
                'notes' => '邮箱账号'
            ],
            [
                'user_id' => $this->testUser->id,
                'site_name' => 'Facebook',
                'site_url' => 'https://facebook.com',
                'username' => 'socialuser',
                'password_encrypted' => 'encrypted3',
                'notes' => '社交媒体'
            ]
        ];
        
        foreach ($entries as $entryData) {
            $entry = new Entry();
            $entry->save($entryData);
        }
        
        // 测试按网站名称搜索
        $results = Entry::search('GitHub', $this->testUser->id)->select();
        $this->assertCount(1, $results);
        $this->assertEquals('GitHub', $results[0]->site_name);
        
        // 测试按用户名搜索
        $results = Entry::search('gmail', $this->testUser->id)->select();
        $this->assertCount(1, $results);
        $this->assertEquals('Gmail', $results[0]->site_name);
        
        // 测试按备注搜索
        $results = Entry::search('开发', $this->testUser->id)->select();
        $this->assertCount(1, $results);
        $this->assertEquals('GitHub', $results[0]->site_name);
        
        // 测试空搜索（返回所有条目）
        $results = Entry::search('', $this->testUser->id)->select();
        $this->assertCount(3, $results);
    }
    
    /**
     * 测试用户统计信息
     */
    public function testGetUserStats()
    {
        // 创建分组内和分组外的条目
        $entry1 = new Entry();
        $entry1->save([
            'user_id' => $this->testUser->id,
            'group_id' => $this->testGroup->id,
            'site_name' => 'Grouped Entry',
            'username' => 'user1',
            'password_encrypted' => 'encrypted1'
        ]);
        
        $entry2 = new Entry();
        $entry2->save([
            'user_id' => $this->testUser->id,
            'group_id' => null,
            'site_name' => 'Ungrouped Entry',
            'username' => 'user2',
            'password_encrypted' => 'encrypted2'
        ]);
        
        $stats = Entry::getUserStats($this->testUser->id);
        
        $this->assertEquals(2, $stats['total']);
        $this->assertEquals(1, $stats['grouped']);
        $this->assertEquals(1, $stats['ungrouped']);
    }
    
    /**
     * 测试批量移动条目到分组
     */
    public function testBatchMoveToGroup()
    {
        // 创建多个条目
        $entry1 = new Entry();
        $entry1->save([
            'user_id' => $this->testUser->id,
            'site_name' => 'Entry 1',
            'username' => 'user1',
            'password_encrypted' => 'encrypted1'
        ]);
        
        $entry2 = new Entry();
        $entry2->save([
            'user_id' => $this->testUser->id,
            'site_name' => 'Entry 2',
            'username' => 'user2',
            'password_encrypted' => 'encrypted2'
        ]);
        
        $entryIds = [$entry1->id, $entry2->id];
        
        // 批量移动到分组
        $result = Entry::batchMoveToGroup($entryIds, $this->testGroup->id, $this->testUser->id);
        $this->assertTrue($result);
        
        // 验证条目已移动到分组
        $entry1->refresh();
        $entry2->refresh();
        
        $this->assertEquals($this->testGroup->id, $entry1->group_id);
        $this->assertEquals($this->testGroup->id, $entry2->group_id);
    }
    
    /**
     * 测试条目复制功能
     */
    public function testEntryDuplication()
    {
        $originalEntry = new Entry();
        $originalEntry->save([
            'user_id' => $this->testUser->id,
            'group_id' => $this->testGroup->id,
            'site_name' => 'Original Site',
            'site_url' => 'https://example.com',
            'username' => 'originaluser',
            'password_encrypted' => 'encrypted_password',
            'notes' => '原始备注'
        ]);
        
        // 创建另一个用户
        $newUser = new User();
        $newUser->save([
            'username' => 'newuser',
            'email' => 'new@example.com',
            'password_hash' => 'password123'
        ]);
        
        // 复制条目
        $duplicatedEntry = $originalEntry->duplicate($newUser->id);
        
        $this->assertNotFalse($duplicatedEntry);
        $this->assertNotEquals($originalEntry->id, $duplicatedEntry->id);
        $this->assertEquals($newUser->id, $duplicatedEntry->user_id);
        $this->assertEquals('Original Site (副本)', $duplicatedEntry->site_name);
        $this->assertEquals($originalEntry->site_url, $duplicatedEntry->site_url);
        $this->assertEquals($originalEntry->username, $duplicatedEntry->username);
        $this->assertEquals($originalEntry->password_encrypted, $duplicatedEntry->password_encrypted);
    }
    
    /**
     * 测试字段验证规则
     */
    public function testValidationRules()
    {
        $entry = new Entry();
        
        // 测试必填字段
        $result = $entry->save([]);
        $this->assertFalse($result);
        
        // 测试无效的URL格式
        $result = $entry->save([
            'user_id' => $this->testUser->id,
            'site_name' => 'Test Site',
            'site_url' => 'invalid-url',
            'username' => 'testuser',
            'password_encrypted' => 'encrypted'
        ]);
        $this->assertFalse($result);
        
        // 测试有效数据
        $result = $entry->save([
            'user_id' => $this->testUser->id,
            'site_name' => 'Test Site',
            'site_url' => 'https://example.com',
            'username' => 'testuser',
            'password_encrypted' => 'encrypted'
        ]);
        $this->assertTrue($result);
    }
    
    /**
     * 测试隐藏字段
     */
    public function testHiddenFields()
    {
        $entry = new Entry();
        $entry->save([
            'user_id' => $this->testUser->id,
            'site_name' => 'Test Site',
            'username' => 'testuser',
            'password_encrypted' => 'secret_encrypted_password'
        ]);
        
        $entryData = $entry->toArray();
        
        // 加密密码字段应该被隐藏
        $this->assertArrayNotHasKey('password_encrypted', $entryData);
        
        // 其他字段应该存在
        $this->assertArrayHasKey('site_name', $entryData);
        $this->assertArrayHasKey('username', $entryData);
    }
}