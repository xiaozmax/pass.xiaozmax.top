<?php
namespace app\common\service;

use think\Exception;
use app\common\model\OperationLog;
use app\common\model\User;

/**
 * 异常检测服务类
 * 需求: 6.4 - 异常行为检测和警报机制
 */
class AnomalyDetectionService
{
    /**
     * 单例实例
     * @var AnomalyDetectionService
     */
    private static $instance = null;
    
    /**
     * 检测规则配置
     */
    const DETECTION_RULES = [
        // 登录异常
        'failed_login_threshold' => 5,        // 失败登录次数阈值
        'rapid_login_threshold' => 10,        // 快速登录次数阈值
        'unusual_time_login' => true,         // 异常时间登录检测
        
        // 访问异常
        'rapid_access_threshold' => 50,       // 快速访问次数阈值
        'suspicious_pattern_threshold' => 3,  // 可疑模式次数阈值
        'geo_location_check' => false,        // 地理位置检测（暂未实现）
        
        // 操作异常
        'bulk_operation_threshold' => 20,     // 批量操作次数阈值
        'sensitive_operation_threshold' => 5, // 敏感操作次数阈值
        
        // 时间窗口（分钟）
        'time_window' => 10,
        'extended_time_window' => 60,
    ];
    
    /**
     * 风险级别
     */
    const RISK_LEVELS = [
        'low' => 1,
        'medium' => 2,
        'high' => 3,
        'critical' => 4
    ];
    
    /**
     * 获取单例实例
     * @return AnomalyDetectionService
     */
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * 执行全面异常检测
     * @param int $userId 用户ID（可选）
     * @param string $ip IP地址（可选）
     * @return array 检测结果
     */
    public function performFullDetection($userId = null, $ip = null)
    {
        $results = [
            'timestamp' => time(),
            'user_id' => $userId,
            'ip_address' => $ip,
            'detections' => [],
            'overall_risk' => 'low',
            'alerts' => []
        ];
        
        try {
            // 1. 登录异常检测
            $loginAnomalies = $this->detectLoginAnomalies($userId, $ip);
            if (!empty($loginAnomalies)) {
                $results['detections']['login'] = $loginAnomalies;
            }
            
            // 2. 访问模式异常检测
            $accessAnomalies = $this->detectAccessAnomalies($userId, $ip);
            if (!empty($accessAnomalies)) {
                $results['detections']['access'] = $accessAnomalies;
            }
            
            // 3. 操作异常检测
            $operationAnomalies = $this->detectOperationAnomalies($userId, $ip);
            if (!empty($operationAnomalies)) {
                $results['detections']['operation'] = $operationAnomalies;
            }
            
            // 4. 系统异常检测
            $systemAnomalies = $this->detectSystemAnomalies();
            if (!empty($systemAnomalies)) {
                $results['detections']['system'] = $systemAnomalies;
            }
            
            // 5. 计算整体风险级别
            $results['overall_risk'] = $this->calculateOverallRisk($results['detections']);
            
            // 6. 生成警报
            $results['alerts'] = $this->generateAlerts($results['detections'], $results['overall_risk']);
            
            // 7. 记录检测结果
            $this->logDetectionResult($results);
            
        } catch (Exception $e) {
            $results['error'] = $e->getMessage();
        }
        
        return $results;
    }
    
    /**
     * 检测登录异常
     * @param int $userId 用户ID
     * @param string $ip IP地址
     * @return array
     */
    protected function detectLoginAnomalies($userId = null, $ip = null)
    {
        $anomalies = [];
        $timeWindow = self::DETECTION_RULES['time_window'];
        $startTime = date('Y-m-d H:i:s', time() - $timeWindow * 60);
        
        // 构建查询条件
        $query = OperationLog::where('created_at', '>=', $startTime)
            ->where('action', 'in', ['login', 'login_failed']);
        
        if ($userId) {
            $query->where('user_id', $userId);
        }
        
        if ($ip) {
            $query->where('ip_address', $ip);
        }
        
        $loginLogs = $query->select();
        
        // 检测失败登录次数
        $failedLogins = 0;
        $successLogins = 0;
        $uniqueIps = [];
        $timePattern = [];
        
        foreach ($loginLogs as $log) {
            if ($log->action === 'login_failed') {
                $failedLogins++;
            } else {
                $successLogins++;
            }
            
            $uniqueIps[$log->ip_address] = true;
            $hour = date('H', strtotime($log->created_at));
            $timePattern[$hour] = ($timePattern[$hour] ?? 0) + 1;
        }
        
        // 失败登录异常
        if ($failedLogins >= self::DETECTION_RULES['failed_login_threshold']) {
            $anomalies[] = [
                'type' => 'excessive_failed_logins',
                'severity' => 'high',
                'description' => "短时间内失败登录{$failedLogins}次",
                'count' => $failedLogins,
                'threshold' => self::DETECTION_RULES['failed_login_threshold']
            ];
        }
        
        // 快速登录异常
        if ($successLogins >= self::DETECTION_RULES['rapid_login_threshold']) {
            $anomalies[] = [
                'type' => 'rapid_successful_logins',
                'severity' => 'medium',
                'description' => "短时间内成功登录{$successLogins}次",
                'count' => $successLogins,
                'threshold' => self::DETECTION_RULES['rapid_login_threshold']
            ];
        }
        
        // 多IP登录异常
        if (count($uniqueIps) > 3 && $userId) {
            $anomalies[] = [
                'type' => 'multiple_ip_logins',
                'severity' => 'high',
                'description' => "同一用户从" . count($uniqueIps) . "个不同IP登录",
                'ip_count' => count($uniqueIps),
                'ips' => array_keys($uniqueIps)
            ];
        }
        
        // 异常时间登录检测
        if (self::DETECTION_RULES['unusual_time_login']) {
            $nightLogins = ($timePattern['23'] ?? 0) + ($timePattern['0'] ?? 0) + 
                          ($timePattern['1'] ?? 0) + ($timePattern['2'] ?? 0) + 
                          ($timePattern['3'] ?? 0) + ($timePattern['4'] ?? 0) + 
                          ($timePattern['5'] ?? 0);
            
            if ($nightLogins > 5) {
                $anomalies[] = [
                    'type' => 'unusual_time_login',
                    'severity' => 'medium',
                    'description' => "深夜时段异常登录{$nightLogins}次",
                    'count' => $nightLogins,
                    'time_pattern' => $timePattern
                ];
            }
        }
        
        return $anomalies;
    }
    
    /**
     * 检测访问异常
     * @param int $userId 用户ID
     * @param string $ip IP地址
     * @return array
     */
    protected function detectAccessAnomalies($userId = null, $ip = null)
    {
        $anomalies = [];
        $timeWindow = self::DETECTION_RULES['time_window'];
        $startTime = date('Y-m-d H:i:s', time() - $timeWindow * 60);
        
        // 构建查询条件
        $query = OperationLog::where('created_at', '>=', $startTime);
        
        if ($userId) {
            $query->where('user_id', $userId);
        }
        
        if ($ip) {
            $query->where('ip_address', $ip);
        }
        
        $accessLogs = $query->select();
        
        // 检测快速访问
        if (count($accessLogs) >= self::DETECTION_RULES['rapid_access_threshold']) {
            $anomalies[] = [
                'type' => 'rapid_access',
                'severity' => 'high',
                'description' => "短时间内访问{count($accessLogs)}次",
                'count' => count($accessLogs),
                'threshold' => self::DETECTION_RULES['rapid_access_threshold']
            ];
        }
        
        // 检测可疑模式
        $suspiciousActions = ['suspicious_input', 'suspicious_user_agent', 'rate_limit_exceeded'];
        $suspiciousCount = 0;
        
        foreach ($accessLogs as $log) {
            if (in_array($log->action, $suspiciousActions)) {
                $suspiciousCount++;
            }
        }
        
        if ($suspiciousCount >= self::DETECTION_RULES['suspicious_pattern_threshold']) {
            $anomalies[] = [
                'type' => 'suspicious_patterns',
                'severity' => 'high',
                'description' => "检测到{$suspiciousCount}次可疑行为模式",
                'count' => $suspiciousCount,
                'threshold' => self::DETECTION_RULES['suspicious_pattern_threshold']
            ];
        }
        
        // 检测访问资源类型异常
        $resourceTypes = [];
        foreach ($accessLogs as $log) {
            $resourceTypes[$log->resource_type] = ($resourceTypes[$log->resource_type] ?? 0) + 1;
        }
        
        // 如果某种资源类型访问过多
        foreach ($resourceTypes as $type => $count) {
            if ($count > 20) {
                $anomalies[] = [
                    'type' => 'excessive_resource_access',
                    'severity' => 'medium',
                    'description' => "过度访问{$type}资源{$count}次",
                    'resource_type' => $type,
                    'count' => $count
                ];
            }
        }
        
        return $anomalies;
    }
    
    /**
     * 检测操作异常
     * @param int $userId 用户ID
     * @param string $ip IP地址
     * @return array
     */
    protected function detectOperationAnomalies($userId = null, $ip = null)
    {
        $anomalies = [];
        $timeWindow = self::DETECTION_RULES['time_window'];
        $startTime = date('Y-m-d H:i:s', time() - $timeWindow * 60);
        
        // 构建查询条件
        $query = OperationLog::where('created_at', '>=', $startTime);
        
        if ($userId) {
            $query->where('user_id', $userId);
        }
        
        if ($ip) {
            $query->where('ip_address', $ip);
        }
        
        $operationLogs = $query->select();
        
        // 检测批量操作
        $bulkOperations = ['create', 'update', 'delete'];
        $bulkCount = 0;
        
        foreach ($operationLogs as $log) {
            if (in_array($log->action, $bulkOperations)) {
                $bulkCount++;
            }
        }
        
        if ($bulkCount >= self::DETECTION_RULES['bulk_operation_threshold']) {
            $anomalies[] = [
                'type' => 'bulk_operations',
                'severity' => 'medium',
                'description' => "短时间内执行{$bulkCount}次批量操作",
                'count' => $bulkCount,
                'threshold' => self::DETECTION_RULES['bulk_operation_threshold']
            ];
        }
        
        // 检测敏感操作
        $sensitiveOperations = ['decrypt_password', 'grant_permission', 'revoke_permission', 'delete'];
        $sensitiveCount = 0;
        
        foreach ($operationLogs as $log) {
            if (in_array($log->action, $sensitiveOperations)) {
                $sensitiveCount++;
            }
        }
        
        if ($sensitiveCount >= self::DETECTION_RULES['sensitive_operation_threshold']) {
            $anomalies[] = [
                'type' => 'excessive_sensitive_operations',
                'severity' => 'high',
                'description' => "短时间内执行{$sensitiveCount}次敏感操作",
                'count' => $sensitiveCount,
                'threshold' => self::DETECTION_RULES['sensitive_operation_threshold']
            ];
        }
        
        return $anomalies;
    }
    
    /**
     * 检测系统异常
     * @return array
     */
    protected function detectSystemAnomalies()
    {
        $anomalies = [];
        $timeWindow = self::DETECTION_RULES['extended_time_window'];
        $startTime = date('Y-m-d H:i:s', time() - $timeWindow * 60);
        
        // 检测系统错误率
        $totalLogs = OperationLog::where('created_at', '>=', $startTime)->count();
        $errorLogs = OperationLog::where('created_at', '>=', $startTime)
            ->where('action', 'like', '%error%')
            ->count();
        
        if ($totalLogs > 0) {
            $errorRate = ($errorLogs / $totalLogs) * 100;
            
            if ($errorRate > 10) { // 错误率超过10%
                $anomalies[] = [
                    'type' => 'high_error_rate',
                    'severity' => 'high',
                    'description' => "系统错误率过高: {$errorRate}%",
                    'error_rate' => $errorRate,
                    'total_logs' => $totalLogs,
                    'error_logs' => $errorLogs
                ];
            }
        }
        
        // 检测新用户注册异常
        $newUsers = User::where('created_at', '>=', $startTime)->count();
        if ($newUsers > 10) { // 短时间内注册用户过多
            $anomalies[] = [
                'type' => 'excessive_registrations',
                'severity' => 'medium',
                'description' => "短时间内新用户注册{$newUsers}个",
                'count' => $newUsers
            ];
        }
        
        return $anomalies;
    }
    
    /**
     * 计算整体风险级别
     * @param array $detections 检测结果
     * @return string
     */
    protected function calculateOverallRisk($detections)
    {
        $maxRisk = 'low';
        $riskScore = 0;
        
        foreach ($detections as $category => $anomalies) {
            foreach ($anomalies as $anomaly) {
                $severity = $anomaly['severity'];
                $score = self::RISK_LEVELS[$severity] ?? 1;
                $riskScore += $score;
                
                if ($score > self::RISK_LEVELS[$maxRisk]) {
                    $maxRisk = $severity;
                }
            }
        }
        
        // 根据总分调整风险级别
        if ($riskScore >= 10) {
            return 'critical';
        } elseif ($riskScore >= 6) {
            return 'high';
        } elseif ($riskScore >= 3) {
            return 'medium';
        }
        
        return $maxRisk;
    }
    
    /**
     * 生成警报
     * @param array $detections 检测结果
     * @param string $overallRisk 整体风险级别
     * @return array
     */
    protected function generateAlerts($detections, $overallRisk)
    {
        $alerts = [];
        
        foreach ($detections as $category => $anomalies) {
        