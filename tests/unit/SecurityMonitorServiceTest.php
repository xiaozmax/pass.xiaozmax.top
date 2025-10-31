<?php

use PHPUnit\Framework\TestCase;
use app\common\service\SecurityMonitorService;
use app\common\model\SecurityAlert;
use app\common\model\OperationLog;
use app\common\model\User;

/**
 * 安全监控服务测试
 * 需求: 6.4 - 异常访问检测和警报机制
 */
class SecurityMonitorServiceTest extends TestCase
{
    protected $testUser;
    protected $securityMonitor;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // 清理测试数据
        SecurityAlert::where('1=1')->delete();
        OperationLog::where('1=1')->delete();
        User::where('1=1')->delete();
        
        // 创建测试用户
        $this->testUser = new User();
        $this->testUser->save([
            'username' => 'testuser_security',
            'email' => 'security@test.com',
            'password_hash' => password_hash('testpass123', PASSWORD_DEFAULT),
        ]);
        
        // 获取安全监控服务实例
        $this->securityMonitor = SecurityMonitorService::getInstance();
    }
    
    protected function tearDown(): void
    {
        // 清理测试数据
        SecurityAlert::where('1=1')->delete();
        OperationLog::where('1=1')->delete();
        User::where('1=1')->delete();
        parent::tearDown();
    }
    
    /**
     * 测试暴力破解检测
     */
    public function testBruteForceDetection()
    {
        $userId = $this->testUser->id;
        $ipAddress = '192.168.1.100';
        
        // 模拟多次失败登录
        for ($i = 0; $i < 6; $i++) {
            OperationLog::record(
                $userId,
                'login_failed',
                OperationLog::RESOURCE_SYSTEM,
                null,
                ['attempt' => $i + 1],
                $ipAddress
            );
        }
        
        // 检测登录异常
        $result = $this->securityMonitor->detectLoginAbnormality($userId, $ipAddress, false);
        
        $this->assertTrue($result);
        
        // 验证是否创建了警报
        $alert = SecurityAlert::where('user_id', $userId)
                             ->where('alert_type', SecurityAlert::TYPE_BRUTE_FORCE)
                             ->where('ip_address', $ipAddress)
                             ->find();
        
        $this->assertNotNull($alert);
        $this->assertEquals(SecurityAlert::SEVERITY_HIGH, $alert->severity);
    }
    
    /**
     * 测试快速操作检测
     */
    public function testRapidOperationsDetection()
    {
        $userId = $this->testUser->id;
        
        // 模拟快速操作
        for ($i = 0; $i < 25; $i++) {
            OperationLog::record(
                $userId,
                OperationLog::ACTION_VIEW,
                OperationLog::RESOURCE_ENTRY,
                $i + 1
            );
        }
        
        // 检测操作异常
        $result = $this->securityMonitor->detectOperationAbnormality(
            $userId,
            OperationLog::ACTION_VIEW,
            OperationLog::RESOURCE_ENTRY
        );
        
        $this->assertTrue($result);
        
        // 验证是否创建了警报
        $alert = SecurityAlert::where('user_id', $userId)
                             ->where('alert_type', SecurityAlert::TYPE_RAPID_OPERATIONS)
                             ->find();
        
        $this->assertNotNull($alert);
        $this->assertEquals(SecurityAlert::SEVERITY_MEDIUM, $alert->severity);
    }
    
    /**
     * 测试权限滥用检测
     */
    public function testPermissionAbuseDetection()
    {
        $userId = $this->testUser->id;
        
        // 模拟大量权限授予操作
        for ($i = 0; $i < 12; $i++) {
            OperationLog::record(
                $userId,
                OperationLog::ACTION_GRANT_PERMISSION,
                OperationLog::RESOURCE_PERMISSION,
                $i + 1
            );
        }
        
        // 检测权限滥用
        $result = $this->securityMonitor->detectOperationAbnormality(
            $userId,
            OperationLog::ACTION_GRANT_PERMISSION,
            OperationLog::RESOURCE_PERMISSION
        );
        
        $this->assertTrue($result);
        
        // 验证是否创建了警报
        $alert = SecurityAlert::where('user_id', $userId)
                             ->where('alert_type', SecurityAlert::TYPE_PERMISSION_ABUSE)
                             ->find();
        
        $this->assertNotNull($alert);
        $this->assertEquals(SecurityAlert::SEVERITY_HIGH, $alert->severity);
    }
    
    /**
     * 测试数据泄露尝试检测
     */
    public function testDataBreachAttemptDetection()
    {
        $userId = $this->testUser->id;
        
        // 模拟大量密码解密操作
        for ($i = 0; $i < 55; $i++) {
            OperationLog::record(
                $userId,
                OperationLog::ACTION_DECRYPT_PASSWORD,
                OperationLog::RESOURCE_ENTRY,
                $i + 1
            );
        }
        
        // 检测数据泄露尝试
        $result = $this->securityMonitor->detectOperationAbnormality(
            $userId,
            OperationLog::ACTION_DECRYPT_PASSWORD,
            OperationLog::RESOURCE_ENTRY
        );
        
        $this->assertTrue($result);
        
        // 验证是否创建了警报
        $alert = SecurityAlert::where('user_id', $userId)
                             ->where('alert_type', SecurityAlert::TYPE_DATA_BREACH_ATTEMPT)
                             ->find();
        
        $this->assertNotNull($alert);
        $this->assertEquals(SecurityAlert::SEVERITY_CRITICAL, $alert->severity);
    }
    
    /**
     * 测试IP阻止功能
     */
    public function testIpBlocking()
    {
        $ipAddress = '192.168.1.200';
        
        // 检查IP初始状态
        $this->assertFalse($this->securityMonitor->isIpBlocked($ipAddress));
        
        // 模拟暴力破解触发IP阻止
        $userId = $this->testUser->id;
        for ($i = 0; $i < 6; $i++) {
            OperationLog::record(
                $userId,
                'login_failed',
                OperationLog::RESOURCE_SYSTEM,
                null,
                ['attempt' => $i + 1],
                $ipAddress
            );
        }
        
        // 触发检测
        $this->securityMonitor->detectLoginAbnormality($userId, $ipAddress, false);
        
        // 验证IP是否被阻止
        $this->assertTrue($this->securityMonitor->isIpBlocked($ipAddress));
        
        // 测试解除阻止
        $this->assertTrue($this->securityMonitor->unblockIp($ipAddress));
        $this->assertFalse($this->securityMonitor->isIpBlocked($ipAddress));
    }
    
    /**
     * 测试安全检查功能
     */
    public function testSecurityCheck()
    {
        // 创建一些测试数据
        OperationLog::record(
            $this->testUser->id,
            OperationLog::ACTION_DELETE,
            OperationLog::RESOURCE_ENTRY,
            1
        );
        
        SecurityAlert::createAlert([
            'user_id' => $this->testUser->id,
            'alert_type' => SecurityAlert::TYPE_SUSPICIOUS_LOGIN,
            'severity' => SecurityAlert::SEVERITY_MEDIUM,
            'title' => '测试警报',
            'description' => '这是一个测试警报',
            'ip_address' => '127.0.0.1',
        ]);
        
        // 执行安全检查
        $results = $this->securityMonitor->performSecurityCheck();
        
        $this->assertIsArray($results);
        $this->assertArrayHasKey('timestamp', $results);
        $this->assertArrayHasKey('checks', $results);
        $this->assertArrayHasKey('high_risk_operations', $results['checks']);
        $this->assertArrayHasKey('unresolved_alerts', $results['checks']);
        $this->assertArrayHasKey('suspicious_ip_activity', $results['checks']);
    }
    
    /**
     * 测试配置管理
     */
    public function testConfigurationManagement()
    {
        // 测试获取配置
        $config = $this->securityMonitor->getConfig();
        $this->assertIsArray($config);
        $this->assertArrayHasKey('brute_force', $config);
        
        // 测试更新配置
        $newConfig = [
            'brute_force' => [
                'max_attempts' => 3,
                'time_window' => 10,
            ],
        ];
        
        $this->securityMonitor->updateConfig($newConfig);
        $updatedConfig = $this->securityMonitor->getConfig();
        
        $this->assertEquals(3, $updatedConfig['brute_force']['max_attempts']);
        $this->assertEquals(10, $updatedConfig['brute_force']['time_window']);
    }
    
    /**
     * 测试启用/禁用功能
     */
    public function testEnableDisable()
    {
        // 测试初始状态
        $this->assertTrue($this->securityMonitor->isEnabled());
        
        // 测试禁用
        $this->securityMonitor->disable();
        $this->assertFalse($this->securityMonitor->isEnabled());
        
        // 禁用状态下不应该检测异常
        $result = $this->securityMonitor->detectLoginAbnormality(
            $this->testUser->id,
            '127.0.0.1',
            false
        );
        $this->assertFalse($result);
        
        // 测试启用
        $this->securityMonitor->enable();
        $this->assertTrue($this->securityMonitor->isEnabled());
    }
}