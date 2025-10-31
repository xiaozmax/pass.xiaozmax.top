<?php
/**
 * 数据库迁移脚本
 * 用于执行数据库表创建和结构更新
 */

// 设置错误报告级别，忽略弃用警告
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);

// 引入ThinkPHP框架
require_once __DIR__ . '/../thinkphp/base.php';

use think\Db;
use think\Config;

// 加载数据库配置
$config = include __DIR__ . '/../application/database.php';

try {
    // 连接数据库
    $db = Db::connect($config);
    
    echo "开始执行数据库迁移...\n";
    
    // 获取迁移文件列表
    $migrationDir = __DIR__ . '/migrations/';
    $migrationFiles = glob($migrationDir . '*.sql');
    sort($migrationFiles);
    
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
    
    $db->execute($createMigrationTable);
    echo "创建迁移记录表完成\n";
    
    // 执行每个迁移文件
    foreach ($migrationFiles as $file) {
        $migrationName = basename($file);

        // 检查是否已经执行过
        $executed = $db->table('pm_migrations')
                      ->where('migration', $migrationName)
                      ->find();
        
        if ($executed) {
            echo "跳过已执行的迁移: {$migrationName}\n";
            continue;
        }
        
        // 读取并执行SQL文件
        $sql = file_get_contents($file);
        
        if (empty($sql)) {
            echo "警告: 迁移文件 {$migrationName} 为空\n";
            continue;
        }
        
        try {
            $db->execute($sql);
            
            // 记录迁移执行
            $db->table('pm_migrations')->insert([
                'migration' => $migrationName
            ]);
            
            echo "执行迁移成功: {$migrationName}\n";
            
        } catch (Exception $e) {
            echo "执行迁移失败: {$migrationName}\n";
            echo "错误信息: " . $e->getMessage() . "\n";
            throw $e;
        }
    }
    
    echo "数据库迁移完成!\n";
    
} catch (Exception $e) {
    echo "迁移过程中发生错误: " . $e->getMessage();
}