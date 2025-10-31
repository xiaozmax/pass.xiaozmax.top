<?php
namespace app\http\middleware;

use app\common\service\SecurityMonitorService;
use app\common\service\AlertService;
use app\common\service\LogService;
use think\Request;
use think\Response;
use think\Session;

/**
 * 安全监控中间件
 * 需求: 6.4 - 异常访问检测和警报机制
 */
class SecurityMonitor
{
    /**
     * 处理请求
     * @param Request $request
     * @param \Closure $next
     * @return Response
     */
    public function handle($request, \Closure $next)
    {
        $response = null;
        $startTime = microtime(true);
        
        try {
            // 获取安全监控服务实例
            $securityMonitor = SecurityMonitorService::getInstance();
            
            // 检查IP是否被阻止
            $ipAddress = $request->ip();
            if ($securityMonitor->isIpBlocked($ipAddress)) {
                return $this->createBlockedResponse($ipAddress);
            }
            
            // 执行请求前的安全检查
            $this->performPreRequestSecurityCheck($request);
            
            // 继续处理请求
            $response = $next($request);
            
            // 执行请求后的安全检查
            $this->performPostRequestSecurityCheck($request, $response);
            
        } catch (\Exception $e) {
            // 记录安全监控错误
            error_log('SecurityMonitor middleware error: ' . $e->getMessage());
            
            // 如果安全监控出错，不应该阻止正常请求
            if ($response === null) {
                $response = $next($request);
            }
        }
        
        // 记录请求处理时间
        $this->recordRequestMetrics($request, $response, microtime(true) - $startTime);
        
        return $response;
    }
    
    /**
     * 执行请求前的安全检查
     * @param Request $request
     */
    private function performPreRequestSecurityCheck($request)
    {
        $securityMonitor = SecurityMonitorService::getInstance();
        $userId = Session::get('user_id', 0);
        $ipAddress = $request->ip();
        $userAgent = $request->header('User-Agent', '');
        
        // 检查是否为登录请求
        if ($this->isLoginRequest($request)) {
            // 对于登录请求，我们在登录成功/失败后再进行检测
            return;
        }
        
        // 检查是否为高风险操作
        if ($this->isHighRiskOperation($request)) {
            // 记录高风险操作尝试
            LogService::getInstance()->log(
                $userId,
                'high_risk_operation_attempt',
                'security',
                null,
                [
                    'url' => $request->url(),
                    'method' => $request->method(),
                    'user_agent' => $userAgent,
                ]
            );
        }
        
        // 检查请求频率
        if ($userId > 0) {
            $securityMonitor->detectOperationAbnormality(
                $userId,
                'request',
                'http_request'
            );
        }
    }
    
    /**
     * 执行请求后的安全检查
     * @param Request $request
     * @param Response $response
     */
    private function performPostRequestSecurityCheck($request, $response)
    {
        $userId = Session::get('user_id', 0);
        
        // 检查响应状态码
        $statusCode = $response->getCode();
        
        // 记录失败的认证尝试
        if ($statusCode === 401 || $statusCode === 403) {
            LogService::getInstance()->log(
                $userId,
                'access_denied',
                'security',
                null,
                [
                    'url' => $request->url(),
                    'method' => $request->method(),
                    'status_code' => $statusCode,
                ]
            );
        }
        
        // 检查是否为敏感数据访问
        if ($this->isSensitiveDataAccess($request) && $statusCode === 200) {
            LogService::getInstance()->log(
                $userId,
                'sensitive_data_access',
                'security',
                null,
                [
                    'url' => $request->url(),
                    'method' => $request->method(),
                ]
            );
        }
    }
    
    /**
     * 记录请求指标
     * @param Request $request
     * @param Response $response
     * @param float $processingTime
     */
    private function recordRequestMetrics($request, $response, $processingTime)
    {
        $userId = Session::get('user_id', 0);
        
        // 如果处理时间过长，记录警告
        if ($processingTime > 5.0) { // 5秒
            LogService::getInstance()->log(
                $userId,
                'slow_request',
                'performance',
                null,
                [
                    'url' => $request->url(),
                    'method' => $request->method(),
                    'processing_time' => $processingTime,
                    'status_code' => $response->getCode(),
                ]
            );
        }
    }
    
    /**
     * 检查是否为登录请求
     * @param Request $request
     * @return bool
     */
    private function isLoginRequest($request)
    {
        $url = $request->url();
        $method = $request->method();
        
        return ($method === 'POST' && (
            strpos($url, '/auth/login') !== false ||
            strpos($url, '/user/login') !== false ||
            strpos($url, 'login') !== false
        ));
    }
    
    /**
     * 检查是否为高风险操作
     * @param Request $request
     * @return bool
     */
    private function isHighRiskOperation($request)
    {
        $url = $request->url();
        $method = $request->method();
        
        // 删除操作
        if ($method === 'DELETE') {
            return true;
        }
        
        // 权限相关操作
        if (strpos($url, '/permission/') !== false || 
            strpos($url, '/authorize/') !== false ||
            strpos($url, '/grant') !== false) {
            return true;
        }
        
        // 密码解密操作
        if (strpos($url, '/decrypt') !== false || 
            strpos($url, '/password/view') !== false) {
            return true;
        }
        
        // 用户管理操作
        if (strpos($url, '/user/delete') !== false || 
            strpos($url, '/user/admin') !== false) {
            return true;
        }
        
        return false;
    }
    
    /**
     * 检查是否为敏感数据访问
     * @param Request $request
     * @return bool
     */
    private function isSensitiveDataAccess($request)
    {
        $url = $request->url();
        
        // 密码条目查看
        if (strpos($url, '/entry/view') !== false) {
            return true;
        }
        
        // 分组内容查看
        if (strpos($url, '/group/view') !== false || 
            strpos($url, '/permission/group') !== false) {
            return true;
        }
        
        // 用户信息查看
        if (strpos($url, '/user/profile') !== false) {
            return true;
        }
        
        return false;
    }
    
    /**
     * 创建IP被阻止的响应
     * @param string $ipAddress
     * @return Response
     */
    private function createBlockedResponse($ipAddress)
    {
        $message = "您的IP地址 {$ipAddress} 因安全原因被临时阻止访问。如有疑问，请联系管理员。";
        
        // 记录阻止访问日志
        LogService::getInstance()->log(
            0,
            'blocked_access_attempt',
            'security',
            null,
            [
                'blocked_ip' => $ipAddress,
                'reason' => 'IP temporarily blocked due to security concerns',
            ]
        );
        
        return Response::create([
            'code' => 403,
            'message' => $message,
            'data' => null,
        ], 'json', 403);
    }
}