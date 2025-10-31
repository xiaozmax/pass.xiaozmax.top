<?php
namespace app\common\service;

use app\common\model\OperationLog;
use app\common\model\SecurityAlert;
use app\common\model\User;
use think\Exception;
use think\Cache;

/**
 * 安全监控服务类
 * 需求: 6.4 - 异常访问检测和警报机制
 */
class SecurityMonitorService
{
    /**
     * 单例实例
     * @var SecurityMonitorService
     */
    private static $instance = null;
    
    /**
     * 是否启用监控
     * @var bool
     */
    private $enabled = true;
    
    /**
     * 监控配置
     * @var array
     */
    private $config = [
        // 暴力破解检测
        'brute_force' => [
            'max_attempts' => 5,
            'time_window' => 15, // 分钟
            'block_duration' => 60, // 分钟
        ],
        // 快速操作检测
        'rapid_operations' => [
            'max_operations' => 20,
            'time_window' => 5, // 分钟
        ],
        // 异常IP检测
        'unusual_ip' => [
            'track_user_ips' => true,
            'max_new_ips_per_day' => 3,
        ],
        // 权限滥用检测
        'permission_abuse' => [
            'max_permission_grants' => 10,
            'time_window' => 60, // 分钟
        ],
        // 数据泄露尝试检测
        'data_breach' => [
            'max_decrypt_operations' => 50,
            'time_window' => 30, // 分钟
        ],
    ];
    
    /**
     * 构造函数
     */
    private function __construct()
    {
        $this->loadConfig();
    }
    
    /**
     * 获取单例实例
     * @return SecurityMonitorService
     */
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * 检测登录异常
     * @param int $userId 用户ID
     * @param string $ipAddress IP地址
     * @param bool $loginSuccess 登录是否成功
     * @return bool 是否检测到异常
     */
    public function detectLoginAbnormality($userId, $ipAddress, $loginSuccess = true)
    {
        if (!$this->enabled) {
            return false;
        }
        
        try {
            $abnormalityDetected = false;
            
            // 检测暴力破解攻击
            if (!$loginSuccess) {
                $abnormalityDetected = $this->detectBruteForceAttack($userId, $ipAddress) || $abnormalityDetected;
            }
            
            // 检测可疑登录（异常IP）
            if ($loginSuccess) {
                $abnormalityDetected = $this->detectSuspiciousLogin($userId, $ipAddress) || $abnormalityDetected;
            }
            
            return $abnormalityDetected;
            
        } catch (Exception $e) {
            error_log('SecurityMonitor detectLoginAbnormality error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * 检测操作异常
     * @param int $userId 用户ID
     * @param string $action 操作类型
     * @param string $resourceType 资源类型
     * @param int $resourceId 资源ID
     * @return bool 是否检测到异常
     */
    public function detectOperationAbnormality($userId, $action, $resourceType, $resourceId = null)
    {
        if (!$this->enabled) {
            return false;
        }
        
        try {
            $abnormalityDetected = false;
            
            // 检测快速操作异常
            $abnormalityDetected = $this->detectRapidOperations($userId) || $abnormalityDetected;
            
            // 检测权限滥用
            if ($action === OperationLog::ACTION_GRANT_PERMISSION) {
                $abnormalityDetected = $this->detectPermissionAbuse($userId) || $abnormalityDetected;
            }
            
            // 检测数据泄露尝试
            if ($action === OperationLog::ACTION_DECRYPT_PASSWORD) {
                $abnormalityDetected = $this->detectDataBreachAttempt($userId) || $abnormalityDetected;
            }
            
            return $abnormalityDetected;
            
        } catch (Exception $e) {
            error_log('SecurityMonitor detectOperationAbnormality error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * 检测暴力破解攻击
     * @param int $userId 用户ID
     * @param string $ipAddress IP地址
     * @return bool
     */
    private function detectBruteForceAttack($userId, $ipAddress)
    {
        $config = $this->config['brute_force'];
        $timeWindow = $config['time_window'];
        $maxAttempts = $config['max_attempts'];
        
        // 检查时间窗口内的失败登录次数
        $startTime = date('Y-m-d H:i:s', time() - $timeWindow * 60);
        
        $failedAttempts = OperationLog::where('user_id', $userId)
                                    ->where('action', 'login_failed')
                                    ->where('ip_address', $ipAddress)
                                    ->where('created_at', '>=', $startTime)
                                    ->count();
        
        if ($failedAttempts >= $maxAttempts) {
            // 检查是否已经存在相同的警报
            if (!SecurityAlert::hasDuplicateAlert(
                SecurityAlert::TYPE_BRUTE_FORCE,
                $userId,
                $ipAddress,
                $timeWindow
            )) {
                // 创建暴力破解警报
                SecurityAlert::createAlert([
                    'user_id' => $userId,
                    'alert_type' => SecurityAlert::TYPE_BRUTE_FORCE,
                    'severity' => SecurityAlert::SEVERITY_HIGH,
                    'title' => '检测到暴力破解攻击',
                    'description' => "用户ID {$userId} 在 {$timeWindow} 分钟内从IP {$ipAddress} 进行了 {$failedAttempts} 次失败登录尝试",
                    'ip_address' => $ipAddress,
                    'alert_data' => [
                        'failed_attempts' => $failedAttempts,
                        'time_window' => $timeWindow,
                        'detection_time' => date('Y-m-d H:i:s'),
                    ],
                ]);
                
                // 临时阻止该IP
                $this->blockIpTemporarily($ipAddress, $config['block_duration']);
            }
            
            return true;
        }
        
        return false;
    }
    
    /**
     * 检测可疑登录
     * @param int $userId 用户ID
     * @param string $ipAddress IP地址
     * @return bool
     */
    private function detectSuspiciousLogin($userId, $ipAddress)
    {
        if (!$this->config['unusual_ip']['track_user_ips']) {
            return false;
        }
        
        // 检查用户历史IP地址
        $historicalIps = OperationLog::where('user_id', $userId)
                                   ->where('action', OperationLog::ACTION_LOGIN)
                                   ->where('created_at', '>=', date('Y-m-d H:i:s', time() - 30 * 24 * 3600)) // 30天内
                                   ->distinct(true)
                                   ->column('ip_address');
        
        // 如果是新IP且用户有历史登录记录
        if (!in_array($ipAddress, $historicalIps) && count($historicalIps) > 0) {
            // 检查今天新IP的数量
            $todayNewIps = OperationLog::where('user_id', $userId)
                                     ->where('action', OperationLog::ACTION_LOGIN)
                                     ->where('created_at', '>=', date('Y-m-d 00:00:00'))
                                     ->whereNotIn('ip_address', $historicalIps)
                                     ->distinct(true)
                                     ->column('ip_address');
            
            if (count($todayNewIps) > $this->config['unusual_ip']['max_new_ips_per_day']) {
                // 检查是否已经存在相同的警报
                if (!SecurityAlert::hasDuplicateAlert(
                    SecurityAlert::TYPE_SUSPICIOUS_LOGIN,
                    $userId,
                    $ipAddress,
                    60
                )) {
                    SecurityAlert::createAlert([
                        'user_id' => $userId,
                        'alert_type' => SecurityAlert::TYPE_SUSPICIOUS_LOGIN,
                        'severity' => SecurityAlert::SEVERITY_MEDIUM,
                        'title' => '检测到可疑登录',
                        'description' => "用户ID {$userId} 从异常IP地址 {$ipAddress} 登录，今日已有 " . count($todayNewIps) . " 个新IP登录",
                        'ip_address' => $ipAddress,
                        'alert_data' => [
                            'new_ip_count_today' => count($todayNewIps),
                            'historical_ips' => $historicalIps,
                            'detection_time' => date('Y-m-d H:i:s'),
                        ],
                    ]);
                }
                
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * 检测快速操作异常
     * @param int $userId 用户ID
     * @return bool
     */
    private function detectRapidOperations($userId)
    {
        $config = $this->config['rapid_operations'];
        $timeWindow = $config['time_window'];
        $maxOperations = $config['max_operations'];
        
        // 检查时间窗口内的操作次数
        $startTime = date('Y-m-d H:i:s', time() - $timeWindow * 60);
        
        $operationCount = OperationLog::where('user_id', $userId)
                                    ->where('created_at', '>=', $startTime)
                                    ->count();
        
        if ($operationCount >= $maxOperations) {
            $ipAddress = request()->ip();
            
            // 检查是否已经存在相同的警报
            if (!SecurityAlert::hasDuplicateAlert(
                SecurityAlert::TYPE_RAPID_OPERATIONS,
                $userId,
                $ipAddress,
                $timeWindow
            )) {
                SecurityAlert::createAlert([
                    'user_id' => $userId,
                    'alert_type' => SecurityAlert::TYPE_RAPID_OPERATIONS,
                    'severity' => SecurityAlert::SEVERITY_MEDIUM,
                    'title' => '检测到快速操作异常',
                    'description' => "用户ID {$userId} 在 {$timeWindow} 分钟内进行了 {$operationCount} 次操作",
                    'ip_address' => $ipAddress,
                    'alert_data' => [
                        'operation_count' => $operationCount,
                        'time_window' => $timeWindow,
                        'detection_time' => date('Y-m-d H:i:s'),
                    ],
                ]);
            }
            
            return true;
        }
        
        return false;
    }
    
    /**
     * 检测权限滥用
     * @param int $userId 用户ID
     * @return bool
     */
    private function detectPermissionAbuse($userId)
    {
        $config = $this->config['permission_abuse'];
        $timeWindow = $config['time_window'];
        $maxGrants = $config['max_permission_grants'];
        
        // 检查时间窗口内的权限授予次数
        $startTime = date('Y-m-d H:i:s', time() - $timeWindow * 60);
        
        $grantCount = OperationLog::where('user_id', $userId)
                                ->where('action', OperationLog::ACTION_GRANT_PERMISSION)
                                ->where('created_at', '>=', $startTime)
                                ->count();
        
        if ($grantCount >= $maxGrants) {
            $ipAddress = request()->ip();
            
            // 检查是否已经存在相同的警报
            if (!SecurityAlert::hasDuplicateAlert(
                SecurityAlert::TYPE_PERMISSION_ABUSE,
                $userId,
                $ipAddress,
                $timeWindow
            )) {
                SecurityAlert::createAlert([
                    'user_id' => $userId,
                    'alert_type' => SecurityAlert::TYPE_PERMISSION_ABUSE,
                    'severity' => SecurityAlert::SEVERITY_HIGH,
                    'title' => '检测到权限滥用',
                    'description' => "用户ID {$userId} 在 {$timeWindow} 分钟内授予了 {$grantCount} 次权限",
                    'ip_address' => $ipAddress,
                    'alert_data' => [
                        'grant_count' => $grantCount,
                        'time_window' => $timeWindow,
                        'detection_time' => date('Y-m-d H:i:s'),
                    ],
                ]);
            }
            
            return true;
        }
        
        return false;
    }
    
    /**
     * 检测数据泄露尝试
     * @param int $userId 用户ID
     * @return bool
     */
    private function detectDataBreachAttempt($userId)
    {
        $config = $this->config['data_breach'];
        $timeWindow = $config['time_window'];
        $maxDecrypts = $config['max_decrypt_operations'];
        
        // 检查时间窗口内的密码解密次数
        $startTime = date('Y-m-d H:i:s', time() - $timeWindow * 60);
        
        $decryptCount = OperationLog::where('user_id', $userId)
                                  ->where('action', OperationLog::ACTION_DECRYPT_PASSWORD)
                                  ->where('created_at', '>=', $startTime)
                                  ->count();
        
        if ($decryptCount >= $maxDecrypts) {
            $ipAddress = request()->ip();
            
            // 检查是否已经存在相同的警报
            if (!SecurityAlert::hasDuplicateAlert(
                SecurityAlert::TYPE_DATA_BREACH_ATTEMPT,
                $userId,
                $ipAddress,
                $timeWindow
            )) {
                SecurityAlert::createAlert([
                    'user_id' => $userId,
                    'alert_type' => SecurityAlert::TYPE_DATA_BREACH_ATTEMPT,
                    'severity' => SecurityAlert::SEVERITY_CRITICAL,
                    'title' => '检测到数据泄露尝试',
                    'description' => "用户ID {$userId} 在 {$timeWindow} 分钟内进行了 {$decryptCount} 次密码解密操作",
                    'ip_address' => $ipAddress,
                    'alert_data' => [
                        'decrypt_count' => $decryptCount,
                        'time_window' => $timeWindow,
                        'detection_time' => date('Y-m-d H:i:s'),
                    ],
                ]);
            }
            
            return true;
        }
        
        return false;
    }
    
    /**
     * 临时阻止IP地址
     * @param string $ipAddress IP地址
     * @param int $duration 阻止时长（分钟）
     */
    private function blockIpTemporarily($ipAddress, $duration)
    {
        $cacheKey = 'blocked_ip_' . str_replace('.', '_', $ipAddress);
        $expireTime = time() + $duration * 60;
        
        Cache::set($cacheKey, $expireTime, $duration * 60);
        
        // 记录IP阻止日志
        OperationLog::record(
            0, // 系统操作
            'block_ip',
            OperationLog::RESOURCE_SYSTEM,
            null,
            [
                'blocked_ip' => $ipAddress,
                'duration_minutes' => $duration,
                'expire_time' => date('Y-m-d H:i:s', $expireTime),
            ],
            $ipAddress
        );
    }
    
    /**
     * 检查IP是否被阻止
     * @param string $ipAddress IP地址
     * @return bool
     */
    public function isIpBlocked($ipAddress)
    {
        $cacheKey = 'blocked_ip_' . str_replace('.', '_', $ipAddress);
        $expireTime = Cache::get($cacheKey);
        
        if ($expireTime && time() < $expireTime) {
            return true;
        }
        
        // 如果过期了，清除缓存
        if ($expireTime) {
            Cache::rm($cacheKey);
        }
        
        return false;
    }
    
    /**
     * 解除IP阻止
     * @param string $ipAddress IP地址
     * @return bool
     */
    public function unblockIp($ipAddress)
    {
        $cacheKey = 'blocked_ip_' . str_replace('.', '_', $ipAddress);
        
        if (Cache::has($cacheKey)) {
            Cache::rm($cacheKey);
            
            // 记录IP解除阻止日志
            OperationLog::record(
                0, // 系统操作
                'unblock_ip',
                OperationLog::RESOURCE_SYSTEM,
                null,
                [
                    'unblocked_ip' => $ipAddress,
                    'unblock_time' => date('Y-m-d H:i:s'),
                ],
                $ipAddress
            );
            
            return true;
        }
        
        return false;
    }
    
    /**
     * 获取被阻止的IP列表
     * @return array
     */
    public function getBlockedIps()
    {
        // 这里需要根据具体的缓存实现来获取所有被阻止的IP
        // 由于ThinkPHP的Cache类没有直接获取所有键的方法，这里返回空数组
        // 在实际应用中，可以考虑使用数据库表来存储被阻止的IP
        return [];
    }
    
    /**
     * 执行定期安全检查
     * @return array 检查结果
     */
    public function performSecurityCheck()
    {
        $results = [
            'timestamp' => date('Y-m-d H:i:s'),
            'checks' => [],
        ];
        
        try {
            // 检查最近的高风险操作
            $highRiskLogs = OperationLog::where('created_at', '>=', date('Y-m-d H:i:s', time() - 3600))
                                      ->whereIn('action', [
                                          OperationLog::ACTION_DELETE,
                                          OperationLog::ACTION_GRANT_PERMISSION,
                                          OperationLog::ACTION_DECRYPT_PASSWORD,
                                      ])
                                      ->count();
            
            $results['checks']['high_risk_operations'] = [
                'count' => $highRiskLogs,
                'status' => $highRiskLogs > 50 ? 'warning' : 'normal',
            ];
            
            // 检查未解决的警报数量
            $unresolvedAlerts = SecurityAlert::where('is_resolved', false)->count();
            
            $results['checks']['unresolved_alerts'] = [
                'count' => $unresolvedAlerts,
                'status' => $unresolvedAlerts > 10 ? 'critical' : ($unresolvedAlerts > 5 ? 'warning' : 'normal'),
            ];
            
            // 检查异常IP活动
            $suspiciousIps = OperationLog::where('created_at', '>=', date('Y-m-d H:i:s', time() - 3600))
                                       ->group('ip_address')
                                       ->having('COUNT(*)', '>', 100)
                                       ->count();
            
            $results['checks']['suspicious_ip_activity'] = [
                'count' => $suspiciousIps,
                'status' => $suspiciousIps > 0 ? 'warning' : 'normal',
            ];
            
        } catch (Exception $e) {
            $results['error'] = $e->getMessage();
        }
        
        return $results;
    }
    
    /**
     * 加载配置
     */
    private function loadConfig()
    {
        try {
            if (function_exists('config')) {
                $customConfig = config('security_monitor', []);
                $this->config = array_merge($this->config, $customConfig);
                $this->enabled = config('security_monitor.enabled', true);
            }
        } catch (Exception $e) {
            // 使用默认配置
        }
    }
    
    /**
     * 启用监控
     */
    public function enable()
    {
        $this->enabled = true;
    }
    
    /**
     * 禁用监控
     */
    public function disable()
    {
        $this->enabled = false;
    }
    
    /**
     * 检查监控是否启用
     * @return bool
     */
    public function isEnabled()
    {
        return $this->enabled;
    }
    
    /**
     * 更新配置
     * @param array $config 新配置
     */
    public function updateConfig($config)
    {
        $this->config = array_merge($this->config, $config);
    }
    
    /**
     * 获取配置
     * @return array
     */
    public function getConfig()
    {
        return $this->config;
    }
}