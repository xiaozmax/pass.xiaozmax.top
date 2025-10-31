<?php
/**
 * 检查项目中环境变量使用的脚本
 * 确保正确使用 Env::get() 而不是 env() 或 getenv()
 */

echo "=== 环境变量使用检查 ===\n\n";

// 需要检查的目录
$directories = [
    'application',
    'tests'
];

// 需要检查的文件扩展名
$extensions = ['php'];

// 问题模式
$patterns = [
    'direct_env_call' => '/(?<!Env::)(?<!get)env\s*\([\'"]([^\'"]*)[\'"]/',
    'getenv_usage' => '/getenv\s*\([\'"]([^\'"]*)[\'"]/',
    'missing_use_statement' => '/Env::get\s*\(/',
];

$issues = [];
$checkedFiles = 0;

/**
 * 递归扫描目录
 */
function scanDirectory($dir, $extensions) {
    $files = [];
    if (is_dir($dir)) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS)
        );
        
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $ext = strtolower($file->getExtension());
                if (in_array($ext, $extensions)) {
                    $files[] = $file->getPathname();
                }
            }
        }
    }
    return $files;
}

/**
 * 检查文件内容
 */
function checkFile($filePath, $patterns) {
    $content = file_get_contents($filePath);
    $lines = explode("\n", $content);
    $issues = [];
    
    foreach ($lines as $lineNum => $line) {
        $lineNum++; // 行号从1开始
        
        // 检查直接调用 env() 函数
        if (preg_match($patterns['direct_env_call'], $line, $matches)) {
            $issues[] = [
                'type' => 'direct_env_call',
                'line' => $lineNum,
                'content' => trim($line),
                'variable' => $matches[1],
                'suggestion' => "使用 Env::get('{$matches[1]}', '') 替代"
            ];
        }
        
        // 检查 getenv() 使用（在配置文件中应该使用 Env::get()）
        if (preg_match($patterns['getenv_usage'], $line, $matches)) {
            // 排除ThinkPHP框架文件
            if (strpos($filePath, 'thinkphp/') === false) {
                $issues[] = [
                    'type' => 'getenv_usage',
                    'line' => $lineNum,
                    'content' => trim($line),
                    'variable' => $matches[1],
                    'suggestion' => "考虑使用 Env::get('{$matches[1]}', '') 以保持一致性"
                ];
            }
        }
        
        // 检查是否使用了 Env::get() 但没有 use 语句
        if (preg_match($patterns['missing_use_statement'], $line)) {
            if (strpos($content, 'use think\Env;') === false && 
                strpos($line, '\think\Env::get') === false) {
                $issues[] = [
                    'type' => 'missing_use_statement',
                    'line' => $lineNum,
                    'content' => trim($line),
                    'suggestion' => "在文件顶部添加 'use think\Env;' 或使用 '\\think\\Env::get()'"
                ];
            }
        }
    }
    
    return $issues;
}

// 扫描所有文件
$allFiles = [];
foreach ($directories as $dir) {
    if (is_dir($dir)) {
        $files = scanDirectory($dir, $extensions);
        $allFiles = array_merge($allFiles, $files);
        echo "扫描目录: {$dir} - 找到 " . count($files) . " 个PHP文件\n";
    }
}

echo "\n开始检查文件...\n\n";

// 检查每个文件
foreach ($allFiles as $file) {
    $checkedFiles++;
    $fileIssues = checkFile($file, $patterns);
    
    if (!empty($fileIssues)) {
        $issues[$file] = $fileIssues;
    }
}

// 输出结果
echo "=== 检查结果 ===\n";
echo "检查文件总数: {$checkedFiles}\n";
echo "发现问题文件数: " . count($issues) . "\n\n";

if (empty($issues)) {
    echo "✅ 太好了！没有发现环境变量使用问题。\n";
} else {
    foreach ($issues as $file => $fileIssues) {
        echo "📁 文件: {$file}\n";
        
        foreach ($fileIssues as $issue) {
            $icon = $issue['type'] === 'getenv_usage' ? '⚠️' : '❌';
            echo "  {$icon} 第{$issue['line']}行: {$issue['content']}\n";
            echo "     建议: {$issue['suggestion']}\n";
        }
        echo "\n";
    }
}

// 提供修复建议
if (!empty($issues)) {
    echo "=== 修复建议 ===\n";
    echo "1. 在配置文件中使用 Env::get() 而不是 getenv()\n";
    echo "2. 确保在文件顶部添加 'use think\\Env;'\n";
    echo "3. 避免直接调用 env() 函数\n";
    echo "4. 使用 Env::get('VARIABLE_NAME', 'default_value') 格式\n\n";
    
    echo "=== 示例修复 ===\n";
    echo "❌ 错误用法:\n";
    echo "   env('DATABASE_HOST')\n";
    echo "   getenv('DATABASE_HOST')\n\n";
    echo "✅ 正确用法:\n";
    echo "   use think\\Env;\n";
    echo "   Env::get('DATABASE_HOST', 'localhost')\n";
}

echo "\n=== 检查完成 ===\n";