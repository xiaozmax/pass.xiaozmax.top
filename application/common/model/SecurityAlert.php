<?php
namespace app\common\model;

/**
 * 安全警报模型
 * 需求: 6.4 - 异常访问检测和警报机制
 */
class SecurityAlert extends BaseModel
{
    // 数据表名
    protected $name = 'security_alerts';
    
    // 主键
    protected $pk = 'id';
    
    // 字段类型转换
    protected $type = [
        'id' => 'integer',
        'user_id' => 'integer',
        'severity' => 'integer',
        'is_resolved' => 'boolean',
        'alert_data' => 'json',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
    
    // 数据表字段信息
    protected $schema = [
        'id' => 'int',
        'user_id' => 'int',
        'alert_type' => 'varchar',
        'severity' => 'tinyint',
        'title' => 'varchar',
        'description' => 'text',
        'ip_address' => 'varchar',
        'user_agent' => 'text',
        'alert_data' => 'json',
        'is_resolved' => 'tinyint',
        'resolved_by' => 'int',
        'resolved_at' => 'timestamp',
        'created_at' => 'timestamp',
        'updated_at' => 'timestamp',
    ];
    
    // 字段验证规则
    protected $rule = [
        'user_id' => 'integer|egt:0',
        'alert_type' => 'require|length:1,50',
        'severity' => 'require|integer|between:1,5',
        'title' => 'require|length:1,200',
        'description' => 'require',
        'ip_address' => 'require|ip',
    ];
    
    // 验证提示信息
    protected $message = [
        'user_id.integer' => '用户ID必须为整数',
        'user_id.egt' => '用户ID必须大于等于0',
        'alert_type.require' => '警报类型不能为空',
        'alert_type.length' => '警报类型长度必须在1-50个字符之间',
        'severity.require' => '严重程度不能为空',
        'severity.integer' => '严重程度必须为整数',
        'severity.between' => '严重程度必须在1-5之间',
        'title.require' => '警报标题不能为空',
        'title.length' => '警报标题长度必须在1-200个字符之间',
        'description.require' => '警报描述不能为空',
        'ip_address.require' => 'IP地址不能为空',
        'ip_address.ip' => 'IP地址格式不正确',
    ];
    
    // 警报类型常量
    const TYPE_BRUTE_FORCE = 'brute_force';
    const TYPE_SUSPICIOUS_LOGIN = 'suspicious_login';
    const TYPE_RAPID_OPERATIONS = 'rapid_operations';
    const TYPE_UNUSUAL_IP = 'unusual_ip';
    const TYPE_PERMISSION_ABUSE = 'permission_abuse';
    const TYPE_DATA_BREACH_ATTEMPT = 'data_breach_attempt';
    const TYPE_ACCOUNT_TAKEOVER = 'account_takeover';
    const TYPE_MALICIOUS_ACTIVITY = 'malicious_activity';
    
    // 严重程度常量
    const SEVERITY_LOW = 1;
    const SEVERITY_MEDIUM = 2;
    const SEVERITY_HIGH = 3;
    const SEVERITY_CRITICAL = 4;
    const SEVERITY_EMERGENCY = 5;
    
    /**
     * 关联用户
     */
    public function user()
    {
        return $this->belongsTo('User', 'user_id', 'id');
    }
    
    /**
     * 关联解决者
     */
    public function resolver()
    {
        return $this->belongsTo('User', 'resolved_by', 'id');
    }
    
    /**
     * 获取器 - 警报类型中文名称
     */
    public function getAlertTypeTextAttr($value, $data)
    {
        $types = [
            self::TYPE_BRUTE_FORCE => '暴力破解攻击',
            self::TYPE_SUSPICIOUS_LOGIN => '可疑登录',
            self::TYPE_RAPID_OPERATIONS => '快速操作异常',
            self::TYPE_UNUSUAL_IP => '异常IP访问',
            self::TYPE_PERMISSION_ABUSE => '权限滥用',
            self::TYPE_DATA_BREACH_ATTEMPT => '数据泄露尝试',
            self::TYPE_ACCOUNT_TAKEOVER => '账户接管',
            self::TYPE_MALICIOUS_ACTIVITY => '恶意活动',
        ];
        
        return $types[$data['alert_type']] ?? $data['alert_type'];
    }
    
    /**
     * 获取器 - 严重程度文本
     */
    public function getSeverityTextAttr($value, $data)
    {
        $severities = [
            self::SEVERITY_LOW => '低',
            self::SEVERITY_MEDIUM => '中',
            self::SEVERITY_HIGH => '高',
            self::SEVERITY_CRITICAL => '严重',
            self::SEVERITY_EMERGENCY => '紧急',
        ];
        
        return $severities[$data['severity']] ?? '未知';
    }
    
    /**
     * 获取器 - 严重程度颜色
     */
    public function getSeverityColorAttr($value, $data)
    {
        $colors = [
            self::SEVERITY_LOW => 'success',
            self::SEVERITY_MEDIUM => 'warning',
            self::SEVERITY_HIGH => 'danger',
            self::SEVERITY_CRITICAL => 'danger',
            self::SEVERITY_EMERGENCY => 'dark',
        ];
        
        return $colors[$data['severity']] ?? 'secondary';
    }
    
    /**
     * 获取器 - 状态文本
     */
    public function getStatusTextAttr($value, $data)
    {
        return $data['is_resolved'] ? '已解决' : '待处理';
    }
    
    /**
     * 创建安全警报
     * @param array $data 警报数据
     * @return SecurityAlert|false
     */
    public static function createAlert($data)
    {
        $alert = new self();
        
        // 设置基本信息
        $alert->user_id = $data['user_id'] ?? 0;
        $alert->alert_type = $data['alert_type'];
        $alert->severity = $data['severity'];
        $alert->title = $data['title'];
        $alert->description = $data['description'];
        $alert->ip_address = $data['ip_address'] ?? request()->ip();
        $alert->user_agent = $data['user_agent'] ?? request()->header('User-Agent', '');
        $alert->alert_data = $data['alert_data'] ?? [];
        $alert->is_resolved = false;
        
        if ($alert->save()) {
            return $alert;
        }
        
        return false;
    }
    
    /**
     * 解决警报
     * @param int $resolvedBy 解决者用户ID
     * @param string $resolution 解决方案
     * @return bool
     */
    public function resolve($resolvedBy, $resolution = '')
    {
        $this->is_resolved = true;
        $this->resolved_by = $resolvedBy;
        $this->resolved_at = date('Y-m-d H:i:s');
        
        if (!empty($resolution)) {
            $alertData = $this->alert_data ?: [];
            $alertData['resolution'] = $resolution;
            $this->alert_data = $alertData;
        }
        
        return $this->save();
    }
    
    /**
     * 获取未解决的警报
     * @param int $limit 限制数量
     * @param array $filters 过滤条件
     * @return array
     */
    public static function getUnresolvedAlerts($limit = 50, $filters = [])
    {
        $query = self::with(['user', 'resolver'])
                    ->where('is_resolved', false);
        
        // 应用过滤条件
        if (!empty($filters['alert_type'])) {
            $query->where('alert_type', $filters['alert_type']);
        }
        
        if (!empty($filters['severity'])) {
            $query->where('severity', $filters['severity']);
        }
        
        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }
        
        if (!empty($filters['ip_address'])) {
            $query->where('ip_address', $filters['ip_address']);
        }
        
        if (!empty($filters['start_date'])) {
            $query->where('created_at', '>=', $filters['start_date']);
        }
        
        if (!empty($filters['end_date'])) {
            $query->where('created_at', '<=', $filters['end_date']);
        }
        
        return $query->order('severity', 'desc')
                    ->order('created_at', 'desc')
                    ->limit($limit)
                    ->select();
    }
    
    /**
     * 获取警报统计
     * @param array $filters 过滤条件
     * @return array
     */
    public static function getStatistics($filters = [])
    {
        $query = self::field('alert_type, severity, is_resolved, COUNT(*) as count');
        
        // 应用过滤条件
        if (!empty($filters['start_date'])) {
            $query->where('created_at', '>=', $filters['start_date']);
        }
        
        if (!empty($filters['end_date'])) {
            $query->where('created_at', '<=', $filters['end_date']);
        }
        
        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }
        
        $typeStats = $query->group('alert_type')->select();
        $severityStats = $query->group('severity')->select();
        $statusStats = $query->group('is_resolved')->select();
        
        return [
            'type_stats' => $typeStats,
            'severity_stats' => $severityStats,
            'status_stats' => $statusStats,
            'total_alerts' => self::count(),
            'unresolved_count' => self::where('is_resolved', false)->count(),
        ];
    }
    
    /**
     * 清理过期警报
     * @param int $days 保留天数
     * @return int 删除的记录数
     */
    public static function cleanupOldAlerts($days = 180)
    {
        $cutoffDate = date('Y-m-d H:i:s', time() - $days * 24 * 3600);
        
        return self::where('created_at', '<', $cutoffDate)
                  ->where('is_resolved', true)
                  ->delete();
    }
    
    /**
     * 检查是否存在重复警报
     * @param string $alertType 警报类型
     * @param int $userId 用户ID
     * @param string $ipAddress IP地址
     * @param int $timeWindow 时间窗口（分钟）
     * @return bool
     */
    public static function hasDuplicateAlert($alertType, $userId, $ipAddress, $timeWindow = 30)
    {
        $startTime = date('Y-m-d H:i:s', time() - $timeWindow * 60);
        
        $count = self::where('alert_type', $alertType)
                    ->where('user_id', $userId)
                    ->where('ip_address', $ipAddress)
                    ->where('created_at', '>=', $startTime)
                    ->where('is_resolved', false)
                    ->count();
        
        return $count > 0;
    }
}