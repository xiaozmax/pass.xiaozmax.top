<?php
/**
 * 简化的测试引导文件
 * 完全避免ThinkPHP autoloader冲突
 */

// 只加载Composer自动加载器
require_once __DIR__ . '/../vendor/autoload.php';

// 创建简单的内存数据库连接
class TestDb {
    private static $pdo;
    
    public static function connect() {
        if (!self::$pdo) {
            self::$pdo = new PDO('sqlite::memory:');
            self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            self::createTables();
        }
        return self::$pdo;
    }
    
    private static function createTables() {
        $pdo = self::$pdo;
        
        // 创建用户表
        $pdo->exec("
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
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS pm_groups (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                owner_id INTEGER NOT NULL,
                name VARCHAR(100) NOT NULL,
                description TEXT DEFAULT NULL,
                permission_level VARCHAR(20) DEFAULT 'login_view',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        // 创建密码条目表
        $pdo->exec("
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
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        // 创建分组权限表
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS pm_group_permissions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                group_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL,
                permission_level VARCHAR(20) NOT NULL,
                granted_by INTEGER NOT NULL,
                granted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        // 创建操作日志表
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS pm_operation_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                action VARCHAR(50) NOT NULL,
                resource_type VARCHAR(50) NOT NULL,
                resource_id INTEGER DEFAULT NULL,
                ip_address VARCHAR(45) NOT NULL,
                user_agent TEXT DEFAULT NULL,
                details TEXT DEFAULT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
    }
    
    public static function query($sql, $params = []) {
        $pdo = self::connect();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }
    
    public static function insert($table, $data) {
        $pdo = self::connect();
        $columns = implode(',', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($data);
        return $pdo->lastInsertId();
    }
    
    public static function update($table, $data, $where, $whereParams = []) {
        $pdo = self::connect();
        $set = [];
        foreach ($data as $key => $value) {
            $set[] = "{$key} = :{$key}";
        }
        $setClause = implode(', ', $set);
        $sql = "UPDATE {$table} SET {$setClause} WHERE {$where}";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_merge($data, $whereParams));
        return $stmt->rowCount();
    }
    
    public static function delete($table, $where, $params = []) {
        $pdo = self::connect();
        $sql = "DELETE FROM {$table} WHERE {$where}";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }
    
    public static function select($table, $where = '1=1', $params = []) {
        $pdo = self::connect();
        $sql = "SELECT * FROM {$table} WHERE {$where}";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public static function find($table, $where, $params = []) {
        $pdo = self::connect();
        $sql = "SELECT * FROM {$table} WHERE {$where} LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public static function count($table, $where = '1=1', $params = []) {
        $pdo = self::connect();
        $sql = "SELECT COUNT(*) as count FROM {$table} WHERE {$where}";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'];
    }
}

// 简单的模型基类
abstract class BaseTestModel {
    protected $table;
    protected $data = [];
    public $id;
    
    public function __construct($data = []) {
        $this->data = $data;
        if (isset($data['id'])) {
            $this->id = $data['id'];
        }
    }
    
    public function __get($name) {
        return isset($this->data[$name]) ? $this->data[$name] : null;
    }
    
    public function __set($name, $value) {
        $this->data[$name] = $value;
    }
    
    public function save($data = null) {
        if ($data) {
            $this->data = array_merge($this->data, $data);
        }
        
        if ($this->id) {
            // 更新
            $updateData = $this->data;
            unset($updateData['id']);
            $result = TestDb::update($this->table, $updateData, 'id = :id', ['id' => $this->id]);
            return $result > 0;
        } else {
            // 插入
            $this->id = TestDb::insert($this->table, $this->data);
            $this->data['id'] = $this->id;
            return $this->id > 0;
        }
    }
    
    public function delete() {
        if ($this->id) {
            return TestDb::delete($this->table, 'id = :id', ['id' => $this->id]) > 0;
        }
        return false;
    }
    
    public static function find($id) {
        $instance = new static();
        $data = TestDb::find($instance->table, 'id = :id', ['id' => $id]);
        return $data ? new static($data) : null;
    }
    
    public static function where($field, $operator, $value = null) {
        if ($value === null) {
            $value = $operator;
            $operator = '=';
        }
        
        $instance = new static();
        $data = TestDb::select($instance->table, "{$field} {$operator} :value", ['value' => $value]);
        
        $results = [];
        foreach ($data as $row) {
            $results[] = new static($row);
        }
        return $results;
    }
    
    public static function count() {
        $instance = new static();
        return TestDb::count($instance->table);
    }
}

// 加载测试模型
require_once __DIR__ . '/models/TestUser.php';
require_once __DIR__ . '/models/TestGroup.php';
require_once __DIR__ . '/models/TestEntry.php';
require_once __DIR__ . '/models/TestGroupPermission.php';

// 初始化数据库
TestDb::connect();