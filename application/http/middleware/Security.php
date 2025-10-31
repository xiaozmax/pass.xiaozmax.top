<?php
namespace app\http\middleware;

use think\Request;
use think\Response;
use think\Session;
use app\common\service\LogService;

/**
 * 安全防护中间件
 * 需求: 6.2, 6.4 - CSRF保护、XSS防护、SQL注入防护和输入验证
 */
class Security
{
    /**
     * CSRF Token 名称
     */
    const CSRF_TOKEN_NAME = '_token';
    
    /**
     * CSRF Token 过期时间（秒）
     */
    const CSRF_TOKEN_EXPIRE = 3600; // 1小时
    
    /**
     * 最大请求频率（每分钟）
     */
    const MAX_REQUESTS_PER_MINUTE = 60;
    
    /**
     * 需要CSRF保护的HTTP方法
     */
    const CSRF_PROTECTED_METHODS = ['POST', 'PUT', 'DELETE', 'PATCH'];
    
    /**
     * 不需要CSRF保护的路由
     */
    const CSRF_EXEMPT_ROUTES = [
        'api/webhook',
        'api/callback'
    ];
    
    /**
     * 处理请求
     *
     * @param Request $request
     * @param \Closure $next
     * @return Response
     */
    public function handle($request, \Closure $next)
    {
        // 1. 检查请求频率限制
        if (!$this->checkRateLimit($request)) {
            return $this->securityResponse($request, 'RATE_LIMIT_EXCEEDED', '请求过于频繁，请稍后再试', 429);
        }
        
        // 2. 验证CSRF Token
        if (!$this->verifyCsrfToken($request)) {
            return $this->securityResponse($request, 'CSRF_TOKEN_INVALID', 'CSRF验证失败', 403);
        }
        
        // 3. XSS防护 - 清理输入数据
        $this->sanitizeInput($request);
        
        // 4. SQL注入防护 - 验证输入格式
        if (!$this->validateInput($request)) {
            return $this->securityResponse($request, 'INVALID_INPUT', '输入数据格式不正确', 400);
        }
        
        // 5. 检查HTTP头安全性
        $this->checkSecurityHeaders($request);
        
        // 6. 记录安全日志
        $this->logSecurityEvent($request);
        
        $response = $next($request);
        
        // 7. 添加安全响应头
        $this->addSecurityHeaders($response);
        
        return $response;
    }
    
    /**
     * 检查请求频率限制
     * @param Request $request
     * @return bool
     */
    protected function checkRateLimit($request)
    {
        $ip = $request->ip();
        $key = 'rate_limit_' . md5($ip);
        
        // 获取当前分钟的请求次数
        $currentMinute = floor(time() / 60);
        $requestKey = $key . '_' . $currentMinute;
        
        $requestCount = cache($requestKey, 0);
        
        if ($requestCount >= self::MAX_REQUESTS_PER_MINUTE) {
            // 记录频率限制日志
            $this->logRateLimitExceeded($request, $requestCount);
            return false;
        }
        
        // 增加请求计数
        cache($requestKey, $requestCount + 1, 60);
        
        return true;
    }
    
    /**
     * 验证CSRF Token
     * @param Request $request
     * @return bool
     */
    protected function verifyCsrfToken($request)
    {
        // 检查是否需要CSRF保护
        if (!$this->needsCsrfProtection($request)) {
            return true;
        }
        
        // 获取请求中的token
        $token = $request->param(self::CSRF_TOKEN_NAME) 
                ?? $request->header('X-CSRF-TOKEN')
                ?? $request->header('X-Requested-With-Token');
        
        if (!$token) {
            return false;
        }
        
        // 验证token
        return $this->validateCsrfToken($token);
    }
    
    /**
     * 检查是否需要CSRF保护
     * @param Request $request
     * @return bool
     */
    protected function needsCsrfProtection($request)
    {
        // 检查HTTP方法
        if (!in_array($request->method(), self::CSRF_PROTECTED_METHODS)) {
            return false;
        }
        
        // 检查豁免路由
        $route = $request->pathinfo();
        foreach (self::CSRF_EXEMPT_ROUTES as $exemptRoute) {
            if (strpos($route, $exemptRoute) === 0) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * 验证CSRF Token
     * @param string $token
     * @return bool
     */
    protected function validateCsrfToken($token)
    {
        $sessionToken = Session::get('csrf_token');
        $sessionTokenTime = Session::get('csrf_token_time');
        
        if (!$sessionToken || !$sessionTokenTime) {
            return false;
        }
        
        // 检查token是否过期
        if (time() - $sessionTokenTime > self::CSRF_TOKEN_EXPIRE) {
            return false;
        }
        
        // 验证token
        return hash_equals($sessionToken, $token);
    }
    
    /**
     * 清理输入数据（XSS防护）
     * @param Request $request
     */
    protected function sanitizeInput($request)
    {
        $params = $request->param();
        $sanitized = $this->sanitizeArray($params);
        
        // 更新请求参数
        foreach ($sanitized as $key => $value) {
            $request->bind($key, $value);
        }
    }
    
    /**
     * 递归清理数组数据
     * @param array $data
     * @return array
     */
    protected function sanitizeArray($data)
    {
        $sanitized = [];
        
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $sanitized[$key] = $this->sanitizeArray($value);
            } else {
                $sanitized[$key] = $this->sanitizeString($value);
            }
        }
        
        return $sanitized;
    }
    
    /**
     * 清理字符串数据
     * @param string $value
     * @return string
     */
    protected function sanitizeString($value)
    {
        if (!is_string($value)) {
            return $value;
        }
        
        // 移除潜在的XSS攻击代码
        $value = strip_tags($value, '<p><br><strong><em><u><ol><ul><li>');
        $value = htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        
        // 移除JavaScript事件处理器
        $value = preg_replace('/on\w+\s*=\s*["\'][^"\']*["\']/i', '', $value);
        
        // 移除javascript:协议
        $value = preg_replace('/javascript\s*:/i', '', $value);
        
        return trim($value);
    }
    
    /**
     * 验证输入数据（SQL注入防护）
     * @param Request $request
     * @return bool
     */
    protected function validateInput($request)
    {
        $params = $request->param();
        
        foreach ($params as $key => $value) {
            if (!$this->validateValue($value)) {
                // 记录可疑输入
                $this->logSuspiciousInput($request, $key, $value);
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * 验证单个值
     * @param mixed $value
     * @return bool
     */
    protected function validateValue($value)
    {
        if (is_array($value)) {
            foreach ($value as $item) {
                if (!$this->validateValue($item)) {
                    return false;
                }
            }
            return true;
        }
        
        if (!is_string($value)) {
            return true;
        }
        
        // 检查SQL注入模式
        $sqlPatterns = [
            '/(\b(SELECT|INSERT|UPDATE|DELETE|DROP|CREATE|ALTER|EXEC|UNION)\b)/i',
            '/(\b(OR|AND)\s+\d+\s*=\s*\d+)/i',
            '/(\b(OR|AND)\s+["\']?\w+["\']?\s*=\s*["\']?\w+["\']?)/i',
            '/(--|#|\/\*|\*\/)/i',
            '/(\bSCRIPT\b)/i',
            '/(\bEVAL\b)/i'
        ];
        
        foreach ($sqlPatterns as $pattern) {
            if (preg_match($pattern, $value)) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * 检查安全头
     * @param Request $request
     */
    protected function checkSecurityHeaders($request)
    {
        // 检查User-Agent
        $userAgent = $request->header('User-Agent');
        if (empty($userAgent) || $this->isSuspiciousUserAgent($userAgent)) {
            $this->logSuspiciousUserAgent($request, $userAgent);
        }
        
        // 检查Referer
        $referer = $request->header('Referer');
        if ($referer && !$this->isValidReferer($referer, $request)) {
            $this->logSuspiciousReferer($request, $referer);
        }
    }
    
    /**
     * 检查是否为可疑的User-Agent
     * @param string $userAgent
     * @return bool
     */
    protected function isSuspiciousUserAgent($userAgent)
    {
        $suspiciousPatterns = [
            '/bot/i',
            '/crawler/i',
            '/spider/i',
            '/scanner/i',
            '/sqlmap/i',
            '/nikto/i',
            '/nmap/i'
        ];
        
        foreach ($suspiciousPatterns as $pattern) {
            if (preg_match($pattern, $userAgent)) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * 验证Referer是否有效
     * @param string $referer
     * @param Request $request
     * @return bool
     */
    protected function isValidReferer($referer, $request)
    {
        $host = $request->host();
        $refererHost = parse_url($referer, PHP_URL_HOST);
        
        return $refererHost === $host;
    }
    
    /**
     * 添加安全响应头
     * @param Response $response
     */
    protected function addSecurityHeaders($response)
    {
        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'X-XSS-Protection' => '1; mode=block',
            'Strict-Transport-Security' => 'max-age=31536000; includeSubDomains',
            'Content-Security-Policy' => "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'",
            'Referrer-Policy' => 'strict-origin-when-cross-origin'
        ];
        
        foreach ($headers as $name => $value) {
            $response->header($name, $value);
        }
    }
    
    /**
     * 记录安全事件
     * @param Request $request
     */
    protected function logSecurityEvent($request)
    {
        $userId = session('user_id', 0);
        $logService = LogService::getInstance();
        
        $details = [
            'ip' => $request->ip(),
            'user_agent' => $request->header('User-Agent'),
            'method' => $request->method(),
            'url' => $request->url(),
            'params' => $request->param()
        ];
        
        $logService->log(
            $userId,
            'security_check',
            'system',
            null,
            $details
        );
    }
    
    /**
     * 记录频率限制超出事件
     * @param Request $request
     * @param int $requestCount
     */
    protected function logRateLimitExceeded($request, $requestCount)
    {
        $userId = session('user_id', 0);
        $logService = LogService::getInstance();
        
        $details = [
            'ip' => $request->ip(),
            'user_agent' => $request->header('User-Agent'),
            'request_count' => $requestCount,
            'limit' => self::MAX_REQUESTS_PER_MINUTE,
            'risk_level' => 'high'
        ];
        
        $logService->log(
            $userId,
            'rate_limit_exceeded',
            'system',
            null,
            $details
        );
    }
    
    /**
     * 记录可疑输入
     * @param Request $request
     * @param string $key
     * @param mixed $value
     */
    protected function logSuspiciousInput($request, $key, $value)
    {
        $userId = session('user_id', 0);
        $logService = LogService::getInstance();
        
        $details = [
            'ip' => $request->ip(),
            'user_agent' => $request->header('User-Agent'),
            'suspicious_key' => $key,
            'suspicious_value' => is_string($value) ? substr($value, 0, 200) : $value,
            'risk_level' => 'high'
        ];
        
        $logService->log(
            $userId,
            'suspicious_input',
            'system',
            null,
            $details
        );
    }
    
    /**
     * 记录可疑User-Agent
     * @param Request $request
     * @param string $userAgent
     */
    protected function logSuspiciousUserAgent($request, $userAgent)
    {
        $userId = session('user_id', 0);
        $logService = LogService::getInstance();
        
        $details = [
            'ip' => $request->ip(),
            'suspicious_user_agent' => $userAgent,
            'risk_level' => 'medium'
        ];
        
        $logService->log(
            $userId,
            'suspicious_user_agent',
            'system',
            null,
            $details
        );
    }
    
    /**
     * 记录可疑Referer
     * @param Request $request
     * @param string $referer
     */
    protected function logSuspiciousReferer($request, $referer)
    {
        $userId = session('user_id', 0);
        $logService = LogService::getInstance();
        
        $details = [
            'ip' => $request->ip(),
            'user_agent' => $request->header('User-Agent'),
            'suspicious_referer' => $referer,
            'expected_host' => $request->host(),
            'risk_level' => 'medium'
        ];
        
        $logService->log(
            $userId,
            'suspicious_referer',
            'system',
            null,
            $details
        );
    }
    
    /**
     * 返回安全响应
     * @param Request $request
     * @param string $errorCode
     * @param string $message
     * @param int $statusCode
     * @return Response
     */
    protected function securityResponse($request, $errorCode, $message, $statusCode = 403)
    {
        if ($request->isAjax()) {
            return json([
                'success' => false,
                'error_code' => $errorCode,
                'message' => $message,
                'data' => null
            ], $statusCode);
        }
        
        // 非AJAX请求返回错误页面
        return response($message, $statusCode);
    }
    
    /**
     * 生成CSRF Token
     * @return string
     */
    public static function generateCsrfToken()
    {
        $token = bin2hex(random_bytes(32));
        Session::set('csrf_token', $token);
        Session::set('csrf_token_time', time());
        return $token;
    }
    
    /**
     * 获取CSRF Token
     * @return string
     */
    public static function getCsrfToken()
    {
        $token = Session::get('csrf_token');
        $tokenTime = Session::get('csrf_token_time');
        
        // 如果token不存在或已过期，生成新的token
        if (!$token || !$tokenTime || (time() - $tokenTime > self::CSRF_TOKEN_EXPIRE)) {
            return self::generateCsrfToken();
        }
        
        return $token;
    }
    
    /**
     * 获取CSRF Token HTML输入字段
     * @return string
     */
    public static function getCsrfField()
    {
        $token = self::getCsrfToken();
        return '<input type="hidden" name="' . self::CSRF_TOKEN_NAME . '" value="' . $token . '">';
    }
}