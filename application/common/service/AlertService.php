<?php
namespace app\common\service;

use app\common\model\SecurityAlert;
use app\common\model\User;
use think\Exception;

/**
 * 警报服务类
 * 需求: 6.4 - 异常访问检测和警报机制
 */
class AlertService
{
    /**
     * 单例实例
     * @var AlertService
     */
    private static $instance = null;
    
    /**
     * 是否启用警报
     * @var bool
     */
    private $enabled = true;
    
    /**
     * 警报配置
     * @var array
     */
    private $config = [
        'email_notifications' => false,
        'sms_notifications' => false,
        'webhook_notifications' => false,
        'admin_emails' => [],
        'webhook_url' => '',
        'notification_levels' => [
            SecurityAlert::SEVERITY_HIGH,
            SecurityAlert::SEVERITY_CRITICAL,
            SecurityAlert::SEVERITY_EMERGENCY,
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
     * @return AlertService
     */
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * 处理新警报
     * @param SecurityAlert $alert 警报对象
     * @return bool
     */
    public function handleAlert(SecurityAlert $alert)
    {
        if (!$this->enabled) {
            return true;
        }
        
        try {
            $success = true;
            
            // 记录警报处理日志
            LogService::getInstance()->log(
                $alert->user_id ?: 0,
                'alert_created',
                'security_alert',
                $alert->id,
                [
                    'alert_type' => $alert->alert_type,
                    'severity' => $alert->severity,
                    'title' => $alert->title,
                ]
            );
            
            // 根据严重程度决定是否发送通知
            if (in_array($alert->severity, $this->config['notification_levels'])) {
                // 发送邮件通知
                if ($this->config['email_notifications']) {
                    $success = $this->sendEmailNotification($alert) && $success;
                }
                
                // 发送短信通知
                if ($this->config['sms_notifications']) {
                    $success = $this->sendSmsNotification($alert) && $success;
                }
                
                // 发送Webhook通知
                if ($this->config['webhook_notifications']) {
                    $success = $this->sendWebhookNotification($alert) && $success;
                }
            }
            
            // 执行自动响应措施
            $this->executeAutoResponse($alert);
            
            return $success;
            
        } catch (Exception $e) {
            error_log('AlertService handleAlert error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * 发送邮件通知
     * @param SecurityAlert $alert 警报对象
     * @return bool
     */
    private function sendEmailNotification(SecurityAlert $alert)
    {
        if (empty($this->config['admin_emails'])) {
            return true;
        }
        
        try {
            $subject = "[安全警报] {$alert->title}";
            $body = $this->buildEmailBody($alert);
            
            foreach ($this->config['admin_emails'] as $email) {
                // 这里应该使用实际的邮件发送服务
                // 由于ThinkPHP5没有内置邮件服务，这里只是记录日志
                error_log("Security Alert Email to {$email}: {$subject}");
            }
            
            return true;
            
        } catch (Exception $e) {
            error_log('AlertService sendEmailNotification error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * 发送短信通知
     * @param SecurityAlert $alert 警报对象
     * @return bool
     */
    private function sendSmsNotification(SecurityAlert $alert)
    {
        try {
            // 这里应该集成实际的短信服务
            // 目前只是记录日志
            $message = "安全警报: {$alert->title} - 严重程度: {$alert->severity_text}";
            error_log("Security Alert SMS: {$message}");
            
            return true;
            
        } catch (Exception $e) {
            error_log('AlertService sendSmsNotification error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * 发送Webhook通知
     * @param SecurityAlert $alert 警报对象
     * @return bool
     */
    private function sendWebhookNotification(SecurityAlert $alert)
    {
        if (empty($this->config['webhook_url'])) {
            return true;
        }
        
        try {
            $payload = [
                'alert_id' => $alert->id,
                'alert_type' => $alert->alert_type,
                'severity' => $alert->severity,
                'title' => $alert->title,
                'description' => $alert->description,
                'user_id' => $alert->user_id,
                'ip_address' => $alert->ip_address,
                'created_at' => $alert->created_at,
                'alert_data' => $alert->alert_data,
            ];
            
            // 发送HTTP POST请求
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $this->config['webhook_url']);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'User-Agent: PasswordManager-AlertService/1.0',
            ]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode >= 200 && $httpCode < 300) {
                return true;
            } else {
                error_log("Webhook notification failed with HTTP code: {$httpCode}");
                return false;
            }
            
        } catch (Exception $e) {
            error_log('AlertService sendWebhookNotification error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * 执行自动响应措施
     * @param SecurityAlert $alert 警报对象
     */
    private function executeAutoResponse(SecurityAlert $alert)
    {
        try {
            switch ($alert->alert_type) {
                case SecurityAlert::TYPE_BRUTE_FORCE:
                    $this->handleBruteForceResponse($alert);
                    break;
                    
                case SecurityAlert::TYPE_DATA_BREACH_ATTEMPT:
                    $this->handleDataBreachResponse($alert);
                    break;
                    
                case SecurityAlert::TYPE_PERMISSION_ABUSE:
                    $this->handlePermissionAbuseResponse($alert);
                    break;
                    
                case SecurityAlert::TYPE_ACCOUNT_TAKEOVER:
                    $this->handleAccountTakeoverResponse($alert);
                    break;
            }
            
        } catch (Exception $e) {
            error_log('AlertService executeAutoResponse error: ' . $e->getMessage());
        }
    }
    
    /**
     * 处理暴力破解响应
     * @param SecurityAlert $alert 警报对象
     */
    private function handleBruteForceResponse(SecurityAlert $alert)
    {
        // IP已经在SecurityMonitorService中被阻止了
        // 这里可以添加额外的响应措施
        
        // 记录响应日志
        LogService::getInstance()->log(
            0,
            'auto_response',
            'security_alert',
            $alert->id,
            [
                'response_type' => 'brute_force_mitigation',
                'ip_blocked' => $alert->ip_address,
                'alert_id' => $alert->id,
            ]
        );
    }
    
    /**
     * 处理数据泄露尝试响应
     * @param SecurityAlert $alert 警报对象
     */
    private function handleDataBreachResponse(SecurityAlert $alert)
    {
        if ($alert->user_id > 0) {
            // 可以考虑临时限制用户的解密权限
            // 或者要求用户重新进行身份验证
            
            // 记录响应日志
            LogService::getInstance()->log(
                $alert->user_id,
                'auto_response',
                'security_alert',
                $alert->id,
                [
                    'response_type' => 'data_breach_mitigation',
                    'user_id' => $alert->user_id,
                    'alert_id' => $alert->id,
                ]
            );
        }
    }
    
    /**
     * 处理权限滥用响应
     * @param SecurityAlert $alert 警报对象
     */
    private function handlePermissionAbuseResponse(SecurityAlert $alert)
    {
        if ($alert->user_id > 0) {
            // 可以考虑临时限制用户的权限授予能力
            
            // 记录响应日志
            LogService::getInstance()->log(
                $alert->user_id,
                'auto_response',
                'security_alert',
                $alert->id,
                [
                    'response_type' => 'permission_abuse_mitigation',
                    'user_id' => $alert->user_id,
                    'alert_id' => $alert->id,
                ]
            );
        }
    }
    
    /**
     * 处理账户接管响应
     * @param SecurityAlert $alert 警报对象
     */
    private function handleAccountTakeoverResponse(SecurityAlert $alert)
    {
        if ($alert->user_id > 0) {
            // 可以考虑强制用户重新登录
            // 或者锁定账户直到管理员审核
            
            // 记录响应日志
            LogService::getInstance()->log(
                $alert->user_id,
                'auto_response',
                'security_alert',
                $alert->id,
                [
                    'response_type' => 'account_takeover_mitigation',
                    'user_id' => $alert->user_id,
                    'alert_id' => $alert->id,
                ]
            );
        }
    }
    
    /**
     * 构建邮件内容
     * @param SecurityAlert $alert 警报对象
     * @return string
     */
    private function buildEmailBody(SecurityAlert $alert)
    {
        $user = null;
        if ($alert->user_id > 0) {
            $user = User::get($alert->user_id);
        }
        
        $body = "安全警报详情:\n\n";
        $body .= "警报ID: {$alert->id}\n";
        $body .= "警报类型: {$alert->alert_type_text}\n";
        $body .= "严重程度: {$alert->severity_text}\n";
        $body .= "标题: {$alert->title}\n";
        $body .= "描述: {$alert->description}\n";
        $body .= "IP地址: {$alert->ip_address}\n";
        
        if ($user) {
            $body .= "用户: {$user->username} (ID: {$user->id})\n";
        }
        
        $body .= "发生时间: {$alert->created_at}\n";
        
        if (!empty($alert->alert_data)) {
            $body .= "\n详细数据:\n";
            $body .= json_encode($alert->alert_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }
        
        $body .= "\n\n请及时处理此安全警报。";
        
        return $body;
    }
    
    /**
     * 获取警报统计信息
     * @param array $filters 过滤条件
     * @return array
     */
    public function getAlertStatistics($filters = [])
    {
        try {
            return SecurityAlert::getStatistics($filters);
        } catch (Exception $e) {
            return [
                'type_stats' => [],
                'severity_stats' => [],
                'status_stats' => [],
                'total_alerts' => 0,
                'unresolved_count' => 0,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    /**
     * 批量解决警报
     * @param array $alertIds 警报ID数组
     * @param int $resolvedBy 解决者用户ID
     * @param string $resolution 解决方案
     * @return int 成功解决的数量
     */
    public function batchResolveAlerts($alertIds, $resolvedBy, $resolution = '')
    {
        $resolvedCount = 0;
        
        foreach ($alertIds as $alertId) {
            try {
                $alert = SecurityAlert::get($alertId);
                if ($alert && !$alert->is_resolved) {
                    if ($alert->resolve($resolvedBy, $resolution)) {
                        $resolvedCount++;
                        
                        // 记录解决日志
                        LogService::getInstance()->log(
                            $resolvedBy,
                            'alert_resolved',
                            'security_alert',
                            $alert->id,
                            [
                                'alert_type' => $alert->alert_type,
                                'resolution' => $resolution,
                            ]
                        );
                    }
                }
            } catch (Exception $e) {
                error_log("Failed to resolve alert {$alertId}: " . $e->getMessage());
            }
        }
        
        return $resolvedCount;
    }
    
    /**
     * 清理过期警报
     * @param int $days 保留天数
     * @return int 删除的记录数
     */
    public function cleanupOldAlerts($days = 180)
    {
        try {
            return SecurityAlert::cleanupOldAlerts($days);
        } catch (Exception $e) {
            error_log('AlertService cleanupOldAlerts error: ' . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * 加载配置
     */
    private function loadConfig()
    {
        try {
            if (function_exists('config')) {
                $customConfig = config('alert_service', []);
                $this->config = array_merge($this->config, $customConfig);
                $this->enabled = config('alert_service.enabled', true);
            }
        } catch (Exception $e) {
            // 使用默认配置
        }
    }
    
    /**
     * 启用警报服务
     */
    public function enable()
    {
        $this->enabled = true;
    }
    
    /**
     * 禁用警报服务
     */
    public function disable()
    {
        $this->enabled = false;
    }
    
    /**
     * 检查警报服务是否启用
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