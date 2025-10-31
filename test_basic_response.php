<?php
// 测试基础响应方式

// 引入ThinkPHP
define('APP_PATH', __DIR__ . '/application/');
require __DIR__ . '/thinkphp/start.php';

try {
    echo "=== 测试基础响应方式 ===\n";
    
    // 测试1: 直接输出
    echo "测试1: 直接输出\n";
    echo "这是直接输出的内容\n";
    
    // 测试2: header重定向
    echo "\n测试2: header重定向 (注释掉，避免实际重定向)\n";
    echo "header('Location: /auth/login'); 会重定向到登录页面\n";
    
    // 测试3: JSON响应
    echo "\n测试3: JSON响应\n";
    $jsonResponse = json_encode([
        'code' => 1,
        'msg' => '注册成功！请使用您的账户登录。',
        'url' => '/auth/login'
    ]);
    echo "JSON响应: $jsonResponse\n";
    
    // 测试4: ThinkPHP的Response类
    echo "\n测试4: ThinkPHP Response类\n";
    $response = \think\Response::create('注册成功！', 'html');
    echo "Response对象创建成功: " . get_class($response) . "\n";
    
} catch (\Exception $e) {
    echo "异常: " . $e->getMessage() . "\n";
    echo "文件: " . $e->getFile() . "\n";
    echo "行号: " . $e->getLine() . "\n";
}