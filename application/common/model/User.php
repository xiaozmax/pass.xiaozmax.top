<?php
namespace app\common\model;

/**
 * 用户模型
 * 需求: 1.1 - 用户注册和登录功能
 */
class User extends BaseModel
{
    // 数据表名（不需要加前缀，ThinkPHP会自动添加）
    protected $name = 'users';
    
    // 启用自动时间戳
    protected $autoWriteTimestamp = true;

    // 暂时禁用自动验证
    protected $validateFailException = false;
    
    // 开启自动验证
    protected $autoValidate = true;
    
    // 主键
    protected $pk = 'id';
    
    // 字段类型转换
    protected $type = [
        'id' => 'integer',
        'is_real_name_verified' => 'boolean',
        'is_face_verified' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
    
    // 数据表字段信息
    protected $schema = [
        'id' => 'int',
        'username' => 'varchar',
        'email' => 'varchar', 
        'password_hash' => 'varchar',
        'real_name' => 'varchar',
        'id_card_number' => 'varchar',
        'avatar_image_path' => 'varchar',
        'is_real_name_verified' => 'tinyint',
        'is_face_verified' => 'tinyint',
        'tencent_verify_token' => 'varchar',
        'created_at' => 'timestamp',
        'updated_at' => 'timestamp',
    ];
    
    // 隐藏字段
    protected $hidden = [
        'password_hash',
        'tencent_verify_token'
    ];
    
    // 只读字段
    protected $readonly = [
        'id',
        'created_at'
    ];
    
    // 字段验证规则
    protected $rule = [
        'username' => 'require|length:3,50|alphaNum|unique:users',
        'email' => 'require|email|unique:users',
        'password_hash' => 'require',
        'real_name' => 'length:2,50|chs',
        'id_card_number' => 'length:15,18|alphaNum',
        'avatar_image_path' => 'length:0,255',
        'is_real_name_verified' => 'boolean',
        'is_face_verified' => 'boolean',
    ];
    
    // 验证提示信息
    protected $message = [
        'username.require' => '用户名不能为空',
        'username.length' => '用户名长度必须在3-50个字符之间',
        'username.alphaNum' => '用户名只能包含字母和数字',
        'username.unique' => '用户名已存在',
        'email.require' => '邮箱不能为空',
        'email.email' => '邮箱格式不正确',
        'email.unique' => '邮箱已存在',
        'password_hash.require' => '密码不能为空',
        'real_name.length' => '真实姓名长度必须在2-50个字符之间',
        'real_name.chs' => '真实姓名只能包含中文字符',
        'id_card_number.length' => '身份证号码长度不正确',
        'id_card_number.alphaNum' => '身份证号码格式不正确',
    ];
    
    /**
     * 关联密码条目
     * 一个用户可以有多个密码条目
     */
    public function entries()
    {
        return $this->hasMany('Entry', 'user_id', 'id');
    }
    
    /**
     * 关联拥有的分组
     * 一个用户可以创建多个分组
     */
    public function ownedGroups()
    {
        return $this->hasMany('Group', 'owner_id', 'id');
    }
    
    /**
     * 关联被授权的分组权限
     * 一个用户可以被授权访问多个分组
     */
    public function groupPermissions()
    {
        return $this->hasMany('GroupPermission', 'user_id', 'id');
    }
    
    /**
     * 关联操作日志
     * 一个用户可以有多条操作日志
     */
    public function operationLogs()
    {
        return $this->hasMany('OperationLog', 'user_id', 'id');
    }
    
    /**
     * 获取器 - 头像URL
     */
    public function getAvatarUrlAttr($value, $data)
    {
        if (!empty($data['avatar_image_path'])) {
            return '/uploads/avatars/' . $data['avatar_image_path'];
        }
        return '/static/images/default-avatar.png';
    }
    
    /**
     * 获取器 - 认证状态
     */
    public function getAuthStatusAttr($value, $data)
    {
        if ($data['is_real_name_verified'] && $data['is_face_verified']) {
            return 'fully_verified';
        } elseif ($data['is_real_name_verified']) {
            return 'real_name_verified';
        } else {
            return 'unverified';
        }
    }
    
    /**
     * 修改器 - 密码哈希
     */
    public function setPasswordHashAttr($value)
    {
        if (!empty($value)) {
            return password_hash($value, PASSWORD_DEFAULT);
        }
        return $value;
    }
    
    /**
     * 验证密码
     * @param string $password 明文密码
     * @return bool
     */
    public function verifyPassword($password)
    {
        return password_verify($password, $this->password_hash);
    }
    
    /**
     * 检查是否已实名认证
     * @return bool
     */
    public function isRealNameVerified()
    {
        return (bool)$this->is_real_name_verified;
    }
    
    /**
     * 检查是否已人脸认证
     * @return bool
     */
    public function isFaceVerified()
    {
        return (bool)$this->is_face_verified;
    }
    
    /**
     * 获取用户可访问的分组
     * @return array
     */
    public function getAccessibleGroups()
    {
        // 获取自己创建的分组
        $ownedGroups = $this->ownedGroups()->select();
        
        // 获取被授权的分组
        $permissionGroups = $this->groupPermissions()
            ->with('group')
            ->select();
        
        $accessibleGroups = [];
        
        // 添加自己创建的分组
        foreach ($ownedGroups as $group) {
            $accessibleGroups[] = [
                'group' => $group,
                'permission' => 'owner',
                'can_manage' => true
            ];
        }
        
        // 添加被授权的分组
        foreach ($permissionGroups as $permission) {
            if ($permission->group) {
                $accessibleGroups[] = [
                    'group' => $permission->group,
                    'permission' => $permission->permission_level,
                    'can_manage' => false
                ];
            }
        }
        
        return $accessibleGroups;
    }
}