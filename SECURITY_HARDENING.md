# 系统安全加固指南

## 概述

本文档提供了多用户密码管理系统的安全加固措施，包括生产环境配置、安全最佳实践和防护策略。

## 生产环境安全配置

### 1. 应用配置安全加固

#### 关闭调试模式

编辑 `application/config.php`：

```php
<?php
return [
    // 生产环境必须关闭调试模式
    'app_debug'              => false,
    'app_trace'              => false,
    
    // 错误信息不显示详细内容
    'show_error_msg'         => false,
    'error_message'          => '系统繁忙，请稍后再试',
    
    // 关闭异常详细信息
    'exception_tmpl'         => '',
];
```

#### 安全的会话配置

```php
'session' => [
    'prefix'         => 'pm_secure_',
    'type'           => 'redis', // 推荐使用Redis
    'auto_start'     => true,
    'expire'         => 3600,    // 1小时过期
    'secure'         => true,    // 仅HTTPS传输
    'httponly'       => true,    // 防止XSS攻击
    'samesite'       => 'strict', // 防止CSRF攻击
],
```

#### 安全的Cookie配置

```php
'cookie' => [
    'prefix'    => 'pm_',
    'expire'    => 0,
    'path'      => '/',
    'domain'    => '.yourdomain.com',
    'secure'    => true,     // 仅HTTPS传输
    'httponly'  => true,     // 防止XSS
    'samesite'  => 'strict', // 防止CSRF
    'setcookie' => true,
],
```

### 2. 环境变量安全配置

创建生产环境 `.env` 文件：

```ini
# 应用配置 - 生产环境
APP_DEBUG = false
APP_TRACE = false

# 数据库配置 - 使用强密码
DATABASE_TYPE = mysql
DATABASE_HOSTNAME = 127.0.0.1
DATABASE_DATABASE = password_manager_prod
DATABASE_USERNAME = pm_prod_user
DATABASE_PASSWORD = your_very_strong_database_password_here
DATABASE_HOSTPORT = 3306
DATABASE_CHARSET = utf8mb4
DATABASE_PREFIX = pm_

# 缓存配置 - 使用Redis
CACHE_TYPE = Redis
CACHE_HOST = 127.0.0.1
CACHE_PORT = 6379
CACHE_PASSWORD = your_redis_password
CACHE_SELECT = 1

# 会话配置 - 使用Redis
SESSION_TYPE = redis
SESSION_PREFIX = pm_secure_
SESSION_EXPIRE = 3600

# 腾讯云配置 - 生产环境密钥
TENCENT_SECRET_ID = your_production_secret_id
TENCENT_SECRET_KEY = your_production_secret_key
TENCENT_REGION = ap-beijing

# 加密配置 - 强加密密钥
ENCRYPTION_KEY = your_32_character_production_encryption_key
ENCRYPTION_METHOD = AES-256-CBC

# 安全配置
FORCE_HTTPS = true
CSRF_TOKEN_NAME = __token__
CSRF_TOKEN_EXPIRE = 3600

# 文件上传配置
UPLOAD_PATH = /var/uploads/password-manager/
MAX_FILE_SIZE = 2097152
ALLOWED_EXTENSIONS = jpg,jpeg,png,gif

# 日志配置
LOG_LEVEL = error
LOG_PATH = /var/log/password-manager/
```

### 3. Web服务器安全配置

#### Apache安全配置

创建 `security.conf`：

```apache
# 隐藏服务器信息
ServerTokens Prod
ServerSignature Off

# 安全头部
Header always set X-Content-Type-Options nosniff
Header always set X-Frame-Options DENY
Header always set X-XSS-Protection "1; mode=block"
Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains; preload"
Header always set Content-Security-Policy "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'self'"
Header always set Referrer-Policy "strict-origin-when-cross-origin"

# 禁用不安全的HTTP方法
<LimitExcept GET POST HEAD>
    Require all denied
</LimitExcept>

# 禁止访问敏感文件
<FilesMatch "\.(env|ini|log|sh|sql|conf)$">
    Require all denied
</FilesMatch>

# 禁止访问隐藏文件
<FilesMatch "^\.">
    Require all denied
</FilesMatch>

# 禁止目录浏览
Options -Indexes

# 防止信息泄露
<FilesMatch "\.(php|html)$">
    Header set X-Powered-By ""
</FilesMatch>
```

#### Nginx安全配置

```nginx
# 隐藏Nginx版本
server_tokens off;

# 安全头部
add_header X-Frame-Options DENY always;
add_header X-Content-Type-Options nosniff always;
add_header X-XSS-Protection "1; mode=block" always;
add_header Strict-Transport-Security "max-age=31536000; includeSubDomains; preload" always;
add_header Content-Security-Policy "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'self'" always;
add_header Referrer-Policy "strict-origin-when-cross-origin" always;

# 限制请求方法
if ($request_method !~ ^(GET|HEAD|POST)$ ) {
    return 405;
}

# 禁止访问敏感文件
location ~ /\.(env|ini|log|sh|sql|conf) {
    deny all;
    return 404;
}

# 禁止访问隐藏文件
location ~ /\. {
    deny all;
    return 404;
}

# 限制文件上传大小
client_max_body_size 2M;

# 防止缓冲区溢出
client_body_buffer_size 1K;
client_header_buffer_size 1k;
large_client_header_buffers 2 1k;

# 超时设置
client_body_timeout 10;
client_header_timeout 10;
keepalive_timeout 5 5;
send_timeout 10;
```

### 4. 数据库安全配置

#### MySQL安全配置

```sql
-- 创建专用数据库用户
CREATE USER 'pm_prod_user'@'localhost' IDENTIFIED BY 'very_strong_password_here';

-- 授予最小必要权限
GRANT SELECT, INSERT, UPDATE, DELETE ON password_manager_prod.* TO 'pm_prod_user'@'localhost';
GRANT CREATE, ALTER, DROP, INDEX ON password_manager_prod.* TO 'pm_prod_user'@'localhost';

-- 刷新权限
FLUSH PRIVILEGES;

-- 删除测试数据库和用户
DROP DATABASE IF EXISTS test;
DELETE FROM mysql.user WHERE User='';
DELETE FROM mysql.user WHERE User='root' AND Host NOT IN ('localhost', '127.0.0.1', '::1');

-- 设置安全配置
SET GLOBAL sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO';
```

#### my.cnf安全配置

```ini
[mysqld]
# 绑定本地地址
bind-address = 127.0.0.1

# 禁用远程root登录
skip-networking

# 启用日志
general_log = 1
general_log_file = /var/log/mysql/general.log
log_error = /var/log/mysql/error.log
slow_query_log = 1
slow_query_log_file = /var/log/mysql/slow.log
long_query_time = 2

# 安全设置
local-infile = 0
skip-show-database
safe-user-create = 1

# 性能和安全平衡
max_connections = 100
max_user_connections = 50
```

## 应用层安全加固

### 1. 输入验证和过滤

创建 `application/common/service/SecurityService.php`：

```php
<?php
namespace app\common\service;

class SecurityService
{
    /**
     * 输入数据清理和验证
     */
    public static function sanitizeInput($input, $type = 'string')
    {
        switch ($type) {
            case 'email':
                return filter_var($input, FILTER_SANITIZE_EMAIL);
            case 'url':
                return filter_var($input, FILTER_SANITIZE_URL);
            case 'int':
                return filter_var($input, FILTER_SANITIZE_NUMBER_INT);
            case 'string':
            default:
                return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
        }
    }
    
    /**
     * SQL注入防护
     */
    public static function preventSQLInjection($input)
    {
        $dangerous_chars = ['\'', '"', ';', '--', '/*', '*/', 'xp_', 'sp_'];
        foreach ($dangerous_chars as $char) {
            if (stripos($input, $char) !== false) {
                return false;
            }
        }
        return true;
    }
    
    /**
     * XSS防护
     */
    public static function preventXSS($input)
    {
        $input = preg_replace('/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/mi', '', $input);
        $input = preg_replace('/<iframe\b[^<]*(?:(?!<\/iframe>)<[^<]*)*<\/iframe>/mi', '', $input);
        $input = preg_replace('/javascript:/i', '', $input);
        $input = preg_replace('/on\w+\s*=/i', '', $input);
        return $input;
    }
    
    /**
     * CSRF令牌验证
     */
    public static function validateCSRFToken($token)
    {
        $sessionToken = session('__token__');
        return $token && $sessionToken && hash_equals($sessionToken, $token);
    }
    
    /**
     * 生成安全的随机字符串
     */
    public static function generateSecureToken($length = 32)
    {
        return bin2hex(random_bytes($length / 2));
    }
    
    /**
     * IP地址验证和过滤
     */
    public static function validateIP($ip)
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }
    
    /**
     * 检测异常访问模式
     */
    public static function detectAnomalousAccess($userId, $ip, $userAgent)
    {
        // 检查短时间内多次失败登录
        $failedAttempts = \think\Db::name('operation_logs')
            ->where('user_id', $userId)
            ->where('action', 'login_failed')
            ->where('ip_address', $ip)
            ->where('created_at', '>', date('Y-m-d H:i:s', time() - 300)) // 5分钟内
            ->count();
            
        if ($failedAttempts >= 5) {
            return 'too_many_failed_attempts';
        }
        
        // 检查异常IP地址
        $recentIPs = \think\Db::name('operation_logs')
            ->where('user_id', $userId)
            ->where('created_at', '>', date('Y-m-d H:i:s', time() - 86400)) // 24小时内
            ->column('ip_address');
            
        if (!in_array($ip, $recentIPs) && count($recentIPs) > 0) {
            return 'unusual_ip_address';
        }
        
        return false;
    }
}
```

### 2. 安全中间件增强

更新 `application/http/middleware/Auth.php`：

```php
<?php
namespace app\http\middleware;

use app\common\service\SecurityService;
use app\common\service\LogService;

class Auth
{
    public function handle($request, \Closure $next)
    {
        // 检查用户登录状态
        $userId = session('user_id');
        if (!$userId) {
            return redirect('/login');
        }
        
        // 安全检查
        $ip = $request->ip();
        $userAgent = $request->header('User-Agent');
        
        // 检测异常访问
        $anomaly = SecurityService::detectAnomalousAccess($userId, $ip, $userAgent);
        if ($anomaly) {
            LogService::logSecurity($userId, 'anomalous_access_detected', [
                'type' => $anomaly,
                'ip' => $ip,
                'user_agent' => $userAgent
            ]);
            
            // 根据异常类型采取不同措施
            switch ($anomaly) {
                case 'too_many_failed_attempts':
                    session('user_id', null);
                    return json(['code' => 429, 'msg' => '访问频率过高，请稍后再试']);
                case 'unusual_ip_address':
                    // 要求额外验证
                    session('require_additional_auth', true);
                    break;
            }
        }
        
        // CSRF保护
        if ($request->isPost()) {
            $token = $request->param('__token__');
            if (!SecurityService::validateCSRFToken($token)) {
                return json(['code' => 403, 'msg' => 'CSRF令牌验证失败']);
            }
        }
        
        // 记录访问日志
        LogService::logAccess($userId, $request->pathinfo(), $ip, $userAgent);
        
        return $next($request);
    }
}
```

### 3. 加密服务增强

更新 `application/common/service/EncryptionService.php`：

```php
<?php
namespace app\common\service;

class EncryptionService
{
    private static $key;
    private static $method = 'AES-256-CBC';
    
    public static function init()
    {
        self::$key = env('ENCRYPTION_KEY');
        if (!self::$key || strlen(self::$key) !== 32) {
            throw new \Exception('加密密钥配置错误');
        }
    }
    
    /**
     * 加密数据
     */
    public static function encrypt($data)
    {
        self::init();
        
        $iv = random_bytes(16);
        $encrypted = openssl_encrypt($data, self::$method, self::$key, 0, $iv);
        
        if ($encrypted === false) {
            throw new \Exception('数据加密失败');
        }
        
        // 添加完整性校验
        $hmac = hash_hmac('sha256', $encrypted, self::$key);
        
        return base64_encode($iv . $hmac . $encrypted);
    }
    
    /**
     * 解密数据
     */
    public static function decrypt($encryptedData)
    {
        self::init();
        
        $data = base64_decode($encryptedData);
        if ($data === false) {
            throw new \Exception('数据格式错误');
        }
        
        $iv = substr($data, 0, 16);
        $hmac = substr($data, 16, 64);
        $encrypted = substr($data, 80);
        
        // 验证完整性
        $expectedHmac = hash_hmac('sha256', $encrypted, self::$key);
        if (!hash_equals($hmac, $expectedHmac)) {
            throw new \Exception('数据完整性验证失败');
        }
        
        $decrypted = openssl_decrypt($encrypted, self::$method, self::$key, 0, $iv);
        
        if ($decrypted === false) {
            throw new \Exception('数据解密失败');
        }
        
        return $decrypted;
    }
    
    /**
     * 生成安全的密码哈希
     */
    public static function hashPassword($password)
    {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536, // 64 MB
            'time_cost' => 4,       // 4 iterations
            'threads' => 3,         // 3 threads
        ]);
    }
    
    /**
     * 验证密码
     */
    public static function verifyPassword($password, $hash)
    {
        return password_verify($password, $hash);
    }
}
```

## 系统监控和告警

### 1. 安全监控脚本

创建 `security_monitor.php`：

```php
<?php
require_once 'think';

use app\common\service\LogService;
use app\common\service\SecurityService;

class SecurityMonitor
{
    /**
     * 检查系统安全状态
     */
    public function checkSystemSecurity()
    {
        $issues = [];
        
        // 检查文件权限
        $issues = array_merge($issues, $this->checkFilePermissions());
        
        // 检查配置安全性
        $issues = array_merge($issues, $this->checkConfigSecurity());
        
        // 检查数据库安全
        $issues = array_merge($issues, $this->checkDatabaseSecurity());
        
        // 检查异常访问
        $issues = array_merge($issues, $this->checkAnomalousAccess());
        
        return $issues;
    }
    
    private function checkFilePermissions()
    {
        $issues = [];
        $criticalFiles = [
            '.env' => '600',
            'application/config.php' => '644',
            'runtime/' => '755',
        ];
        
        foreach ($criticalFiles as $file => $expectedPerm) {
            if (file_exists($file)) {
                $actualPerm = substr(sprintf('%o', fileperms($file)), -3);
                if ($actualPerm !== $expectedPerm) {
                    $issues[] = "文件权限异常: {$file} 当前权限 {$actualPerm}，应为 {$expectedPerm}";
                }
            }
        }
        
        return $issues;
    }
    
    private function checkConfigSecurity()
    {
        $issues = [];
        
        // 检查调试模式
        if (config('app_debug')) {
            $issues[] = "生产环境不应开启调试模式";
        }
        
        // 检查HTTPS强制
        if (!env('FORCE_HTTPS')) {
            $issues[] = "未启用HTTPS强制跳转";
        }
        
        // 检查加密密钥
        $encKey = env('ENCRYPTION_KEY');
        if (!$encKey || strlen($encKey) !== 32) {
            $issues[] = "加密密钥配置不正确";
        }
        
        return $issues;
    }
    
    private function checkDatabaseSecurity()
    {
        $issues = [];
        
        try {
            // 检查数据库连接安全性
            $config = config('database');
            if ($config['username'] === 'root') {
                $issues[] = "不应使用root用户连接数据库";
            }
            
            // 检查弱密码
            if (strlen($config['password']) < 12) {
                $issues[] = "数据库密码强度不足";
            }
            
        } catch (\Exception $e) {
            $issues[] = "数据库连接检查失败: " . $e->getMessage();
        }
        
        return $issues;
    }
    
    private function checkAnomalousAccess()
    {
        $issues = [];
        
        // 检查最近24小时的异常访问
        $anomalousLogs = \think\Db::name('operation_logs')
            ->where('action', 'like', '%failed%')
            ->where('created_at', '>', date('Y-m-d H:i:s', time() - 86400))
            ->group('ip_address')
            ->having('count(*) > 10')
            ->select();
            
        foreach ($anomalousLogs as $log) {
            $issues[] = "IP地址 {$log['ip_address']} 在24小时内有大量失败访问";
        }
        
        return $issues;
    }
    
    /**
     * 发送安全告警
     */
    public function sendSecurityAlert($issues)
    {
        if (empty($issues)) {
            return;
        }
        
        $message = "系统安全检查发现以下问题:\n\n";
        foreach ($issues as $issue) {
            $message .= "- " . $issue . "\n";
        }
        
        // 记录到日志
        LogService::logSecurity(0, 'security_check_failed', ['issues' => $issues]);
        
        // 发送邮件告警（需要配置邮件服务）
        // $this->sendEmailAlert($message);
        
        echo $message;
    }
}

// 运行安全检查
$monitor = new SecurityMonitor();
$issues = $monitor->checkSystemSecurity();
$monitor->sendSecurityAlert($issues);
```

### 2. 自动化安全检查脚本

创建 `security_check.sh`：

```bash
#!/bin/bash

# 多用户密码管理系统安全检查脚本

echo "开始系统安全检查..."

# 检查文件权限
echo "检查文件权限..."
find /var/www/password-manager -name "*.php" -perm /o+w -exec echo "警告: {} 文件对其他用户可写" \;
find /var/www/password-manager -name ".env*" ! -perm 600 -exec echo "警告: {} 权限不正确" \;

# 检查敏感文件是否可访问
echo "检查敏感文件访问权限..."
curl -s -o /dev/null -w "%{http_code}" http://localhost/.env | grep -q "200" && echo "警告: .env文件可通过Web访问"
curl -s -o /dev/null -w "%{http_code}" http://localhost/application/config.php | grep -q "200" && echo "警告: 配置文件可通过Web访问"

# 检查SSL证书
echo "检查SSL证书..."
openssl s_client -connect localhost:443 -servername yourdomain.com < /dev/null 2>/dev/null | openssl x509 -noout -dates | grep "notAfter" | awk -F= '{print "SSL证书到期时间: " $2}'

# 检查系统更新
echo "检查系统更新..."
apt list --upgradable 2>/dev/null | grep -c upgradable | xargs echo "可更新的软件包数量:"

# 检查防火墙状态
echo "检查防火墙状态..."
ufw status | head -1

# 检查异常进程
echo "检查异常进程..."
ps aux | grep -E "(nc|netcat|ncat)" | grep -v grep && echo "警告: 发现可疑网络工具进程"

# 检查登录失败记录
echo "检查登录失败记录..."
grep "Failed password" /var/log/auth.log | tail -5

# 运行PHP安全检查
echo "运行应用安全检查..."
php /var/www/password-manager/security_monitor.php

echo "安全检查完成"
```

### 3. 定时安全任务

创建 crontab 任务：

```bash
# 编辑crontab
crontab -e

# 添加以下任务
# 每小时运行一次安全检查
0 * * * * /var/www/password-manager/security_check.sh >> /var/log/security-check.log 2>&1

# 每天凌晨2点清理过期日志
0 2 * * * find /var/www/password-manager/runtime/log -name "*.log" -mtime +30 -delete

# 每天凌晨3点备份数据库
0 3 * * * /usr/local/bin/backup-password-manager.sh

# 每周检查SSL证书到期时间
0 0 * * 0 openssl s_client -connect yourdomain.com:443 -servername yourdomain.com < /dev/null 2>/dev/null | openssl x509 -noout -checkend 2592000 || echo "SSL证书将在30天内到期" | mail -s "SSL证书到期提醒" admin@yourdomain.com
```

## 应急响应计划

### 1. 安全事件响应流程

创建 `INCIDENT_RESPONSE.md`：

```markdown
# 安全事件应急响应计划

## 事件分类

### 高危事件
- 数据泄露
- 系统被入侵
- 恶意代码注入
- 大规模DDoS攻击

### 中危事件
- 异常访问模式
- 权限提升尝试
- 配置文件被修改
- 服务异常中断

### 低危事件
- 登录失败次数异常
- 文件权限变更
- 性能异常

## 应急响应步骤

### 1. 事件发现和确认
- 监控系统告警
- 用户报告异常
- 定期安全检查发现

### 2. 事件评估和分类
- 确定事件类型和严重程度
- 评估影响范围
- 确定响应优先级

### 3. 立即响应措施
- 隔离受影响系统
- 保护现场证据
- 通知相关人员

### 4. 详细调查
- 分析日志文件
- 确定攻击向量
- 评估损失程度

### 5. 恢复和修复
- 修复安全漏洞
- 恢复系统服务
- 加强防护措施

### 6. 事后总结
- 编写事件报告
- 更新安全策略
- 改进监控机制
```

### 2. 紧急处理脚本

创建 `emergency_response.sh`：

```bash
#!/bin/bash

# 紧急安全响应脚本

case "$1" in
    "lockdown")
        echo "执行系统锁定..."
        # 禁用Web访问
        systemctl stop apache2 nginx
        # 禁用数据库外部连接
        iptables -A INPUT -p tcp --dport 3306 -j DROP
        # 记录锁定时间
        echo "$(date): 系统已锁定" >> /var/log/emergency.log
        ;;
    "unlock")
        echo "解除系统锁定..."
        systemctl start apache2 nginx
        iptables -D INPUT -p tcp --dport 3306 -j DROP
        echo "$(date): 系统锁定已解除" >> /var/log/emergency.log
        ;;
    "backup")
        echo "执行紧急备份..."
        /usr/local/bin/backup-password-manager.sh
        ;;
    "logs")
        echo "收集安全日志..."
        tar -czf /tmp/security-logs-$(date +%Y%m%d-%H%M%S).tar.gz \
            /var/log/apache2/ \
            /var/log/nginx/ \
            /var/log/mysql/ \
            /var/www/password-manager/runtime/log/
        ;;
    *)
        echo "用法: $0 {lockdown|unlock|backup|logs}"
        exit 1
        ;;
esac
```

## 安全审计

### 1. 定期安全审计清单

```markdown
# 安全审计清单

## 每日检查
- [ ] 检查系统日志异常
- [ ] 验证备份完整性
- [ ] 监控系统资源使用
- [ ] 检查SSL证书状态

## 每周检查
- [ ] 审查用户访问日志
- [ ] 检查文件完整性
- [ ] 更新安全补丁
- [ ] 测试备份恢复

## 每月检查
- [ ] 全面安全扫描
- [ ] 权限审计
- [ ] 密码策略检查
- [ ] 安全配置审查

## 每季度检查
- [ ] 渗透测试
- [ ] 代码安全审计
- [ ] 灾难恢复演练
- [ ] 安全培训更新
```

### 2. 自动化审计脚本

创建 `security_audit.php`：

```php
<?php
require_once 'think';

class SecurityAudit
{
    public function runFullAudit()
    {
        $report = [
            'timestamp' => date('Y-m-d H:i:s'),
            'user_audit' => $this->auditUsers(),
            'permission_audit' => $this->auditPermissions(),
            'data_audit' => $this->auditDataIntegrity(),
            'access_audit' => $this->auditAccessPatterns(),
        ];
        
        $this->generateReport($report);
        return $report;
    }
    
    private function auditUsers()
    {
        // 审计用户账户
        $users = \think\Db::name('users')->select();
        $issues = [];
        
        foreach ($users as $user) {
            // 检查长期未登录用户
            $lastLogin = \think\Db::name('operation_logs')
                ->where('user_id', $user['id'])
                ->where('action', 'login')
                ->order('created_at desc')
                ->value('created_at');
                
            if (!$lastLogin || strtotime($lastLogin) < time() - 90 * 86400) {
                $issues[] = "用户 {$user['username']} 超过90天未登录";
            }
            
            // 检查弱密码（基于长度）
            if (strlen($user['password_hash']) < 60) {
                $issues[] = "用户 {$user['username']} 可能使用弱密码";
            }
        }
        
        return $issues;
    }
    
    private function auditPermissions()
    {
        // 审计权限分配
        $permissions = \think\Db::name('group_permissions')
            ->alias('gp')
            ->join('groups g', 'gp.group_id = g.id')
            ->join('users u', 'gp.user_id = u.id')
            ->field('gp.*, g.name as group_name, u.username')
            ->select();
            
        $issues = [];
        
        foreach ($permissions as $perm) {
            // 检查长期未使用的权限
            $lastAccess = \think\Db::name('operation_logs')
                ->where('user_id', $perm['user_id'])
                ->where('resource_type', 'group')
                ->where('resource_id', $perm['group_id'])
                ->order('created_at desc')
                ->value('created_at');
                
            if (!$lastAccess || strtotime($lastAccess) < time() - 60 * 86400) {
                $issues[] = "用户 {$perm['username']} 对分组 {$perm['group_name']} 的权限60天未使用";
            }
        }
        
        return $issues;
    }
    
    private function auditDataIntegrity()
    {
        // 审计数据完整性
        $issues = [];
        
        // 检查孤立数据
        $orphanEntries = \think\Db::name('entries')
            ->alias('e')
            ->leftJoin('users u', 'e.user_id = u.id')
            ->where('u.id', 'null')
            ->count();
            
        if ($orphanEntries > 0) {
            $issues[] = "发现 {$orphanEntries} 个孤立的密码条目";
        }
        
        // 检查数据加密状态
        $unencryptedPasswords = \think\Db::name('entries')
            ->where('password_encrypted', 'like', '%{%')
            ->count();
            
        if ($unencryptedPasswords > 0) {
            $issues[] = "发现 {$unencryptedPasswords} 个可能未加密的密码";
        }
        
        return $issues;
    }
    
    private function auditAccessPatterns()
    {
        // 审计访问模式
        $issues = [];
        
        // 检查异常访问时间
        $nightAccess = \think\Db::name('operation_logs')
            ->where('created_at', '>', date('Y-m-d H:i:s', time() - 86400))
            ->where('created_at', 'like', '% 0[0-6]:%')
            ->count();
            
        if ($nightAccess > 10) {
            $issues[] = "24小时内有 {$nightAccess} 次深夜访问";
        }
        
        // 检查异常IP访问
        $suspiciousIPs = \think\Db::name('operation_logs')
            ->where('created_at', '>', date('Y-m-d H:i:s', time() - 86400))
            ->group('ip_address')
            ->having('count(*) > 100')
            ->column('ip_address');
            
        foreach ($suspiciousIPs as $ip) {
            $issues[] = "IP地址 {$ip} 在24小时内访问超过100次";
        }
        
        return $issues;
    }
    
    private function generateReport($report)
    {
        $reportFile = '/var/log/password-manager/security-audit-' . date('Y-m-d') . '.json';
        file_put_contents($reportFile, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        echo "安全审计报告已生成: {$reportFile}\n";
        
        // 如果发现问题，发送告警
        $totalIssues = array_sum(array_map('count', array_filter($report, 'is_array')));
        if ($totalIssues > 0) {
            echo "发现 {$totalIssues} 个安全问题，请及时处理\n";
        }
    }
}

// 运行安全审计
$audit = new SecurityAudit();
$audit->runFullAudit();
```

---

**重要提醒**: 
1. 所有密码和密钥请使用强随机字符串
2. 定期更新系统和依赖组件
3. 建立完善的监控和告警机制
4. 定期进行安全培训和演练
5. 保持安全配置的持续更新和优化