<?php
namespace app\http\middleware;

use think\Request;
use think\Response;
use app\common\service\PermissionService;
use app\common\model\User;

/**
 * 权限验证中间件
 * 需求: 4.4, 5.1, 5.2, 5.3, 5.4 - 权限级别检查逻辑
 */
class Permission
{
    /**
     * 处理请求
     *
     * @param Request $request
     * @param \Closure $next
     * @param string $permission 所需权限级别或分组权限检查
     * @param int $groupId 分组ID（当检查分组权限时使用）
     * @return Response
     */
    public function handle($request, \Closure $next, $permission = 'login_view', $groupId = null)
    {
        // 首先检查用户是否已登录
        $userId = session('user_id');
        if (!$userId) {
            return $this->unauthorizedResponse($request, 'AUTH_REQUIRED', '请先登录', 'auth/login');
        }

        // 如果指定了分组ID，进行分组权限检查
        if ($groupId !== null) {
            return $this->checkGroupPermission($request, $next, $userId, $groupId, $permission);
        }

        // 进行通用权限级别检查
        return $this->checkGeneralPermission($request, $next, $userId, $permission);
    }

    /**
     * 检查分组权限
     *
     * @param Request $request
     * @param \Closure $next
     * @param int $userId
     * @param int $groupId
     * @param string $requiredLevel
     * @return Response
     */
    protected function checkGroupPermission($request, \Closure $next, $userId, $groupId, $requiredLevel)
    {
        // 使用 PermissionService 检查分组访问权限
        $accessCheck = PermissionService::checkGroupAccess($userId, $groupId, $requiredLevel);
        
        if (!$accessCheck['success'] || !$accessCheck['has_access']) {
            $errorCode = $accessCheck['error_code'] ?? 'ACCESS_DENIED';
            $message = $accessCheck['message'] ?? '访问被拒绝';
            $redirectUrl = $accessCheck['redirect_url'] ?? null;
            
            return $this->unauthorizedResponse($request, $errorCode, $message, $redirectUrl);
        }

        // 将权限检查结果添加到请求中，供控制器使用
        $request->groupPermission = $accessCheck;
        
        return $next($request);
    }

    /**
     * 检查通用权限级别
     *
     * @param Request $request
     * @param \Closure $next
     * @param int $userId
     * @param string $permission
     * @return Response
     */
    protected function checkGeneralPermission($request, \Closure $next, $userId, $permission)
    {
        // 获取用户信息
        $user = User::find($userId);
        if (!$user) {
            return $this->unauthorizedResponse($request, 'USER_NOT_FOUND', '用户不存在', 'auth/login');
        }

        // 使用 PermissionService 检查用户认证级别
        $authCheck = PermissionService::checkUserAuthLevel($user, $permission);
        
        if (!$authCheck['success']) {
            $errorCode = $authCheck['error_code'] ?? 'ACCESS_DENIED';
            $message = $authCheck['message'] ?? '权限不足';
            $redirectUrl = $authCheck['redirect_url'] ?? null;
            
            return $this->unauthorizedResponse($request, $errorCode, $message, $redirectUrl);
        }

        return $next($request);
    }

    /**
     * 返回未授权响应
     *
     * @param Request $request
     * @param string $errorCode
     * @param string $message
     * @param string $redirectUrl
     * @return Response
     */
    protected function unauthorizedResponse($request, $errorCode, $message, $redirectUrl = null)
    {
        if ($request->isAjax()) {
            $response = [
                'success' => false,
                'error_code' => $errorCode,
                'message' => $message,
                'data' => null
            ];
            
            if ($redirectUrl) {
                $response['redirect_url'] = url($redirectUrl);
            }
            
            return json($response, 403);
        }

        // 非 AJAX 请求，重定向到相应页面
        if ($redirectUrl) {
            return redirect($redirectUrl);
        }

        // 默认重定向到登录页面
        return redirect('auth/login');
    }

    /**
     * 快速检查分组权限的静态方法
     *
     * @param int $userId
     * @param int $groupId
     * @param string $requiredLevel
     * @return bool
     */
    public static function hasGroupAccess($userId, $groupId, $requiredLevel = null)
    {
        $accessCheck = PermissionService::checkGroupAccess($userId, $groupId, $requiredLevel);
        return $accessCheck['success'] && $accessCheck['has_access'];
    }

    /**
     * 快速检查用户认证级别的静态方法
     *
     * @param int $userId
     * @param string $requiredLevel
     * @return bool
     */
    public static function hasAuthLevel($userId, $requiredLevel)
    {
        $user = User::find($userId);
        if (!$user) {
            return false;
        }

        $authCheck = PermissionService::checkUserAuthLevel($user, $requiredLevel);
        return $authCheck['success'];
    }
}