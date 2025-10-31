<?php
namespace app\index\controller;

use app\common\model\SecurityAlert as SecurityAlertModel;
use app\common\service\AlertService;
use app\common\service\SecurityMonitorService;
use app\common\service\LogService;
use think\Controller;
use think\Request;
use think\Session;

/**
 * 安全警报控制器
 * 需求: 6.4 - 异常访问检测和警报机制
 */
class SecurityAlert extends Controller
{
    /**
     * 初始化
     */
    protected function _initialize()
    {
        parent::_initialize();
        
        // 检查用户是否登录
        if (!Session::has('user_id')) {
            $this->redirect('/auth/login');
        }
        
        // 检查是否为管理员（这里简化处理，实际应该有更完善的权限系统）
        $userId = Session::get('user_id');
        // 假设用户ID为1的是管理员，实际应该从数据库或配置中获取
        if ($userId != 1) {
            $this->error('权限不足', '/dashboard');
        }
    }
    
    /**
     * 警报列表页面
     * @param Request $request
     * @return mixed
     */
    public function index(Request $request)
    {
        $page = $request->param('page', 1);
        $limit = $request->param('limit', 20);
        $alertType = $request->param('alert_type', '');
        $severity = $request->param('severity', '');
        $status = $request->param('status', '');
        
        // 构建过滤条件
        $filters = [];
        if (!empty($alertType)) {
            $filters['alert_type'] = $alertType;
        }
        if (!empty($severity)) {
            $filters['severity'] = $severity;
        }
        if ($status === 'resolved') {
            $filters['is_resolved'] = true;
        } elseif ($status === 'unresolved') {
            $filters['is_resolved'] = false;
        }
        
        // 获取警报列表
        $query = SecurityAlertModel::with(['user', 'resolver']);
        
        // 应用过滤条件
        if (!empty($filters['alert_type'])) {
            $query->where('alert_type', $filters['alert_type']);
        }
        if (!empty($filters['severity'])) {
            $query->where('severity', $filters['severity']);
        }
        if (isset($filters['is_resolved'])) {
            $query->where('is_resolved', $filters['is_resolved']);
        }
        
        $alerts = $query->order('severity', 'desc')
                       ->order('created_at', 'desc')
                       ->paginate($limit, false, ['page' => $page]);
        
        // 获取统计信息
        $statistics = AlertService::getInstance()->getAlertStatistics();
        
        $this->assign([
            'alerts' => $alerts,
            'statistics' => $statistics,
            'filters' => [
                'alert_type' => $alertType,
                'severity' => $severity,
                'status' => $status,
            ],
            'alert_types' => $this->getAlertTypes(),
            'severities' => $this->getSeverities(),
        ]);
        
        return $this->fetch();
    }
    
    /**
     * 警报详情页面
     * @param Request $request
     * @return mixed
     */
    public function detail(Request $request)
    {
        $alertId = $request->param('id');
        
        $alert = SecurityAlertModel::with(['user', 'resolver'])->find($alertId);
        if (!$alert) {
            $this->error('警报不存在');
        }
        
        $this->assign([
            'alert' => $alert,
        ]);
        
        return $this->fetch();
    }
    
    /**
     * 解决警报
     * @param Request $request
     * @return mixed
     */
    public function resolve(Request $request)
    {
        if ($request->isPost()) {
            $alertId = $request->param('id');
            $resolution = $request->param('resolution', '');
            $userId = Session::get('user_id');
            
            $alert = SecurityAlertModel::find($alertId);
            if (!$alert) {
                return json(['code' => 404, 'message' => '警报不存在']);
            }
            
            if ($alert->is_resolved) {
                return json(['code' => 400, 'message' => '警报已经被解决']);
            }
            
            if ($alert->resolve($userId, $resolution)) {
                // 记录解决日志
                LogService::getInstance()->log(
                    $userId,
                    'alert_resolved',
                    'security_alert',
                    $alert->id,
                    [
                        'alert_type' => $alert->alert_type,
                        'resolution' => $resolution,
                    ]
                );
                
                return json(['code' => 200, 'message' => '警报已解决']);
            } else {
                return json(['code' => 500, 'message' => '解决警报失败']);
            }
        }
        
        $alertId = $request->param('id');
        $alert = SecurityAlertModel::find($alertId);
        if (!$alert) {
            $this->error('警报不存在');
        }
        
        $this->assign([
            'alert' => $alert,
        ]);
        
        return $this->fetch();
    }
    
    /**
     * 批量解决警报
     * @param Request $request
     * @return mixed
     */
    public function batchResolve(Request $request)
    {
        if (!$request->isPost()) {
            return json(['code' => 405, 'message' => '方法不允许']);
        }
        
        $alertIds = $request->param('alert_ids', []);
        $resolution = $request->param('resolution', '');
        $userId = Session::get('user_id');
        
        if (empty($alertIds)) {
            return json(['code' => 400, 'message' => '请选择要解决的警报']);
        }
        
        $resolvedCount = AlertService::getInstance()->batchResolveAlerts(
            $alertIds,
            $userId,
            $resolution
        );
        
        return json([
            'code' => 200,
            'message' => "成功解决 {$resolvedCount} 个警报",
            'data' => ['resolved_count' => $resolvedCount],
        ]);
    }
    
    /**
     * 安全监控仪表板
     * @param Request $request
     * @return mixed
     */
    public function dashboard(Request $request)
    {
        $timeRange = $request->param('time_range', '24h');
        
        // 计算时间范围
        switch ($timeRange) {
            case '1h':
                $startTime = date('Y-m-d H:i:s', time() - 3600);
                break;
            case '24h':
                $startTime = date('Y-m-d H:i:s', time() - 24 * 3600);
                break;
            case '7d':
                $startTime = date('Y-m-d H:i:s', time() - 7 * 24 * 3600);
                break;
            case '30d':
                $startTime = date('Y-m-d H:i:s', time() - 30 * 24 * 3600);
                break;
            default:
                $startTime = date('Y-m-d H:i:s', time() - 24 * 3600);
        }
        
        // 获取统计信息
        $statistics = AlertService::getInstance()->getAlertStatistics([
            'start_date' => $startTime,
        ]);
        
        // 获取最近的未解决警报
        $recentAlerts = SecurityAlertModel::getUnresolvedAlerts(10);
        
        // 执行安全检查
        $securityCheck = SecurityMonitorService::getInstance()->performSecurityCheck();
        
        $this->assign([
            'statistics' => $statistics,
            'recent_alerts' => $recentAlerts,
            'security_check' => $securityCheck,
            'time_range' => $timeRange,
        ]);
        
        return $this->fetch();
    }
    
    /**
     * 获取警报统计数据（AJAX）
     * @param Request $request
     * @return mixed
     */
    public function getStatistics(Request $request)
    {
        $timeRange = $request->param('time_range', '24h');
        
        // 计算时间范围
        switch ($timeRange) {
            case '1h':
                $startTime = date('Y-m-d H:i:s', time() - 3600);
                break;
            case '24h':
                $startTime = date('Y-m-d H:i:s', time() - 24 * 3600);
                break;
            case '7d':
                $startTime = date('Y-m-d H:i:s', time() - 7 * 24 * 3600);
                break;
            case '30d':
                $startTime = date('Y-m-d H:i:s', time() - 30 * 24 * 3600);
                break;
            default:
                $startTime = date('Y-m-d H:i:s', time() - 24 * 3600);
        }
        
        $statistics = AlertService::getInstance()->getAlertStatistics([
            'start_date' => $startTime,
        ]);
        
        return json([
            'code' => 200,
            'message' => '获取统计信息成功',
            'data' => $statistics,
        ]);
    }
    
    /**
     * 解除IP阻止
     * @param Request $request
     * @return mixed
     */
    public function unblockIp(Request $request)
    {
        if (!$request->isPost()) {
            return json(['code' => 405, 'message' => '方法不允许']);
        }
        
        $ipAddress = $request->param('ip_address');
        if (empty($ipAddress)) {
            return json(['code' => 400, 'message' => 'IP地址不能为空']);
        }
        
        $securityMonitor = SecurityMonitorService::getInstance();
        if ($securityMonitor->unblockIp($ipAddress)) {
            // 记录解除阻止日志
            LogService::getInstance()->log(
                Session::get('user_id'),
                'unblock_ip',
                'security',
                null,
                [
                    'unblocked_ip' => $ipAddress,
                    'admin_action' => true,
                ]
            );
            
            return json(['code' => 200, 'message' => 'IP地址已解除阻止']);
        } else {
            return json(['code' => 400, 'message' => 'IP地址未被阻止或解除失败']);
        }
    }
    
    /**
     * 获取警报类型列表
     * @return array
     */
    private function getAlertTypes()
    {
        return [
            SecurityAlertModel::TYPE_BRUTE_FORCE => '暴力破解攻击',
            SecurityAlertModel::TYPE_SUSPICIOUS_LOGIN => '可疑登录',
            SecurityAlertModel::TYPE_RAPID_OPERATIONS => '快速操作异常',
            SecurityAlertModel::TYPE_UNUSUAL_IP => '异常IP访问',
            SecurityAlertModel::TYPE_PERMISSION_ABUSE => '权限滥用',
            SecurityAlertModel::TYPE_DATA_BREACH_ATTEMPT => '数据泄露尝试',
            SecurityAlertModel::TYPE_ACCOUNT_TAKEOVER => '账户接管',
            SecurityAlertModel::TYPE_MALICIOUS_ACTIVITY => '恶意活动',
        ];
    }
    
    /**
     * 获取严重程度列表
     * @return array
     */
    private function getSeverities()
    {
        return [
            SecurityAlertModel::SEVERITY_LOW => '低',
            SecurityAlertModel::SEVERITY_MEDIUM => '中',
            SecurityAlertModel::SEVERITY_HIGH => '高',
            SecurityAlertModel::SEVERITY_CRITICAL => '严重',
            SecurityAlertModel::SEVERITY_EMERGENCY => '紧急',
        ];
    }
}