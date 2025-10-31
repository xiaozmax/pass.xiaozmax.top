<?php
namespace app\http\middleware;

use think\Response;

/**
 * IP过滤中间件
 */
class IPFilter
{
    public function handle($request, \Closure $next)
    {
        $ip = $request->ip();
        $path = $request->pathinfo();
        
        // 检查IP黑名单
        if ($this->isBlacklisted($ip)) {
            return Response::create([
                'code' => 403,
                'msg' => '访问被拒绝',
                'data' => null
            ], 'json', 403);
        }
        
        // 检查管理员白名单
        if ($this->isAdminPath($path) && !$this->isWhitelisted($ip)) {
            return Response::create([
                'code' => 403,
                'msg' => '管理员访问需要授权IP',
                'data' => null
            ], 'json', 403);
        }
        
        // 地理位置限制
        if (!$this->isGeoAllowed($ip)) {
            return Response::create([
                'code' => 403,
                'msg' => '当前地区不允许访问',
                'data' => null
            ], 'json', 403);
        }
        
        return $next($request);
    }
    
    /**
     * 检查IP是否在黑名单中
     */
    private function isBlacklisted($ip)
    {
        $blacklist = config('access_control.ip_blacklist', []);
        return in_array($ip, $blacklist);
    }
    
    /**
     * 检查是否为管理员路径
     */
    private function isAdminPath($path)
    {
        $adminPaths = ['admin/', 'manage/', 'system/'];
        foreach ($adminPaths as $adminPath) {
            if (strpos($path, $adminPath) === 0) {
                return true;
            }
        }
        return false;
    }
    
    /**
     * 检查IP是否在管理员白名单中
     */
    private function isWhitelisted($ip)
    {
        $whitelist = explode(',', config('access_control.admin_whitelist', ''));
        $whitelist = array_map('trim', $whitelist);
        return in_array($ip, $whitelist);
    }
    
    /**
     * 检查地理位置是否允许
     */
    private function isGeoAllowed($ip)
    {
        $geoConfig = config('access_control.geo_restriction', []);
        
        if (!$geoConfig['enabled']) {
            return true;
        }
        
        // 这里可以集成IP地理位置查询服务
        // 例如使用GeoIP2或其他服务
        // 简化实现，实际应用中需要集成真实的地理位置服务
        
        return true; // 暂时允许所有地区
    }
}