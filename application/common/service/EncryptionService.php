<?php
namespace app\common\service;

/**
 * 加密服务类
 * 需求: 6.1, 2.1 - 密码加密和解密功能
 */
class EncryptionService
{
    /**
     * 加密算法
     */
    const CIPHER_METHOD = 'AES-256-CBC';
    
    /**
     * 加密密钥长度
     */
    const KEY_LENGTH = 32;
    
    /**
     * IV长度
     */
    const IV_LENGTH = 16;
    
    /**
     * 加密密钥
     * @var string
     */
    private $encryptionKey;
    
    /**
     * 构造函数
     */
    public function __construct()
    {
        $this->encryptionKey = $this->getEncryptionKey();
    }
    
    /**
     * 加密数据
     * @param string $data 要加密的数据
     * @return string|false 加密后的数据（Base64编码），失败返回false
     */
    public function encrypt($data)
    {
        if (empty($data)) {
            return false;
        }
        
        try {
            // 生成随机IV
            $iv = $this->generateIV();
            if ($iv === false) {
                return false;
            }
            
            // 加密数据
            $encrypted = openssl_encrypt(
                $data,
                self::CIPHER_METHOD,
                $this->encryptionKey,
                OPENSSL_RAW_DATA,
                $iv
            );
            
            if ($encrypted === false) {
                return false;
            }
            
            // 将IV和加密数据组合并进行Base64编码
            $result = base64_encode($iv . $encrypted);
            
            return $result;
            
        } catch (\Exception $e) {
            error_log('Encryption error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * 解密数据
     * @param string $encryptedData 加密的数据（Base64编码）
     * @return string|false 解密后的数据，失败返回false
     */
    public function decrypt($encryptedData)
    {
        if (empty($encryptedData)) {
            return false;
        }
        
        try {
            // Base64解码
            $data = base64_decode($encryptedData, true);
            if ($data === false) {
                return false;
            }
            
            // 检查数据长度
            if (strlen($data) < self::IV_LENGTH) {
                return false;
            }
            
            // 分离IV和加密数据
            $iv = substr($data, 0, self::IV_LENGTH);
            $encrypted = substr($data, self::IV_LENGTH);
            
            // 解密数据
            $decrypted = openssl_decrypt(
                $encrypted,
                self::CIPHER_METHOD,
                $this->encryptionKey,
                OPENSSL_RAW_DATA,
                $iv
            );
            
            return $decrypted !== false ? $decrypted : false;
            
        } catch (\Exception $e) {
            error_log('Decryption error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * 批量加密
     * @param array $dataArray 要加密的数据数组
     * @return array 加密结果数组，键为原数组键，值为加密结果或false
     */
    public function batchEncrypt($dataArray)
    {
        $results = [];
        
        foreach ($dataArray as $key => $data) {
            $results[$key] = $this->encrypt($data);
        }
        
        return $results;
    }
    
    /**
     * 批量解密
     * @param array $encryptedArray 加密数据数组
     * @return array 解密结果数组，键为原数组键，值为解密结果或false
     */
    public function batchDecrypt($encryptedArray)
    {
        $results = [];
        
        foreach ($encryptedArray as $key => $encryptedData) {
            $results[$key] = $this->decrypt($encryptedData);
        }
        
        return $results;
    }
    
    /**
     * 验证加密数据完整性
     * @param string $encryptedData 加密数据
     * @return bool 数据是否完整有效
     */
    public function validateEncryptedData($encryptedData)
    {
        if (empty($encryptedData)) {
            return false;
        }
        
        // 检查是否为有效的Base64编码
        $decoded = base64_decode($encryptedData, true);
        if ($decoded === false) {
            return false;
        }
        
        // 检查数据长度是否足够包含IV
        if (strlen($decoded) < self::IV_LENGTH) {
            return false;
        }
        
        return true;
    }
    
    /**
     * 重新加密数据（用于密钥更换）
     * @param string $encryptedData 旧密钥加密的数据
     * @param string $oldKey 旧加密密钥
     * @return string|false 新密钥加密的数据，失败返回false
     */
    public function reEncrypt($encryptedData, $oldKey)
    {
        // 使用旧密钥解密
        $oldEncryptionService = new self();
        $oldEncryptionService->encryptionKey = $oldKey;
        
        $decryptedData = $oldEncryptionService->decrypt($encryptedData);
        if ($decryptedData === false) {
            return false;
        }
        
        // 使用新密钥重新加密
        return $this->encrypt($decryptedData);
    }
    
    /**
     * 生成加密密钥
     * @param int $length 密钥长度
     * @return string 生成的密钥
     */
    public static function generateKey($length = self::KEY_LENGTH)
    {
        return bin2hex(random_bytes($length / 2));
    }
    
    /**
     * 生成随机IV
     * @return string|false 生成的IV，失败返回false
     */
    private function generateIV()
    {
        try {
            return random_bytes(self::IV_LENGTH);
        } catch (\Exception $e) {
            // 如果random_bytes失败，尝试使用openssl_random_pseudo_bytes
            $strong = false;
            $iv = openssl_random_pseudo_bytes(self::IV_LENGTH, $strong);
            
            if ($strong && $iv !== false) {
                return $iv;
            }
            
            return false;
        }
    }
    
    /**
     * 获取加密密钥
     * @return string 加密密钥
     */
    private function getEncryptionKey()
    {
        $key = '';
        
        // 尝试从ThinkPHP配置获取密钥
        if (function_exists('config')) {
            $key = config('encryption_key');
        }
        
        // 尝试从加密配置文件获取
        if (empty($key)) {
            $encryptionConfig = $this->loadEncryptionConfig();
            if (isset($encryptionConfig['encryption_key'])) {
                $key = $encryptionConfig['encryption_key'];
            }
        }
        
        // 尝试从环境变量获取
        if (empty($key)) {
            if (class_exists('\think\Env')) {
                $key = \think\Env::get('ENCRYPTION_KEY', '');
            } else {
                // 在没有ThinkPHP环境时，直接使用PHP原生函数
                $envValue = $_ENV['ENCRYPTION_KEY'] ?? $_SERVER['ENCRYPTION_KEY'] ?? false;
                $key = $envValue !== false ? $envValue : '';
            }
        }
        
        // 如果都没有，使用默认密钥（生产环境中应该避免）
        if (empty($key)) {
            $key = 'default_encryption_key_change_in_production_' . md5(__DIR__);
        }
        
        // 确保密钥长度正确
        if (strlen($key) < self::KEY_LENGTH) {
            $key = str_pad($key, self::KEY_LENGTH, '0');
        } elseif (strlen($key) > self::KEY_LENGTH) {
            $key = substr($key, 0, self::KEY_LENGTH);
        }
        
        return $key;
    }
    
    /**
     * 加载加密配置
     * @return array
     */
    private function loadEncryptionConfig()
    {
        // 优先尝试测试环境配置
        $testConfigFile = dirname(__DIR__, 3) . '/application/extra/encryption_test.php';
        if (file_exists($testConfigFile)) {
            try {
                return include $testConfigFile;
            } catch (Exception $e) {
                // 继续尝试其他配置
            }
        }
        
        // 尝试生产环境配置
        $configFile = dirname(__DIR__, 3) . '/application/extra/encryption.php';
        if (file_exists($configFile)) {
            try {
                return include $configFile;
            } catch (Exception $e) {
                // 如果配置文件加载失败，返回默认配置
                return [
                    'encryption_key' => 'pm_default_key_' . md5(__DIR__ . 'password_manager'),
                    'cipher_method' => 'AES-256-CBC',
                    'key_length' => 32,
                    'iv_length' => 16,
                    'enabled' => true
                ];
            }
        }
        
        // 返回默认配置
        return [
            'encryption_key' => 'pm_default_key_' . md5(__DIR__ . 'password_manager'),
            'cipher_method' => 'AES-256-CBC',
            'key_length' => 32,
            'iv_length' => 16,
            'enabled' => true
        ];
    }
    
    /**
     * 测试加密解密功能
     * @return array 测试结果
     */
    public function testEncryption()
    {
        $testData = [
            'simple_text' => 'Hello World',
            'special_chars' => '!@#$%^&*()_+-=[]{}|;:,.<>?',
            'unicode' => '你好世界 🌍',
            'long_text' => str_repeat('This is a long text for testing. ', 100),
            'empty_string' => '',
            'numbers' => '1234567890',
            'password' => 'MySecurePassword123!@#'
        ];
        
        $results = [];
        
        foreach ($testData as $key => $data) {
            $encrypted = $this->encrypt($data);
            $decrypted = $encrypted !== false ? $this->decrypt($encrypted) : false;
            
            $results[$key] = [
                'original' => $data,
                'encrypted' => $encrypted,
                'decrypted' => $decrypted,
                'success' => $data === $decrypted
            ];
        }
        
        return $results;
    }
    
    /**
     * 获取加密算法信息
     * @return array 算法信息
     */
    public function getAlgorithmInfo()
    {
        return [
            'cipher_method' => self::CIPHER_METHOD,
            'key_length' => self::KEY_LENGTH,
            'iv_length' => self::IV_LENGTH,
            'available_methods' => openssl_get_cipher_methods(),
            'openssl_version' => OPENSSL_VERSION_TEXT
        ];
    }
}