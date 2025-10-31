<?php
// +----------------------------------------------------------------------
// | ThinkPHP [ WE CAN DO IT JUST THINK ]
// +----------------------------------------------------------------------
// | Copyright (c) 2006~2018 http://thinkphp.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: liu21st <liu21st@gmail.com>
// +----------------------------------------------------------------------

use think\Route;

// 用户认证路由
Route::group('auth', function () {
    Route::get('login', 'index/User/login');
    Route::post('login', 'index/User/doLogin');
    Route::get('register', 'index/User/register');
    Route::post('register', 'index/User/doRegister');
    Route::get('logout', 'index/User/logout');
});

// 用户资料路由
Route::group('user', function () {
    Route::get('profile', 'index/User/profile');
    Route::post('profile', 'index/User/updateProfile');
    Route::get('realname-auth', 'index/User/realNameAuth');
    Route::post('realname-auth', 'index/User/doRealNameAuth');
    Route::get('face-auth', 'index/User/faceAuth');
    Route::post('face-auth', 'index/User/doFaceAuth');
    Route::post('upload-avatar', 'index/User/uploadAvatar');
});

// 会话管理路由 (AJAX)
Route::group('session', function () {
    Route::get('check', 'index/User/checkSession');
    Route::post('extend', 'index/User/extendSession');
    Route::get('info', 'index/User/getSessionInfo');
});

// 密码条目路由
Route::group('entry', function () {
    Route::get('create', 'index/Entry/create');  // 将create路由放在前面
    Route::post('create', 'index/Entry/store');
    Route::get('edit/:id', 'index/Entry/edit');
    Route::post('edit/:id', 'index/Entry/update');
    Route::get('view/:id', 'index/Entry/view');
    Route::delete('delete/:id', 'index/Entry/delete');
    Route::post('getPassword', 'index/Entry/getPassword');  // AJAX获取密码
    Route::post('batchAction', 'index/Entry/batchAction');  // 批量操作
    Route::get('/', 'index/Entry/index');  // 将通用路由放在最后
});

// 分组管理路由
Route::group('group', function () {
    Route::get('create', 'index/Group/create');  // 将create路由放在前面
    Route::post('create', 'index/Group/store');
    Route::get('edit/:id', 'index/Group/edit');
    Route::post('edit/:id', 'index/Group/update');
    Route::get('view/:id', 'index/Group/view');  // 添加view路由
    Route::delete('delete/:id', 'index/Group/delete');
    Route::get('authorize/:id', 'index/Group/authorize');
    Route::post('authorize/:id', 'index/Group/grantAuthorization');
    Route::get('permissions/:id', 'index/Group/permissions');  // 添加permissions路由
    Route::post('searchUsers', 'index/Group/searchUsers');  // AJAX搜索用户
    Route::post('grantAccess', 'index/Group/grantAccess');  // AJAX授权
    Route::post('revokeAccess', 'index/Group/revokeAccess');  // AJAX撤销权限
    Route::get('/', 'index/Group/index');  // 将通用路由放在最后
});

// 权限管理路由
Route::group('permission', function () {
    Route::get('shared-groups', 'index/Permission/sharedGroups');
    Route::get('group/:id', 'index/Permission/viewGroup');
    Route::post('verify-access/:id', 'index/Permission/verifyAccess');
});

// 安全警报管理路由
Route::group('security', function () {
    Route::get('alerts', 'index/SecurityAlert/index');
    Route::get('alerts/dashboard', 'index/SecurityAlert/dashboard');
    Route::get('alerts/detail/:id', 'index/SecurityAlert/detail');
    Route::get('alerts/resolve/:id', 'index/SecurityAlert/resolve');
    Route::post('alerts/resolve/:id', 'index/SecurityAlert/resolve');
    Route::post('alerts/batch-resolve', 'index/SecurityAlert/batchResolve');
    Route::get('alerts/statistics', 'index/SecurityAlert/getStatistics');
    Route::post('alerts/unblock-ip', 'index/SecurityAlert/unblockIp');
});

// 测试路由
Route::get('test/url', 'index/Test/urlTest');
Route::get('test/route', 'index/Test/routeTest');

// 调试路由
Route::get('debug/route', 'index/Debug/route');
Route::get('debug/test-route', 'index/Debug/testRoute');

// 首页路由
Route::get('/', 'index/Index/index');
Route::get('dashboard', 'index/Index/dashboard');