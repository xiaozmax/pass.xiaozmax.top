<?php
namespace app\http\middleware;

use think\Cache;
use think\Response;

/**
 * 访问频率限制中间件
 */
class RateLimiter
{
    public function handle($request, \Closure $next)
    {
        $ip = $request->ip();
        $path = $request->pathinfo();
        
        // 获取访问控制配置
        $config = config('access_control.rate_limit', []);
        
        // 确定限制类型
        $limitType = $this->getLimitType($path);
        $limit = $config[$limitType] ?? $config['general'];
        
        if (!$limit) {
            return $next($request);
        }
        
        // 检查访问频率
        $key = "rate_limit:{$limitType}:{$ip}";
        $current = Cache::get($key, 0);
        
        if ($current >= $limit['count']) {
            return Response::create([
                'code' => 429,
                'msg' => '访问频率过高，请稍后再试',
                'data' => null
            ], 'json', 429);
        }
        
        // 增加计数
        Cache::set($key, $current + 1, $limit['time']);
        
        return $next($request);
    }
    
    /**
     * 根据路径确定限制类型
     */
    private function getLimitType($path)
    {
        if (strpos($path, 'login') !== false || strpos($path, 'register') !== false) {
            return 'login';
        }
        
        if (strpos($path, 'api/') === 0) {
            return 'api';
        }
        
        return 'general';
    }
}