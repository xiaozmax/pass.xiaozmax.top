<?php
/**
 * 认证系统测试运行器
 * 需求: 1.1, 1.2, 1.3, 1.4 - 用户注册、登录和实名认证功能测试
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 引入ThinkPHP框架
require_once __DIR__ . '/../thinkphp/base.php';

// 引入测试引导文件
require_once __DIR__ . '/bootstrap.php';

// 引入PHPUnit
require_once __DIR__ . '/../vendor/autoload.php';

use PHPUnit\Framework\TestSuite;
use PHPUnit\TextUI\TestRunner;

/**
 * 认证系统测试套件
 */
class AuthTestSuite
{
    /**
     * 创建测试套件
     */
    public static function suite()
    {
        $suite = new TestSuite('认证系统测试套件');
        
        // 添加模型测试
        $suite->addTestFile(__DIR__ . '/unit/UserModelTest.php');
        
        // 添加控制器测试
        $suite->addTestFile(__DIR__ . '/unit/UserControllerTest.php');
        
        // 添加服务测试
        $suite->addTestFile(__DIR__ . '/unit/SessionServiceTest.php');
        $suite->addTestFile(__DIR__ . '/unit/TencentAuthServiceTest.php');
        
        // 添加中间件测试
        $suite->addTestFile(__DIR__ . '/unit/AuthMiddlewareTest.php');
        
        // 添加集成测试
        $suite->addTestFile(__DIR__ . '/integration/AuthenticationFlowTest.php');
        
        return $suite;
    }
    
    /**
     * 运行测试
     */
    public static function run()
    {
        echo "=== 认证系统测试开始 ===\n\n";
        
        $suite = self::suite();
        $runner = new TestRunner();
        
        try {
            $result = $runner->run($suite);
            
            echo "\n=== 测试结果统计 ===\n";
            echo "运行测试数: " . $result->count() . "\n";
            echo "成功测试数: " . ($result->count() - $result->errorCount() - $result->failureCount()) . "\n";
            echo "失败测试数: " . $result->failureCount() . "\n";
            echo "错误测试数: " . $result->errorCount() . "\n";
            echo "跳过测试数: " . $result->skippedCount() . "\n";
            
            if ($result->wasSuccessful()) {
                echo "\n✅ 所有测试通过！\n";
                return 0;
            } else {
                echo "\n❌ 测试失败！\n";
                return 1;
            }
            
        } catch (Exception $e) {
            echo "测试运行出错: " . $e->getMessage() . "\n";
            return 1;
        }
    }
}

// 如果直接运行此文件，则执行测试
if (basename(__FILE__) === basename($_SERVER['SCRIPT_NAME'])) {
    exit(AuthTestSuite::run());
}