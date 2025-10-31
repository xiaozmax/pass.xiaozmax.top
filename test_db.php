<?php
// 测试数据库连接和插入

// 引入ThinkPHP
define('APP_PATH', __DIR__ . '/application/');
require __DIR__ . '/thinkphp/start.php';

try {
    echo "=== 数据库连接测试 ===\n";
    
    // 测试数据库连接
    $db = \think\Db::connect();
    echo "数据库连接成功\n";
    
    // 查看表结构
    echo "\n=== 查看users表结构 ===\n";
    $fields = $db->query("DESCRIBE pm_users");
    foreach ($fields as $field) {
        echo $field['Field'] . " - " . $field['Type'] . " - " . $field['Null'] . " - " . $field['Key'] . "\n";
    }
    
    // 测试直接插入
    echo "\n=== 测试直接插入 ===\n";
    $testData = [
        'username' => 'testuser' . time(),
        'email' => 'test' . time() . '@example.com',
        'password_hash' => password_hash('password123', PASSWORD_DEFAULT),
    ];
    
    echo "准备插入数据: " . json_encode($testData) . "\n";
    
    $result = $db->name('users')->insert($testData);
    echo "直接插入结果: " . ($result ? '成功' : '失败') . "\n";
    
    if (!$result) {
        echo "数据库错误: " . $db->getError() . "\n";
        echo "最后执行的SQL: " . $db->getLastSql() . "\n";
    } else {
        echo "插入成功，ID: " . $db->getLastInsID() . "\n";
    }
    
    // 测试模型插入
    echo "\n=== 测试模型插入 ===\n";
    $user = new \app\common\model\User();
    $userData = [
        'username' => 'modeltest' . time(),
        'email' => 'modeltest' . time() . '@example.com',
        'password_hash' => 'password123',
    ];
    
    echo "准备通过模型插入数据: " . json_encode($userData) . "\n";
    
    $modelResult = $user->save($userData);
    echo "模型插入结果: " . ($modelResult ? '成功' : '失败') . "\n";
    
    if (!$modelResult) {
        echo "模型错误: " . ($user->getError() ?: '无错误信息') . "\n";
        echo "数据库错误: " . $db->getError() . "\n";
        echo "最后执行的SQL: " . $db->getLastSql() . "\n";
    } else {
        echo "模型插入成功，ID: " . $user->id . "\n";
    }
    
} catch (\Exception $e) {
    echo "异常: " . $e->getMessage() . "\n";
    echo "文件: " . $e->getFile() . "\n";
    echo "行号: " . $e->getLine() . "\n";
}