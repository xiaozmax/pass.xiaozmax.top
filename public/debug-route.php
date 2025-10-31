<?php
/**
 * 路由调试页面
 * 显示当前请求的路由解析信息
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 获取请求信息
$requestUri = $_SERVER['REQUEST_URI'] ?? '';
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pathInfo = $_SERVER['PATH_INFO'] ?? '';
$queryString = $_SERVER['QUERY_STRING'] ?? '';

// 解析路径
$path = parse_url($requestUri, PHP_URL_PATH);
$pathSegments = array_filter(explode('/', $path));

echo "<!DOCTYPE html>\n";
echo "<html lang='zh-CN'>\n";
echo "<head>\n";
echo "    <meta charset='UTF-8'>\n";
echo "    <meta name='viewport' content='width=device-width, initial-scale=1.0'>\n";
echo "    <title>路由调试信息</title>\n";
echo "    <link href='https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/css/bootstrap.min.css' rel='stylesheet'>\n";
echo "    <style>\n";
echo "        .debug-info { background: #f8f9fa; padding: 1rem; border-radius: 0.5rem; margin-bottom: 1rem; }\n";
echo "        .debug-info pre { margin: 0; }\n";
echo "    </style>\n";
echo "</head>\n";
echo "<body>\n";
echo "<div class='container mt-4'>\n";
echo "    <h1>路由调试信息</h1>\n";

echo "    <div class='row'>\n";
echo "        <div class='col-md-6'>\n";
echo "            <div class='card'>\n";
echo "                <div class='card-header'>\n";
echo "                    <h5>请求信息</h5>\n";
echo "                </div>\n";
echo "                <div class='card-body'>\n";
echo "                    <div class='debug-info'>\n";
echo "                        <strong>REQUEST_URI:</strong><br>\n";
echo "                        <pre>" . htmlspecialchars($requestUri) . "</pre>\n";
echo "                    </div>\n";
echo "                    <div class='debug-info'>\n";
echo "                        <strong>REQUEST_METHOD:</strong><br>\n";
echo "                        <pre>" . htmlspecialchars($requestMethod) . "</pre>\n";
echo "                    </div>\n";
echo "                    <div class='debug-info'>\n";
echo "                        <strong>PATH_INFO:</strong><br>\n";
echo "                        <pre>" . htmlspecialchars($pathInfo) . "</pre>\n";
echo "                    </div>\n";
echo "                    <div class='debug-info'>\n";
echo "                        <strong>QUERY_STRING:</strong><br>\n";
echo "                        <pre>" . htmlspecialchars($queryString) . "</pre>\n";
echo "                    </div>\n";
echo "                </div>\n";
echo "            </div>\n";
echo "        </div>\n";

echo "        <div class='col-md-6'>\n";
echo "            <div class='card'>\n";
echo "                <div class='card-header'>\n";
echo "                    <h5>路径解析</h5>\n";
echo "                </div>\n";
echo "                <div class='card-body'>\n";
echo "                    <div class='debug-info'>\n";
echo "                        <strong>解析后的路径:</strong><br>\n";
echo "                        <pre>" . htmlspecialchars($path) . "</pre>\n";
echo "                    </div>\n";
echo "                    <div class='debug-info'>\n";
echo "                        <strong>路径段:</strong><br>\n";
echo "                        <pre>" . print_r($pathSegments, true) . "</pre>\n";
echo "                    </div>\n";

// 根据路径段推测控制器和方法
$module = 'index';
$controller = 'Index';
$action = 'index';

if (count($pathSegments) >= 1) {
    $firstSegment = $pathSegments[1] ?? '';
    switch ($firstSegment) {
        case 'entry':
            $controller = 'Entry';
            $action = isset($pathSegments[2]) ? $pathSegments[2] : 'index';
            break;
        case 'group':
            $controller = 'Group';
            $action = isset($pathSegments[2]) ? $pathSegments[2] : 'index';
            break;
        case 'auth':
            $controller = 'User';
            $action = isset($pathSegments[2]) ? $pathSegments[2] : 'login';
            break;
        case 'user':
            $controller = 'User';
            $action = isset($pathSegments[2]) ? $pathSegments[2] : 'profile';
            break;
        case 'dashboard':
            $controller = 'Index';
            $action = 'dashboard';
            break;
        case 'permission':
            $controller = 'Permission';
            $action = isset($pathSegments[2]) ? $pathSegments[2] : 'index';
            break;
    }
}

echo "                    <div class='debug-info'>\n";
echo "                        <strong>推测的路由:</strong><br>\n";
echo "                        <pre>模块: {$module}\n控制器: {$controller}\n方法: {$action}</pre>\n";
echo "                    </div>\n";

// 检查对应的控制器文件是否存在
$controllerFile = __DIR__ . "/../application/{$module}/controller/{$controller}.php";
$templateFile = __DIR__ . "/../application/{$module}/view/" . strtolower($controller) . "/{$action}.html";

echo "                    <div class='debug-info'>\n";
echo "                        <strong>控制器文件:</strong><br>\n";
echo "                        <pre>" . htmlspecialchars($controllerFile) . "</pre>\n";
echo "                        <span class='badge badge-" . (file_exists($controllerFile) ? 'success' : 'danger') . "'>\n";
echo "                            " . (file_exists($controllerFile) ? '存在' : '不存在') . "\n";
echo "                        </span>\n";
echo "                    </div>\n";

echo "                    <div class='debug-info'>\n";
echo "                        <strong>模板文件:</strong><br>\n";
echo "                        <pre>" . htmlspecialchars($templateFile) . "</pre>\n";
echo "                        <span class='badge badge-" . (file_exists($templateFile) ? 'success' : 'danger') . "'>\n";
echo "                            " . (file_exists($templateFile) ? '存在' : '不存在') . "\n";
echo "                        </span>\n";
echo "                    </div>\n";

echo "                </div>\n";
echo "            </div>\n";
echo "        </div>\n";
echo "    </div>\n";

// 显示所有$_SERVER变量
echo "    <div class='card mt-4'>\n";
echo "        <div class='card-header'>\n";
echo "            <h5>服务器环境变量</h5>\n";
echo "        </div>\n";
echo "        <div class='card-body'>\n";
echo "            <div class='debug-info'>\n";
echo "                <pre>" . print_r($_SERVER, true) . "</pre>\n";
echo "            </div>\n";
echo "        </div>\n";
echo "    </div>\n";

// 测试链接
echo "    <div class='card mt-4'>\n";
echo "        <div class='card-header'>\n";
echo "            <h5>测试链接</h5>\n";
echo "        </div>\n";
echo "        <div class='card-body'>\n";
echo "            <div class='row'>\n";

$testLinks = [
    '/' => '首页',
    '/dashboard' => '仪表板',
    '/entry/' => '密码条目列表',
    '/entry/create' => '新建密码条目',
    '/group/' => '分组列表',
    '/group/create' => '新建分组',
    '/auth/login' => '登录页面',
    '/auth/register' => '注册页面'
];

foreach ($testLinks as $url => $name) {
    echo "                <div class='col-md-3 mb-2'>\n";
    echo "                    <a href='{$url}' class='btn btn-outline-primary btn-block' target='_blank'>{$name}</a>\n";
    echo "                </div>\n";
}

echo "            </div>\n";
echo "        </div>\n";
echo "    </div>\n";

echo "</div>\n";
echo "</body>\n";
echo "</html>\n";
?>