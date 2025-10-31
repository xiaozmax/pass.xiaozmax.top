<?php

class TestGroup extends BaseTestModel {
    protected $table = 'pm_groups';
    
    // 权限级别常量
    const PERMISSION_LOGIN_VIEW = 'login_view';
    const PERMISSION_VERIFY_VIEW = 'verify_view';
    const PERMISSION_REALNAME_VIEW = 'realname_view';
    
    public function isOwner($userId) {
        return $this->owner_id == $userId;
    }
    
    public function checkUserAccess($userId, $user = null) {
        // 如果是所有者，直接返回最高权限
        if ($this->isOwner($userId)) {
            return 'owner';
        }
        
        // 查找用户权限记录
        $permission = TestDb::find('pm_group_permissions', 'group_id = :group_id AND user_id = :user_id', [
            'group_id' => $this->id,
            'user_id' => $userId
        ]);
        
        if (!$permission) {
            return false;
        }
        
        // 如果没有提供用户对象，只返回权限级别
        if (!$user) {
            return $permission['permission_level'];
        }
        
        // 根据权限级别检查用户认证状态
        switch ($permission['permission_level']) {
            case self::PERMISSION_LOGIN_VIEW:
                return $permission['permission_level'];
                
            case self::PERMISSION_VERIFY_VIEW:
                return $permission['permission_level'];
                
            case self::PERMISSION_REALNAME_VIEW:
                if ($user->isRealNameVerified()) {
                    return $permission['permission_level'];
                }
                return false;
                
            default:
                return false;
        }
    }
    
    public function grantUserAccess($userId, $permissionLevel, $grantedBy) {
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
        $existing = TestDb::find('pm_group_permissions', 'group_id = :group_id AND user_id = :user_id', [
            'group_id' => $this->id,
            'user_id' => $userId
        ]);
        
        if ($existing) {
            // 更新现有权限
            return TestDb::update('pm_group_permissions', [
                'permission_level' => $permissionLevel,
                'granted_by' => $grantedBy,
                'updated_at' => date('Y-m-d H:i:s')
            ], 'group_id = :group_id AND user_id = :user_id', [
                'group_id' => $this->id,
                'user_id' => $userId
            ]) > 0;
        } else {
            // 创建新权限记录
            return TestDb::insert('pm_group_permissions', [
                'group_id' => $this->id,
                'user_id' => $userId,
                'permission_level' => $permissionLevel,
                'granted_by' => $grantedBy,
                'granted_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ]) > 0;
        }
    }
    
    public function revokeUserAccess($userId) {
        return TestDb::delete('pm_group_permissions', 'group_id = :group_id AND user_id = :user_id', [
            'group_id' => $this->id,
            'user_id' => $userId
        ]) > 0;
    }
    
    public function getAuthorizedUsers() {
        return TestDb::select('pm_group_permissions', 'group_id = :group_id', ['group_id' => $this->id]);
    }
    
    public function entries() {
        return TestDb::select('pm_entries', 'group_id = :group_id', ['group_id' => $this->id]);
    }
    
    public static function getPermissionLevelOptions() {
        return [
            self::PERMISSION_LOGIN_VIEW => '登录查看 - 用户登录后即可查看',
            self::PERMISSION_VERIFY_VIEW => '验证查看 - 需要额外身份验证',
            self::PERMISSION_REALNAME_VIEW => '实名查看 - 需要实名认证',
        ];
    }
}