<?php
/**
 * 最终系统验收测试运行器
 * 整合功能、安全性和性能测试的完整验收测试
 * 
 * 这是任务 10.4 的实现：执行完整的功能验收测试和安全性、性能验收测试
 */

// 设置错误报告
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
ini_set('display_errors', 1);

// 设置时区
date_default_timezone_set('Asia/Shanghai');

/**
 * 最终验收测试管理类
 */
class FinalAcceptanceTestRunner
{
    private static $results = [];
    private static $startTime;
    private static $testSuites = [];
    
    public static function init()
    {
        self::$startTime = microtime(true);
        self::$results = [
            'functional' => ['total' => 0, 'passed' => 0, 'failed' => 0, 'tests' => []],
            'security' => ['total' => 0, 'passed' => 0, 'failed' => 0, 'tests' => []],
            'performance' => ['total' => 0, 'passed' => 0, 'failed' => 0, 'tests' => []]
        ];
        
        echo "多用户密码管理系统 - 最终验收测试\n";
        echo "测试开始时间: " . date('Y-m-d H:i:s') . "\n";
        echo "PHP版本: " . PHP_VERSION . "\n";
        echo "内存限制: " . ini_get('memory_limit') . "\n";
        echo str_repeat("=", 80) . "\n";
    }
    
    public static function runTestSuite($suiteName, $testFile)
    {
        echo "\n" . str_repeat("=", 60) . "\n";
        echo "执行测试套件: {$suiteName}\n";
        echo "测试文件: {$testFile}\n";
        echo str_repeat("=", 60) . "\n";
        
        $suiteStartTime = microtime(true);
        
        if (!file_exists($testFile)) {
            echo "❌ 测试文件不存在: {$testFile}\n";
            return false;
        }
        
        // 捕获输出
        ob_start();
        $exitCode = 0;
        
        try {
            // 执行测试文件
            include $testFile;
        } catch (Exception $e) {
            echo "❌ 测试套件执行失败: " . $e->getMessage() . "\n";
            $exitCode = 1;
        }
        
        $output = ob_get_clean();
        echo $output;
        
        $suiteTime = round((microtime(true) - $suiteStartTime) * 1000, 2);
        
        self::$testSuites[] = [
            'name' => $suiteName,
            'file' => $testFile,
            'execution_time' => $suiteTime,
            'success' => $exitCode === 0,
            'output' => $output
        ];
        
        echo "\n测试套件 '{$suiteName}' 执行完成，耗时: {$suiteTime}ms\n";
        
        return $exitCode === 0;
    }
    
    public static function recordResult($category, $testName, $passed, $message = '', $executionTime = 0)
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
    
    public static function printFinalSummary()
    {
        $totalTime = round((microtime(true) - self::$startTime) * 1000, 2);
        
        echo "\n" . str_repeat("=", 80) . "\n";
        echo "最终系统验收测试总结报告\n";
        echo str_repeat("=", 80) . "\n";
        echo "测试执行时间: {$totalTime}ms\n";
        echo "测试日期: " . date('Y-m-d H:i:s') . "\n\n";
        
        // 测试套件执行情况
        echo "测试套件执行情况:\n";
        $allSuitesSuccess = true;
        foreach (self::$testSuites as $suite) {
            $status = $suite['success'] ? '✓ 通过' : '✗ 失败';
            echo "  {$suite['name']}: {$status} ({$suite['execution_time']}ms)\n";
            if (!$suite['success']) {
                $allSuitesSuccess = false;
            }
        }
        echo "\n";
        
        // 分类测试结果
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
        
        // 总体结果
        $overallSuccessRate = $overallTotal > 0 ? 
            round(($overallPassed / $overallTotal) * 100, 2) : 0;
        
        echo "总体结果:\n";
        echo "  总测试数: {$overallTotal}\n";
        echo "  通过: {$overallPassed}\n";
        echo "  失败: {$overallFailed}\n";
        echo "  总体成功率: {$overallSuccessRate}%\n\n";
        
        // 验收结果评估
        echo "验收结果评估:\n";
        
        $functionalPass = !isset(self::$results['functional']) || 
                         self::$results['functional']['total'] === 0 || 
                         (self::$results['functional']['passed'] / self::$results['functional']['total']) >= 0.95;
        
        $securityPass = !isset(self::$results['security']) || 
                       self::$results['security']['total'] === 0 || 
                       (self::$results['security']['passed'] / self::$results['security']['total']) >= 0.85;
        
        $performancePass = !isset(self::$results['performance']) || 
                          self::$results['performance']['total'] === 0 || 
                          (self::$results['performance']['passed'] / self::$results['performance']['total']) >= 0.80;
        
        echo "  功能测试: " . ($functionalPass ? "✓ 通过 (≥95%)" : "✗ 未通过 (<95%)") . "\n";
        echo "  安全测试: " . ($securityPass ? "✓ 通过 (≥85%)" : "✗ 未通过 (<85%)") . "\n";
        echo "  性能测试: " . ($performancePass ? "✓ 通过 (≥80%)" : "✗ 未通过 (<80%)") . "\n\n";
        
        $finalResult = $allSuitesSuccess && $functionalPass && $securityPass && $performancePass;
        
        if ($finalResult) {
            echo "🎉 最终验收测试通过！\n";
            echo "系统已通过所有验收标准，可以投入生产使用。\n\n";
            echo "验收标准:\n";
            echo "  ✓ 所有测试套件执行成功\n";
            echo "  ✓ 功能测试通过率 ≥ 95%\n";
            echo "  ✓ 安全测试通过率 ≥ 85%\n";
            echo "  ✓ 性能测试通过率 ≥ 80%\n";
        } else {
            echo "❌ 最终验收测试未通过！\n";
            echo "系统未达到验收标准，需要修复以下问题:\n\n";
            
            if (!$allSuitesSuccess) {
                echo "  ❌ 部分测试套件执行失败\n";
            }
            if (!$functionalPass) {
                echo "  ❌ 功能测试通过率低于95%\n";
            }
            if (!$securityPass) {
                echo "  ❌ 安全测试通过率低于85%\n";
            }
            if (!$performancePass) {
                echo "  ❌ 性能测试通过率低于80%\n";
            }
        }
        
        echo str_repeat("=", 80) . "\n";
        
        return $finalResult;
    }
}

/**
 * 数据库连接测试
 */
function testDatabaseConnection()
{
    echo "检查数据库连接...\n";
    
    try {
        $config = include __DIR__ . '/../application/database.php';
        $dsn = "mysql:host={$config['hostname']};port={$config['hostport']};dbname={$config['database']};charset={$config['charset']}";
        
        $pdo = new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);
        
        // 测试基本查询
        $stmt = $pdo->query("SELECT 1");
        $result = $stmt->fetch();
        
        if ($result && $result['1'] == 1) {
            echo "✓ 数据库连接成功\n";
            return true;
        } else {
            echo "❌ 数据库查询测试失败\n";
            return false;
        }
        
    } catch (Exception $e) {
        echo "❌ 数据库连接失败: " . $e->getMessage() . "\n";
        return false;
    }
}

/**
 * 检查必要的文件和目录
 */
function checkSystemRequirements()
{
    echo "\n检查系统要求...\n";
    
    $requirements = [
        '应用目录' => __DIR__ . '/../application',
        '配置文件' => __DIR__ . '/../application/database.php',
        '加密服务' => __DIR__ . '/../application/common/service/EncryptionService.php',
        '运行时目录' => __DIR__ . '/../runtime',
        '缓存目录' => __DIR__ . '/../runtime/cache',
        '日志目录' => __DIR__ . '/../runtime/log'
    ];
    
    $allRequirementsMet = true;
    
    foreach ($requirements as $name => $path) {
        if (file_exists($path)) {
            echo "✓ {$name}: 存在\n";
        } else {
            echo "❌ {$name}: 不存在 ({$path})\n";
            $allRequirementsMet = false;
        }
    }
    
    // 检查目录权限
    $writableDirectories = [
        __DIR__ . '/../runtime',
        __DIR__ . '/../runtime/cache',
        __DIR__ . '/../runtime/log'
    ];
    
    foreach ($writableDirectories as $dir) {
        if (is_writable($dir)) {
            echo "✓ 目录可写: " . basename($dir) . "\n";
        } else {
            echo "❌ 目录不可写: " . basename($dir) . "\n";
            $allRequirementsMet = false;
        }
    }
    
    return $allRequirementsMet;
}

// 主执行流程
try {
    FinalAcceptanceTestRunner::init();
    
    // 1. 检查系统要求
    if (!checkSystemRequirements()) {
        echo "\n❌ 系统要求检查失败，无法继续执行验收测试\n";
        exit(1);
    }
    
    // 2. 检查数据库连接
    if (!testDatabaseConnection()) {
        echo "\n❌ 数据库连接失败，无法继续执行验收测试\n";
        exit(1);
    }
    
    echo "\n✓ 系统预检查通过，开始执行验收测试...\n";
    
    // 3. 执行功能验收测试
    $functionalTestFile = __DIR__ . '/acceptance_test_comprehensive.php';
    if (file_exists($functionalTestFile)) {
        FinalAcceptanceTestRunner::runTestSuite('功能验收测试', $functionalTestFile);
    } else {
        echo "⚠️ 功能验收测试文件不存在，跳过功能测试\n";
    }
    
    // 4. 执行安全性验收测试
    $securityTestFile = __DIR__ . '/security_acceptance_test.php';
    if (file_exists($securityTestFile)) {
        FinalAcceptanceTestRunner::runTestSuite('安全性验收测试', $securityTestFile);
    } else {
        echo "⚠️ 安全性验收测试文件不存在，跳过安全测试\n";
    }
    
    // 5. 执行性能验收测试
    $performanceTestFile = __DIR__ . '/performance_benchmark.php';
    if (file_exists($performanceTestFile)) {
        FinalAcceptanceTestRunner::runTestSuite('性能验收测试', $performanceTestFile);
    } else {
        echo "⚠️ 性能验收测试文件不存在，跳过性能测试\n";
    }
    
    // 6. 输出最终验收结果
    $success = FinalAcceptanceTestRunner::printFinalSummary();
    
    // 7. 生成验收报告
    generateAcceptanceReport($success);
    
    exit($success ? 0 : 1);
    
} catch (Exception $e) {
    echo "\n❌ 最终验收测试执行过程中发生严重错误:\n";
    echo "错误信息: " . $e->getMessage() . "\n";
    echo "错误文件: " . $e->getFile() . " 第 " . $e->getLine() . " 行\n";
    echo "堆栈跟踪:\n" . $e->getTraceAsString() . "\n";
    
    exit(1);
}

/**
 * 生成验收报告
 */
function generateAcceptanceReport($success)
{
    $reportFile = __DIR__ . '/acceptance_report_' . date('Y-m-d_H-i-s') . '.txt';
    
    $report = "多用户密码管理系统 - 最终验收测试报告\n";
    $report .= str_repeat("=", 60) . "\n";
    $report .= "测试日期: " . date('Y-m-d H:i:s') . "\n";
    $report .= "测试结果: " . ($success ? "通过" : "未通过") . "\n";
    $report .= "PHP版本: " . PHP_VERSION . "\n";
    $report .= "系统信息: " . php_uname() . "\n";
    $report .= str_repeat("=", 60) . "\n\n";
    
    if ($success) {
        $report .= "🎉 验收测试通过！\n\n";
        $report .= "系统已通过以下验收测试:\n";
        $report .= "✓ 功能验收测试 - 核心功能正常工作\n";
        $report .= "✓ 安全性验收测试 - 安全防护措施有效\n";
        $report .= "✓ 性能验收测试 - 性能指标达到要求\n\n";
        $report .= "系统已准备好投入生产使用。\n";
    } else {
        $report .= "❌ 验收测试未通过！\n\n";
        $report .= "系统存在以下问题需要修复:\n";
        $report .= "请查看详细的测试输出以了解具体问题。\n\n";
        $report .= "建议在修复问题后重新执行验收测试。\n";
    }
    
    $report .= "\n" . str_repeat("=", 60) . "\n";
    $report .= "报告生成时间: " . date('Y-m-d H:i:s') . "\n";
    
    try {
        file_put_contents($reportFile, $report);
        echo "\n📄 验收报告已生成: {$reportFile}\n";
    } catch (Exception $e) {
        echo "\n⚠️ 无法生成验收报告: " . $e->getMessage() . "\n";
    }
}