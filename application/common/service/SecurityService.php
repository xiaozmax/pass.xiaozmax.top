<?php
namespace app\common\service;

use think\Exception;
use app\common\model\OperationLog;

/**
 * 安全服务类
 * 需求: 6.2, 6.4 - 安全防护功能和异常访问检测
 */
class SecurityService
{
    /**
     * 单例实例
     * @var SecurityService
     */
    private static $instance = null;
    
    /**
     * 黑名单IP缓存时间（秒）
     */
    const BLACKLIST_CACHE_TIME = 3600;
    
    /**
     * 异常行为检测阈值
     */
    const ANOMALY_THRESHOLDS = [
        'failed_login_attempts' => 5,      // 5次失败登录
        'rapid_requests' => 100,           // 每分钟100次请求
        'suspicious_patterns' => 3,        // 3次可疑模式
        'time_window' => 600,              // 10分钟时间窗口
    ];
    
    /**
     * 获取单例实例
     * @return SecurityService
     */
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * 检查IP是否在黑名单中
     * @param string $ip IP地址
     * @return bool
     */
    public function isBlacklisted($ip)
    {
        $blacklistKey = 'security_blacklist_' . md5($ip);
        return cache($blacklistKey) !== false;
    }
    
    /**
     * 将IP添加到黑名单
     * @param string $ip IP地址
     * @param int $duration 持续时间（秒）
     * @param string $reason 原因
     * @return bool
     */
    public function addToBlacklist($ip, $duration = null, $reason = '')
    {
        if ($duration === null) {
            $duration = self::BLACKLIST_CACHE_TIME;
        }
        
        $blacklistKey = 'security_blacklist_' . md5($ip);
        $blacklistData = [
            'ip' => $ip,
            'reason' => $reason,
            'blocked_at' => time(),
            'expires_at' => time() + $duration
        ];
        
        $result = cache($blacklistKey, $blacklistData, $duration);
        
        // 记录黑名单日志
        $this->logSecurityEvent('ip_blacklisted', [
            'ip' => $ip,
            'reason' => $reason,
            'duration' => $duration
        ]);
        
        return $result;
    }
    
    /**
     * 从黑名单中移除IP
     * @param string $ip IP地址
     * @return bool
     */
    public function removeFromBlacklist($ip)
    {
        $blacklistKey = 'security_blacklist_' . md5($ip);
        $result = cache($blacklistKey, null);
        
        // 记录移除日志
        $this->logSecurityEvent('ip_unblacklisted', [
            'ip' => $ip
        ]);
        
        return $result;
    }
    
    /**
     * 检测异常登录行为
     * @param string $ip IP地址
     * @param int $userId 用户ID（可选）
     * @param bool $success 登录是否成功
     * @return array 检测结果
     */
    public function detectAbnormalLogin($ip, $userId = null, $success = true)
    {
        $timeWindow = self::ANOMALY_THRESHOLDS['time_window'];
        $startTime = date('Y-m-d H:i:s', time() - $timeWindow);
        
        // 检查失败登录次数
        $failedAttempts = OperationLog::where('action', 'login_failed')
            ->where('ip_address', $ip)
            ->where('created_at', '>=', $startTime)
            ->count();
        
        $isAbnormal = false;
        $riskLevel = 'low';
        $reasons = [];
        
        // 检查失败登录次数
        if ($failedAttempts >= self::ANOMALY_THRESHOLDS['failed_login_attempts']) {
            $isAbnormal = true;
            $riskLevel = 'high';
            $reasons[] = "短时间内失败登录{$failedAttempts}次";
        }
        
        // 检查登录频率
        $totalAttempts = OperationLog::where('action', 'like', 'login%')
            ->where('ip_address', $ip)
            ->where('created_at', '>=', $startTime)
            ->count();
        
        if ($totalAttempts >= 20) {
            $isAbnormal = true;
            $riskLevel = 'high';
            $reasons[] = "短时间内登录尝试{$totalAttempts}次";
        }
        
        // 如果检测到异常，考虑加入黑名单
        if ($isAbnormal && $riskLevel === 'high') {
            $this->addToBlacklist($ip, 1800, implode('; ', $reasons)); // 30分钟
        }
        
        return [
            'is_abnormal' => $isAbnormal,
            'risk_level' => $riskLevel,
            'reasons' => $reasons,
            'failed_attempts' => $failedAttempts,
            'total_attempts' => $totalAttempts
        ];
    }
    
    /**
     * 检测异常访问模式
     * @param string $ip IP地址
     * @param int $userId 用户ID（可选）
     * @return array 检测结果
     */
    public function detectAbnormalAccess($ip, $userId = null)
    {
        $timeWindow = self::ANOMALY_THRESHOLDS['time_window'];
        $startTime = date('Y-m-d H:i:s', time() - $timeWindow);
        
        $query = OperationLog::where('ip_address', $ip)
            ->where('created_at', '>=', $startTime);
        
        if ($userId) {
            $query->where('user_id', $userId);
        }
        
        $logs = $query->select();
        
        $isAbnormal = false;
        $riskLevel = 'low';
        $reasons = [];
        
        // 检查请求频率
        $requestCount = count($logs);
        if ($requestCount >= self::ANOMALY_THRESHOLDS['rapid_requests']) {
            $isAbnormal = true;
            $riskLevel = 'high';
            $reasons[] = "短时间内请求{$requestCount}次";
        }
        
        // 检查可疑操作模式
        $suspiciousActions = ['suspicious_input', 'suspicious_user_agent', 'rate_limit_exceeded'];
        $suspiciousCount = 0;
        
        foreach ($logs as $log) {
            if (in_array($log->action, $suspiciousActions)) {
                $suspiciousCount++;
            }
        }
        
        if ($suspiciousCount >= self::ANOMALY_THRESHOLDS['suspicious_patterns']) {
            $isAbnormal = true;
            $riskLevel = 'high';
            $reasons[] = "检测到{$suspiciousCount}次可疑行为";
        }
        
        // 检查访问时间模式（深夜大量访问）
        $nightRequests = 0;
        foreach ($logs as $log) {
            $hour = date('H', strtotime($log->created_at));
            if ($hour >= 23 || $hour <= 5) {
                $nightRequests++;
            }
        }
        
        if ($nightRequests > 20) {
            $isAbnormal = true;
            $riskLevel = $riskLevel === 'high' ? 'high' : 'medium';
            $reasons[] = "深夜时段异常访问{$nightRequests}次";
        }
        
        return [
            'is_abnormal' => $isAbnormal,
            'risk_level' => $riskLevel,
            'reasons' => $reasons,
            'request_count' => $requestCount,
            'suspicious_count' => $suspiciousCount,
            'night_requests' => $nightRequests
        ];
    }
    
    /**
     * 验证密码强度
     * @param string $password 密码
     * @return array 验证结果
     */
    public function validatePasswordStrength($password)
    {
        $score = 0;
        $feedback = [];
        $requirements = [];
        
        // 长度检查
        if (strlen($password) >= 8) {
            $score += 1;
            $requirements['length'] = true;
        } else {
            $requirements['length'] = false;
            $feedback[] = '密码长度至少8位';
        }
        
        // 包含小写字母
        if (preg_match('/[a-z]/', $password)) {
            $score += 1;
            $requirements['lowercase'] = true;
        } else {
            $requirements['lowercase'] = false;
            $feedback[] = '密码应包含小写字母';
        }
        
        // 包含大写字母
        if (preg_match('/[A-Z]/', $password)) {
            $score += 1;
            $requirements['uppercase'] = true;
        } else {
            $requirements['uppercase'] = false;
            $feedback[] = '密码应包含大写字母';
        }
        
        // 包含数字
        if (preg_match('/[0-9]/', $password)) {
            $score += 1;
            $requirements['number'] = true;
        } else {
            $requirements['number'] = false;
            $feedback[] = '密码应包含数字';
        }
        
        // 包含特殊字符
        if (preg_match('/[^a-zA-Z0-9]/', $password)) {
            $score += 1;
            $requirements['special'] = true;
        } else {
            $requirements['special'] = false;
            $feedback[] = '密码应包含特殊字符';
        }
        
        // 检查常见弱密码
        $commonPasswords = [
            '123456', 'password', '123456789', '12345678', '12345',
            '1234567', '1234567890', 'qwerty', 'abc123', 'password123'
        ];
        
        if (in_array(strtolower($password), $commonPasswords)) {
            $score = 0;
            $feedback[] = '不能使用常见弱密码';
        }
        
        // 计算强度等级
        $strength = 'weak';
        if ($score >= 4) {
            $strength = 'strong';
        } elseif ($score >= 3) {
            $strength = 'medium';
        }
        
        return [
            'score' => $score,
            'strength' => $strength,
            'requirements' => $requirements,
            'feedback' => $feedback,
            'is_valid' => $score >= 3
        ];
    }
    
    /**
     * 生成安全密码
     * @param int $length 密码长度
     * @param bool $includeSymbols 是否包含符号
     * @return string
     */
    public function generateSecurePassword($length = 12, $includeSymbols = true)
    {
        $lowercase = 'abcdefghijklmnopqrstuvwxyz';
        $uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $numbers = '0123456789';
        $symbols = '!@#$%^&*()_+-=[]{}|;:,.<>?';
        
        $chars = $lowercase . $uppercase . $numbers;
        if ($includeSymbols) {
            $chars .= $symbols;
        }
        
        $password = '';
        
        // 确保包含各种字符类型
        $password .= $lowercase[random_int(0, strlen($lowercase) - 1)];
        $password .= $uppercase[random_int(0, strlen($uppercase) - 1)];
        $password .= $numbers[random_int(0, strlen($numbers) - 1)];
        
        if ($includeSymbols) {
            $password .= $symbols[random_int(0, strlen($symbols) - 1)];
        }
        
        // 填充剩余长度
        for ($i = strlen($password); $i < $length; $i++) {
            $password .= $chars[random_int(0, strlen($chars) - 1)];
        }
        
        // 打乱字符顺序
        return str_shuffle($password);
    }
    
    /**
     * 检查文件上传安全性
     * @param array $file 上传文件信息
     * @return array 检查结果
     */
    public function validateFileUpload($file)
    {
        $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx'];
        $maxSize = 5 * 1024 * 1024; // 5MB
        
        $errors = [];
        $isValid = true;
        
        // 检查文件大小
        if ($file['size'] > $maxSize) {
            $errors[] = '文件大小超过限制（5MB）';
            $isValid = false;
        }
        
        // 检查文件类型
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $allowedTypes)) {
            $errors[] = '不支持的文件类型';
            $isValid = false;
        }
        
        // 检查MIME类型
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        $allowedMimes = [
            'image/jpeg', 'image/png', 'image/gif',
            'application/pdf', 'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ];
        
        if (!in_array($mimeType, $allowedMimes)) {
            $errors[] = 'MIME类型不匹配';
            $isValid = false;
        }
        
        // 检查文件内容（简单的恶意代码检测）
        $content = file_get_contents($file['tmp_name']);
        $maliciousPatterns = [
            '/<script/i',
            '/javascript:/i',
            '/vbscript:/i',
            '/<iframe/i',
            '/<object/i',
            '/<embed/i'
        ];
        
        foreach ($maliciousPatterns as $pattern) {
            if (preg_match($pattern, $content)) {
                $errors[] = '文件包含可疑内容';
                $isValid = false;
                break;
            }
        }
        
        return [
            'is_valid' => $isValid,
            'errors' => $errors,
            'file_info' => [
                'name' => $file['name'],
                'size' => $file['size'],
                'type' => $mimeType,
                'extension' => $extension
            ]
        ];
    }
    
    /**
     * 记录安全事件
     * @param string $event 事件类型
     * @param array $details 事件详情
     * @param string $riskLevel 风险级别
     */
    protected function logSecurityEvent($event, $details = [], $riskLevel = 'medium')
    {
        try {
            $logService = LogService::getInstance();
            $userId = session('user_id', 0);
            
            $logDetails = array_merge([
                'event_type' => $event,
                'risk_level' => $riskLevel,
                'timestamp' => time()
            ], $details);
            
            $logService->log(
                $userId,
                'security_event',
                'system',
                null,
                $logDetails
            );
            
        } catch (Exception $e) {
            error_log('SecurityService log error: ' . $e->getMessage());
        }
    }
    
    /**
     * 获取安全统计信息
     * @param int $days 统计天数
     * @return array
     */
    public function getSecurityStatistics($days = 7)
    {
        $startDate = date('Y-m-d H:i:s', time() - $days * 24 * 3600);
        
        try {
            // 获取安全相关日志
            $securityLogs = OperationLog::where('created_at', '>=', $startDate)
                ->where('action', 'in', [
                    'security_event', 'suspicious_input', 'suspicious_user_agent',
                    'rate_limit_exceeded', 'login_failed'
                ])
                ->select();
            
            $stats = [
                'total_events' => count($securityLogs),
                'high_risk_events' => 0,
                'medium_risk_events' => 0,
                'low_risk_events' => 0,
                'blocked_ips' => 0,
                'event_types' => []
            ];
            
            foreach ($securityLogs as $log) {
                $details = $log->details;
                $riskLevel = $details['risk_level'] ?? 'low';
                
                $stats[$riskLevel . '_risk_events']++;
                
                if (!isset($stats['event_types'][$log->action])) {
                    $stats['event_types'][$log->action] = 0;
                }
                $stats['event_types'][$log->action]++;
            }
            
            return $stats;
            
        } catch (Exception $e) {
            return [
                'error' => $e->getMessage(),
                'total_events' => 0
            ];
        }
    }
}