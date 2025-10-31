<?php
// 测试ThinkPHP模型
define('APP_PATH', __DIR__ . '/application/');
define('RUNTIME_PATH', __DIR__ . '/runtime/');

// 加载框架引导文件
require __DIR__ . '/thinkphp/base.php';

// 容器实例化
\think\Container::get('app', [APP_PATH])->run();

// 现在可以使用ThinkPHP的功能了
use app\common\model\User;
use think\Db;

try {
    echo "开始测试ThinkPHP模型...\n";
    
    // 测试数据库连接
    $result = Db::query('SELECT 1 as test');
    echo "数据库连接测试: " . ($result ? "成功" : "失败") . "\n";
    
    // 测试查询用户表
    $count = Db::name('pm_users')->count();
    echo "用户表记录数: $count\n";
    
    // 测试模型创建
    $user = new User();
    $userData = [
        'username' => 'thinktest_' . time(),
        'email' => 'thinktest_' . time() . '@example.com',
        'password_hash' => 'test123',
    ];
    
    echo "准备通过模型保存用户...\n";
    $result = $user->save($userData);
    
    if ($result) {
        echo "模型保存成功！用户ID: " . $user->id . "\n";
    } else {
        echo "模型保存失败！\n";
        $error = $user->getError();
        if ($error) {
            echo "错误信息: " . $error . "\n";
        }
        
        // 获取最后执行的SQL
        echo "最后执行的SQL: " . Db::getLastSql() . "\n";
    }
    
} catch (\Exception $e) {
    echo "异常: " . $e->getMessage() . "\n";
    echo "文件: " . $e->getFile() . "\n";
    echo "行号: " . $e->getLine() . "\n";
    echo "堆栈: " . $e->getTraceAsString() . "\n";
}