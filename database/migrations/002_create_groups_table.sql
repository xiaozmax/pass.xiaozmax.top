-- 创建分组表
-- 需求: 3.1 - 分组创建和管理功能

CREATE TABLE IF NOT EXISTS `pm_groups` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '分组ID',
  `owner_id` int(11) NOT NULL COMMENT '分组所有者ID',
  `name` varchar(100) NOT NULL COMMENT '分组名称',
  `description` text DEFAULT NULL COMMENT '分组描述',
  `permission_level` enum('login_view', 'verify_view', 'realname_view') DEFAULT 'login_view' COMMENT '权限级别',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  FOREIGN KEY (`owner_id`) REFERENCES `pm_users`(`id`) ON DELETE CASCADE,
  INDEX `idx_owner_id` (`owner_id`),
  INDEX `idx_permission_level` (`permission_level`),
  UNIQUE KEY `unique_owner_name` (`owner_id`, `name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='分组表';