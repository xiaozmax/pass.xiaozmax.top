# 设计文档

## 概述

多用户密码管理系统是一个基于ThinkPHP5框架的Web应用程序，采用MVC架构模式。系统实现了多层安全控制，支持用户间的分组共享功能，并提供了灵活的权限管理机制。

## 架构

### 系统架构图

```mermaid
graph TB
    A[用户界面层] --> B[控制器层]
    B --> C[业务逻辑层]
    C --> D[数据访问层]
    D --> E[数据库层]
    
    F[认证中间件] --> B
    G[权限中间件] --> B
    H[加密服务] --> C
    I[日志服务] --> C
```

### 技术栈

- **框架**: ThinkPHP 5.1
- **数据库**: MySQL 5.7+
- **前端**: HTML5, CSS3, JavaScript, Bootstrap 4
- **加密**: AES-256-CBC (密码加密), bcrypt (用户密码哈希)
- **会话**: Redis (可选) 或 文件存储
- **Web服务器**: Apache/Nginx
- **第三方服务**: 腾讯云人脸核身SDK、腾讯云实名认证API
- **文件存储**: 本地存储或腾讯云COS (用于头像图片)

## 组件和接口

### 核心模块

#### 1. 用户管理模块 (User Module)

**控制器**: `app\index\controller\User`

**主要方法**:
- `register()` - 用户注册
- `login()` - 用户登录  
- `logout()` - 用户登出
- `profile()` - 用户资料管理
- `realNameAuth()` - 实名认证（腾讯云API）
- `faceAuth()` - 人脸识别认证
- `uploadAvatar()` - 上传头像图片

**模型**: `app\common\model\User`

#### 2. 密码条目管理模块 (Entry Module)

**控制器**: `app\index\controller\Entry`

**主要方法**:
- `index()` - 密码条目列表
- `create()` - 创建密码条目
- `edit()` - 编辑密码条目
- `delete()` - 删除密码条目
- `view()` - 查看密码条目详情

**模型**: `app\common\model\Entry`

#### 3. 分组管理模块 (Group Module)

**控制器**: `app\index\controller\Group`

**主要方法**:
- `index()` - 分组列表
- `create()` - 创建分组
- `edit()` - 编辑分组
- `delete()` - 删除分组
- `authorize()` - 分组授权管理

**模型**: `app\common\model\Group`

#### 4. 权限管理模块 (Permission Module)

**控制器**: `app\index\controller\Permission`

**主要方法**:
- `checkAccess()` - 检查访问权限
- `grantAccess()` - 授予访问权限
- `revokeAccess()` - 撤销访问权限

**模型**: `app\common\model\GroupPermission`

### 中间件

#### 1. 认证中间件 (Auth Middleware)
- 文件: `app\http\middleware\Auth`
- 功能: 验证用户登录状态

#### 2. 权限中间件 (Permission Middleware)  
- 文件: `app\http\middleware\Permission`
- 功能: 验证用户访问权限

### 服务类

#### 1. 加密服务 (Encryption Service)
- 文件: `app\common\service\EncryptionService`
- 功能: 密码加密/解密、数据安全处理

#### 2. 权限服务 (Permission Service)
- 文件: `app\common\service\PermissionService`  
- 功能: 权限验证逻辑、权限级别判断

#### 3. 日志服务 (Log Service)
- 文件: `app\common\service\LogService`
- 功能: 用户操作日志记录、安全审计

#### 4. 腾讯云认证服务 (Tencent Auth Service)
- 文件: `app\common\service\TencentAuthService`
- 功能: 腾讯云实名认证API集成、人脸识别验证

## 数据模型

### 数据库表结构

#### 1. 用户表 (users)

```sql
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL UNIQUE,
  `email` varchar(100) NOT NULL UNIQUE,
  `password_hash` varchar(255) NOT NULL,
  `real_name` varchar(50) DEFAULT NULL,
  `id_card_number` varchar(18) DEFAULT NULL,
  `avatar_image_path` varchar(255) DEFAULT NULL,
  `is_real_name_verified` tinyint(1) DEFAULT 0,
  `is_face_verified` tinyint(1) DEFAULT 0,
  `tencent_verify_token` varchar(255) DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_id_card` (`id_card_number`)
);
```

#### 2. 密码条目表 (entries)

```sql
CREATE TABLE `entries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `group_id` int(11) DEFAULT NULL,
  `site_name` varchar(100) NOT NULL,
  `site_url` varchar(255) DEFAULT NULL,
  `username` varchar(100) NOT NULL,
  `password_encrypted` text NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`group_id`) REFERENCES `groups`(`id`) ON DELETE SET NULL
);
```

#### 3. 分组表 (groups)

```sql
CREATE TABLE `groups` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `owner_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `permission_level` enum('login_view', 'verify_view', 'realname_view') DEFAULT 'login_view',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`owner_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
);
```

#### 4. 分组权限表 (group_permissions)

```sql
CREATE TABLE `group_permissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `group_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `permission_level` enum('login_view', 'verify_view', 'realname_view') NOT NULL,
  `granted_by` int(11) NOT NULL,
  `granted_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_group_user` (`group_id`, `user_id`),
  FOREIGN KEY (`group_id`) REFERENCES `groups`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`granted_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
);
```

#### 5. 操作日志表 (operation_logs)

```sql
CREATE TABLE `operation_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `action` varchar(50) NOT NULL,
  `resource_type` varchar(50) NOT NULL,
  `resource_id` int(11) DEFAULT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
);
```

### 模型关系

```mermaid
erDiagram
    USERS ||--o{ ENTRIES : owns
    USERS ||--o{ GROUPS : creates
    USERS ||--o{ GROUP_PERMISSIONS : receives
    USERS ||--o{ OPERATION_LOGS : generates
    GROUPS ||--o{ ENTRIES : contains
    GROUPS ||--o{ GROUP_PERMISSIONS : grants
```

## 错误处理

### 错误类型和处理策略

#### 1. 认证错误
- **登录失败**: 返回错误信息，记录失败尝试
- **会话过期**: 重定向到登录页面
- **权限不足**: 返回403状态码和错误页面

#### 2. 数据验证错误
- **输入格式错误**: 返回具体的验证错误信息
- **重复数据**: 提示用户数据已存在
- **必填字段缺失**: 高亮显示缺失字段

#### 3. 系统错误
- **数据库连接失败**: 显示系统维护页面
- **加密/解密失败**: 记录错误日志，提示系统错误
- **文件操作失败**: 记录详细错误信息

### 错误响应格式

```json
{
  "success": false,
  "error_code": "AUTH_FAILED",
  "message": "用户名或密码错误",
  "data": null
}
```

## 测试策略

### 单元测试

#### 测试覆盖范围
- **模型测试**: 数据验证、关系映射
- **服务类测试**: 加密/解密、权限验证逻辑
- **工具类测试**: 辅助函数、数据处理方法

#### 测试工具
- **PHPUnit**: 主要测试框架
- **Mockery**: 模拟对象创建
- **数据库**: SQLite内存数据库用于测试

### 集成测试

#### 测试场景
- **用户注册登录流程**: 完整的认证流程测试
- **密码条目CRUD操作**: 数据操作完整性测试  
- **分组权限验证**: 权限控制逻辑测试
- **跨用户分组访问**: 权限共享功能测试

### 安全测试

#### 测试重点
- **SQL注入防护**: 参数化查询验证
- **XSS攻击防护**: 输入输出过滤测试
- **CSRF攻击防护**: Token验证测试
- **密码安全性**: 加密强度和存储安全测试

### 性能测试

#### 测试指标
- **页面响应时间**: < 2秒
- **数据库查询优化**: 复杂查询性能
- **并发用户支持**: 100+ 并发用户
- **内存使用**: 合理的内存占用