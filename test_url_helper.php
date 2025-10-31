<?php
// 测试URL生成函数

// 引入ThinkPHP
define('APP_PATH', __DIR__ . '/application/');
require __DIR__ . '/thinkphp/start.php';

try {
    echo "=== 测试URL生成函数 ===\n";
    
    // 测试不同的URL生成方式
    $methods = [
        "url('User/login')",
        "url('index/User/login')",
        "url('/auth/login')",
        "'/auth/login'",
        "\$this->request->domain() . '/auth/login'"
    ];
    
    foreach ($methods as $method) {
        echo "\n测试: $method\n";
        try {
            switch ($method) {
                case "url('User/login')":
                    $result = url('User/login');
                    break;
                case "url('index/User/login')":
                    $result = url('index/User/login');
                    break;
                case "url('/auth/login')":
                    $result = url('/auth/login');
                    break;
                case "'/auth/login'":
                    $result = '/auth/login';
                    break;
                case "\$this->request->domain() . '/auth/login'":
                    $request = \think\Request::instance();
                    $result = $request->domain() . '/auth/login';
                    break;
            }
            echo "结果: $result\n";
        } catch (\Exception $e) {
            echo "错误: " . $e->getMessage() . "\n";
        }
    }
    
} catch (\Exception $e) {
    echo "异常: " . $e->getMessage() . "\n";
    echo "文件: " . $e->getFile() . "\n";
    echo "行号: " . $e->getLine() . "\n";
}