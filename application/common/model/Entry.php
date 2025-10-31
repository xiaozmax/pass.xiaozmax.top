<?php
namespace app\common\model;

/**
 * 密码条目模型
 * 需求: 2.1 - 密码条目创建和管理功能
 */
class Entry extends BaseModel
{
    // 数据表名
    protected $name = 'entries';
    
    // 主键
    protected $pk = 'id';
    
    // 字段类型转换
    protected $type = [
        'id' => 'integer',
        'user_id' => 'integer',
        'group_id' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
    
    // 数据表字段信息
    protected $schema = [
        'id' => 'int',
        'user_id' => 'int',
        'group_id' => 'int',
        'site_name' => 'varchar',
        'site_url' => 'varchar',
        'username' => 'varchar',
        'password_encrypted' => 'text',
        'notes' => 'text',
        'created_at' => 'timestamp',
        'updated_at' => 'timestamp',
    ];
    
    // 隐藏字段
    protected $hidden = [
        'password_encrypted'
    ];
    
    // 只读字段
    protected $readonly = [
        'id',
        'created_at'
    ];
    
    // 字段验证规则
    protected $rule = [
        'user_id' => 'require|integer|gt:0',
        'group_id' => 'integer|egt:0',
        'site_name' => 'require|length:1,100',
        'site_url' => 'url|length:0,255',
        'username' => 'require|length:1,100',
        'password_encrypted' => 'require',
        'notes' => 'length:0,1000',
    ];
    
    // 验证提示信息
    protected $message = [
        'user_id.require' => '用户ID不能为空',
        'user_id.integer' => '用户ID必须为整数',
        'user_id.gt' => '用户ID必须大于0',
        'group_id.integer' => '分组ID必须为整数',
        'group_id.egt' => '分组ID必须大于等于0',
        'site_name.require' => '网站名称不能为空',
        'site_name.length' => '网站名称长度必须在1-100个字符之间',
        'site_url.url' => '网站URL格式不正确',
        'site_url.length' => '网站URL长度不能超过255个字符',
        'username.require' => '用户名不能为空',
        'username.length' => '用户名长度必须在1-100个字符之间',
        'password_encrypted.require' => '密码不能为空',
        'notes.length' => '备注长度不能超过1000个字符',
    ];
    
    /**
     * 关联用户
     * 一个密码条目属于一个用户
     */
    public function user()
    {
        return $this->belongsTo('User', 'user_id', 'id');
    }
    
    /**
     * 关联分组
     * 一个密码条目可以属于一个分组
     */
    public function group()
    {
        return $this->belongsTo('Group', 'group_id', 'id');
    }
    
    /**
     * 获取器 - 网站图标URL
     */
    public function getSiteIconAttr($value, $data)
    {
        if (!empty($data['site_url'])) {
            $domain = parse_url($data['site_url'], PHP_URL_HOST);
            if ($domain) {
                return "https://www.google.com/s2/favicons?domain={$domain}";
            }
        }
        return '/static/images/default-site-icon.png';
    }
    
    /**
     * 获取器 - 格式化网站URL
     */
    public function getSiteUrlFormattedAttr($value, $data)
    {
        $url = $data['site_url'] ?? '';
        if (empty($url)) {
            return '';
        }
        
        // 如果URL不包含协议，添加https://
        if (!preg_match('/^https?:\/\//', $url)) {
            $url = 'https://' . $url;
        }
        
        return $url;
    }
    
    /**
     * 获取器 - 密码强度
     */
    public function getPasswordStrengthAttr($value, $data)
    {
        // 这里返回一个占位符，实际的密码强度需要在解密后计算
        return 'encrypted';
    }
    
    /**
     * 修改器 - 网站URL格式化
     */
    public function setSiteUrlAttr($value)
    {
        if (empty($value)) {
            return '';
        }
        
        // 移除前后空格
        $value = trim($value);
        
        // 如果不包含协议，不自动添加（让用户明确指定）
        return $value;
    }
    
    /**
     * 设置加密密码
     * @param string $password 明文密码
     * @param string $encryptionKey 加密密钥
     * @return bool
     */
    public function setEncryptedPassword($password, $encryptionKey)
    {
        try {
            // 使用AES-256-CBC加密
            $iv = openssl_random_pseudo_bytes(16);
            $encrypted = openssl_encrypt($password, 'AES-256-CBC', $encryptionKey, 0, $iv);
            
            if ($encrypted === false) {
                return false;
            }
            
            // 将IV和加密数据组合存储
            $this->password_encrypted = base64_encode($iv . $encrypted);
            return true;
            
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * 获取解密密码
     * @param string $encryptionKey 加密密钥
     * @return string|false
     */
    public function getDecryptedPassword($encryptionKey)
    {
        try {
            $data = base64_decode($this->password_encrypted);
            if ($data === false || strlen($data) < 16) {
                return false;
            }
            
            // 分离IV和加密数据
            $iv = substr($data, 0, 16);
            $encrypted = substr($data, 16);
            
            $decrypted = openssl_decrypt($encrypted, 'AES-256-CBC', $encryptionKey, 0, $iv);
            
            return $decrypted !== false ? $decrypted : false;
            
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * 检查用户是否有访问权限
     * @param int $userId 用户ID
     * @param User $user 用户对象（可选）
     * @return bool
     */
    public function checkUserAccess($userId, $user = null)
    {
        // 如果是条目所有者，直接允许访问
        if ($this->user_id == $userId) {
            return true;
        }
        
        // 如果条目属于某个分组，检查分组权限
        if ($this->group_id && $this->group) {
            $access = $this->group->checkUserAccess($userId, $user);
            return $access !== false;
        }
        
        // 不属于分组且不是所有者，拒绝访问
        return false;
    }
    
    /**
     * 搜索密码条目
     * @param string $keyword 搜索关键词
     * @param int $userId 用户ID
     * @param int $groupId 分组ID（可选）
     * @return \think\db\Query
     */
    public static function search($keyword, $userId, $groupId = null)
    {
        $query = self::where('user_id', $userId);
        
        if ($groupId !== null) {
            $query->where('group_id', $groupId);
        }
        
        if (!empty($keyword)) {
            $query->where(function($query) use ($keyword) {
                $query->whereLike('site_name', "%{$keyword}%")
                      ->whereOr('site_url', 'like', "%{$keyword}%")
                      ->whereOr('username', 'like', "%{$keyword}%")
                      ->whereOr('notes', 'like', "%{$keyword}%");
            });
        }
        
        return $query->order('updated_at', 'desc');
    }
    
    /**
     * 获取用户的条目统计
     * @param int $userId 用户ID
     * @return array
     */
    public static function getUserStats($userId)
    {
        $total = self::where('user_id', $userId)->count();
        $grouped = self::where('user_id', $userId)
                      ->where('group_id', '>', 0)
                      ->count();
        $ungrouped = $total - $grouped;
        
        return [
            'total' => $total,
            'grouped' => $grouped,
            'ungrouped' => $ungrouped
        ];
    }
    
    /**
     * 批量移动条目到分组
     * @param array $entryIds 条目ID数组
     * @param int $groupId 目标分组ID
     * @param int $userId 用户ID
     * @return bool
     */
    public static function batchMoveToGroup($entryIds, $groupId, $userId)
    {
        if (empty($entryIds) || !is_array($entryIds)) {
            return false;
        }
        
        return self::where('id', 'in', $entryIds)
                  ->where('user_id', $userId)
                  ->update(['group_id' => $groupId]);
    }
    
    /**
     * 复制条目
     * @param int $userId 新的用户ID
     * @param int $groupId 新的分组ID（可选）
     * @return Entry|false
     */
    public function duplicate($userId, $groupId = null)
    {
        $newEntry = new self();
        $newEntry->user_id = $userId;
        $newEntry->group_id = $groupId;
        $newEntry->site_name = $this->site_name . ' (副本)';
        $newEntry->site_url = $this->site_url;
        $newEntry->username = $this->username;
        $newEntry->password_encrypted = $this->password_encrypted;
        $newEntry->notes = $this->notes;
        
        return $newEntry->save() ? $newEntry : false;
    }
}