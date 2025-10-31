-- 创建用户表
-- 需求: 1.1 - 用户注册和登录功能

CREATE TABLE IF NOT EXISTS `pm_users` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '用户ID',
  `username` varchar(50) NOT NULL COMMENT '用户名',
  `email` varchar(100) NOT NULL COMMENT '邮箱地址',
  `password_hash` varchar(255) NOT NULL COMMENT '密码哈希值',
  `real_name` varchar(50) DEFAULT NULL COMMENT '真实姓名',
  `id_card_number` varchar(18) DEFAULT NULL COMMENT '身份证号码',
  `avatar_image_path` varchar(255) DEFAULT NULL COMMENT '头像图片路径',
  `is_real_name_verified` tinyint(1) DEFAULT 0 COMMENT '是否实名认证',
  `is_face_verified` tinyint(1) DEFAULT 0 COMMENT '是否人脸认证',
  `tencent_verify_token` varchar(255) DEFAULT NULL COMMENT '腾讯云认证令牌',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_username` (`username`),
  UNIQUE KEY `unique_email` (`email`),
  INDEX `idx_id_card` (`id_card_number`),
  INDEX `idx_real_name_verified` (`is_real_name_verified`),
  INDEX `idx_face_verified` (`is_face_verified`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户表';