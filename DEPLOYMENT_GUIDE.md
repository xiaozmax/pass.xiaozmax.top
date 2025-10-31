# 多用户密码管理系统部署指南

## 系统概述

多用户密码管理系统是一个基于ThinkPHP5框架的Web应用程序，提供安全的密码存储、分组管理和多用户协作功能。

## 环境要求

### 基础环境
- **PHP版本**: >= 5.6.0 (推荐 7.4+)
- **Web服务器**: Apache 2.4+ 或 Nginx 1.16+
- **数据库**: MySQL 5.7+ 或 MariaDB 10.2+
- **操作系统**: Linux (推荐 Ubuntu 18.04+/CentOS 7+) 或 Windows Server

### PHP扩展要求
```bash
# 必需扩展
php-mysql      # MySQL数据库支持
php-pdo        # PDO数据库抽象层
php-openssl    # SSL/TLS和加密支持
php-mbstring   # 多字节字符串处理
php-json       # JSON数据处理
php-curl       # HTTP客户端支持
php-gd         # 图像处理支持
php-zip        # ZIP文件处理

# 可选扩展
php-redis      # Redis缓存支持
php-memcached  # Memcached缓存支持
```

### 系统资源要求
- **内存**: 最小 512MB，推荐 1GB+
- **存储空间**: 最小 1GB，推荐 5GB+
- **网络**: 支持HTTPS的SSL证书

## 安装步骤

### 1. 下载和解压项目文件

```bash
# 下载项目文件
git clone [项目仓库地址] /var/www/password-manager
cd /var/www/password-manager

# 或者解压上传的项目包
unzip password-manager.zip -d /var/www/
cd /var/www/password-manager
```

### 2. 安装依赖

```bash
# 安装Composer依赖
composer install --no-dev --optimize-autoloader

# 设置文件权限
chmod -R 755 /var/www/password-manager
chmod -R 777 runtime/
chmod -R 777 CACHE_PATH/
chmod 644 .env.example
```

### 3. 配置环境文件

```bash
# 复制环境配置文件
cp .env.example .env

# 编辑环境配置
nano .env
```

环境配置示例：
```ini
# 数据库配置
DB_TYPE=mysql
DB_HOST=localhost
DB_NAME=password_manager
DB_USER=pm_user
DB_PASS=your_secure_password
DB_PORT=3306
DB_PREFIX=pm_

# 应用配置
APP_DEBUG=false
APP_TRACE=false

# 加密密钥（请生成32位随机字符串）
ENCRYPTION_KEY=your_32_character_encryption_key

# 腾讯云配置（可选）
TENCENT_SECRET_ID=your_secret_id
TENCENT_SECRET_KEY=your_secret_key
TENCENT_REGION=ap-beijing
```

### 4. 数据库配置

```bash
# 创建数据库
mysql -u root -p
CREATE DATABASE password_manager CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'pm_user'@'localhost' IDENTIFIED BY 'your_secure_password';
GRANT ALL PRIVILEGES ON password_manager.* TO 'pm_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;

# 运行数据库迁移
php database/migrate_simple.php
```

### 5. Web服务器配置

#### Apache配置

创建虚拟主机配置文件 `/etc/apache2/sites-available/password-manager.conf`:

```apache
<VirtualHost *:80>
    ServerName your-domain.com
    DocumentRoot /var/www/password-manager/public
    
    <Directory /var/www/password-manager/public>
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/password-manager_error.log
    CustomLog ${APACHE_LOG_DIR}/password-manager_access.log combined
</VirtualHost>

<VirtualHost *:443>
    ServerName your-domain.com
    DocumentRoot /var/www/password-manager/public
    
    SSLEngine on
    SSLCertificateFile /path/to/your/certificate.crt
    SSLCertificateKeyFile /path/to/your/private.key
    
    <Directory /var/www/password-manager/public>
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/password-manager_ssl_error.log
    CustomLog ${APACHE_LOG_DIR}/password-manager_ssl_access.log combined
</VirtualHost>
```

启用站点：
```bash
a2ensite password-manager
a2enmod rewrite ssl
systemctl reload apache2
```

#### Nginx配置

创建配置文件 `/etc/nginx/sites-available/password-manager`:

```nginx
server {
    listen 80;
    server_name your-domain.com;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    server_name your-domain.com;
    root /var/www/password-manager/public;
    index index.php index.html;
    
    ssl_certificate /path/to/your/certificate.crt;
    ssl_certificate_key /path/to/your/private.key;
    
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
    
    location ~ /\. {
        deny all;
    }
    
    location ~* \.(js|css|png|jpg|jpeg|gif|ico|svg)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }
}
```

启用站点：
```bash
ln -s /etc/nginx/sites-available/password-manager /etc/nginx/sites-enabled/
nginx -t
systemctl reload nginx
```

### 6. 系统验证

```bash
# 检查配置
php check_config.php

# 运行基础测试
php tests/minimal_test.php

# 检查数据库连接
php test_db.php
```

## 生产环境优化

### 1. 性能优化

```bash
# 启用OPcache
echo "opcache.enable=1" >> /etc/php/7.4/apache2/php.ini
echo "opcache.memory_consumption=128" >> /etc/php/7.4/apache2/php.ini
echo "opcache.max_accelerated_files=4000" >> /etc/php/7.4/apache2/php.ini

# 配置Redis缓存（可选）
# 在application/config.php中配置缓存设置
```

### 2. 安全配置

```bash
# 隐藏PHP版本信息
echo "expose_php = Off" >> /etc/php/7.4/apache2/php.ini

# 设置安全的文件权限
find /var/www/password-manager -type f -exec chmod 644 {} \;
find /var/www/password-manager -type d -exec chmod 755 {} \;
chmod -R 777 runtime/
chmod 600 .env

# 配置防火墙
ufw allow 22/tcp
ufw allow 80/tcp
ufw allow 443/tcp
ufw enable
```

### 3. 日志配置

```bash
# 创建日志目录
mkdir -p /var/log/password-manager
chown www-data:www-data /var/log/password-manager

# 配置日志轮转
cat > /etc/logrotate.d/password-manager << EOF
/var/log/password-manager/*.log {
    daily
    missingok
    rotate 30
    compress
    delaycompress
    notifempty
    create 644 www-data www-data
}
EOF
```

## 备份和恢复

### 数据库备份

```bash
# 创建备份脚本
cat > /usr/local/bin/backup-password-manager.sh << 'EOF'
#!/bin/bash
BACKUP_DIR="/var/backups/password-manager"
DATE=$(date +%Y%m%d_%H%M%S)
mkdir -p $BACKUP_DIR

# 数据库备份
mysqldump -u pm_user -p password_manager > $BACKUP_DIR/database_$DATE.sql

# 文件备份
tar -czf $BACKUP_DIR/files_$DATE.tar.gz /var/www/password-manager --exclude=/var/www/password-manager/runtime/cache

# 清理旧备份（保留30天）
find $BACKUP_DIR -name "*.sql" -mtime +30 -delete
find $BACKUP_DIR -name "*.tar.gz" -mtime +30 -delete
EOF

chmod +x /usr/local/bin/backup-password-manager.sh

# 设置定时备份
echo "0 2 * * * /usr/local/bin/backup-password-manager.sh" | crontab -
```

### 数据恢复

```bash
# 恢复数据库
mysql -u pm_user -p password_manager < /var/backups/password-manager/database_YYYYMMDD_HHMMSS.sql

# 恢复文件
tar -xzf /var/backups/password-manager/files_YYYYMMDD_HHMMSS.tar.gz -C /
```

## 监控和维护

### 1. 系统监控

```bash
# 安装监控工具
apt install htop iotop nethogs

# 监控脚本
cat > /usr/local/bin/monitor-password-manager.sh << 'EOF'
#!/bin/bash
# 检查服务状态
systemctl is-active apache2 nginx mysql
# 检查磁盘空间
df -h
# 检查内存使用
free -h
# 检查日志错误
tail -n 50 /var/log/apache2/password-manager_error.log
EOF

chmod +x /usr/local/bin/monitor-password-manager.sh
```

### 2. 定期维护

```bash
# 清理缓存
php think clear:cache

# 优化数据库
mysql -u pm_user -p -e "OPTIMIZE TABLE password_manager.pm_users, password_manager.pm_entries, password_manager.pm_groups, password_manager.pm_group_permissions, password_manager.pm_operation_logs;"

# 清理日志
find runtime/log/ -name "*.log" -mtime +7 -delete
```

## 故障排除

### 常见问题

1. **500内部服务器错误**
   - 检查文件权限：`chmod -R 777 runtime/`
   - 检查错误日志：`tail -f runtime/log/error.log`

2. **数据库连接失败**
   - 验证数据库配置：`php test_db.php`
   - 检查数据库服务：`systemctl status mysql`

3. **加密解密失败**
   - 检查加密密钥配置
   - 验证OpenSSL扩展：`php -m | grep openssl`

4. **文件上传失败**
   - 检查上传目录权限
   - 检查PHP上传配置：`upload_max_filesize`, `post_max_size`

### 日志位置

- **应用日志**: `runtime/log/`
- **Web服务器日志**: `/var/log/apache2/` 或 `/var/log/nginx/`
- **PHP错误日志**: `/var/log/php_errors.log`
- **MySQL日志**: `/var/log/mysql/`

## 更新升级

### 应用更新

```bash
# 备份当前版本
cp -r /var/www/password-manager /var/www/password-manager.backup

# 下载新版本
git pull origin main
# 或解压新版本文件

# 更新依赖
composer install --no-dev --optimize-autoloader

# 运行数据库迁移
php database/migrate_simple.php

# 清理缓存
php think clear:cache

# 验证更新
php tests/minimal_test.php
```

### 系统更新

```bash
# 更新系统包
apt update && apt upgrade

# 更新PHP
apt install php7.4 php7.4-mysql php7.4-curl php7.4-gd php7.4-mbstring

# 重启服务
systemctl restart apache2 mysql
```

## 联系支持

如遇到部署问题，请提供以下信息：
- 操作系统版本
- PHP版本和扩展列表
- 错误日志内容
- 系统配置信息

---

**注意**: 请确保在生产环境中使用强密码、启用HTTPS、定期备份数据，并保持系统更新。