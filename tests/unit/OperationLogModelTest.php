<?php

use PHPUnit\Framework\TestCase;
use app\common\model\OperationLog;
use app\common\model\User;

/**
 * 操作日志模型测试
 * 需求: 6.3 - 系统操作日志记录功能
 */
class OperationLogModelTest extends TestCase
{
    protected $testUser;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // 清理测试数据
        OperationLog::where('1=1')->delete();
        User::where('1=1')->delete();
        
        // 创建测试用户
        $this->testUser = new User();
        $this->testUser->save([
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password_hash' => 'password123'
        ]);
    }
    
    protected function tearDown(): void
    {
        // 清理测试数据
        OperationLog::where('1=1')->delete();
        User::where('1=1')->delete();
        parent::tearDown();
    }
    
    /**
     * 测试操作日志创建
     */
    public function testLogCreation()
    {
        $logData = [
            'user_id' => $this->testUser->id,
            'action' => OperationLog::ACTION_LOGIN,
            'resource_type' => OperationLog::RESOURCE_SYSTEM,
            'resource_id' => null,
            'ip_address' => '192.168.1.100',
            'user_agent' => 'Mozilla/5.0 Test Browser',
            'details' => ['login_method' => 'password']
        ];
        
        $log = new OperationLog();
        $result = $log->save($logData);
        
        $this->assertTrue($result);
        $this->assertNotEmpty($log->id);
        $this->assertEquals($this->testUser->id, $log->user_id);
        $this->assertEquals(OperationLog::ACTION_LOGIN, $log->action);
        $this->assertEquals(OperationLog::RESOURCE_SYSTEM, $log->resource_type);
        $this->assertEquals('192.168.1.100', $log->ip_address);
        $this->assertIsArray($log->details);
    }
    
    /**
     * 测试操作类型文本获取器
     */
    public function testActionTextGetter()
    {
        $log = new OperationLog();
        $log->save([
            'user_id' => $this->testUser->id,
            'action' => OperationLog::ACTION_LOGIN,
            'resource_type' => OperationLog::RESOURCE_SYSTEM,
            'ip_address' => '127.0.0.1'
        ]);
        
        $this->assertEquals('登录', $log->action_text);
        
        $log->action = OperationLog::ACTION_CREATE;
        $log->save();
        $this->assertEquals('创建', $log->action_text);
        
        $log->action = OperationLog::ACTION_DELETE;
        $log->save();
        $this->assertEquals('删除', $log->action_text);
    }
    
    /**
     * 测试资源类型文本获取器
     */
    public function testResourceTypeTextGetter()
    {
        $log = new OperationLog();
        $log->save([
            'user_id' => $this->testUser->id,
            'action' => OperationLog::ACTION_VIEW,
            'resource_type' => OperationLog::RESOURCE_ENTRY,
            'ip_address' => '127.0.0.1'
        ]);
        
        $this->assertEquals('密码条目', $log->resource_type_text);
        
        $log->resource_type = OperationLog::RESOURCE_GROUP;
        $log->save();
        $this->assertEquals('分组', $log->resource_type_text);
        
        $log->resource_type = OperationLog::RESOURCE_USER;
        $log->save();
        $this->assertEquals('用户', $log->resource_type_text);
    }
    
    /**
     * 测试操作描述获取器
     */
    public function testDescriptionGetter()
    {
        $log = new OperationLog();
        $log->save([
            'user_id' => $this->testUser->id,
            'action' => OperationLog::ACTION_CREATE,
            'resource_type' => OperationLog::RESOURCE_ENTRY,
            'resource_id' => 123,
            'ip_address' => '127.0.0.1'
        ]);
        
        $description = $log->description;
        $this->assertStringContainsString('创建', $description);
        $this->assertStringContainsString('密码条目', $description);
        $this->assertStringContainsString('123', $description);
    }
    
    /**
     * 测试风险级别获取器
     */
    public function testRiskLevelGetter()
    {
        $log = new OperationLog();
        
        // 测试高风险操作
        $log->save([
            'user_id' => $this->testUser->id,
            'action' => OperationLog::ACTION_DELETE,
            'resource_type' => OperationLog::RESOURCE_ENTRY,
            'ip_address' => '127.0.0.1'
        ]);
        $this->assertEquals('high', $log->risk_level);
        $this->assertEquals('高风险', $log->risk_level_text);
        
        // 测试中风险操作
        $log->action = OperationLog::ACTION_CREATE;
        $log->save();
        $this->assertEquals('medium', $log->risk_level);
        $this->assertEquals('中风险', $log->risk_level_text);
        
        // 测试低风险操作
        $log->action = OperationLog::ACTION_VIEW;
        $log->save();
        $this->assertEquals('low', $log->risk_level);
        $this->assertEquals('低风险', $log->risk_level_text);
    }
    
    /**
     * 测试记录操作日志静态方法
     */
    public function testRecordMethod()
    {
        $result = OperationLog::record(
            $this->testUser->id,
            OperationLog::ACTION_LOGIN,
            OperationLog::RESOURCE_SYSTEM,
            null,
            ['login_method' => 'password'],
            '192.168.1.100',
            'Test User Agent'
        );
        
        $this->assertTrue($result);
        
        // 验证日志记录已创建
        $log = OperationLog::where('user_id', $this->testUser->id)
                          ->where('action', OperationLog::ACTION_LOGIN)
                          ->find();
        
        $this->assertNotNull($log);
        $this->assertEquals('192.168.1.100', $log->ip_address);
        $this->assertEquals('Test User Agent', $log->user_agent);
        $this->assertArrayHasKey('login_method', $log->details);
    }
    
    /**
     * 测试获取用户操作日志
     */
    public function testGetUserLogs()
    {
        // 创建多条日志记录
        $actions = [
            OperationLog::ACTION_LOGIN,
            OperationLog::ACTION_CREATE,
            OperationLog::ACTION_VIEW,
            OperationLog::ACTION_UPDATE
        ];
        
        foreach ($actions as $action) {
            OperationLog::record(
                $this->testUser->id,
                $action,
                OperationLog::RESOURCE_ENTRY,
                rand(1, 100)
            );
        }
        
        // 获取所有用户日志
        $logs = OperationLog::getUserLogs($this->testUser->id);
        $this->assertCount(4, $logs);
        
        // 获取特定操作的日志
        $loginLogs = OperationLog::getUserLogs(
            $this->testUser->id, 
            50, 
            OperationLog::ACTION_LOGIN
        );
        $this->assertCount(1, $loginLogs);
        $this->assertEquals(OperationLog::ACTION_LOGIN, $loginLogs[0]->action);
        
        // 获取特定资源类型的日志
        $entryLogs = OperationLog::getUserLogs(
            $this->testUser->id, 
            50, 
            null, 
            OperationLog::RESOURCE_ENTRY
        );
        $this->assertCount(4, $entryLogs);
    }
    
    /**
     * 测试获取系统操作日志
     */
    public function testGetSystemLogs()
    {
        // 创建另一个用户
        $otherUser = new User();
        $otherUser->save([
            'username' => 'otheruser',
            'email' => 'other@example.com',
            'password_hash' => 'password123'
        ]);
        
        // 创建多条日志记录
        OperationLog::record($this->testUser->id, OperationLog::ACTION_LOGIN, OperationLog::RESOURCE_SYSTEM);
        OperationLog::record($otherUser->id, OperationLog::ACTION_CREATE, OperationLog::RESOURCE_ENTRY);
        OperationLog::record($this->testUser->id, OperationLog::ACTION_DELETE, OperationLog::RESOURCE_GROUP);
        
        // 获取所有系统日志
        $logs = OperationLog::getSystemLogs();
        $this->assertCount(3, $logs);
        
        // 使用过滤条件
        $filteredLogs = OperationLog::getSystemLogs(100, [
            'action' => OperationLog::ACTION_LOGIN
        ]);
        $this->assertCount(1, $filteredLogs);
        
        $userLogs = OperationLog::getSystemLogs(100, [
            'user_id' => $this->testUser->id
        ]);
        $this->assertCount(2, $userLogs);
    }
    
    /**
     * 测试异常操作检测
     */
    public function testDetectAbnormalActivity()
    {
        // 正常情况下应该返回false
        $this->assertFalse(OperationLog::detectAbnormalActivity($this->testUser->id));
        
        // 创建大量操作记录
        for ($i = 0; $i < 25; $i++) {
            OperationLog::record(
                $this->testUser->id,
                OperationLog::ACTION_VIEW,
                OperationLog::RESOURCE_ENTRY,
                $i
            );
        }
        
        // 现在应该检测到异常活动
        $this->assertTrue(OperationLog::detectAbnormalActivity($this->testUser->id, 10, 20));
    }
    
    /**
     * 测试操作统计
     */
    public function testGetStatistics()
    {
        // 创建不同类型的操作记录
        OperationLog::record($this->testUser->id, OperationLog::ACTION_LOGIN, OperationLog::RESOURCE_SYSTEM);
        OperationLog::record($this->testUser->id, OperationLog::ACTION_LOGIN, OperationLog::RESOURCE_SYSTEM);
        OperationLog::record($this->testUser->id, OperationLog::ACTION_CREATE, OperationLog::RESOURCE_ENTRY);
        OperationLog::record($this->testUser->id, OperationLog::ACTION_VIEW, OperationLog::RESOURCE_GROUP);
        
        $stats = OperationLog::getStatistics();
        
        $this->assertArrayHasKey('action_stats', $stats);
        $this->assertArrayHasKey('resource_stats', $stats);
        $this->assertArrayHasKey('total_logs', $stats);
        
        $this->assertEquals(4, $stats['total_logs']);
        $this->assertIsArray($stats['action_stats']);
        $this->assertIsArray($stats['resource_stats']);
    }
    
    /**
     * 测试清理过期日志
     */
    public function testCleanupOldLogs()
    {
        // 创建一些日志记录
        for ($i = 0; $i < 5; $i++) {
            OperationLog::record(
                $this->testUser->id,
                OperationLog::ACTION_VIEW,
                OperationLog::RESOURCE_ENTRY,
                $i
            );
        }
        
        // 验证日志已创建
        $this->assertEquals(5, OperationLog::count());
        
        // 清理过期日志（设置为0天，应该删除所有日志）
        $deletedCount = OperationLog::cleanupOldLogs(0);
        
        $this->assertEquals(5, $deletedCount);
        $this->assertEquals(0, OperationLog::count());
    }
    
    /**
     * 测试字段验证规则
     */
    public function testValidationRules()
    {
        $log = new OperationLog();
        
        // 测试必填字段
        $result = $log->save([]);
        $this->assertFalse($result);
        
        // 测试无效的IP地址
        $result = $log->save([
            'user_id' => $this->testUser->id,
            'action' => OperationLog::ACTION_LOGIN,
            'resource_type' => OperationLog::RESOURCE_SYSTEM,
            'ip_address' => 'invalid-ip'
        ]);
        $this->assertFalse($result);
        
        // 测试有效数据
        $result = $log->save([
            'user_id' => $this->testUser->id,
            'action' => OperationLog::ACTION_LOGIN,
            'resource_type' => OperationLog::RESOURCE_SYSTEM,
            'ip_address' => '192.168.1.1'
        ]);
        $this->assertTrue($result);
    }
    
    /**
     * 测试只读字段
     */
    public function testReadonlyFields()
    {
        $log = new OperationLog();
        $log->save([
            'user_id' => $this->testUser->id,
            'action' => OperationLog::ACTION_LOGIN,
            'resource_type' => OperationLog::RESOURCE_SYSTEM,
            'ip_address' => '127.0.0.1'
        ]);
        
        $originalId = $log->id;
        $originalAction = $log->action;
        
        // 尝试修改只读字段
        $log->id = 999;
        $log->action = OperationLog::ACTION_DELETE;
        $log->save();
        
        // 只读字段不应该被修改
        $log->refresh();
        $this->assertEquals($originalId, $log->id);
        $this->assertEquals($originalAction, $log->action);
    }
}