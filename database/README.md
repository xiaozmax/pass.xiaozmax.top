# 数据库迁移系统

## 概述

本目录包含多用户密码管理系统的数据库迁移文件和管理脚本。

## 文件结构

```
database/
├── migrations/           # 迁移SQL文件目录
│   ├── 001_create_users_table.sql
│   ├── 002_create_groups_table.sql
│   ├── 003_create_entries_table.sql
│   ├── 004_create_group_permissions_table.sql
│   └── 005_create_operation_logs_table.sql
├── migrate.php          # 迁移执行脚本
├── rollback.php         # 回滚脚本
└── README.md           # 说明文档
```

## 使用方法

### 执行迁移

在项目根目录下运行：

```bash
php database/migrate.php
```

### 回滚数据库

在项目根目录下运行：

```bash
php database/rollback.php
```

## 数据表说明

### 1. pm_users (用户表)
- 存储用户基本信息和认证状态
- 支持实名认证和人脸识别验证
- 包含腾讯云认证集成字段

### 2. pm_groups (分组表)  
- 存储密码分组信息
- 支持三种权限级别：login_view, verify_view, realname_view
- 与用户表建立外键关系

### 3. pm_entries (密码条目表)
- 存储加密的密码条目信息
- 支持分组归属和全文搜索
- 与用户表和分组表建立外键关系

### 4. pm_group_permissions (分组权限表)
- 管理分组的用户访问权限
- 记录权限授予者和授予时间
- 支持权限级别控制

### 5. pm_operation_logs (操作日志表)
- 记录用户操作日志
- 支持JSON格式的详细信息存储
- 用于安全审计和异常检测

## 注意事项

1. 执行迁移前请确保数据库连接配置正确
2. 迁移脚本会自动创建 `pm_migrations` 表来跟踪执行状态
3. 重复执行迁移脚本是安全的，已执行的迁移会被跳过
4. 回滚操作会删除所有相关表，请谨慎使用
5. 所有表使用 `pm_` 前缀，与配置文件中的设置保持一致

## 索引优化

各表已添加适当的索引以优化查询性能：
- 主键索引
- 外键索引  
- 唯一键约束
- 复合索引
- 全文搜索索引