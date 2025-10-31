<?php
/**
 * 生产环境安全配置文件
 * 此文件包含生产环境的安全配置设置
 */

return [
    // +----------------------------------------------------------------------
    // | 应用安全设置
    // +----------------------------------------------------------------------

    // 生产环境必须关闭调试模式
    'app_debug'              => false,
    'app_trace'              => false,
    
    // 错误信息不显示详细内容
    'show_error_msg'         => false,
    'error_message'          => '系统繁忙，请稍后再试',
    
    // 关闭异常详细信息显示
    'exception_tmpl'         => '',

    // +----------------------------------------------------------------------
    // | 会话安全设置
    // +----------------------------------------------------------------------

    'session' => [
        'id'             => '',
        'var_session_id' => '',
        'prefix'         => 'pm_secure_',
        'type'           => 'redis', // 生产环境推荐使用Redis
        'auto_start'     => true,
        'expire'         => 3600,    // 1小时过期
        
        // Redis配置
        'host'           => '127.0.0.1',
        'port'           => 6379,
        'password'       => env('REDIS_PASSWORD', ''),
        'select'         => 1,
        'timeout'        => 0,
        'persistent'     => false,
        
        // 安全选项
        'secure'         => true,    // 仅HTTPS传输
        'httponly'       => true,    // 防止XSS攻击
        'samesite'       => 'strict', // 防止CSRF攻击
    ],

    // +----------------------------------------------------------------------
    // | Cookie安全设置
    // +----------------------------------------------------------------------
    
    'cookie' => [
        'prefix'    => 'pm_',
        'expire'    => 0,
        'path'      => '/',
        'domain'    => env('COOKIE_DOMAIN', ''),
        'secure'    => true,     // 仅HTTPS传输
        'httponly'  => true,     // 防止XSS
        'samesite'  => 'strict', // 防止CSRF
        'setcookie' => true,
    ],

    // +----------------------------------------------------------------------
    // | 缓存安全设置
    // +----------------------------------------------------------------------

    'cache' => [
        'type'     => 'Redis',
        'host'     => '127.0.0.1',
        'port'     => 6379,
        'password' => env('REDIS_PASSWORD', ''),
        'select'   => 0,
        'timeout'  => 0,
        'expire'   => 3600,
        'persistent' => false,
        'prefix'   => 'pm_cache_',
    ],

    // +----------------------------------------------------------------------
    // | 日志安全设置
    // +----------------------------------------------------------------------

    'log' => [
        'type'  => 'File',
        'path'  => env('LOG_PATH', LOG_PATH),
        'level' => ['error', 'alert', 'critical', 'emergency'], // 生产环境只记录错误日志
        'file_size' => 2097152, // 2MB
        'max_files' => 30,      // 保留30个日志文件
        'json'      => false,
        'format'    => '[%s][%s] %s',
        'realtime_write' => true,
    ],

    // +----------------------------------------------------------------------
    // | 安全中间件配置
    // +----------------------------------------------------------------------

    'middleware' => [
        // 全局中间件
        'app\\http\\middleware\\SecurityHeaders',
        'app\\http\\middleware\\RateLimiter',
        'app\\http\\middleware\\IPFilter',
    ],

    // +----------------------------------------------------------------------
    // | 安全头部配置
    // +----------------------------------------------------------------------

    'security_headers' => [
        'X-Frame-Options' => 'DENY',
        'X-Content-Type-Options' => 'nosniff',
        'X-XSS-Protection' => '1; mode=block',
        'Strict-Transport-Security' => 'max-age=31536000; includeSubDomains; preload',
        'Content-Security-Policy' => "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'self'",
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'geolocation=(), microphone=(), camera=()',
    ],

    // +----------------------------------------------------------------------
    // | 访问控制配置
    // +----------------------------------------------------------------------

    'access_control' => [
        // IP白名单（管理员访问）
        'admin_whitelist' => env('ADMIN_IP_WHITELIST', ''),
        
        // IP黑名单
        'ip_blacklist' => [],
        
        // 访问频率限制
        'rate_limit' => [
            'login' => ['count' => 5, 'time' => 300],      // 5分钟内最多5次登录尝试
            'api' => ['count' => 100, 'time' => 3600],     // 1小时内最多100次API调用
            'general' => ['count' => 1000, 'time' => 3600], // 1小时内最多1000次一般请求
        ],
        
        // 地理位置限制
        'geo_restriction' => [
            'enabled' => false,
            'allowed_countries' => ['CN'], // 仅允许中国IP访问
        ],
    ],

    // +----------------------------------------------------------------------
    // | 加密配置
    // +----------------------------------------------------------------------

    'encryption' => [
        'key' => env('ENCRYPTION_KEY'),
        'method' => 'AES-256-CBC',
        'key_rotation' => [
            'enabled' => true,
            'interval' => 86400 * 30, // 30天轮换一次
        ],
    ],

    // +----------------------------------------------------------------------
    // | 密码策略配置
    // +----------------------------------------------------------------------

    'password_policy' => [
        'min_length' => 8,
        'require_uppercase' => true,
        'require_lowercase' => true,
        'require_numbers' => true,
        'require_symbols' => true,
        'max_age' => 86400 * 90,        // 90天过期
        'history_count' => 5,           // 记住最近5个密码
        'lockout_attempts' => 5,        // 5次失败后锁定
        'lockout_duration' => 1800,     // 锁定30分钟
    ],

    // +----------------------------------------------------------------------
    // | 文件上传安全配置
    // +----------------------------------------------------------------------

    'upload' => [
        'path' => env('UPLOAD_PATH', './uploads/'),
        'max_size' => 2097152, // 2MB
        'allowed_types' => ['jpg', 'jpeg', 'png', 'gif'],
        'scan_virus' => true,
        'quarantine_path' => './quarantine/',
    ],

    // +----------------------------------------------------------------------
    // | 数据库安全配置
    // +----------------------------------------------------------------------

    'database_security' => [
        'query_log' => true,
        'slow_query_log' => true,
        'slow_query_time' => 2,
        'connection_timeout' => 10,
        'read_timeout' => 30,
        'write_timeout' => 30,
    ],

    // +----------------------------------------------------------------------
    // | 监控和告警配置
    // +----------------------------------------------------------------------

    'monitoring' => [
        'enabled' => true,
        'alert_email' => env('ALERT_EMAIL', ''),
        'alert_threshold' => [
            'failed_login' => 10,       // 10次失败登录触发告警
            'error_rate' => 0.05,       // 5%错误率触发告警
            'response_time' => 5000,    // 5秒响应时间触发告警
        ],
        'metrics_retention' => 86400 * 30, // 保留30天监控数据
    ],

    // +----------------------------------------------------------------------
    // | 备份配置
    // +----------------------------------------------------------------------

    'backup' => [
        'enabled' => true,
        'schedule' => '0 2 * * *', // 每天凌晨2点备份
        'retention' => 30,         // 保留30天备份
        'encryption' => true,      // 备份文件加密
        'remote_storage' => [
            'enabled' => false,
            'type' => 'cos',       // 腾讯云COS
            'config' => [],
        ],
    ],

    // +----------------------------------------------------------------------
    // | 审计配置
    // +----------------------------------------------------------------------

    'audit' => [
        'enabled' => true,
        'log_all_actions' => true,
        'sensitive_actions' => [
            'login', 'logout', 'password_change', 'user_create', 'user_delete',
            'group_create', 'group_delete', 'permission_grant', 'permission_revoke',
            'entry_create', 'entry_update', 'entry_delete', 'entry_view',
        ],
        'retention' => 86400 * 365, // 审计日志保留1年
    ],

    // +----------------------------------------------------------------------
    // | 合规配置
    // +----------------------------------------------------------------------

    'compliance' => [
        'gdpr' => [
            'enabled' => true,
            'data_retention' => 86400 * 365 * 2, // 数据保留2年
            'anonymization' => true,
        ],
        'iso27001' => [
            'enabled' => true,
            'security_controls' => true,
        ],
    ],
];