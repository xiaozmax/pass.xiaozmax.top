<?php
// 简单的注册测试页面

$registerResult = null;
$registerError = null;

// 如果有POST数据，先处理业务逻辑
if ($_POST) {
    // 引入ThinkPHP
    define('APP_PATH', __DIR__ . '/application/');
    require __DIR__ . '/thinkphp/start.php';
    
    try {
        $user = new \app\common\model\User();
        $userData = [
            'username' => $_POST['username'],
            'email' => $_POST['email'],
            'password_hash' => $_POST['password'],
        ];
        
        $result = $user->save($userData);
        
        if ($result) {
            $registerResult = "注册成功！用户ID: " . $user->id;
        } else {
            $registerError = "注册失败！";
            $error = $user->getError();
            if ($error) {
                $registerError .= " 错误信息: " . $error;
            }
        }
        
    } catch (\Exception $e) {
        $registerError = "异常: " . $e->getMessage() . " (文件: " . $e->getFile() . ", 行号: " . $e->getLine() . ")";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>注册测试</title>
    <meta charset="utf-8">
</head>
<body>
    <h2>用户注册测试</h2>
    
    <?php if ($registerResult): ?>
        <h3>注册结果</h3>
        <p style='color: green;'><?php echo htmlspecialchars($registerResult); ?></p>
    <?php elseif ($registerError): ?>
        <h3>注册失败</h3>
        <p style='color: red;'><?php echo htmlspecialchars($registerError); ?></p>
    <?php endif; ?>
    
    <form method="post">
        <p>
            <label>用户名:</label>
            <input type="text" name="username" value="testuser<?php echo time(); ?>" required>
        </p>
        <p>
            <label>邮箱:</label>
            <input type="email" name="email" value="test<?php echo time(); ?>@example.com" required>
        </p>
        <p>
            <label>密码:</label>
            <input type="password" name="password" value="password123" required>
        </p>
        <p>
            <button type="submit">注册</button>
        </p>
    </form>
</body>
</html>