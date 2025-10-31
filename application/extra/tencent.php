<?php
use think\Env;
// 腾讯云配置文件
return [
    // 腾讯云API密钥
    'secret_id' => Env::get('TENCENT_SECRET_ID', ''),
    'secret_key' => Env::get('TENCENT_SECRET_KEY', ''),
    
    // 地域
    'region' => Env::get('TENCENT_REGION', 'ap-guangzhou'),
    
    // 应用ID
    'app_id' => Env::get('TENCENT_APP_ID', ''),
    
    // 人脸核身配置
    'faceid' => [
        // API版本
        'version' => '2018-03-01',
        
        // 服务域名
        'endpoint' => 'faceid.tencentcloudapi.com',
        
        // 相似度阈值
        'similarity_threshold' => 80,
        
        // 活体检测阈值
        'liveness_threshold' => 80,
    ],
    
    // 文件上传配置
    'upload' => [
        // 头像上传路径
        'avatar_path' => 'uploads/avatars/',
        
        // 身份证图片上传路径
        'idcard_path' => 'uploads/idcards/',
        
        // 允许的文件类型
        'allowed_types' => ['jpg', 'jpeg', 'png'],
        
        // 最大文件大小 (字节)
        'max_size' => 5 * 1024 * 1024, // 5MB
    ],
    
    // 认证配置
    'auth' => [
        // 认证令牌有效期 (秒)
        'token_expire' => 86400, // 24小时
        
        // 是否启用模拟模式 (开发环境)
        'mock_mode' => Env::get('TENCENT_MOCK_MODE', true),
    ]
];