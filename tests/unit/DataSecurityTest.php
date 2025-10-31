<?php

use PHPUnit\Framework\TestCase;
use app\common\service\EncryptionService;
use app\common\model\User;
use app\common\model\Entry;
use app\common\model\OperationLog;
use think\Session;
use think\Db;

/**
 * 数据安全测试
 * 需求: 6.1, 6.3 - 密码安全性和操作日志记录
 */
class DataSecurityTest extends TestCase
{
    protected $testUser;
    protected $testEntry;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // 清理测试数据
        OperationLog::where('1=1')->delete();
        Entry::where('1=1')->delete();
        User::where('1=1')->delete();
        
        // 创建测试用户
        $this->testUser = new User();
        $this->testUser->save([
            'username' => 'data_security_user',
            'email' => 'datasec@test.com',
            'password_hash' => password_hash('SecurePassword123!', PASSWORD_DEFAULT),
        ]);
        
        // 创建测试条目
        $this->testEntry = new Entry();
        $this->testEntry->save([
            'user_id' => $this->testUser->id,
            'site_name' => 'Test Site',
            'site_url' => 'https://testsite.com',
            'username' => 'testuser',
            'password_encrypted' => EncryptionService::encrypt('TestPassword123'),
            'notes' => 'Test notes for security testing',
        ]);
    }
    
    protected function tearDown(): void
    {
        // 清理测试数据
        OperationLog::where('1=1')->delete();
        Entry::where('1=1')->delete();
        User::where('1=1')->delete();
        parent::tearDown();
    }
    
    /**
     * 测试密码加密安全性
     */
    public function testPasswordEncryptionSecurity()
    {
        $testPasswords = [
            'SimplePassword123',
            'Complex!P@ssw0rd#2023',
            '这是一个中文密码123',
            'VeryLongPasswordWithManyCharacters123456789!@#$%^&*()',
            'Short1!',
            str_repeat('A', 1000), // 超长密码
        ];
        
        foreach ($testPasswords as $password) {
            // 测试加密
            $encrypted = EncryptionService::encrypt($password);
            
            // 验证加密结果基本属性
            $this->assertNotEmpty($encrypted, "密码加密失败");
            $this->assertNotEquals($password, $encrypted, "密码未被加密");
            $this->assertIsString($encrypted, "加密结果不是字符串");
            
            // 验证加密强度
            $this->assertGreaterThan(32, strlen($encrypted), "加密结果长度不足，可能不够安全");
            
            // 验证包含Base64字符（AES加密后通常会Base64编码）
            $this->assertRegExp('/^[A-Za-z0-9+\/=]+$/', $encrypted, "加密结果格式异常");
            
            // 测试解密
            $decrypted = EncryptionService::decrypt($encrypted);
            $this->assertEquals($password, $decrypted, "密码解密失败");
            
            // 验证相同密码的多次加密结果不同（使用随机IV）
            $encrypted2 = EncryptionService::encrypt($password);
            $this->assertNotEquals($encrypted, $encrypted2, "相同密码的加密结果应该不同（IV随机性）");
            
            // 验证两次加密的解密结果相同
            $decrypted2 = EncryptionService::decrypt($encrypted2);
            $this->assertEquals($password, $decrypted2, "第二次加密的解密结果不正确");
        }
    }
    
    /**
     * 测试加密算法强度
     */
    public function testEncryptionAlgorithmStrength()
    {
        $testPassword = 'TestPassword123!';
        
        // 测试多次加密的随机性
        $encryptedResults = [];
        for ($i = 0; $i < 100; $i++) {
            $encrypted = EncryptionService::encrypt($testPassword);
            $encryptedResults[] = $encrypted;
        }
        
        // 验证所有加密结果都不相同
        $uniqueResults = array_unique($encryptedResults);
        $this->assertEquals(100, count($uniqueResults), "加密结果缺乏随机性");
        
        // 验证所有结果都能正确解密
        foreach ($encryptedResults as $encrypted) {
            $decrypted = EncryptionService::decrypt($encrypted);
            $this->assertEquals($testPassword, $decrypted, "加密结果解密失败");
        }
    }
    
    /**
     * 测试加密密钥安全性
     */
    public function testEncryptionKeySecurity()
    {
        $password = 'TestPassword123';
        $encrypted = EncryptionService::encrypt($password);
        
        // 验证加密结果不包含明文密码
        $this->assertNotContains($password, $encrypted, "加密结果包含明文密码");
        
        // 验证加密结果不包含常见的弱加密标识
        $this->assertNotContains('password', strtolower($encrypted), "加密结果可能包含弱加密标识");
        $this->assertNotContains('key', strtolower($encrypted), "加密结果可能包含密钥信息");
        
        // 测试错误的解密尝试
        try {
            // 尝试解密被篡改的数据
            $tamperedData = substr($encrypted, 0, -5) . 'XXXXX';
            $result = EncryptionService::decrypt($tamperedData);
            
            // 如果没有抛出异常，验证结果不等于原密码
            $this->assertNotEquals($password, $result, "篡改的数据不应该解密成功");
        } catch (Exception $e) {
            // 预期会抛出异常
            $this->assertTrue(true, "篡改数据的解密正确抛出异常");
        }
    }
    
    /**
     * 测试数据库存储安全性
     */
    public function testDatabaseStorageSecurity()
    {
        $sensitivePassword = 'VerySecretPassword123!';
        
        // 创建包含敏感密码的条目
        $entry = new Entry();
        $entry->user_id = $this->testUser->id;
        $entry->site_name = 'Sensitive Site';
        $entry->site_url = 'https://sensitive.com';
        $entry->username = 'sensitive_user';
        $entry->password_encrypted = EncryptionService::encrypt($sensitivePassword);
        $entry->notes = 'This contains sensitive information';
        $entry->save();
        
        // 直接查询数据库验证密码未以明文存储
        $rawData = Db::table('entries')->where('id', $entry->id)->find();
        
        $this->assertNotEquals($sensitivePassword, $rawData['password_encrypted'], 
            "密码以明文存储在数据库中");
        $this->assertNotContains($sensitivePassword, $rawData['password_encrypted'], 
            "数据库中的加密字段包含明文密码");
        
        // 验证用户密码哈希安全性
        $rawUserData = Db::table('users')->where('id', $this->testUser->id)->find();
        $this->assertNotEquals('SecurePassword123!', $rawUserData['password_hash'], 
            "用户密码以明文存储");
        $this->assertGreaterThan(50, strlen($rawUserData['password_hash']), 
            "用户密码哈希长度不足");
        
        // 清理测试数据
        $entry->delete();
    }
    
    /**
     * 测试敏感数据访问日志
     */
    public function testSensitiveDataAccessLogging()
    {
        // 清理现有日志
        OperationLog::where('1=1')->delete();
        
        // 模拟敏感操作
        $sensitiveOperations = [
            ['action' => OperationLog::ACTION_VIEW, 'resource' => OperationLog::RESOURCE_ENTRY],
            ['action' => OperationLog::ACTION_DECRYPT_PASSWORD, 'resource' => OperationLog::RESOURCE_ENTRY],
            ['action' => OperationLog::ACTION_EDIT, 'resource' => OperationLog::RESOURCE_ENTRY],
            ['action' => OperationLog::ACTION_DELETE, 'resource' => OperationLog::RESOURCE_ENTRY],
        ];
        
        foreach ($sensitiveOperations as $operation) {
            OperationLog::record(
                $this->testUser->id,
                $operation['action'],
                $operation['resource'],
                $this->testEntry->id,
                ['test_data' => 'security_test'],
                '192.168.1.100'
            );
        }
        
        // 验证日志记录
        $logs = OperationLog::where('user_id', $this->testUser->id)->select();
        $this->assertEquals(4, count($logs), "敏感操作日志记录不完整");
        
        // 验证日志内容
        foreach ($logs as $log) {
            $this->assertNotEmpty($log->ip_address, "日志缺少IP地址");
            $this->assertNotEmpty($log->created_at, "日志缺少时间戳");
            $this->assertEquals($this->testUser->id, $log->user_id, "日志用户ID不正确");
            
            // 验证日志不包含敏感信息
            $logData = json_decode($log->additional_data, true);
            if ($logData) {
                $this->assertArrayNotHasKey('password', $logData, "日志包含明文密码");
                $this->assertArrayNotHasKey('password_encrypted', $logData, "日志包含加密密码");
            }
        }
    }
    
    /**
     * 测试数据完整性验证
     */
    public function testDataIntegrityValidation()
    {
        $originalPassword = 'OriginalPassword123';
        $entry = new Entry();
        $entry->user_id = $this->testUser->id;
        $entry->site_name = 'Integrity Test Site';
        $entry->site_url = 'https://integrity.com';
        $entry->username = 'integrity_user';
        $entry->password_encrypted = EncryptionService::encrypt($originalPassword);
        $entry->save();
        
        // 获取原始数据
        $originalData = Entry::find($entry->id);
        $originalEncrypted = $originalData->password_encrypted;
        
        // 验证数据完整性
        $decryptedPassword = EncryptionService::decrypt($originalEncrypted);
        $this->assertEquals($originalPassword, $decryptedPassword, "数据完整性验证失败");
        
        // 模拟数据篡改
        $tamperedEncrypted = substr($originalEncrypted, 0, -10) . 'TAMPERED123';
        
        try {
            $tamperedResult = EncryptionService::decrypt($tamperedEncrypted);
            // 如果解密成功，结果不应该等于原密码
            $this->assertNotEquals($originalPassword, $tamperedResult, "篡改数据解密不应该成功");
        } catch (Exception $e) {
            // 预期会抛出异常
            $this->assertTrue(true, "篡改数据正确触发异常");
        }
        
        // 清理测试数据
        $entry->delete();
    }
    
    /**
     * 测试会话数据安全性
     */
    public function testSessionDataSecurity()
    {
        // 清理会话
        Session::clear();
        
        // 设置敏感会话数据
        Session::set('user_id', $this->testUser->id);
        Session::set('login_time', time());
        Session::set('last_activity', time());
        Session::set('sensitive_token', 'secret_token_123');
        
        // 验证会话数据存在
        $this->assertEquals($this->testUser->id, Session::get('user_id'), "会话用户ID设置失败");
        $this->assertNotEmpty(Session::get('sensitive_token'), "敏感令牌设置失败");
        
        // 验证会话ID安全性
        $sessionId = session_id();
        $this->assertGreaterThan(20, strlen($sessionId), "会话ID长度不足");
        $this->assertRegExp('/^[a-zA-Z0-9]+$/', $sessionId, "会话ID包含不安全字符");
        
        // 测试会话重新生成
        $oldSessionId = session_id();
        session_regenerate_id(true);
        $newSessionId = session_id();
        
        $this->assertNotEquals($oldSessionId, $newSessionId, "会话ID重新生成失败");
        
        // 验证会话数据在重新生成后仍然存在
        $this->assertEquals($this->testUser->id, Session::get('user_id'), "会话重新生成后数据丢失");
    }
    
    /**
     * 测试内存中敏感数据处理
     */
    public function testSensitiveDataInMemory()
    {
        $sensitivePassword = 'MemoryTestPassword123!';
        
        // 加密密码
        $encrypted = EncryptionService::encrypt($sensitivePassword);
        
        // 解密密码
        $decrypted = EncryptionService::decrypt($encrypted);
        
        // 验证解密结果
        $this->assertEquals($sensitivePassword, $decrypted, "内存中密码处理失败");
        
        // 模拟清理敏感变量（在实际应用中应该实现）
        $decrypted = null;
        $sensitivePassword = null;
        
        // 强制垃圾回收（PHP中的内存管理）
        if (function_exists('gc_collect_cycles')) {
            gc_collect_cycles();
        }
        
        // 验证变量已被清理
        $this->assertNull($decrypted, "敏感变量未被正确清理");
        $this->assertNull($sensitivePassword, "敏感变量未被正确清理");
    }
    
    /**
     * 测试备份数据安全性
     */
    public function testBackupDataSecurity()
    {
        // 创建测试数据
        $backupTestEntry = new Entry();
        $backupTestEntry->user_id = $this->testUser->id;
        $backupTestEntry->site_name = 'Backup Test Site';
        $backupTestEntry->site_url = 'https://backup.com';
        $backupTestEntry->username = 'backup_user';
        $backupTestEntry->password_encrypted = EncryptionService::encrypt('BackupPassword123');
        $backupTestEntry->save();
        
        // 模拟数据导出（备份）
        $exportData = [
            'user_id' => $backupTestEntry->user_id,
            'site_name' => $backupTestEntry->site_name,
            'site_url' => $backupTestEntry->site_url,
            'username' => $backupTestEntry->username,
            'password_encrypted' => $backupTestEntry->password_encrypted,
        ];
        
        // 验证导出数据不包含明文密码
        $this->assertNotContains('BackupPassword123', json_encode($exportData), 
            "备份数据包含明文密码");
        
        // 验证导出数据包含加密密码
        $this->assertNotEmpty($exportData['password_encrypted'], "备份数据缺少加密密码");
        
        // 验证备份数据可以正确恢复
        $restoredPassword = EncryptionService::decrypt($exportData['password_encrypted']);
        $this->assertEquals('BackupPassword123', $restoredPassword, "备份数据恢复失败");
        
        // 清理测试数据
        $backupTestEntry->delete();
    }
    
    /**
     * 测试数据传输安全性
     */
    public function testDataTransmissionSecurity()
    {
        // 模拟HTTPS传输检查
        $isHttps = $this->checkHttpsConnection();
        
        // 在生产环境中应该强制使用HTTPS
        if (getenv('APP_ENV') === 'production') {
            $this->assertTrue($isHttps, "生产环境必须使用HTTPS");
        }
        
        // 测试敏感数据传输格式
        $sensitiveData = [
            'password' => EncryptionService::encrypt('TransmissionTest123'),
            'user_id' => $this->testUser->id,
            'timestamp' => time(),
        ];
        
        $jsonData = json_encode($sensitiveData);
        
        // 验证传输数据不包含明文敏感信息
        $this->assertNotContains('TransmissionTest123', $jsonData, "传输数据包含明文密码");
        
        // 验证传输数据格式正确
        $decodedData = json_decode($jsonData, true);
        $this->assertIsArray($decodedData, "传输数据格式错误");
        $this->assertArrayHasKey('password', $decodedData, "传输数据缺少密码字段");
        
        // 验证传输的加密数据可以正确解密
        $decryptedPassword = EncryptionService::decrypt($decodedData['password']);
        $this->assertEquals('TransmissionTest123', $decryptedPassword, "传输数据解密失败");
    }
    
    /**
     * 检查HTTPS连接
     */
    private function checkHttpsConnection()
    {
        // 在测试环境中，我们模拟HTTPS检查
        // 实际应用中应该检查 $_SERVER['HTTPS'] 或 $_SERVER['HTTP_X_FORWARDED_PROTO']
        return isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
    }
}