<?php
/**
 * 性能基准测试脚本
 * 专门用于系统性能验收测试
 */

// 设置错误报告
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
ini_set('display_errors', 1);

// 设置时区
date_default_timezone_set('Asia/Shanghai');

/**
 * 性能基准测试类
 */
class PerformanceBenchmark
{
    private static $results = [];
    private static $startTime;
    
    public static function init()
    {
        self::$startTime = microtime(true);
        self::$results = [];
    }
    
    public static function benchmark($testName, $callback, $iterations = 1)
    {
        echo "执行性能测试: {$testName} (迭代次数: {$iterations})\n";
        
        // 预热
        if ($iterations > 10) {
            for ($i = 0; $i < 3; $i++) {
                $callback();
            }
        }
        
        // 开始基准测试
        $startTime = microtime(true);
        $startMemory = memory_get_usage(true);
        
        for ($i = 0; $i < $iterations; $i++) {
            $callback();
        }
        
        $endTime = microtime(true);
        $endMemory = memory_get_usage(true);
        
        $totalTime = ($endTime - $startTime) * 1000; // 转换为毫秒
        $avgTime = $totalTime / $iterations;
        $memoryUsed = $endMemory - $startMemory;
        
        $result = [
            'test_name' => $testName,
            'iterations' => $iterations,
            'total_time' => round($totalTime, 2),
            'avg_time' => round($avgTime, 4),
            'memory_used' => $memoryUsed,
            'memory_used_mb' => round($memoryUsed / 1024 / 1024, 2)
        ];
        
        self::$results[] = $result;
        
        echo "  总时间: {$result['total_time']}ms\n";
        echo "  平均时间: {$result['avg_time']}ms\n";
        echo "  内存使用: {$result['memory_used_mb']}MB\n";
        
        // 性能评估
        $performance = self::evaluatePerformance($testName, $result);
        echo "  性能评级: {$performance}\n\n";
        
        return $result;
    }
    
    private static function evaluatePerformance($testName, $result)
    {
        // 定义性能基准
        $benchmarks = [
            '单次密码加密' => ['excellent' => 1, 'good' => 5, 'acceptable' => 10],
            '单次密码解密' => ['excellent' => 1, 'good' => 5, 'acceptable' => 10],
            '单条数据库查询' => ['excellent' => 10, 'good' => 50, 'acceptable' => 100],
            '复杂数据库查询' => ['excellent' => 50, 'good' => 100, 'acceptable' => 200],
            '批量数据插入' => ['excellent' => 100, 'good' => 500, 'acceptable' => 1000],
            '用户认证验证' => ['excellent' => 50, 'good' => 100, 'acceptable' => 200]
        ];
        
        $avgTime = $result['avg_time'];
        
        foreach ($benchmarks as $pattern => $thresholds) {
            if (strpos($testName, $pattern) !== false) {
                if ($avgTime <= $thresholds['excellent']) {
                    return '优秀 ⭐⭐⭐';
                } elseif ($avgTime <= $thresholds['good']) {
                    return '良好 ⭐⭐';
                } elseif ($avgTime <= $thresholds['acceptable']) {
                    return '可接受 ⭐';
                } else {
                    return '需要优化 ❌';
                }
            }
        }
        
        // 默认评估
        if ($avgTime <= 10) {
            return '优秀 ⭐⭐⭐';
        } elseif ($avgTime <= 50) {
            return '良好 ⭐⭐';
        } elseif ($avgTime <= 100) {
            return '可接受 ⭐';
        } else {
            return '需要优化 ❌';
        }
    }
    
    public static function getResults()
    {
        return self::$results;
    }
    
    public static function printSummary()
    {
        $totalTime = round((microtime(true) - self::$startTime) * 1000, 2);
        
        echo str_repeat("=", 80) . "\n";
        echo "性能基准测试总结报告\n";
        echo str_repeat("=", 80) . "\n";
        echo "测试执行时间: {$totalTime}ms\n";
        echo "测试日期: " . date('Y-m-d H:i:s') . "\n\n";
        
        $categories = [
            '加密解密性能' => [],
            '数据库性能' => [],
            '用户认证性能' => [],
            '其他性能' => []
        ];
        
        // 分类测试结果
        foreach (self::$results as $result) {
            $testName = $result['test_name'];
            if (strpos($testName, '加密') !== false || strpos($testName, '解密') !== false) {
                $categories['加密解密性能'][] = $result;
            } elseif (strpos($testName, '数据库') !== false || strpos($testName, '查询') !== false || strpos($testName, '插入') !== false) {
                $categories['数据库性能'][] = $result;
            } elseif (strpos($testName, '认证') !== false || strpos($testName, '登录') !== false) {
                $categories['用户认证性能'][] = $result;
            } else {
                $categories['其他性能'][] = $result;
            }
        }
        
        foreach ($categories as $categoryName => $tests) {
            if (empty($tests)) continue;
            
            echo "{$categoryName}:\n";
            foreach ($tests as $test) {
                $performance = self::evaluatePerformance($test['test_name'], $test);
                echo "  {$test['test_name']}: {$test['avg_time']}ms ({$performance})\n";
            }
            echo "\n";
        }
        
        // 性能建议
        echo "性能优化建议:\n";
        $needsOptimization = [];
        foreach (self::$results as $result) {
            $performance = self::evaluatePerformance($result['test_name'], $result);
            if (strpos($performance, '需要优化') !== false) {
                $needsOptimization[] = $result;
            }
        }
        
        if (empty($needsOptimization)) {
            echo "  ✓ 所有性能测试都达到了可接受的标准\n";
        } else {
            foreach ($needsOptimization as $test) {
                echo "  ❌ {$test['test_name']}: 平均耗时 {$test['avg_time']}ms，建议优化\n";
            }
        }
        
        echo str_repeat("=", 80) . "\n";
    }
}

/**
 * 数据库连接类
 */
class BenchmarkDatabase
{
    private static $pdo = null;
    
    public static function getConnection()
    {
        if (self::$pdo === null) {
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
function cleanupBenchmarkData()
{
    try {
        BenchmarkDatabase::execute("DELETE FROM pm_entries WHERE site_name LIKE 'benchmark_%'");
        BenchmarkDatabase::execute("DELETE FROM pm_groups WHERE name LIKE 'benchmark_%'");
        BenchmarkDatabase::execute("DELETE FROM pm_users WHERE username LIKE 'benchmark_%'");
    } catch (Exception $e) {
        // 忽略清理错误
    }
}

// 开始性能基准测试
echo "多用户密码管理系统 - 性能基准测试\n";
echo "测试开始时间: " . date('Y-m-d H:i:s') . "\n";
echo "PHP版本: " . PHP_VERSION . "\n";
echo "内存限制: " . ini_get('memory_limit') . "\n";
echo str_repeat("=", 80) . "\n";

PerformanceBenchmark::init();

try {
    // 检查数据库连接
    echo "检查数据库连接...\n";
    $pdo = BenchmarkDatabase::getConnection();
    echo "✓ 数据库连接成功\n\n";
    
    // 清理之前的测试数据
    cleanupBenchmarkData();
    
    // 1. 加密解密性能测试
    echo "=== 加密解密性能测试 ===\n";
    
    require_once __DIR__ . '/../application/common/service/EncryptionService.php';
    $encryptionService = new app\common\service\EncryptionService();
    
    $testPassword = 'MySecretPassword123!@#$%^&*()';
    
    PerformanceBenchmark::benchmark('单次密码加密', function() use ($encryptionService, $testPassword) {
        $encryptionService->encrypt($testPassword);
    }, 100);
    
    $encryptedPassword = $encryptionService->encrypt($testPassword);
    PerformanceBenchmark::benchmark('单次密码解密', function() use ($encryptionService, $encryptedPassword) {
        $encryptionService->decrypt($encryptedPassword);
    }, 100);
    
    // 2. 数据库性能测试
    echo "=== 数据库性能测试 ===\n";
    
    // 创建测试用户
    BenchmarkDatabase::execute(
        "INSERT INTO pm_users (username, email, password_hash, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())",
        ['benchmark_user', 'benchmark@example.com', password_hash('password123', PASSWORD_DEFAULT)]
    );
    $userId = BenchmarkDatabase::lastInsertId();
    
    PerformanceBenchmark::benchmark('单条数据库查询', function() use ($userId) {
        BenchmarkDatabase::queryOne("SELECT * FROM pm_users WHERE id = ?", [$userId]);
    }, 100);
    
    PerformanceBenchmark::benchmark('复杂数据库查询', function() use ($userId) {
        BenchmarkDatabase::query(
            "SELECT u.username, COUNT(e.id) as entry_count, COUNT(g.id) as group_count 
             FROM pm_users u 
             LEFT JOIN pm_entries e ON u.id = e.user_id 
             LEFT JOIN pm_groups g ON u.id = g.owner_id 
             WHERE u.id = ? 
             GROUP BY u.id",
            [$userId]
        );
    }, 50);
    
    PerformanceBenchmark::benchmark('批量数据插入', function() use ($userId, $encryptionService) {
        static $counter = 0;
        $counter++;
        BenchmarkDatabase::execute(
            "INSERT INTO pm_entries (user_id, site_name, username, password_encrypted, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())",
            [$userId, "benchmark_site_{$counter}", "user_{$counter}", $encryptionService->encrypt("password_{$counter}")]
        );
    }, 50);
    
    // 3. 用户认证性能测试
    echo "=== 用户认证性能测试 ===\n";
    
    $testPasswordHash = password_hash('testpassword123', PASSWORD_DEFAULT);
    
    PerformanceBenchmark::benchmark('用户认证验证', function() use ($testPasswordHash) {
        password_verify('testpassword123', $testPasswordHash);
    }, 100);
    
    PerformanceBenchmark::benchmark('用户登录查询', function() use ($userId) {
        BenchmarkDatabase::queryOne(
            "SELECT id, username, password_hash FROM pm_users WHERE username = ?",
            ['benchmark_user']
        );
    }, 100);
    
    // 4. 搜索性能测试
    echo "=== 搜索性能测试 ===\n";
    
    PerformanceBenchmark::benchmark('密码条目搜索', function() use ($userId) {
        BenchmarkDatabase::query(
            "SELECT * FROM pm_entries WHERE user_id = ? AND (site_name LIKE ? OR username LIKE ?)",
            [$userId, '%benchmark%', '%user%']
        );
    }, 50);
    
    PerformanceBenchmark::benchmark('分页查询', function() use ($userId) {
        BenchmarkDatabase::query(
            "SELECT * FROM pm_entries WHERE user_id = ? ORDER BY created_at DESC LIMIT 10 OFFSET 0",
            [$userId]
        );
    }, 50);
    
    // 5. 权限验证性能测试
    echo "=== 权限验证性能测试 ===\n";
    
    // 创建测试分组
    BenchmarkDatabase::execute(
        "INSERT INTO pm_groups (owner_id, name, permission_level, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())",
        [$userId, 'benchmark_group', 'login_view']
    );
    $groupId = BenchmarkDatabase::lastInsertId();
    
    PerformanceBenchmark::benchmark('权限查询验证', function() use ($userId, $groupId) {
        BenchmarkDatabase::queryOne(
            "SELECT gp.permission_level, g.permission_level as group_level 
             FROM pm_group_permissions gp 
             JOIN pm_groups g ON gp.group_id = g.id 
             WHERE gp.user_id = ? AND gp.group_id = ?",
            [$userId, $groupId]
        );
    }, 50);
    
    // 6. 内存使用测试
    echo "=== 内存使用测试 ===\n";
    
    PerformanceBenchmark::benchmark('大量数据处理', function() use ($encryptionService) {
        $data = [];
        for ($i = 0; $i < 100; $i++) {
            $data[] = $encryptionService->encrypt("test_data_{$i}");
        }
        // 模拟数据处理
        foreach ($data as $item) {
            $encryptionService->decrypt($item);
        }
        unset($data);
    }, 10);
    
    // 输出性能测试总结
    PerformanceBenchmark::printSummary();
    
    // 清理测试数据
    cleanupBenchmarkData();
    
    echo "\n性能基准测试完成！\n";
    
} catch (Exception $e) {
    echo "\n性能测试过程中发生错误: " . $e->getMessage() . "\n";
    echo "错误文件: " . $e->getFile() . " 第 " . $e->getLine() . " 行\n";
    
    // 尝试清理测试数据
    try {
        cleanupBenchmarkData();
    } catch (Exception $cleanupError) {
        echo "清理测试数据时发生错误: " . $cleanupError->getMessage() . "\n";
    }
    
    exit(1);
}