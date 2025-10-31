<?php
/**
 * 独立测试运行器
 * 不依赖ThinkPHP框架，使用独立的数据库连接
 */

// 设置错误报告
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);

/**
 * 简单的测试断言类
 */
class SimpleTest
{
    private static $testCount = 0;
    private static $passCount = 0;
    private static $failCount = 0;
    
    public static function assertEquals($expected, $actual, $message = '')
    {
        self::$testCount++;
        if ($expected === $actual) {
            self::$passCount++;
            echo "✓ PASS: " . ($message ?: "Expected {$expected}, got {$actual}") . "\n";
            return true;
        } else {
            self::$failCount++;
            echo "✗ FAIL: " . ($message ?: "Expected {$expected}, got {$actual}") . "\n";
            return false;
        }
    }
    
    public static function assertTrue($condition, $message = '')
    {
        return self::assertEquals(true, $condition, $message);
    }
    
    public static function assertFalse($condition, $message = '')
    {
        return self::assertEquals(false, $condition, $message);
    }
    
    public static function assertNotNull($value, $message = '')
    {
        self::$testCount++;
        if ($value !== null) {
            self::$passCount++;
            echo "✓ PASS: " . ($message ?: "Value is not null") . "\n";
            return true;
        } else {
            self::$failCount++;
            echo "✗ FAIL: " . ($message ?: "Value is null") . "\n";
            return false;
        }
    }
    
    public static function assertNotEquals($expected, $actual, $message = '')
    {
        self::$testCount++;
        if ($expected !== $actual) {
            self::$passCount++;
            echo "✓ PASS: " . ($message ?: "Values are different") . "\n";
            return true;
        } else {
            self::$failCount++;
            echo "✗ FAIL: " . ($message ?: "Values are the same: {$expected}") . "\n";
            return false;
        }
    }
    
    public static function getStats()
    {
        return [
            'total' => self::$testCount,
            'pass' => self::$passCount,
            'fail' => self::$failCount
        ];
    }
    
    public static function printSummary()
    {
        $stats = self::getStats();
        echo "\n" . str_repeat("=", 50) . "\n";
        echo "测试总结:\n";
        echo "总测试数: {$stats['total']}\n";
        echo "通过: {$stats['pass']}\n";
        echo "失败: {$stats['fail']}\n";
        echo "成功率: " . round(($stats['pass'] / $stats['total']) * 100, 2) . "%\n";
        echo str_repeat("=", 50) . "\n";
    }
}

/**
 * 数据库连接类
 */
class TestDatabase
{
    private static $pdo = null;
    
    public static function getConnection()
    {
        if (self::$pdo === null) {
            // 从项目配置文件读取数据库配置
            $config = include __DIR__ . '/../application/database.php';
            
            $dsn = "mysql:host={$config['hostname']};port={$config['hostport']};dbname={$config['database']};charset={$config['charset']}";
            
            self::$pdo = new PDO($dsn, $config['username'], $config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
        }
        
        return self::$pdo;
    }
    
    public static function execute($sql, $params = [])
    {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare($sql);
        return $stmt->execute($params);
    }
    
    public static function query($sql, $params = [])
    {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    public static function queryOne($sql, $params = [])
    {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }
    
    public static function lastInsertId()
    {
        return self::getConnection()->lastInsertId();
    }
}

/**
 * 清理测试数据
 */
function cleanupTestData()
{
    try {
        TestDatabase::execute("DELETE FROM pm_entries WHERE 1=1");
        TestDatabase::execute("DELETE FROM pm_group_permissions WHERE 1=1");
        TestDatabase::execute("DELETE FROM pm_groups WHERE 1=1");
        TestDatabase::execute("DELETE FROM pm_users WHERE 1=1");
    } catch (Exception $e) {
        // 忽略清理错误
    }
}

/**
 * 测试加密服务
 */
function testEncryptionService()
{
    echo "\n--- 测试加密服务 ---\n";
    
    require_once __DIR__ . '/../application/common/service/EncryptionService.php';
    $encryptionService = new app\common\service\EncryptionService();
    
    // 测试基本加密解密
    $originalData = 'MySecretPassword123!';
    $encrypted = $encryptionService->encrypt($originalData);
    SimpleTest::assertNotEquals($originalData, $encrypted, '加密后数据应该不同于原始数据');
    
    $decrypted = $encryptionService->decrypt($encrypted);
    SimpleTest::assertEquals($originalData, $decrypted, '解密后应该恢复原始数据');
    
    // 测试空数据处理
    SimpleTest::assertFalse($encryptionService->encrypt(''), '空字符串加密应该返回false');
    SimpleTest::assertFalse($encryptionService->decrypt(''), '空字符串解密应该返回false');
    
    // 测试不同类型数据
    $testData = [
        'simple_text' => 'Hello World',
        'special_chars' => '!@#$%^&*()_+-=[]{}|;:,.<>?',
        'unicode' => '你好世界 🌍',
        'numbers' => '1234567890'
    ];
    
    foreach ($testData as $key => $data) {
        $encrypted = $encryptionService->encrypt($data);
        $decrypted = $encryptionService->decrypt($encrypted);
        SimpleTest::assertEquals($data, $decrypted, "测试数据类型: {$key}");
    }
    
    echo "加密服务测试完成\n";
}

/**
 * 测试数据库操作
 */
function testDatabaseOperations()
{
    echo "\n--- 测试数据库操作 ---\n";
    
    cleanupTestData();
    
    // 测试用户创建
    $result = TestDatabase::execute(
        "INSERT INTO pm_users (username, email, password_hash) VALUES (?, ?, ?)",
        ['testuser', 'test@example.com', password_hash('password123', PASSWORD_DEFAULT)]
    );
    SimpleTest::assertTrue($result, '用户创建应该成功');
    
    $userId = TestDatabase::lastInsertId();
    SimpleTest::assertNotNull($userId, '用户ID应该不为空');
    
    // 测试用户查询
    $user = TestDatabase::queryOne("SELECT * FROM pm_users WHERE id = ?", [$userId]);
    SimpleTest::assertEquals('testuser', $user['username'], '用户名应该正确');
    SimpleTest::assertEquals('test@example.com', $user['email'], '邮箱应该正确');
    
    // 测试分组创建
    $result = TestDatabase::execute(
        "INSERT INTO pm_groups (owner_id, name, permission_level) VALUES (?, ?, ?)",
        [$userId, '测试分组', 'login_view']
    );
    SimpleTest::assertTrue($result, '分组创建应该成功');
    
    $groupId = TestDatabase::lastInsertId();
    
    // 测试密码条目创建
    require_once __DIR__ . '/../application/common/service/EncryptionService.php';
    $encryptionService = new app\common\service\EncryptionService();
    $encryptedPassword = $encryptionService->encrypt('MySecretPassword123!');
    
    $result = TestDatabase::execute(
        "INSERT INTO pm_entries (user_id, group_id, site_name, site_url, username, password_encrypted, notes) VALUES (?, ?, ?, ?, ?, ?, ?)",
        [$userId, $groupId, 'GitHub', 'https://github.com', 'testuser', $encryptedPassword, '工作账号']
    );
    SimpleTest::assertTrue($result, '密码条目创建应该成功');
    
    $entryId = TestDatabase::lastInsertId();
    
    // 测试条目查询
    $entry = TestDatabase::queryOne("SELECT * FROM pm_entries WHERE id = ?", [$entryId]);
    SimpleTest::assertEquals('GitHub', $entry['site_name'], '网站名称应该正确');
    
    // 测试密码解密
    $decryptedPassword = $encryptionService->decrypt($entry['password_encrypted']);
    SimpleTest::assertEquals('MySecretPassword123!', $decryptedPassword, '密码解密应该正确');
    
    // 测试搜索功能
    $searchResults = TestDatabase::query(
        "SELECT * FROM pm_entries WHERE user_id = ? AND (site_name LIKE ? OR site_url LIKE ? OR username LIKE ?)",
        [$userId, '%GitHub%', '%GitHub%', '%GitHub%']
    );
    SimpleTest::assertEquals(1, count($searchResults), '搜索应该找到1个结果');
    
    echo "数据库操作测试完成\n";
}

/**
 * 测试批量操作
 */
function testBatchOperations()
{
    echo "\n--- 测试批量操作 ---\n";
    
    cleanupTestData();
    
    // 创建测试用户
    TestDatabase::execute(
        "INSERT INTO pm_users (username, email, password_hash) VALUES (?, ?, ?)",
        ['batchuser', 'batch@example.com', password_hash('password123', PASSWORD_DEFAULT)]
    );
    $userId = TestDatabase::lastInsertId();
    
    // 创建测试分组
    TestDatabase::execute(
        "INSERT INTO pm_groups (owner_id, name, permission_level) VALUES (?, ?, ?)",
        [$userId, '批量测试分组', 'login_view']
    );
    $groupId = TestDatabase::lastInsertId();
    
    // 创建多个密码条目
    require_once __DIR__ . '/../application/common/service/EncryptionService.php';
    $encryptionService = new app\common\service\EncryptionService();
    
    $passwords = [
        ['site' => 'GitHub', 'password' => 'GitHubPass123!'],
        ['site' => 'Gmail', 'password' => 'GmailPass456!'],
        ['site' => 'Facebook', 'password' => 'FacebookPass789!']
    ];
    
    $entryIds = [];
    foreach ($passwords as $pwd) {
        TestDatabase::execute(
            "INSERT INTO pm_entries (user_id, site_name, username, password_encrypted) VALUES (?, ?, ?, ?)",
            [$userId, $pwd['site'], 'user@example.com', $encryptionService->encrypt($pwd['password'])]
        );
        $entryIds[] = TestDatabase::lastInsertId();
    }
    
    SimpleTest::assertEquals(3, count($entryIds), '应该创建3个密码条目');
    
    // 测试批量移动到分组
    $placeholders = str_repeat('?,', count($entryIds) - 1) . '?';
    $params = array_merge($entryIds, [$groupId, $userId]);
    $result = TestDatabase::execute(
        "UPDATE pm_entries SET group_id = ? WHERE id IN ({$placeholders}) AND user_id = ?",
        array_merge([$groupId], $entryIds, [$userId])
    );
    SimpleTest::assertTrue($result, '批量移动应该成功');
    
    // 验证移动结果
    $groupedEntries = TestDatabase::query("SELECT * FROM pm_entries WHERE group_id = ?", [$groupId]);
    SimpleTest::assertEquals(3, count($groupedEntries), '分组中应该有3个条目');
    
    // 测试用户统计
    $totalCount = TestDatabase::queryOne("SELECT COUNT(*) as count FROM pm_entries WHERE user_id = ?", [$userId]);
    $groupedCount = TestDatabase::queryOne("SELECT COUNT(*) as count FROM pm_entries WHERE user_id = ? AND group_id > 0", [$userId]);
    $ungroupedCount = $totalCount['count'] - $groupedCount['count'];
    
    SimpleTest::assertEquals(3, $totalCount['count'], '总条目数应该是3');
    SimpleTest::assertEquals(3, $groupedCount['count'], '分组条目数应该是3');
    SimpleTest::assertEquals(0, $ungroupedCount, '未分组条目数应该是0');
    
    echo "批量操作测试完成\n";
}

// 运行所有测试
echo "开始运行独立测试套件...\n";
echo "PHP版本: " . PHP_VERSION . "\n";

try {
    // 测试数据库连接
    echo "\n--- 测试数据库连接 ---\n";
    $pdo = TestDatabase::getConnection();
    echo "✓ 数据库连接成功\n";
    
    testEncryptionService();
    testDatabaseOperations();
    testBatchOperations();
    
    SimpleTest::printSummary();
    
    $stats = SimpleTest::getStats();
    if ($stats['fail'] > 0) {
        echo "\n有测试失败，请检查上述错误信息。\n";
        exit(1);
    } else {
        echo "\n所有测试通过！\n";
        exit(0);
    }
    
} catch (Exception $e) {
    echo "\n测试运行过程中发生错误: " . $e->getMessage() . "\n";
    echo "错误文件: " . $e->getFile() . " 第 " . $e->getLine() . " 行\n";
    exit(1);
} finally {
    cleanupTestData();
}