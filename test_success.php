<?php
// 测试success方法

// 引入ThinkPHP
define('APP_PATH', __DIR__ . '/application/');
require __DIR__ . '/thinkphp/start.php';

try {
    echo "=== 测试success方法 ===\n";
    
    // 创建控制器实例
    $controller = new \app\index\controller\User();
    
    // 测试success方法
    echo "调用success方法...\n";
    $result = $controller->success('测试成功消息', '/auth/login');
    
    echo "返回结果类型: " . gettype($result) . "\n";
    if (is_object($result)) {
        echo "结果类: " . get_class($result) . "\n";
        
        if (method_exists($result, 'getData')) {
            echo "数据: " . json_encode($result->getData()) . "\n";
        }
        
        if (method_exists($result, 'getCode')) {
            echo "状态码: " . $result->getCode() . "\n";
        }
        
        if (method_exists($result, 'getContent')) {
            echo "内容: " . $result->getContent() . "\n";
        }
    } else {
        echo "结果: " . var_export($result, true) . "\n";
    }
    
} catch (\Exception $e) {
    echo "异常: " . $e->getMessage() . "\n";
    echo "文件: " . $e->getFile() . "\n";
    echo "行号: " . $e->getLine() . "\n";
}