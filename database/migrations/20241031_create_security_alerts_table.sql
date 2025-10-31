-- 创建安全警报表
-- 需求: 6.4 - 异常访问检测和警报机制

CREATE TABLE IF NOT EXISTS `security_alerts` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '警报ID',
  `user_id` int(11) DEFAULT 0 COMMENT '用户ID，0表示系统级警报',
  `alert_type` varchar(50) NOT NULL COMMENT '警报类型',
  `severity` tinyint(1) NOT NULL DEFAULT 1 COMMENT '严重程度 1-低 2-中 3-高 4-严重 5-紧急',
  `title` varchar(200) NOT NULL COMMENT '警报标题',
  `description` text NOT NULL COMMENT '警报描述',
  `ip_address` varchar(45) NOT NULL COMMENT 'IP地址',
  `user_agent` text DEFAULT NULL COMMENT '用户代理',
  `alert_data` json DEFAULT NULL COMMENT '警报详细数据',
  `is_resolved` tinyint(1) NOT NULL DEFAULT 0 COMMENT '是否已解决',
  `resolved_by` int(11) DEFAULT NULL COMMENT '解决者用户ID',
  `resolved_at` timestamp NULL DEFAULT NULL COMMENT '解决时间',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_alert_type` (`alert_type`),
  KEY `idx_severity` (`severity`),
  KEY `idx_ip_address` (`ip_address`),
  KEY `idx_is_resolved` (`is_resolved`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `fk_security_alerts_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_security_alerts_resolved_by` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='安全警报表';

-- 创建索引以提高查询性能
CREATE INDEX `idx_alert_type_severity` ON `security_alerts` (`alert_type`, `severity`);
CREATE INDEX `idx_unresolved_alerts` ON `security_alerts` (`is_resolved`, `severity`, `created_at`);
CREATE INDEX `idx_user_alerts` ON `security_alerts` (`user_id`, `is_resolved`, `created_at`);