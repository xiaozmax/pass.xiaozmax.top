<?php
namespace app\common\model;

/**
 * 分组权限模型
 * 需求: 4.1 - 分组权限设置和授权功能
 */
class GroupPermission extends BaseModel
{
    // 数据表名
    protected $name = 'group_permissions';
    
    // 主键
    protected $pk = 'id';
    
    // 字段类型转换
    protected $type = [
        'id' => 'integer',
        'group_id' => 'integer',
        'user_id' => 'integer',
        'granted_by' => 'integer',
        'granted_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
    
    // 数据表字段信息
    protected $schema = [
        'id' => 'int',
        'group_id' => 'int',
        'user_id' => 'int',
        'permission_level' => 'enum',
        'granted_by' => 'int',
        'granted_at' => 'timestamp',
        'updated_at' => 'timestamp',
    ];
    
    // 自定义时间字段
    protected $createTime = 'granted_at';
    
    // 只读字段
    protected $readonly = [
        'id',
        'granted_at'
    ];
    
    // 字段验证规则
    protected $rule = [
        'group_id' => 'require|integer|gt:0',
        'user_id' => 'require|integer|gt:0',
        'permission_level' => 'require|in:login_view,verify_view,realname_view',
        'granted_by' => 'require|integer|gt:0',
    ];
    
    // 验证提示信息
    protected $message = [
        'group_id.require' => '分组ID不能为空',
        'group_id.integer' => '分组ID必须为整数',
        'group_id.gt' => '分组ID必须大于0',
        'user_id.require' => '用户ID不能为空',
        'user_id.integer' => '用户ID必须为整数',
        'user_id.gt' => '用户ID必须大于0',
        'permission_level.require' => '权限级别不能为空',
        'permission_level.in' => '权限级别必须为login_view、verify_view或realname_view',
        'granted_by.require' => '授权者ID不能为空',
        'granted_by.integer' => '授权者ID必须为整数',
        'granted_by.gt' => '授权者ID必须大于0',
    ];
    
    // 权限级别常量
    const PERMISSION_LOGIN_VIEW = 'login_view';
    const PERMISSION_VERIFY_VIEW = 'verify_view';
    const PERMISSION_REALNAME_VIEW = 'realname_view';
    
    /**
     * 关联分组
     * 一个权限记录属于一个分组
     */
    public function group()
    {
        return $this->belongsTo('Group', 'group_id', 'id');
    }
    
    /**
     * 关联被授权用户
     * 一个权限记录属于一个用户
     */
    public function user()
    {
        return $this->belongsTo('User', 'user_id', 'id');
    }
    
    /**
     * 关联授权者
     * 一个权限记录由一个用户授权
     */
    public function grantedByUser()
    {
        return $this->belongsTo('User', 'granted_by', 'id');
    }
    
    /**
     * 获取器 - 权限级别中文名称
     */
    public function getPermissionLevelTextAttr($value, $data)
    {
        $levels = [
            self::PERMISSION_LOGIN_VIEW => '登录查看',
            self::PERMISSION_VERIFY_VIEW => '验证查看',
            self::PERMISSION_REALNAME_VIEW => '实名查看',
        ];
        
        return $levels[$data['permission_level']] ?? '未知';
    }
    
    /**
     * 获取器 - 权限级别描述
     */
    public function getPermissionDescriptionAttr($value, $data)
    {
        $descriptions = [
            self::PERMISSION_LOGIN_VIEW => '用户登录后即可查看分组内容',
            self::PERMISSION_VERIFY_VIEW => '需要额外身份验证才能查看分组内容',
            self::PERMISSION_REALNAME_VIEW => '需要实名认证才能查看分组内容',
        ];
        
        return $descriptions[$data['permission_level']] ?? '未知权限级别';
    }
    
    /**
     * 获取器 - 权限级别数值（用于排序）
     */
    public function getPermissionLevelValueAttr($value, $data)
    {
        $values = [
            self::PERMISSION_LOGIN_VIEW => 1,
            self::PERMISSION_VERIFY_VIEW => 2,
            self::PERMISSION_REALNAME_VIEW => 3,
        ];
        
        return $values[$data['permission_level']] ?? 0;
    }
    
    /**
     * 检查权限是否有效
     * @param User $user 用户对象
     * @return bool
     */
    public function isValidForUser($user)
    {
        switch ($this->permission_level) {
            case self::PERMISSION_LOGIN_VIEW:
                // 登录查看权限，只要用户已登录即可
                return true;
                
            case self::PERMISSION_VERIFY_VIEW:
                // 验证查看权限，需要额外验证（这里可以扩展具体逻辑）
                return true;
                
            case self::PERMISSION_REALNAME_VIEW:
                // 实名查看权限，需要实名认证
                return $user->isRealNameVerified();
                
            default:
                return false;
        }
    }
    
    /**
     * 获取用户在指定分组的权限
     * @param int $groupId 分组ID
     * @param int $userId 用户ID
     * @return GroupPermission|null
     */
    public static function getUserGroupPermission($groupId, $userId)
    {
        return self::where('group_id', $groupId)
                  ->where('user_id', $userId)
                  ->find();
    }
    
    /**
     * 检查用户是否有分组权限
     * @param int $groupId 分组ID
     * @param int $userId 用户ID
     * @param string $requiredLevel 所需权限级别（可选）
     * @return bool
     */
    public static function hasGroupPermission($groupId, $userId, $requiredLevel = null)
    {
        $permission = self::getUserGroupPermission($groupId, $userId);
        
        if (!$permission) {
            return false;
        }
        
        // 如果没有指定所需权限级别，只要有权限就返回true
        if ($requiredLevel === null) {
            return true;
        }
        
        // 检查权限级别是否满足要求
        $levelValues = [
            self::PERMISSION_LOGIN_VIEW => 1,
            self::PERMISSION_VERIFY_VIEW => 2,
            self::PERMISSION_REALNAME_VIEW => 3,
        ];
        
        $userLevel = $levelValues[$permission->permission_level] ?? 0;
        $requiredLevelValue = $levelValues[$requiredLevel] ?? 0;
        
        return $userLevel >= $requiredLevelValue;
    }
    
    /**
     * 获取分组的所有权限记录
     * @param int $groupId 分组ID
     * @param bool $withUser 是否包含用户信息
     * @return array
     */
    public static function getGroupPermissions($groupId, $withUser = true)
    {
        $query = self::where('group_id', $groupId);
        
        if ($withUser) {
            $query->with(['user', 'grantedByUser']);
        }
        
        return $query->order('granted_at', 'desc')->select();
    }
    
    /**
     * 获取用户的所有权限记录
     * @param int $userId 用户ID
     * @param bool $withGroup 是否包含分组信息
     * @return array
     */
    public static function getUserPermissions($userId, $withGroup = true)
    {
        $query = self::where('user_id', $userId);
        
        if ($withGroup) {
            $query->with(['group', 'grantedByUser']);
        }
        
        return $query->order('granted_at', 'desc')->select();
    }
    
    /**
     * 批量授权用户
     * @param int $groupId 分组ID
     * @param array $userIds 用户ID数组
     * @param string $permissionLevel 权限级别
     * @param int $grantedBy 授权者ID
     * @return bool
     */
    public static function batchGrantPermissions($groupId, $userIds, $permissionLevel, $grantedBy)
    {
        if (empty($userIds) || !is_array($userIds)) {
            return false;
        }
        
        $validLevels = [
            self::PERMISSION_LOGIN_VIEW,
            self::PERMISSION_VERIFY_VIEW,
            self::PERMISSION_REALNAME_VIEW
        ];
        
        if (!in_array($permissionLevel, $validLevels)) {
            return false;
        }
        
        try {
            // 开始事务
            \think\Db::startTrans();
            
            $successCount = 0;
            foreach ($userIds as $userId) {
                // 检查是否已存在权限记录
                $existingPermission = self::where('group_id', $groupId)
                                         ->where('user_id', $userId)
                                         ->find();
                
                if ($existingPermission) {
                    // 更新现有权限
                    $existingPermission->permission_level = $permissionLevel;
                    $existingPermission->granted_by = $grantedBy;
                    $existingPermission->updated_at = date('Y-m-d H:i:s');
                    if ($existingPermission->save()) {
                        $successCount++;
                    }
                } else {
                    // 创建新权限记录
                    $permission = new self();
                    $permission->group_id = $groupId;
                    $permission->user_id = $userId;
                    $permission->permission_level = $permissionLevel;
                    $permission->granted_by = $grantedBy;
                    $permission->granted_at = date('Y-m-d H:i:s');
                    $permission->updated_at = date('Y-m-d H:i:s');
                    if ($permission->save()) {
                        $successCount++;
                    }
                }
            }
            
            \think\Db::commit();
            return $successCount > 0;
            
        } catch (\Exception $e) {
            \think\Db::rollback();
            return false;
        }
    }
    
    /**
     * 撤销用户权限
     * @param int $groupId 分组ID
     * @param int $userId 用户ID
     * @return bool
     */
    public static function revokePermission($groupId, $userId)
    {
        return self::where('group_id', $groupId)
                  ->where('user_id', $userId)
                  ->delete();
    }
    
    /**
     * 获取权限级别选项
     * @return array
     */
    public static function getPermissionLevelOptions()
    {
        return [
            self::PERMISSION_LOGIN_VIEW => [
                'value' => self::PERMISSION_LOGIN_VIEW,
                'text' => '登录查看',
                'description' => '用户登录后即可查看分组内容',
                'level' => 1
            ],
            self::PERMISSION_VERIFY_VIEW => [
                'value' => self::PERMISSION_VERIFY_VIEW,
                'text' => '验证查看',
                'description' => '需要额外身份验证才能查看分组内容',
                'level' => 2
            ],
            self::PERMISSION_REALNAME_VIEW => [
                'value' => self::PERMISSION_REALNAME_VIEW,
                'text' => '实名查看',
                'description' => '需要实名认证才能查看分组内容',
                'level' => 3
            ],
        ];
    }
}