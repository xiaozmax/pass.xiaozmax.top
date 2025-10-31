<?php
/**
 * PHPUnit安装脚本
 * 下载并安装PHPUnit到项目中
 */

echo "开始安装PHPUnit...\n";

$phpunitVersion = '9.6.15'; // 兼容PHP 7.3+的版本
$phpunitUrl = "https://phar.phpunit.de/phpunit-{$phpunitVersion}.phar";
$phpunitPath = __DIR__ . '/phpunit.phar';

// 检查是否已经安装
if (file_exists($phpunitPath)) {
    echo "PHPUnit已经安装在: {$phpunitPath}\n";
    
    // 检查版本
    $output = shell_exec("php {$phpunitPath} --version");
    echo "当前版本: " . trim($output) . "\n";
    
    $answer = readline("是否重新下载？(y/N): ");
    if (strtolower($answer) !== 'y') {
        echo "跳过下载。\n";
        exit(0);
    }
}

echo "正在下载PHPUnit {$phpunitVersion}...\n";

// 下载PHPUnit
$phpunitContent = file_get_contents($phpunitUrl);

if ($phpunitContent === false) {
    echo "下载失败！请检查网络连接。\n";
    echo "您也可以手动下载: {$phpunitUrl}\n";
    echo "并保存为: {$phpunitPath}\n";
    exit(1);
}

// 保存文件
file_put_contents($phpunitPath, $phpunitContent);
chmod($phpunitPath, 0755);

echo "PHPUnit下载完成！\n";

// 验证安装
$output = shell_exec("php {$phpunitPath} --version");
if ($output) {
    echo "安装成功！版本信息: " . trim($output) . "\n";
    
    // 创建运行脚本
    $runScript = __DIR__ . '/run_phpunit.php';
    file_put_contents($runScript, "<?php\n// PHPUnit运行脚本\nrequire_once __DIR__ . '/bootstrap.php';\nshell_exec('php ' . __DIR__ . '/phpunit.phar --configuration ' . __DIR__ . '/phpunit.xml');\n");
    
    echo "创建运行脚本: {$runScript}\n";
    echo "\n使用方法:\n";
    echo "1. 运行简化测试: php tests/simple_test_runner.php\n";
    echo "2. 运行完整测试: php tests/run_phpunit.php\n";
    echo "3. 直接使用PHPUnit: php tests/phpunit.phar --configuration tests/phpunit.xml\n";
    
} else {
    echo "安装可能失败，请手动验证。\n";
    exit(1);
}