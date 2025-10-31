<!DOCTYPE html>
<html>
<head>
    <title>注册调试</title>
    <meta charset="utf-8">
</head>
<body>
    <h2>注册调试页面</h2>
    
    <?php
    if ($_POST) {
        echo "<h3>POST数据:</h3>";
        echo "<pre>" . print_r($_POST, true) . "</pre>";
        
        // 引入ThinkPHP
        define('APP_PATH', __DIR__ . '/../application/');
        require __DIR__ . '/../thinkphp/start.php';
        
        try {
            // 创建Request实例并设置POST数据
            $request = \think\Request::instance();
            
            // 创建控制器实例
            $controller = new \app\index\controller\User();
            
            echo "<h3>开始调用doRegister方法...</h3>";
            
            // 调用doRegister方法
            $result = $controller->doRegister($request);
            
            echo "<h3>返回结果:</h3>";
            if (is_object($result)) {
                echo "<p>结果类型: " . get_class($result) . "</p>";
                if (method_exists($result, 'getData')) {
                    echo "<p>结果数据: " . json_encode($result->getData()) . "</p>";
                }
                if (method_exists($result, 'getCode')) {
                    echo "<p>状态码: " . $result->getCode() . "</p>";
                }
            } else {
                echo "<p>结果: " . var_export($result, true) . "</p>";
            }
            
        } catch (\Exception $e) {
            echo "<h3>异常信息:</h3>";
            echo "<p><strong>异常:</strong> " . $e->getMessage() . "</p>";
            echo "<p><strong>文件:</strong> " . $e->getFile() . "</p>";
            echo "<p><strong>行号:</strong> " . $e->getLine() . "</p>";
            echo "<h4>堆栈跟踪:</h4>";
            echo "<pre>" . $e->getTraceAsString() . "</pre>";
        }
        
        // 显示日志信息
        echo "<h3>最新日志:</h3>";
        $logFile = 'runtime/log/' . date('Ym') . '/' . date('d') . '.log';
        if (file_exists($logFile)) {
            $logs = file_get_contents($logFile);
            $lines = explode("\n", $logs);
            $recentLogs = array_slice($lines, -50); // 最后50行
            echo "<pre>" . implode("\n", $recentLogs) . "</pre>";
        } else {
            echo "<p>日志文件不存在: $logFile</p>";
        }
    }
    ?>
    
    <form method="post">
        <p>
            <label>用户名:</label>
            <input type="text" name="username" value="debuguser<?php echo time(); ?>" required>
        </p>
        <p>
            <label>邮箱:</label>
            <input type="email" name="email" value="debug<?php echo time(); ?>@example.com" required>
        </p>
        <p>
            <label>密码:</label>
            <input type="password" name="password" value="password123" required>
        </p>
        <p>
            <label>确认密码:</label>
            <input type="password" name="confirm_password" value="password123" required>
        </p>
        <p>
            <button type="submit">调试注册</button>
        </p>
    </form>
</body>
</html>