-- 创建密码条目表
-- 需求: 2.1 - 密码条目创建和管理功能

CREATE TABLE IF NOT EXISTS `pm_entries` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '条目ID',
  `user_id` int(11) NOT NULL COMMENT '用户ID',
  `group_id` int(11) DEFAULT NULL COMMENT '分组ID',
  `site_name` varchar(100) NOT NULL COMMENT '网站名称',
  `site_url` varchar(255) DEFAULT NULL COMMENT '网站URL',
  `username` varchar(100) NOT NULL COMMENT '用户名',
  `password_encrypted` text NOT NULL COMMENT '加密后的密码',
  `notes` text DEFAULT NULL COMMENT '备注信息',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `pm_users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`group_id`) REFERENCES `pm_groups`(`id`) ON DELETE SET NULL,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_group_id` (`group_id`),
  INDEX `idx_site_name` (`site_name`),
  FULLTEXT KEY `ft_site_name_notes` (`site_name`, `notes`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='密码条目表';