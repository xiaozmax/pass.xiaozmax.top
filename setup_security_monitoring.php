<?php
/**
 * 安全监控系统设置脚本
 * 需求: 6.4 - 异常访问检测和警报机制
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 引入ThinkPHP框架
require_once __DIR__ . '/thinkphp/start.php';

use think\Db;

echo "=== 安全监控系统设置 ===\n\n";

try {
    // 1. 检查数据库连接
    echo "1. 检查数据库连接...\n";
    $db = Db::connect();
    $tables = $db->query('SHOW TABLES');
    echo "   ✓ 数据库连接成功\n";
    
    // 2. 创建security_alerts表
    echo "\n2. 创建security_alerts表...\n";
    
    // 检查表是否已存在
    $tableExists = false;
    foreach ($tables as $table) {
        $tableName = array_values($table)[0];
        if ($tableName === 'security_alerts') {
            $tableExists = true;
            break;
        }
    }
    
    if ($tableExists) {
        echo "   - security_alerts表已存在，跳过创建\n";
    } else {
        // 读取并执行SQL文件
        $sqlFile = __DIR__ . '/database/migrations/20241031_create_security_alerts_table.sql';
        if (file_exists($sqlFile)) {
            $sql = file_get_contents($sqlFile);
            
            // 分割SQL语句
            $statements = array_filter(array_map('trim', explode(';', $sql)));
            
            foreach ($statements as $statement) {
                if (!empty($statement) && !preg_match('/^--/', $statement)) {
                    $db->execute($statement);
                }
            }
            
            echo "   ✓ security_alerts表创建成功\n";
        } else {
            echo "   ✗ SQL文件不存在: {$sqlFile}\n";
            exit(1);
        }
    }
    
    // 3. 验证表结构
    echo "\n3. 验证表结构...\n";
    $columns = $db->query('DESCRIBE security_alerts');
    $expectedColumns = [
        'id', 'user_id', 'alert_type', 'severity', 'title', 
        'description', 'ip_address', 'user_agent', 'alert_data',
        'is_resolved', 'resolved_by', 'resolved_at', 'created_at', 'updated_at'
    ];
    
    $actualColumns = array_column($columns, 'Field');
    $missingColumns = array_diff($expectedColumns, $actualColumns);
    
    if (empty($missingColumns)) {
        echo "   ✓ 表结构验证成功\n";
        echo "   - 字段数量: " . count($actualColumns) . "\n";
    } else {
        echo "   ✗ 表结构验证失败，缺少字段: " . implode(', ', $missingColumns) . "\n";
        exit(1);
    }
    
    // 4. 检查索引
    echo "\n4. 检查索引...\n";
    $indexes = $db->query('SHOW INDEX FROM security_alerts');
    $indexNames = array_unique(array_column($indexes, 'Key_name'));
    
    echo "   - 已创建的索引: " . implode(', ', $indexNames) . "\n";
    echo "   ✓ 索引检查完成\n";
    
    // 5. 测试基本功能
    echo "\n5. 测试基本功能...\n";
    
    // 插入测试记录
    $testData = [
        'user_id' => 0,
        'alert_type' => 'test_alert',
        'severity' => 1,
        'title' => '系统设置测试警报',
        'description' => '这是一个测试警报，用于验证系统设置是否正确',
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Setup Script',
        'alert_data' => json_encode(['test' => true, 'setup_time' => date('Y-m-d H:i:s')]),
        'is_resolved' => 0,
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s'),
    ];
    
    $insertId = $db->table('security_alerts')->insertGetId($testData);
    
    if ($insertId) {
        echo "   ✓ 测试记录插入成功 (ID: {$insertId})\n";
        
        // 查询测试记录
        $testRecord = $db->table('security_alerts')->where('id', $insertId)->find();
        if ($testRecord) {
            echo "   ✓ 测试记录查询成功\n";
            
            // 更新测试记录
            $updateResult = $db->table('security_alerts')
                              ->where('id', $insertId)
                              ->update([
                                  'is_resolved' => 1,
                                  'resolved_at' => date('Y-m-d H:i:s'),
                                  'updated_at' => date('Y-m-d H:i:s'),
                              ]);
            
            if ($updateResult) {
                echo "   ✓ 测试记录更新成功\n";
            } else {
                echo "   ✗ 测试记录更新失败\n";
            }
            
            // 删除测试记录
            $deleteResult = $db->table('security_alerts')->where('id', $insertId)->delete();
            if ($deleteResult) {
                echo "   ✓ 测试记录删除成功\n";
            } else {
                echo "   ✗ 测试记录删除失败\n";
            }
        } else {
            echo "   ✗ 测试记录查询失败\n";
        }
    } else {
        echo "   ✗ 测试记录插入失败\n";
        exit(1);
    }
    
    // 6. 检查配置文件
    echo "\n6. 检查配置文件...\n";
    
    $configFiles = [
        'application/extra/security_monitor.php',
        'application/extra/alert_service.php',
    ];
    
    foreach ($configFiles as $configFile) {
        if (file_exists($configFile)) {
            echo "   ✓ 配置文件存在: {$configFile}\n";
            
            // 验证配置文件格式
            $config = include $configFile;
            if (is_array($config)) {
                echo "     - 配置项数量: " . count($config) . "\n";
            } else {
                echo "     ✗ 配置文件格式错误\n";
            }
        } else {
            echo "   ✗ 配置文件不存在: {$configFile}\n";
        }
    }
    
    // 7. 检查服务类文件
    echo "\n7. 检查服务类文件...\n";
    
    $serviceFiles = [
        'application/common/service/SecurityMonitorService.php',
        'application/common/service/AlertService.php',
        'application/common/model/SecurityAlert.php',
        'application/http/middleware/SecurityMonitor.php',
        'application/index/controller/SecurityAlert.php',
    ];
    
    foreach ($serviceFiles as $serviceFile) {
        if (file_exists($serviceFile)) {
            echo "   ✓ 服务文件存在: {$serviceFile}\n";
        } else {
            echo "   ✗ 服务文件不存在: {$serviceFile}\n";
        }
    }
    
    echo "\n=== 设置完成 ===\n";
    echo "✅ 安全监控系统设置成功！\n\n";
    
    echo "下一步操作:\n";
    echo "1. 运行测试脚本: php test_security_monitor.php\n";
    echo "2. 在应用中启用SecurityMonitor中间件\n";
    echo "3. 访问 /security/alerts/dashboard 查看安全监控仪表板\n";
    echo "4. 根据需要调整配置文件中的参数\n\n";
    
} catch (Exception $e) {
    echo "\n❌ 设置过程中发生错误: " . $e->getMessage() . "\n";
    echo "错误位置: " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo "堆栈跟踪:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}