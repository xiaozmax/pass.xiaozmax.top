<?php
// 警报服务配置文件
// 需求: 6.4 - 异常访问检测和警报机制

return [
    // 是否启用警报服务
    'enabled' => true,
    
    // 邮件通知配置
    'email_notifications' => false,        // 是否启用邮件通知
    'admin_emails' => [                     // 管理员邮箱列表
        // 'admin@example.com',
        // 'security@example.com',
    ],
    
    // 短信通知配置
    'sms_notifications' => false,           // 是否启用短信通知
    'sms_api_key' => '',                    // 短信API密钥
    'admin_phones' => [                     // 管理员手机号列表
        // '+86138xxxxxxxx',
    ],
    
    // Webhook通知配置
    'webhook_notifications' => false,       // 是否启用Webhook通知
    'webhook_url' => '',                    // Webhook URL
    'webhook_secret' => '',                 // Webhook密钥
    
    // 通知级别配置（只有达到这些级别的警报才会发送通知）
    'notification_levels' => [
        3,  // 高风险
        4,  // 严重
        5,  // 紧急
    ],
    
    // 自动响应配置
    'auto_response' => [
        'enabled' => true,                  // 是否启用自动响应
        'block_suspicious_ips' => true,     // 是否自动阻止可疑IP
        'limit_user_actions' => false,      // 是否限制用户操作
        'require_reauth' => false,          // 是否要求重新认证
    ],
];