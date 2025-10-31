<?php
// 测试用户创建
require_once 'thinkphp/start.php';

use app\common\model\User;

try {
    echo "开始测试用户创建...\n";
    
    // 创建测试用户
    $user = new User();
    $userData = [
        'username' => 'testuser_' . time(),
        'email' => 'test_' . time() . '@example.com',
        'password_hash' => password_hash('password123', PASSWORD_DEFAULT),
    ];
    
    echo "准备保存用户数据: " . json_encode($userData) . "\n";
    
    $result = $user->save($userData);
    
    if ($result) {
        echo "用户创建成功！用户ID: " . $user->id . "\n";
    } else {
        echo "用户创建失败！\n";
        $error = $user->getError();
        if ($error) {
            echo "错误信息: " . $error . "\n";
        }
    }
    
} catch (\Exception $e) {
    echo "异常: " . $e->getMessage() . "\n";
    echo "文件: " . $e->getFile() . "\n";
    echo "行号: " . $e->getLine() . "\n";
}