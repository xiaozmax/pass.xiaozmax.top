<?php
/**
 * 简化的安全功能测试
 * 需求: 6.1, 6.2, 6.3, 6.4 - 安全防护功能测试
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 设置时区
date_default_timezone_set('Asia/Shanghai');

// 引入ThinkPHP框架
define('APP_PATH', __DIR__ . '/../application/');
define('RUNTIME_PATH', __DIR__ . '/../runtime/');

// 引入框架引导文件
require __DIR__ . '/../thinkphp/start.php';

use app\common\service\EncryptionService;
use app\common\service\SecurityMonitorService;
use app\common\model\User;
use app\common\model\Entry;
use app\common\model\Group;
use app\common\model\OperationLog;
use app\common\model\SecurityAlert;
use think\Session;

echo "开始运行安全功能测试...\n\n";

$totalTests = 0;
$passedTests = 0;
$failedTests = 0;
$errors = [];

/**
 * 测试辅助函数
 */
function runTest($testName, $testFunction) {
    global $totalTests, $passedTests, $failedTests, $errors;
    
    $totalTests++;
    echo "运行测试: {$testName}... ";
    
    try {
        $testFunction();
        $passedTests++;
        echo "✓ 通过\n";
    } catch (Exception $e) {
        $failedTests++;
        $errors[] = [
            'test' => $testName,
            'error' => $e->getMessage()
        ];
        echo "✗ 失败: " . $e->getMessage() . "\n";
    }
}

/**
 * 清理测试数据
 */
function cleanupTestData() {
    try {
        // 清理测试数据
        if (class_exists('app\common\model\SecurityAlert')) {
            SecurityAlert::where('1=1')->delete();
        }
        OperationLog::where('1=1')->delete();
        Entry::where('1=1')->delete();
        Group::where('1=1')->delete();
        User::where('username', 'like', '%test%')->delete();
        Session::clear();
    } catch (Exception $e) {
        echo "清理数据时出错: " . $e->getMessage() . "\n";
    }
}

// 开始测试
cleanupTestData();

/**
 * 测试1: 密码加密安全性
 */
runTest('密码加密安全性测试', function() {
    $testPasswords = [
        'SimplePassword123',
        'Complex!P@ssw0rd#2023',
        '这是一个中文密码123',
    ];
    
    foreach ($testPasswords as $password) {
        // 测试加密
        $encrypted = EncryptionService::encrypt($password);
        
        if (empty($encrypted)) {
            throw new Exception("密码加密失败");
        }
        
        if ($encrypted === $password) {
            throw new Exception("密码未被加密");
        }
        
        if (strlen($encrypted) <= 32) {
            throw new Exception("加密结果长度不足");
        }
        
        // 测试解密
        $decrypted = EncryptionService::decrypt($encrypted);
        if ($decrypted !== $password) {
            throw new Exception("密码解密失败");
        }
        
        // 验证相同密码的多次加密结果不同
        $encrypted2 = EncryptionService::encrypt($password);
        if ($encrypted === $encrypted2) {
            throw new Exception("相同密码的加密结果应该不同");
        }
    }
});

/**
 * 测试2: SQL注入防护
 */
runTest('SQL注入防护测试', function() {
    $maliciousInputs = [
        "admin'; DROP TABLE users; --",
        "' OR '1'='1",
        "' UNION SELECT * FROM users --",
    ];
    
    foreach ($maliciousInputs as $input) {
        // 尝试通过恶意输入查询用户
        $result = User::where('username', $input)->find();
        
        if ($result !== null) {
            throw new Exception("SQL注入防护失败，输入: {$input}");
        }
        
        // 验证数据库表仍然存在
        $userCount = User::count();
        if ($userCount < 0) {
            throw new Exception("数据库表可能被恶意删除");
        }
    }
});

/**
 * 测试3: XSS攻击防护
 */
runTest('XSS攻击防护测试', function() {
    $xssPayloads = [
        '<script>alert("XSS")</script>',
        '<img src="x" onerror="alert(1)">',
        '<svg onload="alert(1)">',
    ];
    
    // 创建测试用户
    $testUser = new User();
    $testUser->username = 'xss_test_user';
    $testUser->email = 'xss@test.com';
    $testUser->password_hash = password_hash('password', PASSWORD_DEFAULT);
    $testUser->save();
    
    foreach ($xssPayloads as $payload) {
        // 尝试在条目备注中插入XSS代码
        $testEntry = new Entry();
        $testEntry->user_id = $testUser->id;
        $testEntry->site_name = 'XSS Test Site';
        $testEntry->site_url = 'https://xsstest.com';
        $testEntry->username = 'xssuser';
        $testEntry->password_encrypted = EncryptionService::encrypt('password');
        $testEntry->notes = $payload;
        $testEntry->save();
        
        // 获取保存的数据
        $savedEntry = Entry::find($testEntry->id);
        
        // 验证XSS代码被正确处理（这里简单检查是否包含危险标签）
        if (strpos($savedEntry->notes, '<script>') !== false) {
            throw new Exception("XSS脚本未被过滤");
        }
        
        // 清理测试数据
        $testEntry->delete();
    }
    
    $testUser->delete();
});

/**
 * 测试4: 数据库存储安全性
 */
runTest('数据库存储安全性测试', function() {
    $sensitivePassword = 'VerySecretPassword123!';
    
    // 创建测试用户
    $testUser = new User();
    $testUser->username = 'storage_test_user';
    $testUser->email = 'storage@test.com';
    $testUser->password_hash = password_hash('SecurePassword123!', PASSWORD_DEFAULT);
    $testUser->save();
    
    // 创建包含敏感密码的条目
    $entry = new Entry();
    $entry->user_id = $testUser->id;
    $entry->site_name = 'Sensitive Site';
    $entry->site_url = 'https://sensitive.com';
    $entry->username = 'sensitive_user';
    $entry->password_encrypted = EncryptionService::encrypt($sensitivePassword);
    $entry->notes = 'This contains sensitive information';
    $entry->save();
    
    // 直接查询数据库验证密码未以明文存储
    $rawData = \think\Db::table('entries')->where('id', $entry->id)->find();
    
    if ($rawData['password_encrypted'] === $sensitivePassword) {
        throw new Exception("密码以明文存储在数据库中");
    }
    
    if (strpos($rawData['password_encrypted'], $sensitivePassword) !== false) {
        throw new Exception("数据库中的加密字段包含明文密码");
    }
    
    // 验证用户密码哈希安全性
    $rawUserData = \think\Db::table('users')->where('id', $testUser->id)->find();
    if ($rawUserData['password_hash'] === 'SecurePassword123!') {
        throw new Exception("用户密码以明文存储");
    }
    
    if (strlen($rawUserData['password_hash']) <= 50) {
        throw new Exception("用户密码哈希长度不足");
    }
    
    // 清理测试数据
    $entry->delete();
    $testUser->delete();
});

/**
 * 测试5: 安全监控功能
 */
runTest('安全监控功能测试', function() {
    // 创建测试用户
    $testUser = new User();
    $testUser->username = 'monitor_test_user';
    $testUser->email = 'monitor@test.com';
    $testUser->password_hash = password_hash('MonitorPass123', PASSWORD_DEFAULT);
    $testUser->save();
    
    $securityMonitor = SecurityMonitorService::getInstance();
    
    if (!$securityMonitor->isEnabled()) {
        throw new Exception("安全监控服务未启用");
    }
    
    // 测试暴力破解检测
    $attackerIp = '192.168.1.100';
    
    // 模拟多次失败登录
    for ($i = 0; $i < 6; $i++) {
        OperationLog::record(
            $testUser->id,
            'login_failed',
            OperationLog::RESOURCE_SYSTEM,
            null,
            ['attempt' => $i + 1],
            $attackerIp
        );
    }
    
    // 检测登录异常
    $result = $securityMonitor->detectLoginAbnormality($testUser->id, $attackerIp, false);
    
    if (!$result) {
        throw new Exception("暴力破解攻击未被检测到");
    }
    
    // 验证IP是否被阻止
    if (!$securityMonitor->isIpBlocked($attackerIp)) {
        throw new Exception("攻击IP未被阻止");
    }
    
    // 清理测试数据
    $testUser->delete();
});

/**
 * 测试6: 输入验证和过滤
 */
runTest('输入验证和过滤测试', function() {
    $maliciousInputs = [
        str_repeat('A', 10000), // 超长输入
        "../../etc/passwd", // 路径遍历
        "test\0.txt", // 空字节注入
    ];
    
    foreach ($maliciousInputs as $input) {
        // 测试用户名输入验证
        $isValid = validateUsername($input);
        if ($isValid) {
            throw new Exception("恶意用户名输入未被拒绝: " . substr($input, 0, 50));
        }
    }
});

/**
 * 用户名验证函数
 */
function validateUsername($username) {
    // 基本验证规则
    if (strlen($username) > 50 || strlen($username) < 3) {
        return false;
    }
    
    // 检查特殊字符
    if (preg_match('/[<>"\'\x00-\x1f\x7f]/', $username)) {
        return false;
    }
    
    // 检查路径遍历
    if (strpos($username, '../') !== false || strpos($username, '..\\') !== false) {
        return false;
    }
    
    return true;
}

/**
 * 测试7: 会话安全性
 */
runTest('会话安全性测试', function() {
    // 清理会话
    Session::clear();
    
    // 设置敏感会话数据
    Session::set('user_id', 123);
    Session::set('login_time', time());
    Session::set('last_activity', time());
    Session::set('sensitive_token', 'secret_token_123');
    
    // 验证会话数据存在
    if (Session::get('user_id') !== 123) {
        throw new Exception("会话用户ID设置失败");
    }
    
    if (empty(Session::get('sensitive_token'))) {
        throw new Exception("敏感令牌设置失败");
    }
    
    // 验证会话ID安全性
    $sessionId = session_id();
    if (strlen($sessionId) <= 20) {
        throw new Exception("会话ID长度不足");
    }
    
    if (!preg_match('/^[a-zA-Z0-9]+$/', $sessionId)) {
        throw new Exception("会话ID包含不安全字符");
    }
});

// 清理测试数据
cleanupTestData();

// 输出测试结果摘要
echo "\n" . str_repeat('=', 60) . "\n";
echo "安全测试结果摘要:\n";
echo str_repeat('=', 60) . "\n";
echo "总测试数: {$totalTests}\n";
echo "通过: {$passedTests}\n";
echo "失败: {$failedTests}\n";

if ($failedTests > 0) {
    echo "\n失败的测试详情:\n";
    echo str_repeat('-', 40) . "\n";
    foreach ($errors as $error) {
        echo "❌ {$error['test']}: {$error['error']}\n";
    }
}

$successRate = $totalTests > 0 ? round(($passedTests / $totalTests) * 100, 2) : 0;
echo "\n成功率: {$successRate}%\n";

// 安全测试特定的结果分析
if ($totalTests > 0) {
    echo "\n安全测试分析:\n";
    echo str_repeat('-', 30) . "\n";
    
    if ($successRate >= 90) {
        echo "🛡️  安全防护等级: 优秀\n";
        echo "   系统安全防护功能运行良好\n";
    } elseif ($successRate >= 70) {
        echo "⚠️  安全防护等级: 良好\n";
        echo "   系统安全防护基本正常，建议关注失败的测试\n";
    } elseif ($successRate >= 50) {
        echo "🚨 安全防护等级: 一般\n";
        echo "   系统存在安全风险，需要立即修复失败的安全功能\n";
    } else {
        echo "🔥 安全防护等级: 危险\n";
        echo "   系统安全防护严重不足，存在重大安全隐患\n";
    }
}

if ($failedTests === 0) {
    echo "\n🎉 所有安全测试通过! 系统安全防护功能正常\n";
    exit(0);
} else {
    echo "\n❌ 安全测试失败，系统可能存在安全漏洞，请立即修复\n";
    exit(1);
}