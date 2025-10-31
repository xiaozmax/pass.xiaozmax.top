# 多用户密码管理系统

基于ThinkPHP5框架开发的多用户密码管理系统，支持密码安全存储、分组管理、权限控制和用户协作功能。

## 功能特性

- **用户认证系统**: 支持用户注册、登录、实名认证和人脸识别
- **密码管理**: 安全的密码条目创建、编辑、删除和查看
- **分组管理**: 密码条目分组组织，支持分组权限设置
- **权限控制**: 三级权限控制（登录查看、验证查看、实名查看）
- **多用户协作**: 分组授权功能，支持跨用户密码共享
- **安全防护**: AES-256-CBC加密、HTTPS传输、操作日志记录

## 技术栈

- **后端框架**: ThinkPHP 5.1
- **数据库**: MySQL 5.7+
- **前端**: Bootstrap 4 + jQuery
- **加密**: AES-256-CBC (数据加密) + bcrypt (密码哈希)
- **第三方服务**: 腾讯云人脸核身SDK、腾讯云实名认证API

## 安装部署

### 环境要求

- PHP >= 5.6.0
- MySQL >= 5.7
- Apache/Nginx Web服务器
- Composer

### 安装步骤

1. 克隆项目代码
```bash
git clone <repository-url>
cd multi-user-password-manager
```

2. 安装依赖
```bash
composer install
```

3. 配置环境
```bash
cp .env.example .env
# 编辑 .env 文件，配置数据库连接等信息
```

4. 创建数据库
```sql
CREATE DATABASE password_manager CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

5. 导入数据库结构
```bash
# 数据库迁移文件将在后续任务中创建
```

6. 配置Web服务器
- 将网站根目录指向 `public` 目录
- 确保 `runtime` 目录可写

## 项目结构

```
├── application/           # 应用目录
│   ├── common/           # 公共模块
│   │   └── model/        # 数据模型
│   ├── index/            # 主模块
│   │   ├── controller/   # 控制器
│   │   └── view/         # 视图模板
│   ├── http/             # HTTP中间件
│   ├── config.php        # 应用配置
│   ├── database.php      # 数据库配置
│   └── route.php         # 路由配置
├── public/               # Web根目录
│   ├── index.php         # 入口文件
│   └── .htaccess         # Apache重写规则
├── runtime/              # 运行时目录
├── composer.json         # Composer配置
└── README.md            # 项目说明
```

## 开发规范

- 遵循PSR-4自动加载规范
- 使用ThinkPHP5 MVC架构模式
- 数据库表使用 `pm_` 前缀
- 所有用户输入必须进行验证和过滤
- 敏感数据必须加密存储
- 重要操作必须记录日志

## 安全特性

- 密码使用AES-256-CBC加密存储
- 用户密码使用bcrypt哈希
- CSRF攻击防护
- XSS攻击防护
- SQL注入防护
- 操作日志记录
- 异常访问检测

## 许可证

Apache License 2.0