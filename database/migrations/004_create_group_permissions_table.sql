-- 创建分组权限表
-- 需求: 4.1 - 分组权限设置和授权功能

CREATE TABLE IF NOT EXISTS `pm_group_permissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '权限ID',
  `group_id` int(11) NOT NULL COMMENT '分组ID',
  `user_id` int(11) NOT NULL COMMENT '被授权用户ID',
  `permission_level` enum('login_view', 'verify_view', 'realname_view') NOT NULL COMMENT '权限级别',
  `granted_by` int(11) NOT NULL COMMENT '授权者ID',
  `granted_at` timestamp DEFAULT CURRENT_TIMESTAMP COMMENT '授权时间',
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_group_user` (`group_id`, `user_id`),
  FOREIGN KEY (`group_id`) REFERENCES `pm_groups`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `pm_users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`granted_by`) REFERENCES `pm_users`(`id`) ON DELETE CASCADE,
  INDEX `idx_group_id` (`group_id`),
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_granted_by` (`granted_by`),
  INDEX `idx_permission_level` (`permission_level`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='分组权限表';