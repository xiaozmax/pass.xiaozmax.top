# 测试说明

本目录包含多用户密码管理器的测试文件。

## 目录结构

```
tests/
├── unit/                           # 单元测试
│   ├── EncryptionServiceTest.php   # 加密服务测试
│   ├── EntryControllerTest.php     # 密码条目控制器测试
│   ├── EntryModelTest.php          # 密码条目模型测试
│   ├── UserModelTest.php           # 用户模型测试
│   ├── GroupModelTest.php          # 分组模型测试
│   └── ...                         # 其他单元测试
├── integration/                    # 集成测试
│   ├── PasswordManagementFlowTest.php  # 密码管理完整流程测试
│   └── AuthenticationFlowTest.php      # 认证流程测试
├── minimal_test.php                # 最小化测试脚本（推荐）
├── standalone_test_runner.php      # 独立测试运行器
├── run_tests.php                   # PHPUnit测试运行器
├── run_auth_tests.php              # 认证功能测试
├── run_password_tests.php          # 密码管理功能测试
├── bootstrap.php                   # 测试引导文件
├── phpunit.xml                     # PHPUnit配置文件
├── install_phpunit.php             # PHPUnit安装脚本
└── README.md                       # 本文件
```

## 运行测试

### 🚀 推荐方式：使用最小化测试脚本
```bash
php tests/minimal_test.php
```
**优势：**
- ✅ 完全独立，不依赖ThinkPHP框架
- ✅ 测试核心功能：加密解密、数据库连接、密码存储流程
- ✅ 快速验证系统功能是否正常
- ✅ 无配置依赖问题

### 使用独立测试运行器
```bash
php tests/standalone_test_runner.php
```
**优势：**
- ✅ 使用项目数据库配置
- ✅ 更全面的功能测试
- ✅ 包含批量操作测试

### 使用PHPUnit（需要安装）
```bash
# 安装PHPUnit
php tests/install_phpunit.php

# 运行所有测试
php vendor/bin/phpunit

# 运行特定测试
php vendor/bin/phpunit tests/unit/EncryptionServiceTest.php
```

### 运行特定功能测试
```bash
# 认证功能测试
php tests/run_auth_tests.php

# 密码管理功能测试
php tests/run_password_tests.php
```

## 测试覆盖范围

### 🔐 密码管理核心功能（任务4已完成）
- ✅ **密码条目CRUD操作** - 创建、编辑、删除、查看
- ✅ **密码加密解密服务** - AES-256-CBC加密算法
- ✅ **条目列表和搜索** - 分页、排序、关键词搜索
- ✅ **批量操作** - 批量移动、删除
- ✅ **权限控制** - 用户访问权限验证
- ✅ **完整流程测试** - 端到端密码管理流程

### 👤 用户认证功能
- ✅ 用户注册和登录
- ✅ 实名认证功能
- ✅ 人脸认证功能
- ✅ 会话管理
- ✅ 权限验证

### 🔒 加密安全测试
- ✅ AES-256-CBC加密算法
- ✅ 随机IV生成
- ✅ 密钥管理
- ✅ 数据完整性验证
- ✅ 多种数据类型加密测试
- ✅ 加密一致性测试

### 🏢 分组和权限管理
- ✅ 分组创建和管理
- ✅ 用户权限分配
- ✅ 分组共享功能
- ✅ 访问控制验证

### 🔄 集成测试
- ✅ 完整的密码管理流程
- ✅ 多用户协作场景
- ✅ 批量操作流程
- ✅ 数据库事务处理

## 测试数据管理

所有测试都遵循以下原则：
1. **数据隔离** - 使用独立的测试数据
2. **自动清理** - 测试前后自动清理数据
3. **无副作用** - 不影响生产数据
4. **可重复** - 测试可以重复运行

## 故障排除

### 数据库连接问题
```bash
# 检查数据库配置
php check_config.php

# 运行数据库迁移
php database/migrate_simple.php
```

### 加密功能问题
1. 检查PHP的OpenSSL扩展：`php -m | grep openssl`
2. 验证加密配置：`application/extra/encryption.php`
3. 使用最小化测试验证：`php tests/minimal_test.php`

### ThinkPHP依赖问题
1. **推荐解决方案**：使用 `php tests/minimal_test.php`
2. 检查框架文件完整性
3. 验证自动加载配置

### 权限问题
确保PHP进程有权限：
- 读写测试目录
- 连接数据库
- 创建临时文件

## 开发指南

### 添加新测试
1. **单元测试** → `tests/unit/` 目录
2. **集成测试** → `tests/integration/` 目录
3. **功能测试** → 添加到相应的运行器中

### 测试命名规范
- 测试类：`{功能名}Test.php`
- 测试方法：`test{具体功能描述}()`
- 使用描述性名称，便于理解测试目的

### 最佳实践
1. **单一职责** - 每个测试方法只测试一个功能点
2. **独立性** - 测试之间不应相互依赖
3. **可读性** - 使用清晰的断言和错误消息
4. **数据清理** - 确保测试前后数据状态一致

## 持续集成建议

### 开发阶段
```bash
# 快速验证核心功能
php tests/minimal_test.php

# 详细功能测试
php tests/standalone_test_runner.php
```

### 部署前验证
```bash
# 运行完整测试套件
php tests/run_tests.php

# 验证数据库状态
php check_config.php
```

### 定期检查
- 每周运行完整测试套件
- 监控测试执行时间
- 检查测试覆盖率

## 性能考虑

- **最小化测试** (~10秒) - 核心功能验证
- **独立测试** (~30秒) - 全面功能测试
- **PHPUnit套件** (~60秒) - 完整测试报告

## 注意事项

⚠️ **重要提醒**
1. **环境隔离** - 绝不在生产环境运行测试
2. **数据备份** - 测试前备份重要数据
3. **网络依赖** - 某些测试可能需要网络连接
4. **资源占用** - 大量测试可能消耗较多系统资源

✅ **推荐做法**
1. 开发时优先使用 `minimal_test.php`
2. 提交代码前运行完整测试
3. 定期检查测试覆盖率
4. 及时更新测试用例