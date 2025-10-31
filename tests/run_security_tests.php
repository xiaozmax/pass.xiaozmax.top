<?php
/**
 * 安全功能测试运行脚本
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

echo "开始运行安全功能测试...\n\n";

// 安全测试文件列表
$securityTests = [
    'SecurityVulnerabilityTest' => __DIR__ . '/unit/SecurityVulnerabilityTest.php',
    'PenetrationTestingTest' => __DIR__ . '/unit/PenetrationTestingTest.php',
    'DataSecurityTest' => __DIR__ . '/unit/DataSecurityTest.php',
    'SecurityIntegrationTest' => __DIR__ . '/integration/SecurityIntegrationTest.php',
];

$totalTests = 0;
$passedTests = 0;
$failedTests = 0;
$errors = [];

foreach ($securityTests as $testName => $testFile) {
    if (!file_exists($testFile)) {
        echo "警告: 测试文件不存在: {$testFile}\n";
        continue;
    }
    
    echo "运行安全测试: {$testName}\n";
    echo str_repeat('-', 50) . "\n";
    
    try {
        // 包含测试文件
        require_once $testFile;
        
        if (class_exists($testName)) {
            $reflection = new ReflectionClass($testName);
            $methods = $reflection->getMethods(ReflectionMethod::IS_PUBLIC);
            
            // 创建测试实例
            $testInstance = new $testName();
            
            // 运行测试方法
            foreach ($methods as $method) {
                if (strpos($method->getName(), 'test') === 0) {
                    $totalTests++;
                    
                    try {
                        // 调用setUp方法（如果存在）
                        $setupMethod = $reflection->getMethod('setUp');
                        if ($setupMethod) {
                            $setupMethod->setAccessible(true);
                            $setupMethod->invoke($testInstance);
                        }
                        
                        // 运行测试方法
                        $testMethod = $reflection->getMethod($method->getName());
                        $testMethod->invoke($testInstance);
                        
                        // 调用tearDown方法（如果存在）
                        $tearDownMethod = $reflection->getMethod('tearDown');
                        if ($tearDownMethod) {
                            $tearDownMethod->setAccessible(true);
                            $tearDownMethod->invoke($testInstance);
                        }
                        
                        $passedTests++;
                        echo "  ✓ {$method->getName()}\n";
                        
                    } catch (Exception $e) {
                        $failedTests++;
                        $errors[] = [
                            'class' => $testName,
                            'method' => $method->getName(),
                            'error' => $e->getMessage(),
                            'trace' => $e->getTraceAsString()
                        ];
                        echo "  ✗ {$method->getName()}: {$e->getMessage()}\n";
                        
                        // 尝试运行tearDown清理
                        try {
                            $tearDownMethod = $reflection->getMethod('tearDown');
                            if ($tearDownMethod) {
                                $tearDownMethod->setAccessible(true);
                                $tearDownMethod->invoke($testInstance);
                            }
                        } catch (Exception $cleanupError) {
                            echo "    清理错误: {$cleanupError->getMessage()}\n";
                        }
                    }
                }
            }
        } else {
            echo "  错误: 找不到测试类 {$testName}\n";
        }
        
    } catch (Exception $e) {
        echo "  错误: 无法运行测试文件 {$testFile}: {$e->getMessage()}\n";
        $failedTests++;
        $errors[] = [
            'class' => $testName,
            'method' => 'file_load',
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ];
    }
    
    echo "\n";
}

// 输出测试结果摘要
echo str_repeat('=', 60) . "\n";
echo "安全测试结果摘要:\n";
echo str_repeat('=', 60) . "\n";
echo "总测试数: {$totalTests}\n";
echo "通过: {$passedTests}\n";
echo "失败: {$failedTests}\n";

if ($failedTests > 0) {
    echo "\n失败的测试详情:\n";
    echo str_repeat('-', 40) . "\n";
    foreach ($errors as $error) {
        echo "❌ {$error['class']}::{$error['method']}\n";
        echo "   错误: {$error['error']}\n";
        if (isset($error['trace'])) {
            echo "   堆栈跟踪:\n";
            $traceLines = explode("\n", $error['trace']);
            foreach (array_slice($traceLines, 0, 3) as $line) {
                echo "     {$line}\n";
            }
        }
        echo "\n";
    }
}

$successRate = $totalTests > 0 ? round(($passedTests / $totalTests) * 100, 2) : 0;
echo "成功率: {$successRate}%\n";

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