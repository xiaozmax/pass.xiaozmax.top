<?php
/**
 * 测试引导文件
 */

// 防止重复加载
if (defined('TEST_BOOTSTRAP_LOADED')) {
    return;
}
define('TEST_BOOTSTRAP_LOADED', true);

// 定义基础常量
if (!defined('DS')) {
    define('DS', DIRECTORY_SEPARATOR);
}
if (!defined('EXT')) {
    define('EXT', '.php');
}
if (!defined('IS_CLI')) {
    define('IS_CLI', PHP_SAPI === 'cli');
}

// 定义路径常量
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', __DIR__ . '/../');
}
if (!defined('APP_PATH')) {
    define('APP_PATH', ROOT_PATH . 'application' . DS);
}
if (!defined('RUNTIME_PATH')) {
    define('RUNTIME_PATH', ROOT_PATH . 'runtime' . DS);
}
if (!defined('LOG_PATH')) {
    define('LOG_PATH', RUNTIME_PATH . 'log' . DS);
}
if (!defined('CACHE_PATH')) {
    define('CACHE_PATH', RUNTIME_PATH . 'cache' . DS);
}
if (!defined('THINK_PATH')) {
    define('THINK_PATH', ROOT_PATH . 'thinkphp' . DS);
}
if (!defined('CONF_PATH')) {
    define('CONF_PATH', APP_PATH);
}
if (!defined('CONF_EXT')) {
    define('CONF_EXT', EXT);
}
if (!defined('ENV_PREFIX')) {
    define('ENV_PREFIX', 'PHP_');
}

// 检查是否已经加载了Composer autoloader
$composerLoaded = false;
foreach (get_included_files() as $file) {
    if (strpos($file, 'vendor/autoload.php') !== false) {
        $composerLoaded = true;
        break;
    }
}

// 如果还没有加载Composer autoloader，则加载它
if (!$composerLoaded && file_exists(ROOT_PATH . 'vendor/autoload.php')) {
    require_once ROOT_PATH . 'vendor/autoload.php';
}

// 加载框架引导文件
if (!class_exists('think\App')) {
    require ROOT_PATH . 'thinkphp/base.php';
}

// 设置测试环境配置
\think\Config::set([
    'app_debug' => true,
    'app_trace' => false,
    'cache' => [
        'type' => 'File',
        'path' => RUNTIME_PATH . 'cache' . DS,
        'prefix' => '',
        'expire' => 0,
    ],
]);

// 初始化应用
\think\App::initCommon();

// 数据库配置（测试环境使用SQLite内存数据库）
\think\Config::set('database.type', 'sqlite');
\think\Config::set('database.database', ':memory:');
\think\Config::set('database.prefix', 'pm_');
\think\Config::set('database.charset', 'utf8');
\think\Config::set('database.debug', false);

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