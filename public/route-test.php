<?php
/**
 * 路由测试脚本
 * 用于检查路由配置是否正确
 */

// 模拟不同的请求路径
$testRoutes = [
    '/' => 'index/Index/index',
    '/dashboard' => 'index/Index/dashboard',
    '/entry/' => 'index/Entry/index',
    '/entry/create' => 'index/Entry/create',
    '/group/' => 'index/Group/index',
    '/group/create' => 'index/Group/create',
    '/auth/login' => 'index/User/login',
    '/auth/register' => 'index/User/register',
    '/user/profile' => 'index/User/profile',
    '/permission/shared-groups' => 'index/Permission/sharedGroups'
];

echo "<!DOCTYPE html>\n";
echo "<html lang='zh-CN'>\n";
echo "<head>\n";
echo "    <meta charset='UTF-8'>\n";
echo "    <meta name='viewport' content='width=device-width, initial-scale=1.0'>\n";
echo "    <title>路由测试</title>\n";
echo "    <link href='https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/css/bootstrap.min.css' rel='stylesheet'>\n";
echo "</head>\n";
echo "<body>\n";
echo "<div class='container mt-5'>\n";
echo "    <h1>路由测试结果</h1>\n";
echo "    <p>当前请求URI: <code>" . $_SERVER['REQUEST_URI'] . "</code></p>\n";
echo "    <p>当前时间: " . date('Y-m-d H:i:s') . "</p>\n";

echo "    <div class='card'>\n";
echo "        <div class='card-header'>\n";
echo "            <h5>预期路由映射</h5>\n";
echo "        </div>\n";
echo "        <div class='card-body'>\n";
echo "            <table class='table table-striped'>\n";
echo "                <thead>\n";
echo "                    <tr>\n";
echo "                        <th>URL路径</th>\n";
echo "                        <th>预期控制器/方法</th>\n";
echo "                        <th>测试链接</th>\n";
echo "                    </tr>\n";
echo "                </thead>\n";
echo "                <tbody>\n";

foreach ($testRoutes as $path => $controller) {
    echo "                    <tr>\n";
    echo "                        <td><code>{$path}</code></td>\n";
    echo "                        <td><code>{$controller}</code></td>\n";
    echo "                        <td><a href='{$path}' class='btn btn-sm btn-primary' target='_blank'>测试</a></td>\n";
    echo "                    </tr>\n";
}

echo "                </tbody>\n";
echo "            </table>\n";
echo "        </div>\n";
echo "    </div>\n";

echo "    <div class='alert alert-info mt-4'>\n";
echo "        <h6>使用说明：</h6>\n";
echo "        <ul>\n";
echo "            <li>点击"测试"链接查看每个路由是否正确工作</li>\n";
echo "            <li>如果页面显示正确的内容，说明路由工作正常</li>\n";
echo "            <li>如果显示错误页面或404，说明路由配置有问题</li>\n";
echo "            <li>特别注意create页面是否显示表单而不是列表</li>\n";
echo "        </ul>\n";
echo "    </div>\n";

// 检查.htaccess文件
$htaccessPath = __DIR__ . '/.htaccess';
if (file_exists($htaccessPath)) {
    echo "    <div class='card mt-4'>\n";
    echo "        <div class='card-header'>\n";
    echo "            <h5>.htaccess 文件内容</h5>\n";
    echo "        </div>\n";
    echo "        <div class='card-body'>\n";
    echo "            <pre>" . htmlspecialchars(file_get_contents($htaccessPath)) . "</pre>\n";
    echo "        </div>\n";
    echo "    </div>\n";
} else {
    echo "    <div class='alert alert-warning mt-4'>\n";
    echo "        <strong>警告：</strong> 未找到 .htaccess 文件，URL重写可能无法正常工作。\n";
    echo "    </div>\n";
}

echo "</div>\n";
echo "</body>\n";
echo "</html>\n";
?>