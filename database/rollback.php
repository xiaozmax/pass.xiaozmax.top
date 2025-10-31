<?php
/**
 * 数据库回滚脚本
 * 用于删除所有创建的表
 */

// 引入ThinkPHP框架
require_once __DIR__ . '/../thinkphp/base.php';

use think\Db;
use think\Config;

// 加载数据库配置
$config = include __DIR__ . '/../application/database.php';

try {
    // 连接数据库
    $db = Db::connect($config);
    
    echo "开始执行数据库回滚...\n";
    
    // 按照依赖关系的逆序删除表
    $tables = [
        'pm_operation_logs',
        'pm_group_permissions', 
        'pm_entries',
        'pm_groups',
        'pm_users',
        'pm_migrations'
    ];
    
    foreach ($tables as $table) {
        try {
            $db->execute("DROP TABLE IF EXISTS `{$table}`");
            echo "删除表成功: {$table}\n";
        } catch (Exception $e) {
            echo "删除表失败: {$table}\n";
            echo "错误信息: " . $e->getMessage() . "\n";
        }
    }
    
    echo "数据库回滚完成!\n";
    
} catch (Exception $e) {
    echo "回滚过程中发生错误: " . $e->getMessage() . "\n";
    exit(1);
}