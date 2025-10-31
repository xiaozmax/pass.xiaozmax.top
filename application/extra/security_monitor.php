<?php
// 安全监控配置文件
// 需求: 6.4 - 异常访问检测和警报机制

return [
    // 是否启用安全监控
    'enabled' => true,
    
    // 暴力破解检测配置
    'brute_force' => [
        'max_attempts' => 5,        // 最大失败尝试次数
        'time_window' => 15,        // 时间窗口（分钟）
        'block_duration' => 60,     // 阻止时长（分钟）
    ],
    
    // 快速操作检测配置
    'rapid_operations' => [
        'max_operations' => 20,     // 最大操作次数
        'time_window' => 5,         // 时间窗口（分钟）
    ],
    
    // 异常IP检测配置
    'unusual_ip' => [
        'track_user_ips' => true,           // 是否跟踪用户IP
        'max_new_ips_per_day' => 3,         // 每天最大新IP数量
    ],
    
    // 权限滥用检测配置
    'permission_abuse' => [
        'max_permission_grants' => 10,      // 最大权限授予次数
        'time_window' => 60,                // 时间窗口（分钟）
    ],
    
    // 数据泄露尝试检测配置
    'data_breach' => [
        'max_decrypt_operations' => 50,     // 最大解密操作次数
        'time_window' => 30,                // 时间窗口（分钟）
    ],
];