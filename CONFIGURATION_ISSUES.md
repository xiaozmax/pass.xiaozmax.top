# 配置问题总结和解决方案

## 问题描述
在运行测试时出现数据库连接错误，提示使用root用户无密码连接localhost失败。这表明测试脚本没有正确使用项目的数据库配置文件。

## 根本原因
1. **ThinkPHP框架初始化问题**: 测试脚本引入了ThinkPHP框架，但没有正确加载项目的数据库配置
2. **配置文件加载顺序**: ThinkPHP可能使用了默认配置而不是项目配置
3. **环境隔离不完整**: 测试环境和应用环境的配置没有正确隔离

## 可能存在类似问题的地方

### 1. 测试文件
- `tests/simple_test_runner.php` - 已修复
- `tests/run_tests.php` - 可能存在同样问题
- `tests/run_auth_tests.php` - 可能存在同样问题
- 其他PHPUnit测试文件

### 2. 命令行脚本
- `database/migrate.php` - 已通过migrate_simple.php解决
- 可能的定时任务脚本
- 数据导入/导出脚本

### 3. 独立工具脚本
- 任何直接引入ThinkPHP但不在Web环境中运行的脚本

## 解决方案

### 方案1: 手动设置配置（推荐用于测试）
```php
// 引入ThinkPHP框架
require_once __DIR__ . '/../thinkphp/base.php';

// 手动加载并设置数据库配置
$dbConfig = include __DIR__ . '/../application/database.php';
\think\Config::set('database', $dbConfig);
```

### 方案2: 使用独立PDO连接（推荐用于工具脚本）
```php
// 直接使用PDO，不依赖ThinkPHP
$config = include __DIR__ . '/../application/database.php';
$dsn = "mysql:host={$config['hostname']};port={$config['hostport']};dbname={$config['database']};charset={$config['charset']}";
$pdo = new PDO($dsn, $config['username'], $config['password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
]);
```

### 方案3: 环境变量配置
```php
// 在脚本开始处设置环境变量
putenv("DB_HOST={$config['hostname']}");
putenv("DB_PORT={$config['hostport']}");
putenv("DB_NAME={$config['database']}");
putenv("DB_USER={$config['username']}");
putenv("DB_PASS={$config['password']}");
```

## 预防措施

### 1. 统一配置管理
- 创建统一的配置加载函数
- 确保所有脚本都使用相同的配置加载方式

### 2. 环境检测
- 在脚本开始时检测运行环境
- 根据环境加载不同的配置

### 3. 配置验证
- 在使用配置前验证配置的完整性
- 提供清晰的错误信息

## 修复状态

### 已修复
- ✅ `tests/simple_test_runner.php` - 添加了手动配置设置
- ✅ `database/migrate.php` - 创建了独立版本 `migrate_simple.php`
- ✅ `application/common/service/EncryptionService.php` - 修复了config函数依赖问题

### 需要检查
- ⚠️ `tests/run_tests.php`
- ⚠️ `tests/run_auth_tests.php`
- ⚠️ 其他可能的命令行脚本

### 建议的测试脚本
- ✅ `tests/standalone_test_runner.php` - 完全独立的测试脚本
- ✅ `check_config.php` - 配置检查脚本

## 使用建议

1. **开发和测试**: 使用 `tests/standalone_test_runner.php`
2. **数据库迁移**: 使用 `database/migrate_simple.php`
3. **配置检查**: 使用 `check_config.php`
4. **生产环境**: 确保Web服务器正确配置了ThinkPHP环境

## 总结
这类问题主要出现在需要在命令行环境中使用ThinkPHP框架功能的场景。解决的关键是确保正确加载项目配置，而不是依赖框架的默认配置。