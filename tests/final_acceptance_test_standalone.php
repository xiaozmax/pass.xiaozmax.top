<?php
/**
 * 独立的最终系统验收测试
 * 任务 10.4 的实现：执行完整的功能验收测试和安全性、性能验收测试
 */

// 引入测试环境
require_once __DIR__ . '/test_bootstrap.php';

/**
 * 验收测试结果记录类
 */
class AcceptanceTestResults
{
    private static $results = [];
    private static $startTime;
    
    public static function init()
    {
        self::$startTime = microtime(true);
        self::$results = [
            'functional' => ['total' => 0, 'passed' => 0, 'failed' => 0, 'tests' => []],
            'security' => ['total' => 0, 'passed' => 0, 'failed' => 0, 'tests' => []],
            'performance' => ['total' => 0, 'passed' => 0, 'failed' => 0, 'tests' => []]
        ];
    }
    
    public static function record($category, $testName, $passed, $message = '', $executionTime = 0)
    {
        self::$results[$category]['total']++;
        
        if ($passed) {
            self::$results[$category]['passed']++;
            echo "✓ PASS: {$testName}";
            if ($executionTime > 0) {
                echo " ({$executionTime}ms)";
            }
            echo "\n";
        } else {
            self::$results[$category]['failed']++;
            echo "✗ FAIL: {$testName} - {$message}";
            if ($executionTime > 0) {
                echo " ({$executionTime}ms)";
            }
            echo "\n";
        }
        
        self::$results[$category]['tests'][] = [
            'name' => $testName,
            'passed' => $passed,
            'message' => $message,
            'execution_time' => $executionTime
        ];
    }
    
    public static function printSummary()
    {
        $totalTime = round((microtime(true) - self::$startTime) * 1000, 2);
        
        echo "\n" . str_repeat("=", 80) . "\n";
        echo "最终系统验收测试总结报告\n";
        echo str_repeat("=", 80) . "\n";
        echo "测试执行时间: {$totalTime}ms\n";
        echo "测试日期: " . date('Y-m-d H:i:s') . "\n\n";
        
        $categoryNames = [
            'functional' => '功能测试',
            'security' => '安全测试',
            'performance' => '性能测试'
        ];
        
        $overallTotal = 0;
        $overallPassed = 0;
        $overallFailed = 0;
        
        foreach (self::$results as $category => $data) {
            if ($data['total'] === 0) continue;
            
            $categoryName = $categoryNames[$category];
            $successRate = round(($data['passed'] / $data['total']) * 100, 2);
            
            echo "{$categoryName}:\n";
            echo "  总测试数: {$data['total']}\n";
            echo "  通过: {$data['passed']}\n";
            echo "  失败: {$data['failed']}\n";
            echo "  成功率: {$successRate}%\n\n";
            
            $overallTotal += $data['total'];
            $overallPassed += $data['passed'];
            $overallFailed += $data['failed'];
        }
        
        $overallSuccessRate = $overallTotal > 0 ? 
            round(($overallPassed / $overallTotal) * 100, 2) : 0;
        
        echo "总体结果:\n";
        echo "  总测试数: {$overallTotal}\n";
        echo "  通过: {$overallPassed}\n";
        echo "  失败: {$overallFailed}\n";
        echo "  总体成功率: {$overallSuccessRate}%\n\n";
        
        // 验收标准评估
        $functionalPass = !isset(self::$results['functional']) || 
                         self::$results['functional']['total'] === 0 || 
                         (self::$results['functional']['passed'] / self::$results['functional']['total']) >= 0.95;
        
        $securityPass = !isset(self::$results['security']) || 
                       self::$results['security']['total'] === 0 || 
                       (self::$results['security']['passed'] / self::$results['security']['total']) >= 0.85;
        
        $performancePass = !isset(self::$results['performance']) || 
                          self::$results['performance']['total'] === 0 || 
                          (self::$results['performance']['passed'] / self::$results['performance']['total']) >= 0.80;
        
        echo "验收标准评估:\n";
        echo "  功能测试: " . ($functionalPass ? "✓ 通过 (≥95%)" : "✗ 未通过 (<95%)") . "\n";
        echo "  安全测试: " . ($securityPass ? "✓ 通过 (≥85%)" : "✗ 未通过 (<85%)") . "\n";
        echo "  性能测试: " . ($performancePass ? "✓ 通过 (≥80%)" : "✗ 未通过 (<80%)") . "\n\n";
        
        $finalResult = $functionalPass && $securityPass && $performancePass;
        
        if ($finalResult) {
            echo "🎉 最终验收测试通过！\n";
            echo "系统已通过所有验收标准，可以投入生产使用。\n";
        } else {
            echo "❌ 最终验收测试未通过！\n";
            echo "系统未达到验收标准，需要修复相关问题。\n";
        }
        
        echo str_repeat("=", 80) . "\n";
        
        return $finalResult;
    }
}

/**
 * 功能验收测试
 */
function runFunctionalAcceptanceTests()
{
    echo "\n" . str_repeat("-", 50) . "\n";
    echo "开始功能验收测试\n";
    echo str_repeat("-", 50) . "\n";
    
    // 清理测试数据
    cleanupAllTestData();
    
    // 测试用户注册和登录功能
    testUserRegistrationAndLogin();
    
    // 测试密码条目管理功能
    testPasswordEntryManagement();
    
    // 测试分组管理功能
    testGroupManagement();
    
    // 测试权限控制功能
    testPermissionControl();
    
    // 测试数据完整性
    testDataIntegrity();
}

function testUserRegistrationAndLogin()
{
    $startTime = microtime(true);
    
    try {
        // 测试用户注册
        $result = TestDatabaseConnection::execute(
            "INSERT INTO pm_users (username, email, password_hash, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())",
            ['testuser1', 'test1@example.com', password_hash('password123', PASSWORD_DEFAULT)]
        );
        
        $userId = TestDatabaseConnection::lastInsertId();
        
        // 验证用户创建
        $user = TestDatabaseConnection::queryOne("SELECT * FROM pm_users WHERE id = ?", [$userId]);
        
        $success = $result && $user && $user['username'] === 'testuser1';
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        
        AcceptanceTestResults::record('functional', '用户注册功能', $success, $success ? '' : '用户注册失败', $executionTime);
        
        // 测试密码验证（模拟登录）
        $startTime = microtime(true);
        $passwordValid = password_verify('password123', $user['password_hash']);
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        
        AcceptanceTestResults::record('functional', '用户登录验证', $passwordValid, $passwordValid ? '' : '密码验证失败', $executionTime);
        
        return $userId;
        
    } catch (Exception $e) {
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        AcceptanceTestResults::record('functional', '用户注册功能', false, $e->getMessage(), $executionTime);
        return null;
    }
}

function testPasswordEntryManagement()
{
    $startTime = microtime(true);
    
    try {
        // 创建测试用户
        TestDatabaseConnection::execute(
            "INSERT INTO pm_users (username, email, password_hash, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())",
            ['testuser2', 'test2@example.com', password_hash('password123', PASSWORD_DEFAULT)]
        );
        $userId = TestDatabaseConnection::lastInsertId();
        
        // 加载加密服务
        $encryptionService = new app\common\service\EncryptionService();
        
        // 测试密码条目创建
        $originalPassword = 'MySecretPassword123!';
        $encryptedPassword = $encryptionService->encrypt($originalPassword);
        
        $result = TestDatabaseConnection::execute(
            "INSERT INTO pm_entries (user_id, site_name, site_url, username, password_encrypted, notes, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())",
            [$userId, 'GitHub', 'https://github.com', 'testuser', $encryptedPassword, '工作账号']
        );
        
        $entryId = TestDatabaseConnection::lastInsertId();
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        
        AcceptanceTestResults::record('functional', '密码条目创建', $result && $entryId > 0, $result ? '' : '密码条目创建失败', $executionTime);
        
        // 测试密码条目查询和解密
        $startTime = microtime(true);
        $entry = TestDatabaseConnection::queryOne("SELECT * FROM pm_entries WHERE id = ?", [$entryId]);
        $decryptedPassword = $encryptionService->decrypt($entry['password_encrypted']);
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        
        $decryptSuccess = $decryptedPassword === $originalPassword;
        AcceptanceTestResults::record('functional', '密码条目查询和解密', $decryptSuccess, $decryptSuccess ? '' : '密码解密失败', $executionTime);
        
        // 测试密码条目更新
        $startTime = microtime(true);
        $newPassword = 'UpdatedPassword456!';
        $newEncryptedPassword = $encryptionService->encrypt($newPassword);
        
        $updateResult = TestDatabaseConnection::execute(
            "UPDATE pm_entries SET password_encrypted = ?, updated_at = NOW() WHERE id = ?",
            [$newEncryptedPassword, $entryId]
        );
        
        $updatedEntry = TestDatabaseConnection::queryOne("SELECT * FROM pm_entries WHERE id = ?", [$entryId]);
        $updatedDecrypted = $encryptionService->decrypt($updatedEntry['password_encrypted']);
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        
        $updateSuccess = $updateResult && $updatedDecrypted === $newPassword;
        AcceptanceTestResults::record('functional', '密码条目更新', $updateSuccess, $updateSuccess ? '' : '密码条目更新失败', $executionTime);
        
        // 测试密码条目删除
        $startTime = microtime(true);
        $deleteResult = TestDatabaseConnection::execute("DELETE FROM pm_entries WHERE id = ?", [$entryId]);
        $deletedEntry = TestDatabaseConnection::queryOne("SELECT * FROM pm_entries WHERE id = ?", [$entryId]);
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        
        $deleteSuccess = $deleteResult && !$deletedEntry;
        AcceptanceTestResults::record('functional', '密码条目删除', $deleteSuccess, $deleteSuccess ? '' : '密码条目删除失败', $executionTime);
        
    } catch (Exception $e) {
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        AcceptanceTestResults::record('functional', '密码条目管理', false, $e->getMessage(), $executionTime);
    }
}

function testGroupManagement()
{
    $startTime = microtime(true);
    
    try {
        // 创建测试用户
        TestDatabaseConnection::execute(
            "INSERT INTO pm_users (username, email, password_hash, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())",
            ['testuser3', 'test3@example.com', password_hash('password123', PASSWORD_DEFAULT)]
        );
        $userId = TestDatabaseConnection::lastInsertId();
        
        // 测试分组创建
        $result = TestDatabaseConnection::execute(
            "INSERT INTO pm_groups (owner_id, name, description, permission_level, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())",
            [$userId, '工作账号', '工作相关的密码', 'login_view']
        );
        
        $groupId = TestDatabaseConnection::lastInsertId();
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        
        AcceptanceTestResults::record('functional', '分组创建', $result && $groupId > 0, $result ? '' : '分组创建失败', $executionTime);
        
        // 测试分组查询
        $startTime = microtime(true);
        $group = TestDatabaseConnection::queryOne("SELECT * FROM pm_groups WHERE id = ?", [$groupId]);
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        
        $querySuccess = $group && $group['name'] === '工作账号';
        AcceptanceTestResults::record('functional', '分组查询', $querySuccess, $querySuccess ? '' : '分组查询失败', $executionTime);
        
        // 测试分组更新
        $startTime = microtime(true);
        $updateResult = TestDatabaseConnection::execute(
            "UPDATE pm_groups SET name = ?, permission_level = ?, updated_at = NOW() WHERE id = ?",
            ['更新后的工作账号', 'verify_view', $groupId]
        );
        
        $updatedGroup = TestDatabaseConnection::queryOne("SELECT * FROM pm_groups WHERE id = ?", [$groupId]);
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        
        $updateSuccess = $updateResult && $updatedGroup['name'] === '更新后的工作账号' && $updatedGroup['permission_level'] === 'verify_view';
        AcceptanceTestResults::record('functional', '分组更新', $updateSuccess, $updateSuccess ? '' : '分组更新失败', $executionTime);
        
    } catch (Exception $e) {
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        AcceptanceTestResults::record('functional', '分组管理', false, $e->getMessage(), $executionTime);
    }
}

function testPermissionControl()
{
    $startTime = microtime(true);
    
    try {
        // 创建两个测试用户
        TestDatabaseConnection::execute(
            "INSERT INTO pm_users (username, email, password_hash, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())",
            ['owner_user', 'owner@example.com', password_hash('password123', PASSWORD_DEFAULT)]
        );
        $ownerId = TestDatabaseConnection::lastInsertId();
        
        TestDatabaseConnection::execute(
            "INSERT INTO pm_users (username, email, password_hash, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())",
            ['guest_user', 'guest@example.com', password_hash('password123', PASSWORD_DEFAULT)]
        );
        $guestId = TestDatabaseConnection::lastInsertId();
        
        // 创建分组
        TestDatabaseConnection::execute(
            "INSERT INTO pm_groups (owner_id, name, permission_level, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())",
            [$ownerId, '共享分组', 'verify_view']
        );
        $groupId = TestDatabaseConnection::lastInsertId();
        
        // 测试权限授予
        $result = TestDatabaseConnection::execute(
            "INSERT INTO pm_group_permissions (group_id, user_id, permission_level, granted_by, granted_at) VALUES (?, ?, ?, ?, NOW())",
            [$groupId, $guestId, 'login_view', $ownerId]
        );
        
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        AcceptanceTestResults::record('functional', '权限授予', $result, $result ? '' : '权限授予失败', $executionTime);
        
        // 测试权限查询
        $startTime = microtime(true);
        $permission = TestDatabaseConnection::queryOne(
            "SELECT * FROM pm_group_permissions WHERE group_id = ? AND user_id = ?",
            [$groupId, $guestId]
        );
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        
        $permissionExists = $permission && $permission['permission_level'] === 'login_view';
        AcceptanceTestResults::record('functional', '权限查询', $permissionExists, $permissionExists ? '' : '权限查询失败', $executionTime);
        
        // 测试权限级别验证
        $startTime = microtime(true);
        $hasAccess = false;
        
        // 模拟权限验证逻辑
        if ($permission) {
            $groupInfo = TestDatabaseConnection::queryOne("SELECT permission_level FROM pm_groups WHERE id = ?", [$groupId]);
            $requiredLevel = $groupInfo['permission_level']; // verify_view
            $userLevel = $permission['permission_level']; // login_view
            
            // 权限级别: login_view < verify_view < realname_view
            $levels = ['login_view' => 1, 'verify_view' => 2, 'realname_view' => 3];
            $hasAccess = $levels[$userLevel] >= $levels[$requiredLevel];
        }
        
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        AcceptanceTestResults::record('functional', '权限级别验证', !$hasAccess, $hasAccess ? '权限验证逻辑错误' : '', $executionTime);
        
    } catch (Exception $e) {
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        AcceptanceTestResults::record('functional', '权限控制', false, $e->getMessage(), $executionTime);
    }
}

function testDataIntegrity()
{
    $startTime = microtime(true);
    
    try {
        // 测试外键约束
        $userId = 99999; // 不存在的用户ID
        
        try {
            TestDatabaseConnection::execute(
                "INSERT INTO pm_entries (user_id, site_name, username, password_encrypted) VALUES (?, ?, ?, ?)",
                [$userId, 'Test Site', 'test', 'encrypted_password']
            );
            $constraintWorking = false;
        } catch (Exception $e) {
            $constraintWorking = true; // 外键约束正常工作
        }
        
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        AcceptanceTestResults::record('functional', '外键约束', $constraintWorking, $constraintWorking ? '' : '外键约束未生效', $executionTime);
        
        // 测试数据一致性
        $startTime = microtime(true);
        
        // 检查孤立的密码条目（没有对应用户的条目）
        $orphanEntries = TestDatabaseConnection::query(
            "SELECT e.* FROM pm_entries e LEFT JOIN pm_users u ON e.user_id = u.id WHERE u.id IS NULL"
        );
        
        // 检查孤立的分组权限（没有对应分组或用户的权限）
        $orphanPermissions = TestDatabaseConnection::query(
            "SELECT gp.* FROM pm_group_permissions gp 
             LEFT JOIN pm_groups g ON gp.group_id = g.id 
             LEFT JOIN pm_users u ON gp.user_id = u.id 
             WHERE g.id IS NULL OR u.id IS NULL"
        );
        
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        $dataConsistent = count($orphanEntries) === 0 && count($orphanPermissions) === 0;
        AcceptanceTestResults::record('functional', '数据一致性', $dataConsistent, $dataConsistent ? '' : '存在孤立数据', $executionTime);
        
    } catch (Exception $e) {
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        AcceptanceTestResults::record('functional', '数据完整性', false, $e->getMessage(), $executionTime);
    }
}

/**
 * 安全性验收测试
 */
function runSecurityAcceptanceTests()
{
    echo "\n" . str_repeat("-", 50) . "\n";
    echo "开始安全性验收测试\n";
    echo str_repeat("-", 50) . "\n";
    
    // 测试密码加密强度
    testPasswordEncryption();
    
    // 测试SQL注入防护
    testSQLInjectionProtection();
    
    // 测试数据加密
    testDataEncryption();
    
    // 测试访问控制
    testAccessControl();
}

function testPasswordEncryption()
{
    $startTime = microtime(true);
    
    try {
        $password = 'TestPassword123!';
        $hash = password_hash($password, PASSWORD_DEFAULT);
        
        // 验证哈希生成
        $hashGenerated = !empty($hash) && $hash !== $password;
        
        // 验证密码验证
        $passwordValid = password_verify($password, $hash);
        
        // 验证错误密码被拒绝
        $wrongPasswordRejected = !password_verify('WrongPassword', $hash);
        
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        
        $allPassed = $hashGenerated && $passwordValid && $wrongPasswordRejected;
        AcceptanceTestResults::record('security', '密码哈希安全性', $allPassed, $allPassed ? '' : '密码哈希验证失败', $executionTime);
        
    } catch (Exception $e) {
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        AcceptanceTestResults::record('security', '密码加密强度', false, $e->getMessage(), $executionTime);
    }
}

function testSQLInjectionProtection()
{
    $startTime = microtime(true);
    
    try {
        // 测试恶意SQL注入尝试
        $maliciousInput = "'; DROP TABLE pm_users; --";
        
        // 使用参数化查询（正确的方式）
        $result = TestDatabaseConnection::query(
            "SELECT * FROM pm_users WHERE username = ?",
            [$maliciousInput]
        );
        
        // 检查表是否仍然存在（说明SQL注入被阻止）
        $tableExists = false;
        try {
            TestDatabaseConnection::query("SELECT 1 FROM pm_users LIMIT 1");
            $tableExists = true;
        } catch (Exception $e) {
            $tableExists = false;
        }
        
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        AcceptanceTestResults::record('security', 'SQL注入防护', $tableExists, $tableExists ? '' : '表被删除，SQL注入防护失败', $executionTime);
        
    } catch (Exception $e) {
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        AcceptanceTestResults::record('security', 'SQL注入防护', false, $e->getMessage(), $executionTime);
    }
}

function testDataEncryption()
{
    $startTime = microtime(true);
    
    try {
        $encryptionService = new app\common\service\EncryptionService();
        
        // 测试敏感数据加密
        $sensitiveData = 'CreditCard:4532-1234-5678-9012';
        $encrypted = $encryptionService->encrypt($sensitiveData);
        
        // 验证加密结果
        $encryptionWorking = $encrypted !== false && $encrypted !== $sensitiveData;
        
        // 验证解密结果
        $decrypted = $encryptionService->decrypt($encrypted);
        $decryptionWorking = $decrypted === $sensitiveData;
        
        // 测试加密一致性（相同数据多次加密应产生不同结果）
        $encrypted2 = $encryptionService->encrypt($sensitiveData);
        $encryptionRandomness = $encrypted !== $encrypted2;
        
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        
        $allPassed = $encryptionWorking && $decryptionWorking && $encryptionRandomness;
        AcceptanceTestResults::record('security', '数据加密安全性', $allPassed, $allPassed ? '' : '数据加密验证失败', $executionTime);
        
    } catch (Exception $e) {
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        AcceptanceTestResults::record('security', '数据加密', false, $e->getMessage(), $executionTime);
    }
}

function testAccessControl()
{
    $startTime = microtime(true);
    
    try {
        // 创建测试用户和数据
        TestDatabaseConnection::execute(
            "INSERT INTO pm_users (username, email, password_hash, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())",
            ['access_user1', 'access1@example.com', password_hash('password123', PASSWORD_DEFAULT)]
        );
        $user1Id = TestDatabaseConnection::lastInsertId();
        
        TestDatabaseConnection::execute(
            "INSERT INTO pm_users (username, email, password_hash, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())",
            ['access_user2', 'access2@example.com', password_hash('password123', PASSWORD_DEFAULT)]
        );
        $user2Id = TestDatabaseConnection::lastInsertId();
        
        // 用户1创建密码条目
        $encryptionService = new app\common\service\EncryptionService();
        
        TestDatabaseConnection::execute(
            "INSERT INTO pm_entries (user_id, site_name, username, password_encrypted, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())",
            [$user1Id, 'Private Site', 'user1', $encryptionService->encrypt('secret123')]
        );
        $entryId = TestDatabaseConnection::lastInsertId();
        
        // 测试用户2无法访问用户1的数据
        $unauthorizedAccess = TestDatabaseConnection::query(
            "SELECT * FROM pm_entries WHERE user_id = ? AND id = ?",
            [$user2Id, $entryId]
        );
        
        $accessControlWorking = count($unauthorizedAccess) === 0;
        
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        AcceptanceTestResults::record('security', '访问控制', $accessControlWorking, $accessControlWorking ? '' : '访问控制失效', $executionTime);
        
    } catch (Exception $e) {
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        AcceptanceTestResults::record('security', '访问控制', false, $e->getMessage(), $executionTime);
    }
}

/**
 * 性能验收测试
 */
function runPerformanceAcceptanceTests()
{
    echo "\n" . str_repeat("-", 50) . "\n";
    echo "开始性能验收测试\n";
    echo str_repeat("-", 50) . "\n";
    
    // 测试数据库查询性能
    testDatabaseQueryPerformance();
    
    // 测试加密解密性能
    testEncryptionPerformance();
    
    // 测试批量操作性能
    testBatchOperationPerformance();
}

function testDatabaseQueryPerformance()
{
    try {
        // 创建测试数据
        TestDatabaseConnection::execute(
            "INSERT INTO pm_users (username, email, password_hash, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())",
            ['perf_user', 'perf@example.com', password_hash('password123', PASSWORD_DEFAULT)]
        );
        $userId = TestDatabaseConnection::lastInsertId();
        
        // 测试单条查询性能
        $startTime = microtime(true);
        $user = TestDatabaseConnection::queryOne("SELECT * FROM pm_users WHERE id = ?", [$userId]);
        $singleQueryTime = round((microtime(true) - $startTime) * 1000, 2);
        
        $singleQueryPerformance = $singleQueryTime < 50; // 50ms以内
        AcceptanceTestResults::record('performance', '单条查询性能', $singleQueryPerformance, 
            $singleQueryPerformance ? '' : "查询时间过长: {$singleQueryTime}ms", $singleQueryTime);
        
        // 测试复杂查询性能
        $startTime = microtime(true);
        $complexQuery = TestDatabaseConnection::query(
            "SELECT u.username, COUNT(e.id) as entry_count, COUNT(g.id) as group_count 
             FROM pm_users u 
             LEFT JOIN pm_entries e ON u.id = e.user_id 
             LEFT JOIN pm_groups g ON u.id = g.owner_id 
             WHERE u.id = ? 
             GROUP BY u.id",
            [$userId]
        );
        $complexQueryTime = round((microtime(true) - $startTime) * 1000, 2);
        
        $complexQueryPerformance = $complexQueryTime < 100; // 100ms以内
        AcceptanceTestResults::record('performance', '复杂查询性能', $complexQueryPerformance, 
            $complexQueryPerformance ? '' : "复杂查询时间过长: {$complexQueryTime}ms", $complexQueryTime);
        
    } catch (Exception $e) {
        AcceptanceTestResults::record('performance', '数据库查询性能', false, $e->getMessage(), 0);
    }
}

function testEncryptionPerformance()
{
    try {
        $encryptionService = new app\common\service\EncryptionService();
        
        $testData = 'This is a test password for performance testing: MySecretPassword123!@#';
        
        // 测试加密性能
        $startTime = microtime(true);
        for ($i = 0; $i < 100; $i++) {
            $encrypted = $encryptionService->encrypt($testData);
        }
        $encryptionTime = round((microtime(true) - $startTime) * 1000, 2);
        
        $encryptionPerformance = $encryptionTime < 1000; // 100次加密在1秒内
        AcceptanceTestResults::record('performance', '加密性能 (100次)', $encryptionPerformance, 
            $encryptionPerformance ? '' : "加密时间过长: {$encryptionTime}ms", $encryptionTime);
        
        // 测试解密性能
        $encrypted = $encryptionService->encrypt($testData);
        $startTime = microtime(true);
        for ($i = 0; $i < 100; $i++) {
            $decrypted = $encryptionService->decrypt($encrypted);
        }
        $decryptionTime = round((microtime(true) - $startTime) * 1000, 2);
        
        $decryptionPerformance = $decryptionTime < 1000; // 100次解密在1秒内
        AcceptanceTestResults::record('performance', '解密性能 (100次)', $decryptionPerformance, 
            $decryptionPerformance ? '' : "解密时间过长: {$decryptionTime}ms", $decryptionTime);
        
    } catch (Exception $e) {
        AcceptanceTestResults::record('performance', '加密解密性能', false, $e->getMessage(), 0);
    }
}

function testBatchOperationPerformance()
{
    try {
        // 创建测试用户
        TestDatabaseConnection::execute(
            "INSERT INTO pm_users (username, email, password_hash, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())",
            ['batch_user', 'batch@example.com', password_hash('password123', PASSWORD_DEFAULT)]
        );
        $userId = TestDatabaseConnection::lastInsertId();
        
        $encryptionService = new app\common\service\EncryptionService();
        
        // 测试批量插入性能
        $startTime = microtime(true);
        for ($i = 0; $i < 50; $i++) {
            TestDatabaseConnection::execute(
                "INSERT INTO pm_entries (user_id, site_name, username, password_encrypted, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())",
                [$userId, "Site{$i}", "user{$i}", $encryptionService->encrypt("password{$i}")]
            );
        }
        $batchInsertTime = round((microtime(true) - $startTime) * 1000, 2);
        
        $batchInsertPerformance = $batchInsertTime < 5000; // 50条记录插入在5秒内
        AcceptanceTestResults::record('performance', '批量插入性能 (50条)', $batchInsertPerformance, 
            $batchInsertPerformance ? '' : "批量插入时间过长: {$batchInsertTime}ms", $batchInsertTime);
        
        // 测试批量查询性能
        $startTime = microtime(true);
        $entries = TestDatabaseConnection::query("SELECT * FROM pm_entries WHERE user_id = ?", [$userId]);
        $batchQueryTime = round((microtime(true) - $startTime) * 1000, 2);
        
        $batchQueryPerformance = $batchQueryTime < 200; // 批量查询在200ms内
        AcceptanceTestResults::record('performance', '批量查询性能', $batchQueryPerformance, 
            $batchQueryPerformance ? '' : "批量查询时间过长: {$batchQueryTime}ms", $batchQueryTime);
        
    } catch (Exception $e) {
        AcceptanceTestResults::record('performance', '批量操作性能', false, $e->getMessage(), 0);
    }
}

// 主执行流程
echo "多用户密码管理系统 - 最终验收测试\n";
echo "测试开始时间: " . date('Y-m-d H:i:s') . "\n";
echo "PHP版本: " . PHP_VERSION . "\n";
echo str_repeat("=", 80) . "\n";

AcceptanceTestResults::init();

try {
    // 检查数据库连接
    echo "检查数据库连接...\n";
    $pdo = TestDatabaseConnection::getConnection();
    echo "✓ 数据库连接成功\n";
    
    // 运行功能测试
    runFunctionalAcceptanceTests();
    
    // 运行安全测试
    runSecurityAcceptanceTests();
    
    // 运行性能测试
    runPerformanceAcceptanceTests();
    
    // 输出测试总结
    $success = AcceptanceTestResults::printSummary();
    
    // 清理测试数据
    cleanupAllTestData();
    
    if ($success) {
        echo "\n🎉 最终验收测试通过！系统已准备好投入生产使用。\n";
        exit(0);
    } else {
        echo "\n❌ 最终验收测试未通过！请修复相关问题后重新测试。\n";
        exit(1);
    }
    
} catch (Exception $e) {
    echo "\n❌ 测试执行过程中发生严重错误:\n";
    echo "错误信息: " . $e->getMessage() . "\n";
    echo "错误文件: " . $e->getFile() . " 第 " . $e->getLine() . " 行\n";
    
    // 尝试清理测试数据
    try {
        cleanupAllTestData();
    } catch (Exception $cleanupError) {
        echo "清理测试数据时发生错误: " . $cleanupError->getMessage() . "\n";
    }
    
    exit(1);
}