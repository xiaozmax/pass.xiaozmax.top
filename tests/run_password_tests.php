<?php
/**
 * 密码管理功能测试运行脚本
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 定义应用目录
define('APP_PATH', __DIR__ . '/../application/');

// 加载框架引导文件
require __DIR__ . '/../thinkphp/base.php';

// 设置测试环境
\think\Config::set('app_debug', true);
\think\Config::set('app_trace', false);

// 初始化应用
\think\App::initCommon();

// 简单的测试框架
class SimpleTest
{
    private $tests = [];
    private $passed = 0;
    private $failed = 0;
    
    public function addTest($name, $callback)
    {
        $this->tests[] = ['name' => $name, 'callback' => $callback];
    }
    
    public function run()
    {
        echo "开始运行密码管理功能测试...\n\n";
        
        foreach ($this->tests as $test) {
            echo "测试: {$test['name']} ... ";
            
            try {
                $result = call_user_func($test['callback']);
                if ($result) {
                    echo "通过\n";
                    $this->passed++;
                } else {
                    echo "失败\n";
                    $this->failed++;
                }
            } catch (Exception $e) {
                echo "错误: " . $e->getMessage() . "\n";
                $this->failed++;
            }
        }
        
        echo "\n测试结果: {$this->passed} 通过, {$this->failed} 失败\n";
    }
    
    public function assertEquals($expected, $actual, $message = '')
    {
        if ($expected === $actual) {
            return true;
        }
        throw new Exception($message ?: "期望 {$expected}, 实际 {$actual}");
    }
    
    public function assertTrue($condition, $message = '')
    {
        if ($condition) {
            return true;
        }
        throw new Exception($message ?: "条件为假");
    }
    
    public function assertFalse($condition, $message = '')
    {
        if (!$condition) {
            return true;
        }
        throw new Exception($message ?: "条件为真");
    }
    
    public function assertNotNull($value, $message = '')
    {
        if ($value !== null) {
            return true;
        }
        throw new Exception($message ?: "值为null");
    }
}

// 创建测试实例
$test = new SimpleTest();

// 测试加密服务
$test->addTest('加密服务基本功能', function() use ($test) {
    $encryptionService = new \app\common\service\EncryptionService();
    
    $originalData = 'MySecretPassword123!';
    $encrypted = $encryptionService->encrypt($originalData);
    
    $test->assertTrue($encrypted !== false, '加密失败');
    $test->assertTrue($encrypted !== $originalData, '加密后数据未改变');
    
    $decrypted = $encryptionService->decrypt($encrypted);
    $test->assertEquals($originalData, $decrypted, '解密结果不匹配');
    
    return true;
});

// 测试加密服务的不同数据类型
$test->addTest('加密服务多种数据类型', function() use ($test) {
    $encryptionService = new \app\common\service\EncryptionService();
    
    $testData = [
        'simple' => 'Hello World',
        'special' => '!@#$%^&*()',
        'unicode' => '你好世界 🌍',
        'long' => str_repeat('test', 50)
    ];
    
    foreach ($testData as $key => $data) {
        $encrypted = $encryptionService->encrypt($data);
        $test->assertTrue($encrypted !== false, "加密失败: {$key}");
        
        $decrypted = $encryptionService->decrypt($encrypted);
        $test->assertEquals($data, $decrypted, "解密失败: {$key}");
    }
    
    return true;
});

// 测试批量加密解密
$test->addTest('批量加密解密功能', function() use ($test) {
    $encryptionService = new \app\common\service\EncryptionService();
    
    $dataArray = [
        'password1' => 'MyPassword123',
        'password2' => 'AnotherSecret456',
        'password3' => 'ThirdPassword789'
    ];
    
    $encryptedArray = $encryptionService->batchEncrypt($dataArray);
    $test->assertEquals(3, count($encryptedArray), '批量加密数量不匹配');
    
    $decryptedArray = $encryptionService->batchDecrypt($encryptedArray);
    $test->assertEquals(3, count($decryptedArray), '批量解密数量不匹配');
    
    foreach ($dataArray as $key => $originalData) {
        $test->assertEquals($originalData, $decryptedArray[$key], "批量解密失败: {$key}");
    }
    
    return true;
});

// 测试加密数据验证
$test->addTest('加密数据验证功能', function() use ($test) {
    $encryptionService = new \app\common\service\EncryptionService();
    
    $validData = $encryptionService->encrypt('test data');
    $test->assertTrue($encryptionService->validateEncryptedData($validData), '有效数据验证失败');
    
    $test->assertFalse($encryptionService->validateEncryptedData(''), '空数据验证应该失败');
    $test->assertFalse($encryptionService->validateEncryptedData('invalid'), '无效数据验证应该失败');
    
    return true;
});

// 测试密钥生成
$test->addTest('密钥生成功能', function() use ($test) {
    $key1 = \app\common\service\EncryptionService::generateKey();
    $key2 = \app\common\service\EncryptionService::generateKey();
    
    $test->assertTrue($key1 !== $key2, '生成的密钥应该不同');
    $test->assertEquals(64, strlen($key1), '密钥长度不正确');
    
    return true;
});

// 测试算法信息
$test->addTest('算法信息获取', function() use ($test) {
    $encryptionService = new \app\common\service\EncryptionService();
    $info = $encryptionService->getAlgorithmInfo();
    
    $test->assertEquals('AES-256-CBC', $info['cipher_method'], '加密算法不匹配');
    $test->assertEquals(32, $info['key_length'], '密钥长度不匹配');
    $test->assertEquals(16, $info['iv_length'], 'IV长度不匹配');
    
    return true;
});

// 测试加密一致性
$test->addTest('加密一致性测试', function() use ($test) {
    $encryptionService = new \app\common\service\EncryptionService();
    
    $data = 'test data for consistency';
    $encrypted1 = $encryptionService->encrypt($data);
    $encrypted2 = $encryptionService->encrypt($data);
    
    // 相同数据的加密结果应该不同（因为使用随机IV）
    $test->assertTrue($encrypted1 !== $encrypted2, '相同数据加密结果应该不同');
    
    // 但解密结果应该相同
    $test->assertEquals($data, $encryptionService->decrypt($encrypted1), '第一次解密失败');
    $test->assertEquals($data, $encryptionService->decrypt($encrypted2), '第二次解密失败');
    
    return true;
});

// 运行所有测试
$test->run();