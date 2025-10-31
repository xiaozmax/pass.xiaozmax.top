<?php
// 直接测试数据库连接和用户插入

try {
    echo "开始测试数据库连接...\n";
    
    // 数据库配置
    $host = '127.0.0.1';
    $dbname = 'yzpass';
    $username = 'yzpass';
    $password = 'yzpass';
    $charset = 'utf8mb4';
    
    $dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    
    echo "数据库连接成功！\n";
    
    // 检查表是否存在
    $stmt = $pdo->query("SHOW TABLES LIKE 'pm_users'");
    if ($stmt->rowCount() > 0) {
        echo "pm_users 表存在\n";
    } else {
        echo "pm_users 表不存在！\n";
        exit(1);
    }
    
    // 查看表结构
    echo "表结构:\n";
    $stmt = $pdo->query("DESCRIBE pm_users");
    while ($row = $stmt->fetch()) {
        echo "  {$row['Field']} - {$row['Type']} - {$row['Null']} - {$row['Default']}\n";
    }
    
    // 测试插入用户
    $testUsername = 'testuser_' . time();
    $testEmail = 'test_' . time() . '@example.com';
    $testPassword = password_hash('password123', PASSWORD_DEFAULT);
    
    echo "\n准备插入测试用户...\n";
    echo "用户名: $testUsername\n";
    echo "邮箱: $testEmail\n";
    
    $sql = "INSERT INTO pm_users (username, email, password_hash, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())";
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute([$testUsername, $testEmail, $testPassword]);
    
    if ($result) {
        $userId = $pdo->lastInsertId();
        echo "用户插入成功！用户ID: $userId\n";
        
        // 验证插入的数据
        $stmt = $pdo->prepare("SELECT id, username, email, created_at FROM pm_users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        echo "插入的用户数据:\n";
        echo "  ID: {$user['id']}\n";
        echo "  用户名: {$user['username']}\n";
        echo "  邮箱: {$user['email']}\n";
        echo "  创建时间: {$user['created_at']}\n";
        
    } else {
        echo "用户插入失败！\n";
    }
    
} catch (PDOException $e) {
    echo "数据库错误: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "其他错误: " . $e->getMessage() . "\n";
}