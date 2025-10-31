# 系统环境要求和依赖说明

## 概述

本文档详细说明了多用户密码管理系统的环境要求、依赖组件和兼容性信息。

## 服务器环境要求

### 操作系统支持

#### Linux发行版（推荐）
- **Ubuntu**: 18.04 LTS, 20.04 LTS, 22.04 LTS
- **CentOS**: 7.x, 8.x
- **RHEL**: 7.x, 8.x
- **Debian**: 9, 10, 11
- **Amazon Linux**: 2

#### Windows服务器
- **Windows Server**: 2016, 2019, 2022
- **Windows**: 10, 11（仅用于开发环境）

### 硬件要求

#### 最小配置
- **CPU**: 1核心 1GHz
- **内存**: 512MB RAM
- **存储**: 1GB 可用空间
- **网络**: 1Mbps 带宽

#### 推荐配置
- **CPU**: 2核心 2GHz+
- **内存**: 2GB+ RAM
- **存储**: 10GB+ SSD存储
- **网络**: 10Mbps+ 带宽

#### 生产环境配置
- **CPU**: 4核心 2.5GHz+
- **内存**: 4GB+ RAM
- **存储**: 50GB+ SSD存储
- **网络**: 100Mbps+ 带宽

## PHP环境要求

### PHP版本支持

#### 支持的版本
- **PHP 5.6**: 最低支持版本
- **PHP 7.0-7.4**: 完全支持，推荐使用
- **PHP 8.0-8.1**: 兼容支持
- **PHP 8.2+**: 需要测试验证

#### 推荐版本
- **开发环境**: PHP 7.4
- **生产环境**: PHP 7.4 或 8.0

### 必需的PHP扩展

```bash
# 核心扩展
php-mysql          # MySQL数据库支持
php-pdo            # PDO数据库抽象层
php-pdo-mysql      # PDO MySQL驱动

# 安全和加密
php-openssl        # SSL/TLS和加密支持
php-hash           # 哈希算法支持
php-mcrypt         # 加密支持（PHP < 7.2）
php-sodium         # 现代加密库（PHP >= 7.2）

# 字符串和数据处理
php-mbstring       # 多字节字符串处理
php-json           # JSON数据处理
php-xml            # XML处理支持
php-simplexml      # SimpleXML支持

# 网络和HTTP
php-curl           # HTTP客户端支持
php-filter         # 数据过滤支持

# 图像处理
php-gd             # GD图像库支持
php-imagick        # ImageMagick支持（可选）

# 文件处理
php-zip            # ZIP文件处理
php-fileinfo       # 文件信息检测

# 其他
php-session        # 会话支持
php-tokenizer      # 令牌解析器
```

### 可选的PHP扩展

```bash
# 缓存支持
php-redis          # Redis缓存支持
php-memcached      # Memcached缓存支持
php-apcu           # APCu用户缓存

# 性能优化
php-opcache        # OPcache字节码缓存
php-xdebug         # 调试工具（仅开发环境）

# 国际化
php-intl           # 国际化支持
php-iconv          # 字符编码转换
```

### PHP配置要求

#### php.ini关键配置

```ini
# 基础配置
memory_limit = 256M
max_execution_time = 300
max_input_time = 300

# 文件上传
upload_max_filesize = 10M
post_max_size = 10M
file_uploads = On

# 会话配置
session.auto_start = 0
session.use_cookies = 1
session.cookie_httponly = 1
session.cookie_secure = 1
session.gc_maxlifetime = 3600

# 安全配置
expose_php = Off
allow_url_fopen = Off
allow_url_include = Off
display_errors = Off
log_errors = On

# 时区设置
date.timezone = Asia/Shanghai

# OPcache配置（生产环境）
opcache.enable = 1
opcache.memory_consumption = 128
opcache.max_accelerated_files = 4000
opcache.validate_timestamps = 0
```

## Web服务器要求

### Apache HTTP Server

#### 支持版本
- **Apache 2.4**: 推荐版本
- **Apache 2.2**: 最低支持版本

#### 必需模块
```bash
# 核心模块
mod_rewrite        # URL重写支持
mod_php            # PHP模块支持
mod_ssl            # SSL/TLS支持

# 可选模块
mod_deflate        # 内容压缩
mod_expires        # 缓存控制
mod_headers        # HTTP头部控制
mod_security       # Web应用防火墙
```

#### 配置要求
```apache
# .htaccess支持
AllowOverride All

# 目录索引禁用
Options -Indexes

# 文件类型支持
AddType application/x-httpd-php .php
```

### Nginx

#### 支持版本
- **Nginx 1.16+**: 推荐版本
- **Nginx 1.14+**: 最低支持版本

#### 必需模块
```bash
# 核心模块
http_rewrite_module    # URL重写支持
http_ssl_module        # SSL/TLS支持
http_gzip_module       # 内容压缩

# PHP支持
php-fpm               # PHP FastCGI进程管理器
```

## 数据库要求

### MySQL

#### 支持版本
- **MySQL 8.0**: 推荐版本
- **MySQL 5.7**: 完全支持
- **MySQL 5.6**: 最低支持版本

#### 配置要求
```sql
# 字符集支持
character-set-server = utf8mb4
collation-server = utf8mb4_unicode_ci

# 连接配置
max_connections = 200
max_user_connections = 50

# 缓冲区配置
innodb_buffer_pool_size = 256M
query_cache_size = 64M

# 安全配置
sql_mode = STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO
```

### MariaDB

#### 支持版本
- **MariaDB 10.5+**: 推荐版本
- **MariaDB 10.2+**: 完全支持

### 数据库权限要求

```sql
# 必需权限
SELECT, INSERT, UPDATE, DELETE    # 数据操作权限
CREATE, ALTER, DROP              # 结构操作权限
INDEX                           # 索引操作权限
LOCK TABLES                     # 表锁定权限
```

## 第三方服务依赖

### 腾讯云服务（可选）

#### 人脸核身服务
- **服务**: 腾讯云人脸核身
- **SDK**: tencentcloud-sdk-php
- **版本**: 3.0+
- **配置**: SecretId, SecretKey, Region

#### 实名认证服务
- **服务**: 腾讯云实名认证
- **API版本**: 2018-03-01
- **认证方式**: API密钥认证

#### 对象存储服务（可选）
- **服务**: 腾讯云COS
- **用途**: 头像图片存储
- **SDK**: qcloud/cos-sdk-v5

### SSL证书要求

#### 证书类型
- **DV证书**: 域名验证证书（最低要求）
- **OV证书**: 组织验证证书（推荐）
- **EV证书**: 扩展验证证书（最高安全级别）

#### 证书格式
- **格式**: PEM, CRT, KEY
- **加密**: RSA 2048位或ECC 256位
- **有效期**: 建议1年以内

## 开发工具依赖

### Composer

#### 版本要求
- **Composer 1.x**: 支持版本
- **Composer 2.x**: 推荐版本

#### 主要依赖包
```json
{
    "require": {
        "topthink/framework": "5.1.*",
        "topthink/think-captcha": "^2.0",
        "topthink/think-queue": "^2.0",
        "tencentcloud/tencentcloud-sdk-php": "^3.0"
    },
    "require-dev": {
        "phpunit/phpunit": "^7.0",
        "mockery/mockery": "^1.0"
    }
}
```

### Git版本控制

#### 版本要求
- **Git 2.0+**: 最低版本
- **Git 2.20+**: 推荐版本

## 网络和安全要求

### 端口要求

#### 必需端口
- **80**: HTTP访问端口
- **443**: HTTPS访问端口
- **3306**: MySQL数据库端口（内部访问）

#### 可选端口
- **22**: SSH管理端口
- **6379**: Redis缓存端口
- **11211**: Memcached缓存端口

### 防火墙配置

```bash
# UFW配置示例
ufw allow 22/tcp      # SSH
ufw allow 80/tcp      # HTTP
ufw allow 443/tcp     # HTTPS
ufw deny 3306/tcp     # MySQL（仅内部访问）
```

### SSL/TLS要求

#### 协议版本
- **TLS 1.2**: 最低支持版本
- **TLS 1.3**: 推荐版本
- **SSL 3.0及以下**: 禁用

#### 加密套件
```
# 推荐加密套件
ECDHE-RSA-AES256-GCM-SHA384
ECDHE-RSA-AES128-GCM-SHA256
ECDHE-RSA-AES256-SHA384
ECDHE-RSA-AES128-SHA256
```

## 性能和监控要求

### 系统监控

#### 监控指标
- **CPU使用率**: < 80%
- **内存使用率**: < 85%
- **磁盘使用率**: < 90%
- **网络延迟**: < 100ms

#### 监控工具
- **系统监控**: htop, iotop, nethogs
- **Web监控**: Apache/Nginx状态模块
- **数据库监控**: MySQL Performance Schema
- **应用监控**: 自定义日志分析

### 备份要求

#### 备份策略
- **数据库备份**: 每日全量备份
- **文件备份**: 每周增量备份
- **配置备份**: 每次变更后备份

#### 存储要求
- **本地存储**: 至少保留7天备份
- **远程存储**: 至少保留30天备份
- **备份验证**: 定期恢复测试

## 兼容性说明

### 浏览器兼容性

#### 支持的浏览器
- **Chrome**: 70+
- **Firefox**: 65+
- **Safari**: 12+
- **Edge**: 44+
- **IE**: 11（有限支持）

#### 移动端支持
- **iOS Safari**: 12+
- **Android Chrome**: 70+
- **微信浏览器**: 最新版本

### 字符编码

#### 支持编码
- **UTF-8**: 主要编码格式
- **UTF-8 BOM**: 兼容支持
- **GBK/GB2312**: 转换支持

## 安装验证清单

### 环境检查
- [ ] PHP版本 >= 5.6
- [ ] 必需PHP扩展已安装
- [ ] Web服务器配置正确
- [ ] 数据库连接正常
- [ ] SSL证书配置有效

### 功能检查
- [ ] 用户注册登录正常
- [ ] 密码加密解密正常
- [ ] 文件上传功能正常
- [ ] 数据库操作正常
- [ ] 缓存功能正常（如启用）

### 安全检查
- [ ] HTTPS强制跳转
- [ ] 敏感文件访问限制
- [ ] 数据库连接安全
- [ ] 会话安全配置
- [ ] 输入验证和过滤

---

**注意**: 请根据实际部署环境调整相关配置，确保所有依赖组件版本兼容。