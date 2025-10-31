<?php

class TestGroupPermission extends BaseTestModel {
    protected $table = 'pm_group_permissions';
    
    // 权限级别常量
    const PERMISSION_LOGIN_VIEW = 'login_view';
    const PERMISSION_VERIFY_VIEW = 'verify_view';
    const PERMISSION_REALNAME_VIEW = 'realname_view';
    
    public static function getUserGroupPermission($groupId, $userId) {
        $data = TestDb::find('pm_group_permissions', 'group_id = :group_id AND user_id = :user_id', [
            'group_id' => $groupId,
            'user_id' => $userId
        ]);
        
        return $data ? new self($data) : null;
    }
    
    public static function hasGroupPermission($groupId, $userId, $requiredLevel = null) {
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
    
    public static function batchGrantPermissions($groupId, $userIds, $permissionLevel, $grantedBy) {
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
        
        $successCount = 0;
        foreach ($userIds as $userId) {
            // 检查是否已存在权限记录
            $existing = TestDb::find('pm_group_permissions', 'group_id = :group_id AND user_id = :user_id', [
                'group_id' => $groupId,
                'user_id' => $userId
            ]);
            
            if ($existing) {
                // 更新现有权限
                if (TestDb::update('pm_group_permissions', [
                    'permission_level' => $permissionLevel,
                    'granted_by' => $grantedBy,
                    'updated_at' => date('Y-m-d H:i:s')
                ], 'group_id = :group_id AND user_id = :user_id', [
                    'group_id' => $groupId,
                    'user_id' => $userId
                ]) > 0) {
                    $successCount++;
                }
            } else {
                // 创建新权限记录
                if (TestDb::insert('pm_group_permissions', [
                    'group_id' => $groupId,
                    'user_id' => $userId,
                    'permission_level' => $permissionLevel,
                    'granted_by' => $grantedBy,
                    'granted_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ]) > 0) {
                    $successCount++;
                }
            }
        }
        
        return $successCount > 0;
    }
    
    public static function getPermissionLevelValue($level) {
        $values = [
            self::PERMISSION_LOGIN_VIEW => 1,
            self::PERMISSION_VERIFY_VIEW => 2,
            self::PERMISSION_REALNAME_VIEW => 3,
        ];
        
        return $values[$level] ?? 0;
    }
}