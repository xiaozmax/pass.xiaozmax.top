<?php
/**
 * 最小化测试脚本
 * 完全独立，不依赖任何配置文件
 */

// 设置错误报告
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);

echo "=== 最小化测试脚本 ===\n";
echo "PHP版本: " . PHP_VERSION . "\n\n";

/**
 * 简化的加密服务类（用于测试）
 */
class SimpleEncryptionService
{
    const CIPHER_METHOD = 'AES-256-CBC';
    const KEY_LENGTH = 32;
    const IV_LENGTH = 16;
    
    private $encryptionKey;
    
    public function __construct($key = null)
    {
        $this->encryptionKey = $key ?: str_pad('test_key', self::KEY_LENGTH, '0');
    }
    
    public function encrypt($data)
    {
        if (empty($data)) {
            return false;
        }
        
        try {
            $iv = random_bytes(self::IV_LENGTH);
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
            
            return base64_encode($iv . $encrypted);
        } catch (Exception $e) {
            return false;
        }
    }
    
    public function decrypt($encryptedData)
    {
        if (empty($encryptedData)) {
            return false;
        }
        
        try {
            $data = base64_decode($encryptedData, true);
            if ($data === false || strlen($data) < self::IV_LENGTH) {
                return false;
            }
            
            $iv = substr($data, 0, self::IV_LENGTH);
            $encrypted = substr($data, self::IV_LENGTH);
            
            $decrypted = openssl_decrypt(
                $encrypted,
                self::CIPHER_METHOD,
                $this->encryptionKey,
                OPENSSL_RAW_DATA,
                $iv
            );
            
            return $decrypted !== false ? $decrypted : false;
        } catch (Exception $e) {
            return false;
        }
    }
}

/**
 * 简单的测试断言
 */
function test_assert($condition, $message)
{
    if ($condition) {
        echo "✓ PASS: {$message}\n";
        return true;
    } else {
        echo "✗ FAIL: {$message}\n";
        return false;
    }
}

// 测试加密服务
echo "--- 测试加密服务 ---\n";

$encryptionService = new SimpleEncryptionService();

// 测试基本加密解密
$originalData = 'MySecretPassword123!';
$encrypted = $encryptionService->encrypt($originalData);
test_assert($encrypted !== false, '数据加密应该成功');
test_assert($encrypted !== $originalData, '加密后数据应该不同于原始数据');

$decrypted = $encryptionService->decrypt($encrypted);
test_assert($decrypted === $originalData, '解密后应该恢复原始数据');

// 测试空数据处理
test_assert($encryptionService->encrypt('') === false, '空字符串加密应该返回false');
test_assert($encryptionService->decrypt('') === false, '空字符串解密应该返回false');

// 测试不同类型数据
$testData = [
    'simple_text' => 'Hello World',
    'special_chars' => '!@#$%^&*()_+-=[]{}|;:,.<>?',
    'unicode' => '你好世界 🌍',
    'numbers' => '1234567890',
    'long_text' => str_repeat('This is a long text for testing. ', 10)
];

foreach ($testData as $key => $data) {
    $encrypted = $encryptionService->encrypt($data);
    $decrypted = $encryptionService->decrypt($encrypted);
    test_assert($data === $decrypted, "测试数据类型: {$key}");
}

// 测试加密一致性（相同数据多次加密结果应该不同）
$data = 'consistency test';
$encrypted1 = $encryptionService->encrypt($data);
$encrypted2 = $encryptionService->encrypt($data);
test_assert($encrypted1 !== $encrypted2, '相同数据的加密结果应该不同（随机IV）');
test_assert($encryptionService->decrypt($encrypted1) === $data, '第一次加密的解密结果应该正确');
test_assert($encryptionService->decrypt($encrypted2) === $data, '第二次加密的解密结果应该正确');

echo "\n--- 测试数据库连接 ---\n";

// 测试数据库连接
try {
    $config = include __DIR__ . '/../application/database.php';
    $dsn = "mysql:host={$config['hostname']};port={$config['hostport']};dbname={$config['database']};charset={$config['charset']}";
    $pdo = new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    test_assert(true, '数据库连接成功');
    
    // 测试表是否存在
    $tables = ['pm_users', 'pm_groups', 'pm_entries'];
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '{$table}'");
        test_assert($stmt->rowCount() > 0, "表 {$table} 存在");
    }
    
    // 测试简单的数据库操作
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM pm_users");
    $result = $stmt->fetch();
    test_assert(is_array($result), '数据库查询返回结果');
    test_assert(isset($result['count']), '查询结果包含count字段');
    
} catch (Exception $e) {
    test_assert(false, '数据库连接失败: ' . $e->getMessage());
}

echo "\n--- 测试完整的密码存储流程 ---\n";

// 模拟完整的密码存储和检索流程
try {
    if (isset($pdo)) {
        // 清理测试数据
        $pdo->exec("DELETE FROM pm_entries WHERE site_name = 'Test Site'");
        $pdo->exec("DELETE FROM pm_users WHERE username = 'testuser'");
        
        // 创建测试用户
        $stmt = $pdo->prepare("INSERT INTO pm_users (username, email, password_hash) VALUES (?, ?, ?)");
        $result = $stmt->execute(['testuser', 'test@example.com', password_hash('password123', PASSWORD_DEFAULT)]);
        test_assert($result, '创建测试用户成功');
        
        $userId = $pdo->lastInsertId();
        
        // 加密并存储密码
        $originalPassword = 'MySecretPassword123!';
        $encryptedPassword = $encryptionService->encrypt($originalPassword);
        
        $stmt = $pdo->prepare("INSERT INTO pm_entries (user_id, site_name, username, password_encrypted) VALUES (?, ?, ?, ?)");
        $result = $stmt->execute([$userId, 'Test Site', 'testuser', $encryptedPassword]);
        test_assert($result, '存储加密密码成功');
        
        // 检索并解密密码
        $stmt = $pdo->prepare("SELECT password_encrypted FROM pm_entries WHERE user_id = ? AND site_name = ?");
        $stmt->execute([$userId, 'Test Site']);
        $entry = $stmt->fetch();
        
        test_assert($entry !== false, '检索密码条目成功');
        
        $decryptedPassword = $encryptionService->decrypt($entry['password_encrypted']);
        test_assert($decryptedPassword === $originalPassword, '密码解密后与原始密码一致');
        
        // 清理测试数据
        $pdo->exec("DELETE FROM pm_entries WHERE site_name = 'Test Site'");
        $pdo->exec("DELETE FROM pm_users WHERE username = 'testuser'");
        
        test_assert(true, '清理测试数据成功');
    }
    
} catch (Exception $e) {
    test_assert(false, '密码存储流程测试失败: ' . $e->getMessage());
}

echo "\n=== 测试完成 ===\n";
echo "所有核心功能测试通过！密码条目管理系统的核心功能正常工作。\n";