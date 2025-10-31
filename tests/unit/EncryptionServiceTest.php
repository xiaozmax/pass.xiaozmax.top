<?php

use PHPUnit\Framework\TestCase;
use app\common\service\EncryptionService;

/**
 * 加密服务测试
 * 需求: 6.1, 2.1 - 密码加密和解密功能测试
 */
class EncryptionServiceTest extends TestCase
{
    protected $encryptionService;
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->encryptionService = new EncryptionService();
    }
    
    /**
     * 测试基本加密解密功能
     */
    public function testBasicEncryptionDecryption()
    {
        $originalData = 'MySecretPassword123!';
        
        // 加密数据
        $encrypted = $this->encryptionService->encrypt($originalData);
        $this->assertNotFalse($encrypted);
        $this->assertNotEquals($originalData, $encrypted);
        
        // 解密数据
        $decrypted = $this->encryptionService->decrypt($encrypted);
        $this->assertEquals($originalData, $decrypted);
    }
    
    /**
     * 测试空数据处理
     */
    public function testEmptyDataHandling()
    {
        // 空字符串加密应该返回false
        $this->assertFalse($this->encryptionService->encrypt(''));
        $this->assertFalse($this->encryptionService->encrypt(null));
        
        // 空数据解密应该返回false
        $this->assertFalse($this->encryptionService->decrypt(''));
        $this->assertFalse($this->encryptionService->decrypt(null));
    }
    
    /**
     * 测试无效数据解密
     */
    public function testInvalidDataDecryption()
    {
        // 无效的Base64数据
        $this->assertFalse($this->encryptionService->decrypt('invalid_base64_data'));
        
        // 数据长度不足
        $this->assertFalse($this->encryptionService->decrypt(base64_encode('short')));
        
        // 随机数据
        $this->assertFalse($this->encryptionService->decrypt(base64_encode(random_bytes(32))));
    }
}   
 
    /**
     * 测试不同类型数据的加密解密
     */
    public function testDifferentDataTypes()
    {
        $testData = [
            'simple_text' => 'Hello World',
            'special_chars' => '!@#$%^&*()_+-=[]{}|;:,.<>?',
            'unicode' => '你好世界 🌍',
            'numbers' => '1234567890',
            'long_text' => str_repeat('This is a long text for testing. ', 50),
            'password' => 'MySecurePassword123!@#'
        ];
        
        foreach ($testData as $key => $data) {
            $encrypted = $this->encryptionService->encrypt($data);
            $this->assertNotFalse($encrypted, "Failed to encrypt: {$key}");
            
            $decrypted = $this->encryptionService->decrypt($encrypted);
            $this->assertEquals($data, $decrypted, "Failed to decrypt: {$key}");
        }
    }
    
    /**
     * 测试批量加密解密
     */
    public function testBatchEncryptionDecryption()
    {
        $dataArray = [
            'password1' => 'MyPassword123',
            'password2' => 'AnotherSecret456',
            'password3' => 'ThirdPassword789'
        ];
        
        // 批量加密
        $encryptedArray = $this->encryptionService->batchEncrypt($dataArray);
        $this->assertCount(3, $encryptedArray);
        
        foreach ($encryptedArray as $key => $encrypted) {
            $this->assertNotFalse($encrypted);
            $this->assertNotEquals($dataArray[$key], $encrypted);
        }
        
        // 批量解密
        $decryptedArray = $this->encryptionService->batchDecrypt($encryptedArray);
        $this->assertCount(3, $decryptedArray);
        
        foreach ($decryptedArray as $key => $decrypted) {
            $this->assertEquals($dataArray[$key], $decrypted);
        }
    }
    
    /**
     * 测试加密数据验证
     */
    public function testEncryptedDataValidation()
    {
        $validData = $this->encryptionService->encrypt('test data');
        $this->assertTrue($this->encryptionService->validateEncryptedData($validData));
        
        // 测试无效数据
        $this->assertFalse($this->encryptionService->validateEncryptedData(''));
        $this->assertFalse($this->encryptionService->validateEncryptedData('invalid_base64'));
        $this->assertFalse($this->encryptionService->validateEncryptedData(base64_encode('short')));
    }
    
    /**
     * 测试密钥生成
     */
    public function testKeyGeneration()
    {
        $key1 = EncryptionService::generateKey();
        $key2 = EncryptionService::generateKey();
        
        // 密钥应该不同
        $this->assertNotEquals($key1, $key2);
        
        // 密钥长度应该正确
        $this->assertEquals(64, strlen($key1)); // 32字节 = 64个十六进制字符
        $this->assertEquals(64, strlen($key2));
        
        // 测试自定义长度
        $shortKey = EncryptionService::generateKey(16);
        $this->assertEquals(32, strlen($shortKey)); // 16字节 = 32个十六进制字符
    }
    
    /**
     * 测试算法信息获取
     */
    public function testGetAlgorithmInfo()
    {
        $info = $this->encryptionService->getAlgorithmInfo();
        
        $this->assertArrayHasKey('cipher_method', $info);
        $this->assertArrayHasKey('key_length', $info);
        $this->assertArrayHasKey('iv_length', $info);
        $this->assertArrayHasKey('available_methods', $info);
        $this->assertArrayHasKey('openssl_version', $info);
        
        $this->assertEquals('AES-256-CBC', $info['cipher_method']);
        $this->assertEquals(32, $info['key_length']);
        $this->assertEquals(16, $info['iv_length']);
        $this->assertIsArray($info['available_methods']);
    }
    
    /**
     * 测试加密一致性（相同数据多次加密结果应该不同）
     */
    public function testEncryptionConsistency()
    {
        $data = 'test data for consistency';
        
        $encrypted1 = $this->encryptionService->encrypt($data);
        $encrypted2 = $this->encryptionService->encrypt($data);
        
        // 相同数据的加密结果应该不同（因为使用随机IV）
        $this->assertNotEquals($encrypted1, $encrypted2);
        
        // 但解密结果应该相同
        $this->assertEquals($data, $this->encryptionService->decrypt($encrypted1));
        $this->assertEquals($data, $this->encryptionService->decrypt($encrypted2));
    }
}