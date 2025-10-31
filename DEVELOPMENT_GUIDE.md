# 多用户密码管理器 - 开发指南

## 项目概述

这是一个基于ThinkPHP 5.1框架开发的多用户密码管理器，支持密码条目管理、用户认证、分组权限控制等功能。

## 项目结构

```
password-manager/
├── application/                    # 应用目录
│   ├── common/                     # 公共模块
│   │   ├── model/                  # 数据模型
│   │   │   ├── Entry.php           # 密码条目模型
│   │   │   ├── User.php            # 用户模型
│   │   │   ├── Group.php           # 分组模型
│   │   │   └── ...
│   │   └── service/                # 服务类
│   │       ├── EncryptionService.php  # 加密服务
│   │       ├── SessionService.php     # 会话服务
│   │       └── ...
│   ├── index/                      # 主模块
│   │   ├── controller/             # 控制器
│   │   │   ├── Entry.php           # 密码条目控制器
│   │   │   ├── User.php            # 用户控制器
│   │   │   └── ...
│   │   ├── view/                   # 视图模板
│   │   │   ├── entry/              # 密码条目相关页面
│   │   │   ├── user/               # 用户相关页面
│   │   │   └── ...
│   │   └── validate/               # 验证器
│   ├── config.php                  # 应用配置
│   ├── database.php                # 数据库配置
│   ├── route.php                   # 路由配置
│   └── extra/                      # 扩展配置
│       └── encryption.php          # 加密配置
├── database/                       # 数据库相关
│   ├── migrations/                 # 数据库迁移文件
│   ├── migrate_simple.php          # 数据库迁移脚本
│   └── ...
├── tests/                          # 测试文件
│   ├── unit/                       # 单元测试
│   ├── integration/                # 集成测试
│   ├── minimal_test.php            # 最小化测试脚本
│   └── ...
├── public/                         # 公共资源
├── runtime/                        # 运行时文件
└── thinkphp/                       # ThinkPHP框架
```

## 已完成功能

### ✅ 任务4：密码条目管理系统（已完成）

#### 4.1 密码条目CRUD操作
- **Entry控制器** (`application/index/controller/Entry.php`)
  - 创建密码条目 (`create`, `store`)
  - 编辑密码条目 (`edit`, `update`)
  - 删除密码条目 (`delete`)
  - 查看密码条目 (`view`, `index`)
  - 批量操作 (`batchAction`)
  - AJAX获取密码 (`getPassword`)

#### 4.2 密码加密和解密服务
- **EncryptionService** (`application/common/service/EncryptionService.php`)
  - AES-256-CBC加密算法
  - 随机IV生成
  - 批量加密解密
  - 数据验证和错误处理
  - 密钥管理

#### 4.3 密码条目列表和搜索功能
- **前端界面** (`application/index/view/entry/`)
  - 响应式列表页面 (`index.html`)
  - 创建条目页面 (`create.html`)
  - 编辑条目页面 (`edit.html`)
  - 查看详情页面 (`view.html`)
- **功能特性**
  - 关键词搜索
  - 分组过滤
  - 分页和排序
  - 批量操作界面
  - 密码强度检测
  - 密码生成器

#### 4.4 密码管理功能测试
- **单元测试**
  - EncryptionService测试
  - Entry控制器测试
  - Entry模型测试
- **集成测试**
  - 完整密码管理流程测试
  - 多用户协作测试
  - 批量操作测试

## 开发环境设置

### 1. 环境要求
- PHP 7.4+
- MySQL 5.7+
- Web服务器 (Apache/Nginx)
- OpenSSL扩展

### 2. 数据库初始化
```bash
# 运行数据库迁移
php database/migrate_simple.php
```

### 3. 配置文件
- 数据库配置：`application/database.php`
- 加密配置：`application/extra/encryption.php`
- 应用配置：`application/config.php`

### 4. 测试验证
```bash
# 快速功能验证
php tests/minimal_test.php

# 详细测试
php tests/standalone_test_runner.php

# 配置检查
php check_config.php
```

## 开发工作流

### 1. 功能开发
1. **需求分析** - 参考 `.kiro/specs/` 中的需求文档
2. **设计实现** - 遵循MVC架构模式
3. **编写代码** - 按照项目结构组织代码
4. **单元测试** - 为新功能编写测试
5. **集成测试** - 验证功能集成效果

### 2. 测试驱动开发
```bash
# 开发过程中快速验证
php tests/minimal_test.php

# 功能完成后全面测试
php tests/standalone_test_runner.php

# 代码提交前完整验证
php tests/run_tests.php
```

### 3. 代码规范
- 遵循PSR-4自动加载规范
- 使用驼峰命名法
- 添加适当的注释和文档
- 遵循ThinkPHP框架约定

## 核心组件说明

### 1. 加密服务 (EncryptionService)
```php
$encryptionService = new EncryptionService();
$encrypted = $encryptionService->encrypt('password');
$decrypted = $encryptionService->decrypt($encrypted);
```

### 2. 密码条目模型 (Entry)
```php
$entry = new Entry();
$entry->save([
    'user_id' => $userId,
    'site_name' => 'GitHub',
    'username' => 'user@example.com',
    'password_encrypted' => $encryptedPassword
]);
```

### 3. 搜索功能
```php
$results = Entry::search('keyword', $userId, $groupId)->paginate(15);
```

### 4. 批量操作
```php
Entry::batchMoveToGroup($entryIds, $groupId, $userId);
```

## 安全考虑

### 1. 密码加密
- 使用AES-256-CBC算法
- 每次加密使用随机IV
- 密钥通过配置文件管理

### 2. 用户权限
- 条目所有者权限验证
- 分组访问权限控制
- 会话管理和超时

### 3. 数据验证
- 输入数据验证和过滤
- SQL注入防护
- XSS攻击防护

## 性能优化

### 1. 数据库优化
- 适当的索引设计
- 查询优化
- 分页处理

### 2. 缓存策略
- 会话缓存
- 查询结果缓存
- 静态资源缓存

### 3. 前端优化
- 资源压缩
- 异步加载
- 响应式设计

## 部署指南

### 1. 生产环境配置
- 关闭调试模式
- 配置安全的加密密钥
- 设置适当的文件权限

### 2. 数据库部署
```bash
# 生产环境数据库迁移
php database/migrate_simple.php
```

### 3. 安全检查
- 验证加密配置
- 检查文件权限
- 测试核心功能

## 故障排除

### 1. 常见问题
- **数据库连接失败** - 检查配置和权限
- **加密功能异常** - 验证OpenSSL扩展
- **权限错误** - 检查文件和目录权限

### 2. 调试工具
```bash
# 配置检查
php check_config.php

# 功能验证
php tests/minimal_test.php

# 详细测试
php tests/standalone_test_runner.php
```

### 3. 日志分析
- 应用日志：`runtime/log/`
- 错误日志：Web服务器错误日志
- 数据库日志：MySQL慢查询日志

## 后续开发计划

### 待实现功能
1. **用户界面优化** - 改进用户体验
2. **高级搜索** - 更多搜索选项
3. **数据导入导出** - 支持多种格式
4. **API接口** - 提供RESTful API
5. **移动端适配** - 响应式设计优化

### 技术改进
1. **性能优化** - 查询和缓存优化
2. **安全加强** - 更多安全措施
3. **测试覆盖** - 提高测试覆盖率
4. **文档完善** - API文档和用户手册

## 贡献指南

### 1. 代码贡献
1. Fork项目仓库
2. 创建功能分支
3. 编写代码和测试
4. 提交Pull Request

### 2. 问题报告
1. 使用Issue模板
2. 提供详细的错误信息
3. 包含复现步骤

### 3. 文档改进
1. 更新相关文档
2. 添加使用示例
3. 改进代码注释

---

**注意：** 本项目仍在开发中，部分功能可能需要进一步完善。建议在生产环境使用前进行充分测试。