# Technology Stack & Build System

## Framework & Core Technologies
- **Backend Framework**: ThinkPHP 5.1
- **PHP Version**: >= 5.6.0 (recommended 7.4+)
- **Database**: MySQL 5.7+ with utf8mb4 charset
- **Web Server**: Apache/Nginx
- **Frontend**: Bootstrap 4 + jQuery
- **Package Manager**: Composer

## Security & Encryption
- **Data Encryption**: AES-256-CBC for password storage
- **Password Hashing**: bcrypt for user passwords
- **SSL/TLS**: HTTPS transmission required
- **Third-party Services**: Tencent Cloud Face Recognition SDK, Tencent Cloud Real-name Authentication API

## Database Configuration
- **Table Prefix**: `pm_` (password manager)
- **Charset**: utf8mb4_unicode_ci
- **Connection**: PDO MySQL driver
- **Auto Timestamps**: Disabled (manual timestamp management)

## Common Commands

### Development Setup
```bash
# Install dependencies
composer install

# Database migration
php database/migrate_simple.php

# Configuration check
php check_config.php
```

### Testing
```bash
# Quick core functionality test (recommended)
php tests/minimal_test.php

# Comprehensive functionality test
php tests/standalone_test_runner.php

# Full PHPUnit test suite
php vendor/bin/phpunit

# Specific feature tests
php tests/run_auth_tests.php
php tests/run_password_tests.php
php tests/run_security_tests.php
```

### Development Tools
```bash
# Debug route configuration
php public/debug-route.php

# Test database connection
php test_db.php

# Validate configuration
php test_config.php
```

## Build & Deployment
- **Entry Point**: `public/index.php`
- **Document Root**: Point web server to `public/` directory
- **Runtime Directory**: Ensure `runtime/` is writable
- **Cache Directory**: `runtime/cache/` for application cache
- **Log Directory**: `runtime/log/` for application logs

## Development Environment
- **Debug Mode**: Enabled in development (`app_debug => true`)
- **Trace Mode**: Enabled for debugging (`app_trace => true`)
- **Error Reporting**: Full error display in development
- **Log Level**: All levels in development environment