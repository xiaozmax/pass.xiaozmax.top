<?php
namespace app\common\service;

use app\common\model\OperationLog;
use think\Exception;

/**
 * 日志服务类
 * 需求: 6.3 - 系统操作日志记录功能
 */
class LogService
{
    /**
     * 单例实例
     * @var LogService
     */
    private static $instance = null;
    
    /**
     * 是否启用日志记录
     * @var bool
     */
    private $enabled = true;
    
    /**
     * 日志缓冲区
     * @var array
     */
    private $logBuffer = [];
    
    /**
     * 缓冲区大小限制
     * @var int
     */
    private $bufferLimit = 100;
    
    /**
     * 是否启用异步写入
     * @var bool
     */
    private $asyncWrite = false;
    
    /**
     * 构造函数
     */
    private function __construct()
    {
        $this->loadConfig();
    }
    
    /**
     * 获取单例实例
     * @return LogService
     */
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * 记录用户操作日志
     * @param int $userId 用户ID
     * @param string $action 操作类型
     * @param string $resourceType 资源类型
     * @param int $resourceId 资源ID（可选）
     * @param array $details 详细信息（可选）
     * @param string $ipAddress IP地址（可选）
     * @param string $userAgent 用户代理（可选）
     * @return bool
     */
    public function log($userId, $action, $resourceType, $resourceId = null, $details = [], $ipAddress = null, $userAgent = null)
    {
        if (!$this->enabled) {
            return true;
        }
        
        try {
            // 获取请求信息
            if ($ipAddress === null) {
                $ipAddress = $this->getClientIp();
            }
            
            if ($userAgent === null) {
                $userAgent = $this->getUserAgent();
            }
            
            $logData = [
                'user_id' => $userId,
                'action' => $action,
                'resource_type' => $resourceType,
                'resource_id' => $resourceId,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'details' => $details,
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            // 如果启用异步写入，添加到缓冲区
            if ($this->asyncWrite) {
                return $this->addToBuffer($logData);
            }
            
            // 直接写入数据库
            return OperationLog::record(
                $userId,
                $action,
                $resourceType,
                $resourceId,
                $details,
                $ipAddress,
                $userAgent
            );
            
        } catch (Exception $e) {
            // 日志记录失败不应该影响主要功能
            error_log('LogService error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * 记录用户登录日志
     * @param int $userId 用户ID
     * @param bool $success 是否成功
     * @param array $details 详细信息
     * @return bool
     */
    public function logLogin($userId, $success = true, $details = [])
    {
        $action = $success ? OperationLog::ACTION_LOGIN : 'login_failed';
        $details = array_merge([
            'success' => $success,
            'timestamp' => time()
        ], $details);
        
        $result = $this->log($userId, $action, OperationLog::RESOURCE_SYSTEM, null, $details);
        
        // 触发安全监控检测
        if ($result) {
            $this->triggerSecurityMonitoring($userId, $action, OperationLog::RESOURCE_SYSTEM, null);
        }
        
        return $result;
    }
    
    /**
     * 记录用户登出日志
     * @param int $userId 用户ID
     * @param array $details 详细信息
     * @return bool
     */
    public function logLogout($userId, $details = [])
    {
        $details = array_merge([
            'timestamp' => time()
        ], $details);
        
        return $this->log($userId, OperationLog::ACTION_LOGOUT, OperationLog::RESOURCE_SYSTEM, null, $details);
    }
    
    /**
     * 记录用户注册日志
     * @param int $userId 用户ID
     * @param array $details 详细信息
     * @return bool
     */
    public function logRegister($userId, $details = [])
    {
        $details = array_merge([
            'timestamp' => time()
        ], $details);
        
        return $this->log($userId, OperationLog::ACTION_REGISTER, OperationLog::RESOURCE_USER, $userId, $details);
    }
    
    /**
     * 记录密码条目操作日志
     * @param int $userId 用户ID
     * @param string $action 操作类型
     * @param int $entryId 条目ID
     * @param array $details 详细信息
     * @return bool
     */
    public function logEntryAction($userId, $action, $entryId, $details = [])
    {
        $details = array_merge([
            'entry_id' => $entryId,
            'timestamp' => time()
        ], $details);
        
        return $this->log($userId, $action, OperationLog::RESOURCE_ENTRY, $entryId, $details);
    }
    
    /**
     * 记录分组操作日志
     * @param int $userId 用户ID
     * @param string $action 操作类型
     * @param int $groupId 分组ID
     * @param array $details 详细信息
     * @return bool
     */
    public function logGroupAction($userId, $action, $groupId, $details = [])
    {
        $details = array_merge([
            'group_id' => $groupId,
            'timestamp' => time()
        ], $details);
        
        return $this->log($userId, $action, OperationLog::RESOURCE_GROUP, $groupId, $details);
    }
    
    /**
     * 记录权限操作日志
     * @param int $userId 用户ID
     * @param string $action 操作类型
     * @param int $groupId 分组ID
     * @param int $targetUserId 目标用户ID
     * @param string $permissionLevel 权限级别
     * @param array $details 详细信息
     * @return bool
     */
    public function logPermissionAction($userId, $action, $groupId, $targetUserId, $permissionLevel, $details = [])
    {
        $details = array_merge([
            'group_id' => $groupId,
            'target_user_id' => $targetUserId,
            'permission_level' => $permissionLevel,
            'timestamp' => time()
        ], $details);
        
        return $this->log($userId, $action, OperationLog::RESOURCE_PERMISSION, $groupId, $details);
    }
    
    /**
     * 记录密码加密/解密日志
     * @param int $userId 用户ID
     * @param string $action 操作类型（encrypt_password/decrypt_password）
     * @param int $entryId 条目ID
     * @param array $details 详细信息
     * @return bool
     */
    public function logPasswordAction($userId, $action, $entryId, $details = [])
    {
        $details = array_merge([
            'entry_id' => $entryId,
            'timestamp' => time(),
            'security_level' => 'high'
        ], $details);
        
        return $this->log($userId, $action, OperationLog::RESOURCE_ENTRY, $entryId, $details);
    }
    
    /**
     * 记录实名认证日志
     * @param int $userId 用户ID
     * @param string $action 操作类型
     * @param bool $success 是否成功
     * @param array $details 详细信息
     * @return bool
     */
    public function logAuthAction($userId, $action, $success, $details = [])
    {
        $details = array_merge([
            'success' => $success,
            'timestamp' => time(),
            'security_level' => 'high'
        ], $details);
        
        return $this->log($userId, $action, OperationLog::RESOURCE_USER, $userId, $details);
    }
    
    /**
     * 批量记录日志
     * @param array $logs 日志数组
     * @return bool
     */
    public function batchLog($logs)
    {
        if (!$this->enabled || empty($logs)) {
            return true;
        }
        
        try {
            $success = true;
            foreach ($logs as $logData) {
                $result = $this->log(
                    $logData['user_id'],
                    $logData['action'],
                    $logData['resource_type'],
                    $logData['resource_id'] ?? null,
                    $logData['details'] ?? [],
                    $logData['ip_address'] ?? null,
                    $logData['user_agent'] ?? null
                );
                
                if (!$result) {
                    $success = false;
                }
            }
            
            return $success;
            
        } catch (Exception $e) {
            error_log('BatchLog error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * 添加日志到缓冲区
     * @param array $logData 日志数据
     * @return bool
     */
    private function addToBuffer($logData)
    {
        $this->logBuffer[] = $logData;
        
        // 如果缓冲区满了，写入数据库
        if (count($this->logBuffer) >= $this->bufferLimit) {
            return $this->flushBuffer();
        }
        
        return true;
    }
    
    /**
     * 刷新缓冲区到数据库
     * @return bool
     */
    public function flushBuffer()
    {
        if (empty($this->logBuffer)) {
            return true;
        }
        
        try {
            $success = true;
            foreach ($this->logBuffer as $logData) {
                $result = OperationLog::record(
                    $logData['user_id'],
                    $logData['action'],
                    $logData['resource_type'],
                    $logData['resource_id'],
                    $logData['details'],
                    $logData['ip_address'],
                    $logData['user_agent']
                );
                
                if (!$result) {
                    $success = false;
                }
            }
            
            // 清空缓冲区
            $this->logBuffer = [];
            
            return $success;
            
        } catch (Exception $e) {
            error_log('FlushBuffer error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * 获取客户端IP地址
     * @return string
     */
    private function getClientIp()
    {
        try {
            if (function_exists('request')) {
                return request()->ip();
            }
            
            // 手动获取IP地址
            $ipKeys = ['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];
            
            foreach ($ipKeys as $key) {
                if (!empty($_SERVER[$key])) {
                    $ips = explode(',', $_SERVER[$key]);
                    $ip = trim($ips[0]);
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                        return $ip;
                    }
                }
            }
            
            return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            
        } catch (Exception $e) {
            return '127.0.0.1';
        }
    }
    
    /**
     * 获取用户代理
     * @return string
     */
    private function getUserAgent()
    {
        try {
            if (function_exists('request')) {
                return request()->header('User-Agent', '');
            }
            
            return $_SERVER['HTTP_USER_AGENT'] ?? '';
            
        } catch (Exception $e) {
            return '';
        }
    }
    
    /**
     * 加载配置
     */
    private function loadConfig()
    {
        try {
            // 尝试从配置文件加载
            if (function_exists('config')) {
                $this->enabled = config('log.operation_log_enabled', true);
                $this->bufferLimit = config('log.buffer_limit', 100);
                $this->asyncWrite = config('log.async_write', false);
            }
        } catch (Exception $e) {
            // 使用默认配置
            $this->enabled = true;
            $this->bufferLimit = 100;
            $this->asyncWrite = false;
        }
    }
    
    /**
     * 启用日志记录
     */
    public function enable()
    {
        $this->enabled = true;
    }
    
    /**
     * 禁用日志记录
     */
    public function disable()
    {
        $this->enabled = false;
    }
    
    /**
     * 检查日志记录是否启用
     * @return bool
     */
    public function isEnabled()
    {
        return $this->enabled;
    }
    
    /**
     * 设置缓冲区大小
     * @param int $limit 缓冲区大小
     */
    public function setBufferLimit($limit)
    {
        $this->bufferLimit = max(1, intval($limit));
    }
    
    /**
     * 启用异步写入
     */
    public function enableAsyncWrite()
    {
        $this->asyncWrite = true;
    }
    
    /**
     * 禁用异步写入
     */
    public function disableAsyncWrite()
    {
        $this->asyncWrite = false;
    }
    
    /**
     * 获取日志统计信息
     * @param array $filters 过滤条件
     * @return array
     */
    public function getStatistics($filters = [])
    {
        try {
            return OperationLog::getStatistics($filters);
        } catch (Exception $e) {
            return [
                'action_stats' => [],
                'resource_stats' => [],
                'total_logs' => 0,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * 清理过期日志
     * @param int $days 保留天数
     * @return int 删除的记录数
     */
    public function cleanupOldLogs($days = 90)
    {
        try {
            return OperationLog::cleanupOldLogs($days);
        } catch (Exception $e) {
            error_log('CleanupOldLogs error: ' . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * 触发安全监控检测
     * @param int $userId 用户ID
     * @param string $action 操作类型
     * @param string $resourceType 资源类型
     * @param int $resourceId 资源ID
     */
    private function triggerSecurityMonitoring($userId, $action, $resourceType, $resourceId = null)
    {
        try {
            // 只在特定操作时触发安全监控
            $monitoredActions = [
                OperationLog::ACTION_LOGIN,
                'login_failed',
                OperationLog::ACTION_GRANT_PERMISSION,
                OperationLog::ACTION_DECRYPT_PASSWORD,
                OperationLog::ACTION_DELETE,
            ];
            
            if (in_array($action, $monitoredActions)) {
                $securityMonitor = \app\common\service\SecurityMonitorService::getInstance();
                
                if ($action === OperationLog::ACTION_LOGIN || $action === 'login_failed') {
                    // 登录相关的检测在User控制器中处理
                    return;
                }
                
                // 其他操作的异常检测
                $securityMonitor->detectOperationAbnormality($userId, $action, $resourceType, $resourceId);
            }
            
        } catch (Exception $e) {
            // 安全监控失败不应该影响主要功能
            error_log('Security monitoring trigger error: ' . $e->getMessage());
        }
    }
    
    /**
     * 析构函数 - 确保缓冲区被刷新
     */
    public function __destruct()
    {
        if (!empty($this->logBuffer)) {
            $this->flushBuffer();
        }
    }
}