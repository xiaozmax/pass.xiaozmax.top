<?php
/**
 * 测试环境引导文件
 * 为测试环境提供必要的配置和依赖
 */

// 设置错误报告
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
ini_set('display_errors', 1);

// 设置时区
date_default_timezone_set('Asia/Shanghai');

// 定义应用路径常量
define('APP_PATH', dirname(__DIR__) . '/application/');
define('ROOT_PATH', dirname(__DIR__) . '/');
define('RUNTIME_PATH', dirname(__DIR__) . '/runtime/');

// 模拟 ThinkPHP 的一些基本函数（如果需要）
if (!function_exists('config')) {
    function config($name = '', $value = null) {
        static $config = [];
        
        if (is_null($value)) {
            if (empty($name)) {
                return $config;
            }
            return isset($config[$name]) ? $config[$name] : null;
        } else {
            $config[$name] = $value;
            return $value;
        }
    }
}

// 设置测试环境标识
if (!defined('IS_TEST_ENV')) {
    define('IS_TEST_ENV', true);
}

// 自动加载器（简单版本）
spl_autoload_register(function ($class) {
    // 处理应用命名空间
    if (strpos($class, 'app\\') === 0) {
        $file = ROOT_PATH . str_replace(['app\\', '\\'], ['application/', '/'], $class) . '.php';
        if (file_exists($file)) {
            require_once $file;
            return true;
        }
    }
    return false;
});

/**
 * 测试数据库连接类
 */
class TestDatabaseConnection
{
    private static $pdo = null;
    
    public static function getConnection()
    {
        if (self::$pdo === null) {
            try {
                $config = include ROOT_PATH . 'application/database.php';
                $dsn = "mysql:host={$config['hostname']};port={$config['hostport']};dbname={$config['database']};charset={$config['charset']}";
                
                self::$pdo = new PDO($dsn, $config['username'], $config['password'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                ]);
            } catch (Exception $e) {
                throw new Exception("测试数据库连接失败: " . $e->getMessage());
            }
        }
        
        return self::$pdo;
    }
    
    public static function execute($sql, $params = [])
    {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare($sql);
        return $stmt->execute($params);
    }
    
    public static function query($sql, $params = [])
    {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    public static function queryOne($sql, $params = [])
    {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }
    
    public static function lastInsertId()
    {
        return self::getConnection()->lastInsertId();
    }
}

/**
 * 清理测试数据
 */
function cleanupAllTestData()
{
    try {
        TestDatabaseConnection::execute("DELETE FROM pm_operation_logs WHERE 1=1");
        TestDatabaseConnection::execute("DELETE FROM pm_entries WHERE 1=1");
        TestDatabaseConnection::execute("DELETE FROM pm_group_permissions WHERE 1=1");
        TestDatabaseConnection::execute("DELETE FROM pm_groups WHERE 1=1");
        TestDatabaseConnection::execute("DELETE FROM pm_users WHERE username LIKE 'test%' OR username LIKE 'security_%' OR username LIKE 'benchmark_%'");
    } catch (Exception $e) {
        // 忽略清理错误
        echo "清理测试数据时发生错误: " . $e->getMessage() . "\n";
    }
}

echo "测试环境引导完成\n";