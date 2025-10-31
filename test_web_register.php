<?php
// 测试网页端注册

// 引入ThinkPHP
define('APP_PATH', __DIR__ . '/application/');
require __DIR__ . '/thinkphp/start.php';

// 模拟POST请求数据
$_POST = [
    'username' => 'webtest' . time(),
    'email' => 'webtest' . time() . '@example.com',
    'password' => 'password123',
    'confirm_password' => 'password123'
];

// 模拟REQUEST_METHOD
$_SERVER['REQUEST_METHOD'] = 'POST';

try {
    echo "=== 测试网页端注册 ===\n";
    echo "POST数据: " . json_encode($_POST) . "\n\n";
    
    // 创建控制器实例
    $controller = new \app\index\controller\User();
    
    // 创建Request实例
    $request = \think\Request::instance();
    
    // 调用doRegister方法
    $result = $controller->doRegister($request);
    
    echo "注册结果: \n";
    var_dump($result);
    
} catch (\Exception $e) {
    echo "异常: " . $e->getMessage() . "\n";
    echo "文件: " . $e->getFile() . "\n";
    echo "行号: " . $e->getLine() . "\n";
    echo "堆栈跟踪: \n" . $e->getTraceAsString() . "\n";
}