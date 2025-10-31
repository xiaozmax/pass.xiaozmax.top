<?php
// 测试数据库配置
define('APP_PATH', __DIR__ . '/application/');
define('THINK_PATH', __DIR__ . '/thinkphp/');

// 手动加载配置
$database_config = include APP_PATH . 'database.php';
echo "数据库配置:\n";
print_r($database_config);

// 测试表名生成
echo "\n表前缀: " . $database_config['prefix'] . "\n";
echo "用户表完整名称应该是: " . $database_config['prefix'] . "users\n";

// 检查数据库连接
try {
    $pdo = new PDO(
        "mysql:host={$database_config['hostname']};dbname={$database_config['database']};charset={$database_config['charset']}", 
        $database_config['username'], 
        $database_config['password']
    );
    
    echo "\n数据库连接成功！\n";
    
    // 检查表是否存在
    $tables_to_check = ['pm_users', 'users'];
    foreach ($tables_to_check as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        $exists = $stmt->rowCount() > 0;
        echo "表 '$table' " . ($exists ? "存在" : "不存在") . "\n";
    }
    
    // 显示所有表
    echo "\n数据库中的所有表:\n";
    $stmt = $pdo->query("SHOW TABLES");
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
        echo "- " . $row[0] . "\n";
    }
    
} catch (PDOException $e) {
    echo "\n数据库连接失败: " . $e->getMessage() . "\n";
}