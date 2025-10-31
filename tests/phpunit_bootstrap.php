<?php
/**
 * PHPUnit专用测试引导文件
 * 避免与ThinkPHP的autoloader冲突
 */

// 加载Composer自动加载器
require_once __DIR__ . '/../vendor/autoload.php';

// 手动定义必要的常量
define('THINK_VERSION', '5.0.24');
define('THINK_START_TIME', microtime(true));
define('THINK_START_MEM', memory_get_usage());
define('EXT', '.php');
define('DS', DIRECTORY_SEPARATOR);
define('THINK_PATH', __DIR__ . '/../thinkphp/');
define('LIB_PATH', THINK_PATH . 'library' . DS);
define('CORE_PATH', LIB_PATH . 'think' . DS);
define('TRAIT_PATH', LIB_PATH . 'traits' . DS);
define('APP_PATH', __DIR__ . '/../application/');
define('ROOT_PATH', dirname(realpath(APP_PATH)) . DS);
define('EXTEND_PATH', ROOT_PATH . 'extend' . DS);
define('VENDOR_PATH', ROOT_PATH . 'vendor' . DS);
define('RUNTIME_PATH', ROOT_PATH . 'runtime' . DS);
define('LOG_PATH', RUNTIME_PATH . 'log' . DS);
define('CACHE_PATH', RUNTIME_PATH . 'cache' . DS);
define('TEMP_PATH', RUNTIME_PATH . 'temp' . DS);
define('CONF_PATH', APP_PATH);
define('CONF_EXT', EXT);
define('ENV_PREFIX', 'PHP_');
define('IS_CLI', PHP_SAPI == 'cli' ? true : false);
define('IS_WIN', strpos(PHP_OS, 'WIN') !== false);

// 手动加载ThinkPHP核心类（只加载存在的文件）
require_once CORE_PATH . 'Loader.php';
require_once CORE_PATH . 'Error.php';
require_once CORE_PATH . 'App.php';
require_once CORE_PATH . 'Env.php';
require_once CORE_PATH . 'Config.php';
require_once CORE_PATH . 'Hook.php';
require_once CORE_PATH . 'Lang.php';
require_once CORE_PATH . 'Log.php';
require_once CORE_PATH . 'Request.php';
require_once CORE_PATH . 'Response.php';
require_once CORE_PATH . 'Route.php';
require_once CORE_PATH . 'Session.php';
require_once CORE_PATH . 'Url.php';
require_once CORE_PATH . 'View.php';
require_once CORE_PATH . 'Controller.php';
require_once CORE_PATH . 'Model.php';
require_once CORE_PATH . 'Db.php';
require_once CORE_PATH . 'Cache.php';
require_once CORE_PATH . 'Cookie.php';
require_once CORE_PATH . 'Validate.php';

// 注册ThinkPHP自动加载
\think\Loader::register();

// 注册应用命名空间
\think\Loader::addNamespace('app', APP_PATH);

// 设置测试环境配置
\think\Config::set('app_debug', true);
\think\Config::set('app_trace', false);

// 数据库配置（测试环境使用SQLite内存数据库）
\think\Config::set('database', [
    'type' => 'sqlite',
    'database' => ':memory:',
    'prefix' => 'pm_',
    'charset' => 'utf8',
    'debug' => false,
]);

/**
 * 创建测试数据库表结构
 */
function createTestTables()
{
    $db = \think\Db::connect();
    
    // 创建用户表
    $db->execute("
        CREATE TABLE IF NOT EXISTS pm_users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username VARCHAR(50) NOT NULL UNIQUE,
            email VARCHAR(100) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            real_name VARCHAR(50) DEFAULT NULL,
            id_card_number VARCHAR(18) DEFAULT NULL,
            avatar_image_path VARCHAR(255) DEFAULT NULL,
            is_real_name_verified INTEGER DEFAULT 0,
            is_face_verified INTEGER DEFAULT 0,
            tencent_verify_token VARCHAR(255) DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // 创建分组表
    $db->execute("
        CREATE TABLE IF NOT EXISTS pm_groups (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            owner_id INTEGER NOT NULL,
            name VARCHAR(100) NOT NULL,
            description TEXT DEFAULT NULL,
            permission_level VARCHAR(20) DEFAULT 'login_view',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (owner_id) REFERENCES pm_users(id)
        )
    ");
    
    // 创建密码条目表
    $db->execute("
        CREATE TABLE IF NOT EXISTS pm_entries (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            group_id INTEGER DEFAULT NULL,
            site_name VARCHAR(100) NOT NULL,
            site_url VARCHAR(255) DEFAULT NULL,
            username VARCHAR(100) NOT NULL,
            password_encrypted TEXT NOT NULL,
            notes TEXT DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES pm_users(id),
            FOREIGN KEY (group_id) REFERENCES pm_groups(id)
        )
    ");
    
    // 创建分组权限表
    $db->execute("
        CREATE TABLE IF NOT EXISTS pm_group_permissions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            group_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            permission_level VARCHAR(20) NOT NULL,
            granted_by INTEGER NOT NULL,
            granted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (group_id) REFERENCES pm_groups(id),
            FOREIGN KEY (user_id) REFERENCES pm_users(id),
            FOREIGN KEY (granted_by) REFERENCES pm_users(id)
        )
    ");
    
    // 创建操作日志表
    $db->execute("
        CREATE TABLE IF NOT EXISTS pm_operation_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            action VARCHAR(50) NOT NULL,
            resource_type VARCHAR(50) NOT NULL,
            resource_id INTEGER DEFAULT NULL,
            ip_address VARCHAR(45) NOT NULL,
            user_agent TEXT DEFAULT NULL,
            details TEXT DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES pm_users(id)
        )
    ");
}

// 创建测试表
createTestTables();