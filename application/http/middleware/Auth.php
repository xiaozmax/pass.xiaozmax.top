<?php
namespace app\http\middleware;

use think\Request;
use think\Response;
use think\Session;

/**
 * 用户认证中间件
 * 需求: 1.2, 1.3, 1.4 - 用户登录验证和会话管理
 */
class Auth
{
    /**
     * 会话超时时间（秒）
     */
    const SESSION_TIMEOUT = 7200; // 2小时
    
    /**
     * 处理请求
     *
     * @param Request $request
     * @param \Closure $next
     * @return Response
     */
    public function handle($request, \Closure $next)
    {
        // 检查用户是否已登录
        $userId = Session::get('user_id');
        
        if (!$userId) {
            return $this->redirectToLogin($request, 'AUTH_REQUIRED', '请先登录');
        }
        
        // 检查会话是否超时
        $loginTime = Session::get('login_time');
        $lastActivity = Session::get('last_activity', $loginTime);
        
        if ($loginTime && (time() - $lastActivity > self::SESSION_TIMEOUT)) {
            // 会话超时，清除会话
            Session::clear();
            return $this->redirectToLogin($request, 'SESSION_TIMEOUT', '会话已超时，请重新登录');
        }
        
        // 更新最后活动时间
        Session::set('last_activity', time());
        
        // 检查IP地址变化（可选的安全检查）
        $this->checkIpSecurity($request);
        
        return $next($request);
    }
    
    /**
     * 重定向到登录页面
     * @param Request $request
     * @param string $errorCode
     * @param string $message
     * @return Response
     */
    private function redirectToLogin($request, $errorCode, $message)
    {
        // 如果是AJAX请求，返回JSON响应
        if ($request->isAjax()) {
            return json([
                'success' => false,
                'error_code' => $errorCode,
                'message' => $message,
                'data' => null
            ], 401);
        }
        
        // 普通请求重定向到登录页面
        return redirect('/auth/login')->with('error', $message);
    }
    
    /**
     * 检查IP安全性
     * @param Request $request
     */
    private function checkIpSecurity($request)
    {
        $currentIp = $request->ip();
        $loginIp = Session::get('login_ip');
        
        // 如果IP地址发生变化，记录安全日志
        if ($loginIp && $loginIp !== $currentIp) {
            // 这里可以记录安全日志或采取其他安全措施
            trace("用户IP地址变化: {$loginIp} -> {$currentIp}", 'notice');
            
            // 更新当前IP
            Session::set('current_ip', $currentIp);
        }
    }
    
    /**
     * 获取会话剩余时间
     * @return int 剩余秒数
     */
    public static function getSessionRemainingTime()
    {
        $lastActivity = Session::get('last_activity');
        if ($lastActivity) {
            $elapsed = time() - $lastActivity;
            return max(0, self::SESSION_TIMEOUT - $elapsed);
        }
        return 0;
    }
    
    /**
     * 延长会话时间
     */
    public static function extendSession()
    {
        if (Session::has('user_id')) {
            Session::set('last_activity', time());
        }
    }
}