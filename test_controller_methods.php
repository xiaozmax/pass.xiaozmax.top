<?php
// 测试控制器方法

// 引入ThinkPHP
define('APP_PATH', __DIR__ . '/application/');
require __DIR__ . '/thinkphp/start.php';

try {
    echo "=== 测试控制器方法 ===\n";
    
    // 创建控制器实例
    $controller = new \app\index\controller\User();
    
    echo "控制器类: " . get_class($controller) . "\n";
    echo "父类: " . get_parent_class($controller) . "\n";
    
    // 检查可用方法
    $methods = get_class_methods($controller);
    echo "\n可用方法:\n";
    foreach ($methods as $method) {
        if (in_array($method, ['success', 'error', 'redirect'])) {
            echo "- $method (继承的跳转方法)\n";
        }
    }
    
    // 检查success方法是否存在
    if (method_exists($controller, 'success')) {
        echo "\nsuccess方法存在\n";
        
        // 尝试调用success方法
        echo "尝试调用success方法...\n";
        try {
            // 使用反射来调用protected方法
            $reflection = new ReflectionClass($controller);
            $method = $reflection->getMethod('success');
            
            if ($method->isPublic()) {
                echo "success方法是public的\n";
                $result = $controller->success('测试消息', '/test');
                echo "调用成功，返回类型: " . gettype($result) . "\n";
                if (is_object($result)) {
                    echo "返回对象类: " . get_class($result) . "\n";
                }
            } else {
                echo "success方法不是public的\n";
            }
            
        } catch (\Exception $e) {
            echo "调用success方法时出错: " . $e->getMessage() . "\n";
        }
        
    } else {
        echo "\nsuccess方法不存在！\n";
    }
    
    // 检查Controller基类
    echo "\n检查Controller基类:\n";
    $baseController = new \think\Controller();
    echo "基类: " . get_class($baseController) . "\n";
    
    if (method_exists($baseController, 'success')) {
        echo "基类有success方法\n";
    } else {
        echo "基类没有success方法\n";
    }
    
} catch (\Exception $e) {
    echo "异常: " . $e->getMessage() . "\n";
    echo "文件: " . $e->getFile() . "\n";
    echo "行号: " . $e->getLine() . "\n";
    echo "堆栈跟踪:\n" . $e->getTraceAsString() . "\n";
}