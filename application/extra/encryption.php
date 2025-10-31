<?php
// +----------------------------------------------------------------------
// | 加密配置
// +----------------------------------------------------------------------
use think\Env;

return [
    // 加密密钥 - 生产环境中应该从环境变量或安全配置文件中读取
    'encryption_key' => Env::get('ENCRYPTION_KEY', 'pm_default_key_' . md5(__DIR__ . 'password_manager')),
    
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