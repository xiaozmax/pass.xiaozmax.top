<?php
/**
 * 测试运行脚本
 * 用于运行所有模型单元测试
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 引入测试引导文件
require_once __DIR__ . '/bootstrap.php';

echo "开始运行模型单元测试...\n\n";

// 获取所有测试文件
$testFiles = glob(__DIR__ . '/unit/*Test.php');

$totalTests = 0;
$passedTests = 0;
$failedTests = 0;
$errors = [];

foreach ($testFiles as $testFile) {
    $testName = basename($testFile, '.php');
    echo "运行测试: {$testName}\n";
    
    try {
        // 包含测试文件
        require_once $testFile;
        
        // 获取测试类名
        $className = $testName;
        
        if (class_exists($className)) {
            $reflection = new ReflectionClass($className);
            $methods = $reflection->getMethods(ReflectionMethod::IS_PUBLIC);
            
            $testInstance = new $className();
            
            foreach ($methods as $method) {
                if (strpos($method->getName(), 'test') === 0) {
                    $totalTests++;
                    
                    try {
                        // 运行setUp
                        if (method_exists($testInstance, 'setUp')) {
                            $testInstance->setUp();
                        }
                        
                        // 运行测试方法
                        $method->invoke($testInstance);
                        
                        // 运行tearDown
                        if (method_exists($testInstance, 'tearDown')) {
                            $testInstance->tearDown();
                        }
                        
                        $passedTests++;
                        echo "  ✓ {$method->getName()}\n";
                        
                    } catch (Exception $e) {
                        $failedTests++;
                        $errors[] = [
                            'class' => $className,
                            'method' => $method->getName(),
                            'error' => $e->getMessage()
                        ];
                        echo "  ✗ {$method->getName()}: {$e->getMessage()}\n";
                    }
                }
            }
        }
        
    } catch (Exception $e) {
        echo "  错误: 无法运行测试文件 {$testFile}: {$e->getMessage()}\n";
    }
    
    echo "\n";
}

// 输出测试结果摘要
echo "测试结果摘要:\n";
echo "总测试数: {$totalTests}\n";
echo "通过: {$passedTests}\n";
echo "失败: {$failedTests}\n";

if ($failedTests > 0) {
    echo "\n失败的测试详情:\n";
    foreach ($errors as $error) {
        echo "- {$error['class']}::{$error['method']}: {$error['error']}\n";
    }
}

$successRate = $totalTests > 0 ? round(($passedTests / $totalTests) * 100, 2) : 0;
echo "\n成功率: {$successRate}%\n";

if ($failedTests === 0) {
    echo "\n🎉 所有测试通过!\n";
    exit(0);
} else {
    echo "\n❌ 有测试失败，请检查上述错误信息\n";
    exit(1);
}