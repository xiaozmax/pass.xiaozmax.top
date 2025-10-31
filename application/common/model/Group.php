<?php
namespace app\common\model;

/**
 * 分组模型
 * 需求: 3.1 - 分组创建和管理功能
 */
class Group extends BaseModel
{
    // 数据表名
    protected $name = 'groups';
    
    // 主键
    protected $pk = 'id';
    
    // 字段类型转换
    protected $type = [
        'id' => 'integer',
        'owner_id' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
    
    // 数据表字段信息
    protected $schema = [
        'id' => 'int',
        'owner_id' => 'int',
        'name' => 'varchar',
        'description' => 'text',
        'permission_level' => 'enum',
        'created_at' => 'timestamp',
        'updated_at' => 'timestamp',
    ];
    
    // 只读字段
    protected $readonly = [
        'id',
        'created_at'
    ];
    
    // 字段验证规则
    protected $rule = [
        'owner_id' => 'require|integer|gt:0',
        'name' => 'require|length:1,100',
        'description' => 'length:0,500',
        'permission_level' => 'in:login_view,verify_view,realname_view',
    ];
    
    // 验证提示信息
    protected $message = [
        'owner_id.require' => '分组所有者不能为空',
        'owner_id.integer' => '分组所有者ID必须为整数',
        'owner_id.gt' => '分组所有者ID必须大于0',
        'name.require' => '分组名称不能为空',
        'name.length' => '分组名称长度必须在1-100个字符之间',
        'description.length' => '分组描述长度不能超过500个字符',
        'permission_level.in' => '权限级别必须为login_view、verify_view或realname_view',
    ];
    
    // 权限级别常量
    const PERMISSION_LOGIN_VIEW = 'login_view';
    const PERMISSION_VERIFY_VIEW = 'verify_view';
    const PERMISSION_REALNAME_VIEW = 'realname_view';
    
    /**
     * 关联分组所有者
     * 一个分组属于一个用户
     */
    public function owner()
    {
        return $this->belongsTo('User', 'owner_id', 'id');
    }
    
    /**
     * 关联密码条目
     * 一个分组可以包含多个密码条目
     */
    public function entries()
    {
        return $this->hasMany('Entry', 'group_id', 'id');
    }
    
    /**
     * 关联分组权限
     * 一个分组可以有多个权限记录
     */
    public function permissions()
    {
        return $this->hasMany('GroupPermission', 'group_id', 'id');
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
     * 获取器 - 条目数量
     */
    public function getEntryCountAttr($value, $data)
    {
        return $this->entries()->count();
    }
    
    /**
     * 获取器 - 授权用户数量
     */
    public function getAuthorizedUserCountAttr($value, $data)
    {
        return $this->permissions()->count();
    }
    
    /**
     * 检查用户是否为分组所有者
     * @param int $userId 用户ID
     * @return bool
     */
    public function isOwner($userId)
    {
        return $this->owner_id == $userId;
    }
    
    /**
     * 检查用户是否有访问权限
     * @param int $userId 用户ID
     * @param User $user 用户对象（可选，用于权限级别验证）
     * @return bool|string 返回权限级别或false
     */
    public function checkUserAccess($userId, $user = null)
    {
        // 如果是所有者，直接返回最高权限
        if ($this->isOwner($userId)) {
            return 'owner';
        }
        
        // 查找用户权限记录
        $permission = $this->permissions()
            ->where('user_id', $userId)
            ->find();
        
        if (!$permission) {
            return false;
        }
        
        // 如果没有提供用户对象，只返回权限级别
        if (!$user) {
            return $permission->permission_level;
        }
        
        // 根据权限级别检查用户认证状态
        switch ($permission->permission_level) {
            case self::PERMISSION_LOGIN_VIEW:
                return $permission->permission_level;
                
            case self::PERMISSION_VERIFY_VIEW:
                // 需要额外验证（这里可以扩展具体的验证逻辑）
                return $permission->permission_level;
                
            case self::PERMISSION_REALNAME_VIEW:
                // 需要实名认证
                if ($user->isRealNameVerified()) {
                    return $permission->permission_level;
                }
                return false;
                
            default:
                return false;
        }
    }
    
    /**
     * 授权用户访问分组
     * @param int $userId 被授权用户ID
     * @param string $permissionLevel 权限级别
     * @param int $grantedBy 授权者ID
     * @return bool
     */
    public function grantUserAccess($userId, $permissionLevel, $grantedBy)
    {
        // 检查权限级别是否有效
        $validLevels = [
            self::PERMISSION_LOGIN_VIEW,
            self::PERMISSION_VERIFY_VIEW,
            self::PERMISSION_REALNAME_VIEW
        ];
        
        if (!in_array($permissionLevel, $validLevels)) {
            return false;
        }
        
        // 检查是否已存在权限记录
        $existingPermission = $this->permissions()
            ->where('user_id', $userId)
            ->find();
        
        if ($existingPermission) {
            // 更新现有权限
            $existingPermission->permission_level = $permissionLevel;
            $existingPermission->granted_by = $grantedBy;
            return $existingPermission->save();
        } else {
            // 创建新权限记录
            $permission = new GroupPermission();
            $permission->group_id = $this->id;
            $permission->user_id = $userId;
            $permission->permission_level = $permissionLevel;
            $permission->granted_by = $grantedBy;
            return $permission->save();
        }
    }
    
    /**
     * 撤销用户访问权限
     * @param int $userId 用户ID
     * @return bool
     */
    public function revokeUserAccess($userId)
    {
        return $this->permissions()
            ->where('user_id', $userId)
            ->delete();
    }
    
    /**
     * 获取分组的所有授权用户
     * @return array
     */
    public function getAuthorizedUsers()
    {
        $permissions = $this->permissions()
            ->with('user')
            ->select();
        
        // 如果返回的是集合对象，转换为数组
        if (is_object($permissions) && method_exists($permissions, 'toArray')) {
            return $permissions->toArray();
        }
        
        // 如果已经是数组，直接返回
        return is_array($permissions) ? $permissions : [];
    }
    
    /**
     * 重写删除方法，确保清理关联数据
     * @param bool $force 是否强制删除
     * @return bool
     */
    public function delete($force = false)
    {
        // 删除所有相关的权限记录
        $this->permissions()->delete();
        
        // 调用父类删除方法
        return parent::delete($force);
    }
    
    /**
     * 获取权限级别选项
     * @return array
     */
    public static function getPermissionLevelOptions()
    {
        return [
            self::PERMISSION_LOGIN_VIEW => '登录查看 - 用户登录后即可查看',
            self::PERMISSION_VERIFY_VIEW => '验证查看 - 需要额外身份验证',
            self::PERMISSION_REALNAME_VIEW => '实名查看 - 需要实名认证',
        ];
    }
}