<?php
/**
 * 配置检查脚本
 * 检查项目中可能存在的配置问题
 */

echo "=== 项目配置检查 ===\n\n";

// 1. 检查数据库配置
echo "1. 数据库配置检查:\n";
$dbConfigFile = 'application/database.php';
if (file_exists($dbConfigFile)) {
    $dbConfig = include $dbConfigFile;
    echo "   ✓ 数据库配置文件存在\n";
    echo "   - 数据库类型: {$dbConfig['type']}\n";
    echo "   - 主机: {$dbConfig['hostname']}\n";
    echo "   - 端口: {$dbConfig['hostport']}\n";
    echo "   - 数据库名: {$dbConfig['database']}\n";
    echo "   - 用户名: {$dbConfig['username']}\n";
    echo "   - 字符集: {$dbConfig['charset']}\n";
    echo "   - 表前缀: {$dbConfig['prefix']}\n";
} else {
    echo "   ✗ 数据库配置文件不存在\n";
}

// 2. 检查ThinkPHP配置
echo "\n2. ThinkPHP配置检查:\n";
$appConfigFile = 'application/config.php';
if (file_exists($appConfigFile)) {
    echo "   ✓ 应用配置文件存在\n";
    $appConfig = include $appConfigFile;
    echo "   - 调试模式: " . ($appConfig['app_debug'] ? '开启' : '关闭') . "\n";
    echo "   - 默认模块: {$appConfig['default_module']}\n";
    echo "   - 默认控制器: {$appConfig['default_controller']}\n";
} else {
    echo "   ✗ 应用配置文件不存在\n";
}

// 3. 检查加密配置
echo "\n3. 加密配置检查:\n";
$encryptionConfigFile = 'application/extra/encryption.php';
if (file_exists($encryptionConfigFile)) {
    echo "   ✓ 加密配置文件存在\n";
    $encryptionConfig = include $encryptionConfigFile;
    echo "   - 加密算法: {$encryptionConfig['cipher_method']}\n";
    echo "   - 密钥长度: {$encryptionConfig['key_length']}\n";
    echo "   - 是否启用: " . ($encryptionConfig['enabled'] ? '是' : '否') . "\n";
} else {
    echo "   ✗ 加密配置文件不存在\n";
}

// 4. 检查路由配置
echo "\n4. 路由配置检查:\n";
$routeConfigFile = 'application/route.php';
if (file_exists($routeConfigFile)) {
    echo "   ✓ 路由配置文件存在\n";
    $routeContent = file_get_contents($routeConfigFile);
    $routeCount = substr_count($routeContent, 'Route::');
    echo "   - 路由规则数量: {$routeCount}\n";
} else {
    echo "   ✗ 路由配置文件不存在\n";
}

// 5. 检查环境变量
echo "\n5. 环境变量检查:\n";
$envFile = '.env';
if (file_exists($envFile)) {
    echo "   ✓ 环境变量文件存在\n";
} else {
    echo "   ✗ 环境变量文件不存在（可选）\n";
}

// 6. 检查可能的配置冲突
echo "\n6. 配置冲突检查:\n";

// 检查是否有多个数据库配置
$possibleDbConfigs = [
    'config/database.php',
    'application/database.php',
    'database/config.php'
];

$foundConfigs = [];
foreach ($possibleDbConfigs as $config) {
    if (file_exists($config)) {
        $foundConfigs[] = $config;
    }
}

if (count($foundConfigs) > 1) {
    echo "   ⚠ 发现多个数据库配置文件:\n";
    foreach ($foundConfigs as $config) {
        echo "     - {$config}\n";
    }
    echo "   建议：确保只使用一个配置文件\n";
} else {
    echo "   ✓ 数据库配置文件唯一\n";
}

// 7. 测试数据库连接
echo "\n7. 数据库连接测试:\n";
try {
    if (file_exists($dbConfigFile)) {
        $config = include $dbConfigFile;
        $dsn = "mysql:host={$config['hostname']};port={$config['hostport']};dbname={$config['database']};charset={$config['charset']}";
        $pdo = new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        echo "   ✓ 数据库连接成功\n";
        
        // 检查表是否存在
        $tables = ['pm_users', 'pm_groups', 'pm_entries', 'pm_group_permissions', 'pm_operation_logs'];
        foreach ($tables as $table) {
            $stmt = $pdo->query("SHOW TABLES LIKE '{$table}'");
            if ($stmt->rowCount() > 0) {
                echo "   ✓ 表 {$table} 存在\n";
            } else {
                echo "   ✗ 表 {$table} 不存在\n";
            }
        }
        
    } else {
        echo "   ✗ 无法测试：数据库配置文件不存在\n";
    }
} catch (Exception $e) {
    echo "   ✗ 数据库连接失败: " . $e->getMessage() . "\n";
}

// 8. 检查文件权限
echo "\n8. 文件权限检查:\n";
$writableDirs = [
    'runtime',
    'public/uploads'
];

foreach ($writableDirs as $dir) {
    if (is_dir($dir)) {
        if (is_writable($dir)) {
            echo "   ✓ 目录 {$dir} 可写\n";
        } else {
            echo "   ✗ 目录 {$dir} 不可写\n";
        }
    } else {
        echo "   ⚠ 目录 {$dir} 不存在\n";
    }
}

echo "\n=== 配置检查完成 ===\n";