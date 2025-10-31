<?php
/**
 * 简化版数据库迁移脚本
 * 直接使用PDO连接，避免框架兼容性问题
 */

// 设置错误报告级别
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);

// 数据库配置
$config = [
    'host' => '127.0.0.1',
    'port' => '3306',
    'dbname' => 'yzpass',
    'username' => 'yzpass',
    'password' => 'yzpass',
    'charset' => 'utf8mb4'
];

try {
    // 创建PDO连接
    $dsn = "mysql:host={$config['host']};port={$config['port']};dbname={$config['dbname']};charset={$config['charset']}";
    $pdo = new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$config['charset']}"
    ]);
    
    echo "开始执行数据库迁移...\n";
    
    // 创建迁移记录表
    $createMigrationTable = "
        CREATE TABLE IF NOT EXISTS `pm_migrations` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `migration` varchar(255) NOT NULL,
            `executed_at` timestamp DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `unique_migration` (`migration`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='迁移记录表';
    ";
    
    $pdo->exec($createMigrationTable);
    echo "创建迁移记录表完成\n";
    
    // 获取迁移文件列表
    $migrationDir = __DIR__ . '/migrations/';
    $migrationFiles = glob($migrationDir . '*.sql');
    sort($migrationFiles);
    
    // 执行每个迁移文件
    foreach ($migrationFiles as $file) {
        $migrationName = basename($file);
        
        // 检查是否已经执行过
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM pm_migrations WHERE migration = ?");
        $stmt->execute([$migrationName]);
        $executed = $stmt->fetchColumn();
        
        if ($executed > 0) {
            echo "跳过已执行的迁移: {$migrationName}\n";
            continue;
        }
        
        // 读取并执行SQL文件
        $sql = file_get_contents($file);
        
        if (empty(trim($sql))) {
            echo "警告: 迁移文件 {$migrationName} 为空\n";
            continue;
        }
        
        try {
            // 分割SQL语句（处理多个语句的情况）
            $statements = array_filter(array_map('trim', explode(';', $sql)));
            
            $pdo->beginTransaction();
            
            foreach ($statements as $statement) {
                if (!empty($statement)) {
                    $pdo->exec($statement);
                }
            }
            
            // 记录迁移执行
            $stmt = $pdo->prepare("INSERT INTO pm_migrations (migration) VALUES (?)");
            $stmt->execute([$migrationName]);
            
            $pdo->commit();
            
            echo "执行迁移成功: {$migrationName}\n";
            
        } catch (Exception $e) {
            $pdo->rollBack();
            echo "执行迁移失败: {$migrationName}\n";
            echo "错误信息: " . $e->getMessage() . "\n";
            throw $e;
        }
    }
    
    echo "数据库迁移完成!\n";
    
} catch (Exception $e) {
    echo "迁移过程中发生错误: " . $e->getMessage() . "\n";
    exit(1);
}