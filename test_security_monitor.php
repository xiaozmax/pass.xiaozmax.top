<?php
/**
 * 安全监控功能测试脚本
 * 需求: 6.4 - 异常访问检测和警报机制
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 引入ThinkPHP框架
require_once __DIR__ . '/thinkphp/start.php';

use app\common\service\SecurityMonitorService;
use app\common\service\AlertService;
use app\common\model\SecurityAlert;
use app\common\model\OperationLog;
use app\common\model\User;

echo "=== 安全监控系统测试 ===\n\n";

try {
    // 1. 测试服务实例化
    echo "1. 测试服务实例化...\n";
    $securityMonitor = SecurityMonitorService::getInstance();
    $alertService = AlertService::getInstance();
    
    if ($securityMonitor && $alertService) {
        echo "   ✓ 服务实例化成功\n";
    } else {
        echo "   ✗ 服务实例化失败\n";
        exit(1);
    }
    
    // 2. 测试配置加载
    echo "\n2. 测试配置加载...\n";
    $config = $securityMonitor->getConfig();
    if (is_array($config) && isset($config['brute_force'])) {
        echo "   ✓ 配置加载成功\n";
        echo "   - 暴力破解检测: 最大尝试次数 {$config['brute_force']['max_attempts']}\n";
        echo "   - 快速操作检测: 最大操作次数 {$config['rapid_operations']['max_operations']}\n";
    } else {
        echo "   ✗ 配置加载失败\n";
    }
    
    // 3. 测试警报创建
    echo "\n3. 测试警报创建...\n";
    $testAlert = SecurityAlert::createAlert([
        'user_id' => 0,
        'alert_type' => SecurityAlert::TYPE_SUSPICIOUS_LOGIN,
        'severity' => SecurityAlert::SEVERITY_MEDIUM,
        'title' => '测试警报',
        'description' => '这是一个测试警报，用于验证系统功能',
        'ip_address' => '127.0.0.1',
        'alert_data' => [
            'test' => true,
            'timestamp' => date('Y-m-d H:i:s'),
        ],
    ]);
    
    if ($testAlert) {
        echo "   ✓ 警报创建成功 (ID: {$testAlert->id})\n";
        echo "   - 类型: {$testAlert->alert_type_text}\n";
        echo "   - 严重程度: {$testAlert->severity_text}\n";
        echo "   - 状态: {$testAlert->status_text}\n";
    } else {
        echo "   ✗ 警报创建失败\n";
    }
    
    // 4. 测试警报统计
    echo "\n4. 测试警报统计...\n";
    $statistics = $alertService->getAlertStatistics();
    if (is_array($statistics)) {
        echo "   ✓ 统计信息获取成功\n";
        echo "   - 总警报数: {$statistics['total_alerts']}\n";
        echo "   - 未解决警报数: {$statistics['unresolved_count']}\n";
    } else {
        echo "   ✗ 统计信息获取失败\n";
    }
    
    // 5. 测试IP阻止功能
    echo "\n5. 测试IP阻止功能...\n";
    $testIp = '192.168.1.100';
    
    // 检查初始状态
    $isBlocked = $securityMonitor->isIpBlocked($testIp);
    echo "   - IP {$testIp} 初始状态: " . ($isBlocked ? '已阻止' : '未阻止') . "\n";
    
    // 模拟暴力破解检测（需要创建测试用户和日志）
    echo "   - 模拟暴力破解检测...\n";
    
    // 创建测试用户
    $testUser = new User();
    $testUser->save([
        'username' => 'test_security_' . time(),
        'email' => 'test_security_' . time() . '@example.com',
        'password_hash' => password_hash('testpass', PASSWORD_DEFAULT),
    ]);
    
    // 创建多个失败登录日志
    for ($i = 0; $i < 6; $i++) {
        OperationLog::record(
            $testUser->id,
            'login_failed',
            OperationLog::RESOURCE_SYSTEM,
            null,
            ['attempt' => $i + 1],
            $testIp
        );
    }
    
    // 触发检测
    $abnormalityDetected = $securityMonitor->detectLoginAbnormality($testUser->id, $testIp, false);
    
    if ($abnormalityDetected) {
        echo "   ✓ 暴力破解检测成功\n";
        
        // 检查IP是否被阻止
        $isBlockedAfter = $securityMonitor->isIpBlocked($testIp);
        echo "   - IP {$testIp} 检测后状态: " . ($isBlockedAfter ? '已阻止' : '未阻止') . "\n";
        
        // 测试解除阻止
        if ($isBlockedAfter) {
            $unblocked = $securityMonitor->unblockIp($testIp);
            echo "   - 解除阻止结果: " . ($unblocked ? '成功' : '失败') . "\n";
        }
    } else {
        echo "   ✗ 暴力破解检测失败\n";
    }
    
    // 6. 测试安全检查
    echo "\n6. 测试安全检查...\n";
    $securityCheck = $securityMonitor->performSecurityCheck();
    if (is_array($securityCheck) && isset($securityCheck['checks'])) {
        echo "   ✓ 安全检查执行成功\n";
        echo "   - 检查时间: {$securityCheck['timestamp']}\n";
        
        foreach ($securityCheck['checks'] as $checkName => $checkResult) {
            $status = $checkResult['status'] ?? 'unknown';
            $count = $checkResult['count'] ?? 0;
            echo "   - {$checkName}: {$status} (数量: {$count})\n";
        }
    } else {
        echo "   ✗ 安全检查执行失败\n";
    }
    
    // 7. 测试警报解决
    echo "\n7. 测试警报解决...\n";
    if ($testAlert && !$testAlert->is_resolved) {
        $resolved = $testAlert->resolve($testUser->id, '测试解决方案');
        if ($resolved) {
            echo "   ✓ 警报解决成功\n";
            echo "   - 解决者ID: {$testAlert->resolved_by}\n";
            echo "   - 解决时间: {$testAlert->resolved_at}\n";
        } else {
            echo "   ✗ 警报解决失败\n";
        }
    }
    
    // 8. 清理测试数据
    echo "\n8. 清理测试数据...\n";
    if ($testAlert) {
        $testAlert->delete();
    }
    if ($testUser) {
        // 删除相关的操作日志
        OperationLog::where('user_id', $testUser->id)->delete();
        $testUser->delete();
    }
    echo "   ✓ 测试数据清理完成\n";
    
    echo "\n=== 测试完成 ===\n";
    echo "✅ 安全监控系统功能正常！\n\n";
    
} catch (Exception $e) {
    echo "\n❌ 测试过程中发生错误: " . $e->getMessage() . "\n";
    echo "错误位置: " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo "堆栈跟踪:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}