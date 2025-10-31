<?php
namespace app\http\middleware;

/**
 * 安全头部中间件
 * 为所有响应添加安全头部
 */
class SecurityHeaders
{
    public function handle($request, \Closure $next)
    {
        $response = $next($request);
        
        // 获取安全头部配置
        $headers = config('security_headers', [
            'X-Frame-Options' => 'DENY',
            'X-Content-Type-Options' => 'nosniff',
            'X-XSS-Protection' => '1; mode=block',
            'Strict-Transport-Security' => 'max-age=31536000; includeSubDomains; preload',
            'Content-Security-Policy' => "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'self'",
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'geolocation=(), microphone=(), camera=()',
        ]);
        
        // 添加安全头部
        foreach ($headers as $name => $value) {
            $response->header($name, $value);
        }
        
        // 移除可能泄露信息的头部
        $response->header('Server', '');
        $response->header('X-Powered-By', '');
        
        return $response;
    }
}