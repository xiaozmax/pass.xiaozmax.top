<?php
namespace app\common\service;

use think\Session;
use think\Request;

/**
 * 会话管理服务
 * 需求: 1.2, 1.3, 1.4 - 会话管理和自动登出功能
 */
class SessionService
{
    /**
     * 会话超时时间（秒）
     */
    const SESSION_TIMEOUT = 7200; // 2小时
    
    /**
     * 会话警告时间（秒）
     */
    const SESSION_WARNING_TIME = 300; // 5分钟
    
    /**
     * 检查会话状态
     * @return array
     */
    public static function checkSessionStatus()
    {
        $userId = Session::get('user_id');
        
        if (!$userId) {
            return [
                'status' => 'not_logged_in',
                'message' => '用户未登录',
                'remaining_time' => 0
            ];
        }
        
        $lastActivity = Session::get('last_activity');
        $loginTime = Session::get('login_time');
        
        if (!$lastActivity) {
            $lastActivity = $loginTime;
        }
        
        $elapsed = time() - $lastActivity;
        $remainingTime = self::SESSION_TIMEOUT - $elapsed;
        
        if ($remainingTime <= 0) {
            // 会话已超时
            Session::clear();
            return [
                'status' => 'expired',
                'message' => '会话已超时',
                'remaining_time' => 0
            ];
        }
        
        if ($remainingTime <= self::SESSION_WARNING_TIME) {
            // 会话即将超时
            return [
                'status' => 'warning',
                'message' => '会话即将超时',
                'remaining_time' => $remainingTime
            ];
        }
        
        // 会话正常
        return [
            'status' => 'active',
            'message' => '会话正常',
            'remaining_time' => $remainingTime
        ];
    }
    
    /**
     * 延长会话
     * @return bool
     */
    public static function extendSession()
    {
        if (Session::has('user_id')) {
            Session::set('last_activity', time());
            return true;
        }
        return false;
    }
    
    /**
     * 获取会话信息
     * @return array
     */
    public static function getSessionInfo()
    {
        $userId = Session::get('user_id');
        
        if (!$userId) {
            return null;
        }
        
        return [
            'user_id' => $userId,
            'username' => Session::get('username'),
            'email' => Session::get('email'),
            'real_name' => Session::get('real_name'),
            'is_real_name_verified' => Session::get('is_real_name_verified', false),
            'is_face_verified' => Session::get('is_face_verified', false),
            'login_time' => Session::get('login_time'),
            'last_activity' => Session::get('last_activity'),
            'login_ip' => Session::get('login_ip'),
        ];
    }
    
    /**
     * 清除会话
     */
    public static function clearSession()
    {
        Session::clear();
    }
    
    /**
     * 检查用户权限
     * @param string $permission
     * @return bool
     */
    public static function hasPermission($permission)
    {
        $userId = Session::get('user_id');
        
        if (!$userId) {
            return false;
        }
        
        // 基本权限检查
        switch ($permission) {
            case 'real_name_required':
                return Session::get('is_real_name_verified', false);
            case 'face_auth_required':
                return Session::get('is_face_verified', false);
            case 'full_auth_required':
                return Session::get('is_real_name_verified', false) && 
                       Session::get('is_face_verified', false);
            default:
                return true;
        }
    }
    
    /**
     * 记录安全事件
     * @param string $event
     * @param array $data
     */
    public static function logSecurityEvent($event, $data = [])
    {
        $logData = [
            'user_id' => Session::get('user_id', 0),
            'event' => $event,
            'ip_address' => Request::instance()->ip(),
            'user_agent' => Request::instance()->header('User-Agent'),
            'timestamp' => time(),
            'data' => $data
        ];
        
        // 这里应该调用日志服务记录安全事件
        trace('安全事件: ' . json_encode($logData), 'notice');
    }
    
    /**
     * 检测异常登录
     * @return bool
     */
    public static function detectAnomalousLogin()
    {
        $currentIp = Request::instance()->ip();
        $loginIp = Session::get('login_ip');
        $userAgent = Request::instance()->header('User-Agent');
        $sessionUserAgent = Session::get('user_agent');
        
        $anomalies = [];
        
        // 检查IP地址变化
        if ($loginIp && $loginIp !== $currentIp) {
            $anomalies[] = 'ip_change';
        }
        
        // 检查User-Agent变化
        if ($sessionUserAgent && $sessionUserAgent !== $userAgent) {
            $anomalies[] = 'user_agent_change';
        }
        
        if (!empty($anomalies)) {
            self::logSecurityEvent('anomalous_activity', [
                'anomalies' => $anomalies,
                'current_ip' => $currentIp,
                'login_ip' => $loginIp,
                'current_user_agent' => $userAgent,
                'session_user_agent' => $sessionUserAgent
            ]);
            
            return true;
        }
        
        return false;
    }
}