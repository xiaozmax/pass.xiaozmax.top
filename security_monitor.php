<?php
/**
 * 安全监控脚本
 * 用于检查系统安全状态并发送告警
 */

require_once 'think';

use app\common\service\LogService;
use think\Db;

class SecurityMonitor
{
    private $config;
    private $issues = [];
    
    public function __construct()
    {
        $this->config = include 'production_security_config.php';
    }
    
    /**
     * 运行完整的安全检查
     */
    public function runSecurityCheck()
    {
        echo "开始系统安全检查...\n";
        
        $this->checkFilePermissions();
        $this->checkConfigSecurity();
        $this->checkDatabaseSecurity();
        $this->checkAnomalousAccess();
        $this->checkSystemResources();
        $this->checkSSLCertificate();
        $this->checkBackupStatus();
        
        $this->generateReport();
        
        if (!empty($this->issues)) {
            $this->sendAlert();
        }
        
        echo "安全检查完成，发现 " . count($this->issues) . " 个问题\n";
    }
    
    /**
     * 检查文件权限
     */
    private function checkFilePermissions()
    {
        echo "检查文件权限...\n";
        
        $criticalFiles = [
            '.env' => '600',
            'application/config.php' => '644',
            'application/database.php' => '644',
            'runtime/' => '755',
            'public/' => '755',
        ];
        
        foreach ($criticalFiles as $file => $expectedPerm) {
            if (file_exists($file)) {
                $actualPerm = substr(sprintf('%o', fileperms($file)), -3);
                if ($actualPerm !== $expectedPerm) {
                    $this->issues[] = [
                        'type' => 'file_permission',
                        'severity' => 'high',
                        'message' => "文件权限异常: {$file} 当前权限 {$actualPerm}，应为 {$expectedPerm}",
                        'file' => $file,
                        'current_perm' => $actualPerm,
                        'expected_perm' => $expectedPerm
                    ];
                }
            } else {
                $this->issues[] = [
                    'type' => 'missing_file',
                    'severity' => 'medium',
                    'message' => "关键文件不存在: {$file}",
                    'file' => $file
                ];
            }
        }
        
        // 检查敏感文件是否可通过Web访问
        $sensitiveFiles = ['.env', 'application/config.php', 'application/database.php'];
        foreach ($sensitiveFiles as $file) {
            if ($this->isWebAccessible($file)) {
                $this->issues[] = [
                    'type' => 'web_accessible_sensitive_file',
                    'severity' => 'critical',
                    'message' => "敏感文件可通过Web访问: {$file}",
                    'file' => $file
                ];
            }
        }
    }
    
    /**
     * 检查配置安全性
     */
    private function checkConfigSecurity()
    {
        echo "检查配置安全性...\n";
        
        // 检查调试模式
        if (config('app_debug')) {
            $this->issues[] = [
                'type' => 'debug_mode_enabled',
                'severity' => 'critical',
                'message' => '生产环境不应开启调试模式'
            ];
        }
        
        // 检查HTTPS强制
        if (!env('FORCE_HTTPS')) {
            $this->issues[] = [
                'type' => 'https_not_forced',
                'severity' => 'high',
                'message' => '未启用HTTPS强制跳转'
            ];
        }
        
        // 检查加密密钥
        $encKey = env('ENCRYPTION_KEY');
        if (!$encKey || strlen($encKey) !== 32) {
            $this->issues[] = [
                'type' => 'weak_encryption_key',
                'severity' => 'critical',
                'message' => '加密密钥配置不正确或强度不足'
            ];
        }
        
        // 检查会话配置
        $sessionConfig = config('session');
        if (!$sessionConfig['secure']) {
            $this->issues[] = [
                'type' => 'insecure_session',
                'severity' => 'high',
                'message' => '会话未配置为仅HTTPS传输'
            ];
        }
        
        if (!$sessionConfig['httponly']) {
            $this->issues[] = [
                'type' => 'session_xss_vulnerable',
                'severity' => 'high',
                'message' => '会话未启用HttpOnly保护'
            ];
        }
    }
    
    /**
     * 检查数据库安全
     */
    private function checkDatabaseSecurity()
    {
        echo "检查数据库安全...\n";
        
        try {
            $config = config('database');
            
            // 检查数据库用户
            if ($config['username'] === 'root') {
                $this->issues[] = [
                    'type' => 'database_root_user',
                    'severity' => 'high',
                    'message' => '不应使用root用户连接数据库'
                ];
            }
            
            // 检查密码强度
            if (strlen($config['password']) < 12) {
                $this->issues[] = [
                    'type' => 'weak_database_password',
                    'severity' => 'high',
                    'message' => '数据库密码强度不足'
                ];
            }
            
            // 检查数据库连接
            $connection = Db::connect();
            if (!$connection) {
                $this->issues[] = [
                    'type' => 'database_connection_failed',
                    'severity' => 'critical',
                    'message' => '数据库连接失败'
                ];
            }
            
        } catch (\Exception $e) {
            $this->issues[] = [
                'type' => 'database_error',
                'severity' => 'critical',
                'message' => '数据库检查失败: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * 检查异常访问
     */
    private function checkAnomalousAccess()
    {
        echo "检查异常访问...\n";
        
        try {
            // 检查最近24小时的失败登录
            $failedLogins = Db::name('operation_logs')
                ->where('action', 'login_failed')
                ->where('created_at', '>', date('Y-m-d H:i:s', time() - 86400))
                ->group('ip_address')
                ->field('ip_address, count(*) as count')
                ->having('count > 10')
                ->select();
                
            foreach ($failedLogins as $log) {
                $this->issues[] = [
                    'type' => 'suspicious_login_attempts',
                    'severity' => 'medium',
                    'message' => "IP地址 {$log['ip_address']} 在24小时内有 {$log['count']} 次失败登录",
                    'ip' => $log['ip_address'],
                    'count' => $log['count']
                ];
            }
            
            // 检查异常访问时间
            $nightAccess = Db::name('operation_logs')
                ->where('created_at', '>', date('Y-m-d H:i:s', time() - 86400))
                ->where('created_at', 'regexp', ' 0[0-6]:')
                ->count();
                
            if ($nightAccess > 20) {
                $this->issues[] = [
                    'type' => 'unusual_access_time',
                    'severity' => 'low',
                    'message' => "24小时内有 {$nightAccess} 次深夜访问（00:00-06:59）"
                ];
            }
            
            // 检查高频访问IP
            $highFrequencyIPs = Db::name('operation_logs')
                ->where('created_at', '>', date('Y-m-d H:i:s', time() - 3600))
                ->group('ip_address')
                ->field('ip_address, count(*) as count')
                ->having('count > 100')
                ->select();
                
            foreach ($highFrequencyIPs as $log) {
                $this->issues[] = [
                    'type' => 'high_frequency_access',
                    'severity' => 'medium',
                    'message' => "IP地址 {$log['ip_address']} 在1小时内访问 {$log['count']} 次",
                    'ip' => $log['ip_address'],
                    'count' => $log['count']
                ];
            }
            
        } catch (\Exception $e) {
            $this->issues[] = [
                'type' => 'access_check_error',
                'severity' => 'medium',
                'message' => '异常访问检查失败: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * 检查系统资源
     */
    private function checkSystemResources()
    {
        echo "检查系统资源...\n";
        
        // 检查磁盘空间
        $diskFree = disk_free_space('.');
        $diskTotal = disk_total_space('.');
        $diskUsage = ($diskTotal - $diskFree) / $diskTotal * 100;
        
        if ($diskUsage > 90) {
            $this->issues[] = [
                'type' => 'disk_space_critical',
                'severity' => 'critical',
                'message' => sprintf('磁盘使用率过高: %.1f%%', $diskUsage)
            ];
        } elseif ($diskUsage > 80) {
            $this->issues[] = [
                'type' => 'disk_space_warning',
                'severity' => 'medium',
                'message' => sprintf('磁盘使用率较高: %.1f%%', $diskUsage)
            ];
        }
        
        // 检查内存使用
        if (function_exists('memory_get_usage')) {
            $memoryUsage = memory_get_usage(true);
            $memoryLimit = ini_get('memory_limit');
            
            if ($memoryLimit !== '-1') {
                $memoryLimitBytes = $this->parseMemoryLimit($memoryLimit);
                $memoryUsagePercent = $memoryUsage / $memoryLimitBytes * 100;
                
                if ($memoryUsagePercent > 80) {
                    $this->issues[] = [
                        'type' => 'memory_usage_high',
                        'severity' => 'medium',
                        'message' => sprintf('内存使用率较高: %.1f%%', $memoryUsagePercent)
                    ];
                }
            }
        }
    }
    
    /**
     * 检查SSL证书
     */
    private function checkSSLCertificate()
    {
        echo "检查SSL证书...\n";
        
        $domain = env('APP_DOMAIN', 'localhost');
        if ($domain === 'localhost') {
            return;
        }
        
        $context = stream_context_create([
            'ssl' => [
                'capture_peer_cert' => true,
                'verify_peer' => false,
                'verify_peer_name' => false,
            ],
        ]);
        
        $socket = @stream_socket_client(
            "ssl://{$domain}:443",
            $errno,
            $errstr,
            30,
            STREAM_CLIENT_CONNECT,
            $context
        );
        
        if ($socket) {
            $cert = stream_context_get_params($socket)['options']['ssl']['peer_certificate'];
            $certInfo = openssl_x509_parse($cert);
            
            $expiryTime = $certInfo['validTo_time_t'];
            $daysUntilExpiry = ($expiryTime - time()) / 86400;
            
            if ($daysUntilExpiry < 7) {
                $this->issues[] = [
                    'type' => 'ssl_cert_expiring_soon',
                    'severity' => 'critical',
                    'message' => sprintf('SSL证书将在 %.0f 天后过期', $daysUntilExpiry)
                ];
            } elseif ($daysUntilExpiry < 30) {
                $this->issues[] = [
                    'type' => 'ssl_cert_expiring',
                    'severity' => 'medium',
                    'message' => sprintf('SSL证书将在 %.0f 天后过期', $daysUntilExpiry)
                ];
            }
            
            fclose($socket);
        } else {
            $this->issues[] = [
                'type' => 'ssl_cert_check_failed',
                'severity' => 'medium',
                'message' => 'SSL证书检查失败: ' . $errstr
            ];
        }
    }
    
    /**
     * 检查备份状态
     */
    private function checkBackupStatus()
    {
        echo "检查备份状态...\n";
        
        $backupDir = '/var/backups/password-manager/';
        if (!is_dir($backupDir)) {
            $this->issues[] = [
                'type' => 'backup_dir_missing',
                'severity' => 'high',
                'message' => '备份目录不存在'
            ];
            return;
        }
        
        // 检查最近的备份文件
        $backupFiles = glob($backupDir . 'database_*.sql');
        if (empty($backupFiles)) {
            $this->issues[] = [
                'type' => 'no_backup_found',
                'severity' => 'high',
                'message' => '未找到数据库备份文件'
            ];
            return;
        }
        
        $latestBackup = max($backupFiles);
        $backupTime = filemtime($latestBackup);
        $hoursSinceBackup = (time() - $backupTime) / 3600;
        
        if ($hoursSinceBackup > 48) {
            $this->issues[] = [
                'type' => 'backup_outdated',
                'severity' => 'medium',
                'message' => sprintf('最近的备份已超过 %.1f 小时', $hoursSinceBackup)
            ];
        }
    }
    
    /**
     * 生成安全报告
     */
    private function generateReport()
    {
        $report = [
            'timestamp' => date('Y-m-d H:i:s'),
            'total_issues' => count($this->issues),
            'critical_issues' => count(array_filter($this->issues, function($issue) {
                return $issue['severity'] === 'critical';
            })),
            'high_issues' => count(array_filter($this->issues, function($issue) {
                return $issue['severity'] === 'high';
            })),
            'medium_issues' => count(array_filter($this->issues, function($issue) {
                return $issue['severity'] === 'medium';
            })),
            'low_issues' => count(array_filter($this->issues, function($issue) {
                return $issue['severity'] === 'low';
            })),
            'issues' => $this->issues
        ];
        
        $reportFile = '/var/log/password-manager/security-report-' . date('Y-m-d-H-i-s') . '.json';
        @mkdir(dirname($reportFile), 0755, true);
        file_put_contents($reportFile, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        echo "安全报告已生成: {$reportFile}\n";
    }
    
    /**
     * 发送安全告警
     */
    private function sendAlert()
    {
        $criticalIssues = array_filter($this->issues, function($issue) {
            return $issue['severity'] === 'critical';
        });
        
        $highIssues = array_filter($this->issues, function($issue) {
            return $issue['severity'] === 'high';
        });
        
        if (!empty($criticalIssues) || !empty($highIssues)) {
            $message = "密码管理系统安全告警\n\n";
            $message .= "检查时间: " . date('Y-m-d H:i:s') . "\n";
            $message .= "严重问题: " . count($criticalIssues) . " 个\n";
            $message .= "高危问题: " . count($highIssues) . " 个\n\n";
            
            $message .= "问题详情:\n";
            foreach (array_merge($criticalIssues, $highIssues) as $issue) {
                $message .= "- [{$issue['severity']}] {$issue['message']}\n";
            }
            
            // 记录到系统日志
            error_log($message);
            
            // 这里可以集成邮件发送、短信通知等
            echo "安全告警已触发\n";
        }
    }
    
    /**
     * 检查文件是否可通过Web访问
     */
    private function isWebAccessible($file)
    {
        // 简化实现，实际应用中可以发送HTTP请求检查
        return false;
    }
    
    /**
     * 解析内存限制
     */
    private function parseMemoryLimit($limit)
    {
        $limit = trim($limit);
        $last = strtolower($limit[strlen($limit) - 1]);
        $limit = (int) $limit;
        
        switch ($last) {
            case 'g':
                $limit *= 1024;
            case 'm':
                $limit *= 1024;
            case 'k':
                $limit *= 1024;
        }
        
        return $limit;
    }
}

// 运行安全监控
if (php_sapi_name() === 'cli') {
    $monitor = new SecurityMonitor();
    $monitor->runSecurityCheck();
}