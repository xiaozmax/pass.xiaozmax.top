<?php
namespace app\common\model;

/**
 * 操作日志模型
 * 需求: 6.3 - 系统操作日志记录功能
 */
class OperationLog extends BaseModel
{
    // 数据表名
    protected $name = 'operation_logs';
    
    // 主键
    protected $pk = 'id';
    
    // 字段类型转换
    protected $type = [
        'id' => 'integer',
        'user_id' => 'integer',
        'resource_id' => 'integer',
        'details' => 'json',
        'created_at' => 'datetime',
    ];
    
    // 数据表字段信息
    protected $schema = [
        'id' => 'int',
        'user_id' => 'int',
        'action' => 'varchar',
        'resource_type' => 'varchar',
        'resource_id' => 'int',
        'ip_address' => 'varchar',
        'user_agent' => 'text',
        'details' => 'json',
        'created_at' => 'timestamp',
    ];
    
    // 只有创建时间，没有更新时间
    protected $updateTime = false;
    
    // 只读字段
    protected $readonly = [
        'id',
        'user_id',
        'action',
        'resource_type',
        'resource_id',
        'ip_address',
        'user_agent',
        'details',
        'created_at'
    ];
    
    // 字段验证规则
    protected $rule = [
        'user_id' => 'require|integer|gt:0',
        'action' => 'require|length:1,50',
        'resource_type' => 'require|length:1,50',
        'resource_id' => 'integer|egt:0',
        'ip_address' => 'require|ip',
    ];
    
    // 验证提示信息
    protected $message = [
        'user_id.require' => '用户ID不能为空',
        'user_id.integer' => '用户ID必须为整数',
        'user_id.gt' => '用户ID必须大于0',
        'action.require' => '操作类型不能为空',
        'action.length' => '操作类型长度必须在1-50个字符之间',
        'resource_type.require' => '资源类型不能为空',
        'resource_type.length' => '资源类型长度必须在1-50个字符之间',
        'resource_id.integer' => '资源ID必须为整数',
        'resource_id.egt' => '资源ID必须大于等于0',
        'ip_address.require' => 'IP地址不能为空',
        'ip_address.ip' => 'IP地址格式不正确',
    ];
    
    // 操作类型常量
    const ACTION_LOGIN = 'login';
    const ACTION_LOGOUT = 'logout';
    const ACTION_REGISTER = 'register';
    const ACTION_CREATE = 'create';
    const ACTION_UPDATE = 'update';
    const ACTION_DELETE = 'delete';
    const ACTION_VIEW = 'view';
    const ACTION_GRANT_PERMISSION = 'grant_permission';
    const ACTION_REVOKE_PERMISSION = 'revoke_permission';
    const ACTION_ENCRYPT_PASSWORD = 'encrypt_password';
    const ACTION_DECRYPT_PASSWORD = 'decrypt_password';
    const ACTION_REAL_NAME_AUTH = 'real_name_auth';
    const ACTION_FACE_AUTH = 'face_auth';
    
    // 资源类型常量
    const RESOURCE_USER = 'user';
    const RESOURCE_ENTRY = 'entry';
    const RESOURCE_GROUP = 'group';
    const RESOURCE_PERMISSION = 'permission';
    const RESOURCE_SYSTEM = 'system';
    
    /**
     * 关联用户
     * 一个日志记录属于一个用户
     */
    public function user()
    {
        return $this->belongsTo('User', 'user_id', 'id');
    }
    
    /**
     * 获取器 - 操作类型中文名称
     */
    public function getActionTextAttr($value, $data)
    {
        $actions = [
            self::ACTION_LOGIN => '登录',
            self::ACTION_LOGOUT => '登出',
            self::ACTION_REGISTER => '注册',
            self::ACTION_CREATE => '创建',
            self::ACTION_UPDATE => '更新',
            self::ACTION_DELETE => '删除',
            self::ACTION_VIEW => '查看',
            self::ACTION_GRANT_PERMISSION => '授予权限',
            self::ACTION_REVOKE_PERMISSION => '撤销权限',
            self::ACTION_ENCRYPT_PASSWORD => '加密密码',
            self::ACTION_DECRYPT_PASSWORD => '解密密码',
            self::ACTION_REAL_NAME_AUTH => '实名认证',
            self::ACTION_FACE_AUTH => '人脸认证',
        ];
        
        return $actions[$data['action']] ?? $data['action'];
    }
    
    /**
     * 获取器 - 资源类型中文名称
     */
    public function getResourceTypeTextAttr($value, $data)
    {
        $types = [
            self::RESOURCE_USER => '用户',
            self::RESOURCE_ENTRY => '密码条目',
            self::RESOURCE_GROUP => '分组',
            self::RESOURCE_PERMISSION => '权限',
            self::RESOURCE_SYSTEM => '系统',
        ];
        
        return $types[$data['resource_type']] ?? $data['resource_type'];
    }
    
    /**
     * 获取器 - 操作描述
     */
    public function getDescriptionAttr($value, $data)
    {
        $actionText = $this->getActionTextAttr('', $data);
        $resourceText = $this->getResourceTypeTextAttr('', $data);
        
        $description = "{$actionText}{$resourceText}";
        
        if (!empty($data['resource_id'])) {
            $description .= " (ID: {$data['resource_id']})";
        }
        
        return $description;
    }
    
    /**
     * 获取器 - 风险级别
     */
    public function getRiskLevelAttr($value, $data)
    {
        $highRiskActions = [
            self::ACTION_DELETE,
            self::ACTION_GRANT_PERMISSION,
            self::ACTION_REVOKE_PERMISSION,
            self::ACTION_DECRYPT_PASSWORD,
        ];
        
        $mediumRiskActions = [
            self::ACTION_CREATE,
            self::ACTION_UPDATE,
            self::ACTION_REAL_NAME_AUTH,
            self::ACTION_FACE_AUTH,
        ];
        
        if (in_array($data['action'], $highRiskActions)) {
            return 'high';
        } elseif (in_array($data['action'], $mediumRiskActions)) {
            return 'medium';
        } else {
            return 'low';
        }
    }
    
    /**
     * 获取器 - 风险级别文本
     */
    public function getRiskLevelTextAttr($value, $data)
    {
        $riskLevel = $this->getRiskLevelAttr('', $data);
        
        $levels = [
            'high' => '高风险',
            'medium' => '中风险',
            'low' => '低风险',
        ];
        
        return $levels[$riskLevel] ?? '未知';
    }
    
    /**
     * 记录操作日志
     * @param int $userId 用户ID
     * @param string $action 操作类型
     * @param string $resourceType 资源类型
     * @param int $resourceId 资源ID（可选）
     * @param array $details 详细信息（可选）
     * @param string $ipAddress IP地址（可选）
     * @param string $userAgent 用户代理（可选）
     * @return bool
     */
    public static function record($userId, $action, $resourceType, $resourceId = null, $details = [], $ipAddress = null, $userAgent = null)
    {
        // 获取IP地址
        if ($ipAddress === null) {
            $ipAddress = request()->ip();
        }
        
        // 获取用户代理
        if ($userAgent === null) {
            $userAgent = request()->header('User-Agent', '');
        }
        
        $log = new self();
        $log->user_id = $userId;
        $log->action = $action;
        $log->resource_type = $resourceType;
        $log->resource_id = $resourceId;
        $log->ip_address = $ipAddress;
        $log->user_agent = $userAgent;
        $log->details = $details;
        
        return $log->save();
    }
    
    /**
     * 获取用户操作日志
     * @param int $userId 用户ID
     * @param int $limit 限制数量
     * @param string $action 操作类型（可选）
     * @param string $resourceType 资源类型（可选）
     * @return array
     */
    public static function getUserLogs($userId, $limit = 50, $action = null, $resourceType = null)
    {
        $query = self::where('user_id', $userId);
        
        if ($action) {
            $query->where('action', $action);
        }
        
        if ($resourceType) {
            $query->where('resource_type', $resourceType);
        }
        
        return $query->order('created_at', 'desc')
                    ->limit($limit)
                    ->select();
    }
    
    /**
     * 获取系统操作日志
     * @param int $limit 限制数量
     * @param array $filters 过滤条件
     * @return array
     */
    public static function getSystemLogs($limit = 100, $filters = [])
    {
        $query = self::with('user');
        
        // 应用过滤条件
        if (!empty($filters['action'])) {
            $query->where('action', $filters['action']);
        }
        
        if (!empty($filters['resource_type'])) {
            $query->where('resource_type', $filters['resource_type']);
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
        
        return $query->order('created_at', 'desc')
                    ->limit($limit)
                    ->select();
    }
    
    /**
     * 检测异常操作
     * @param int $userId 用户ID
     * @param int $timeWindow 时间窗口（分钟）
     * @param int $threshold 阈值
     * @return bool
     */
    public static function detectAbnormalActivity($userId, $timeWindow = 10, $threshold = 20)
    {
        $startTime = date('Y-m-d H:i:s', time() - $timeWindow * 60);
        
        $count = self::where('user_id', $userId)
                    ->where('created_at', '>=', $startTime)
                    ->count();
        
        return $count >= $threshold;
    }
    
    /**
     * 获取操作统计
     * @param array $filters 过滤条件
     * @return array
     */
    public static function getStatistics($filters = [])
    {
        $query = self::field('action, resource_type, COUNT(*) as count');
        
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
        
        $actionStats = $query->group('action')->select();
        $resourceStats = $query->group('resource_type')->select();
        
        return [
            'action_stats' => $actionStats,
            'resource_stats' => $resourceStats,
            'total_logs' => self::count()
        ];
    }
    
    /**
     * 清理过期日志
     * @param int $days 保留天数
     * @return int 删除的记录数
     */
    public static function cleanupOldLogs($days = 90)
    {
        $cutoffDate = date('Y-m-d H:i:s', time() - $days * 24 * 3600);
        
        return self::where('created_at', '<', $cutoffDate)->delete();
    }
}