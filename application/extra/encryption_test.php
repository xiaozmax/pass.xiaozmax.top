<?php
// +----------------------------------------------------------------------
// | 测试环境加密配置
// +----------------------------------------------------------------------

return [
    // 加密密钥 - 测试环境专用
    'encryption_key' => 'test_encryption_key_' . md5(__DIR__ . 'password_manager_test'),
    
    // 加密算法
    'cipher_method' => 'AES-256-CBC',
    
    // 密钥长度
    'key_length' => 32,
    
    // IV长度
    'iv_length' => 16,
    
    // 是否启用加密
    'enabled' => true,
    
    // 密钥轮换配置
    'key_rotation' => [
        'enabled' => false,
        'interval' => 86400 * 30, // 30天
        'backup_keys' => 3 // 保留3个历史密钥
    ]
];