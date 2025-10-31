<?php
// 最简单的注册测试

// 引入ThinkPHP
define('APP_PATH', __DIR__ . '/application/');
require __DIR__ . '/thinkphp/start.php';

try {
    echo "=== 简单注册测试 ===\n";
    
    // 直接使用数据库插入，不使用模型
    $db = \think\Db::connect();
    
    $testData = [
        'username' => 'simpletest' . time(),
        'email' => 'simpletest' . time() . '@example.com',
        'password_hash' => password_hash('password123', PASSWORD_DEFAULT),
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s'),
    ];
    
    echo "准备插入数据: " . json_encode($testData) . "\n";
    
    $result = $db->name('users')->insert($testData);
    
    if ($result) {
        $id = $db->getLastInsID();
        echo "插入成功，ID: " . $id . "\n";
        
        // 测试查询刚插入的记录
        $user = $db->name('users')->where('id', $id)->find();
        echo "查询结果: " . json_encode($user) . "\n";
        
    } else {
        echo "插入失败\n";
        echo "错误: " . $db->getError() . "\n";
    }
    
} catch (\Exception $e) {
    echo "异常: " . $e->getMessage() . "\n";
    echo "文件: " . $e->getFile() . "\n";
    echo "行号: " . $e->getLine() . "\n";
}