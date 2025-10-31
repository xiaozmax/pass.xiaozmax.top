<?php
namespace app\common\service;

use app\common\model\User;
use app\common\model\Group;
use app\common\model\GroupPermission;
use think\Exception;

/**
 * 权限验证服务类
 * 需求: 5.1, 5.2, 5.3, 5.4 - 权限验证逻辑和权限级别判断
 */
class PermissionService
{
    // 权限级别常量
    const LEVEL_LOGIN_VIEW = 'login_view';
    const LEVEL_VERIFY_VIEW = 'verify_view';
    const LEVEL_REALNAME_VIEW = 'realname_view';
    const LEVEL_OWNER = 'owner';
    
    // 权限级别数值映射（用于权限级别比较）
    const LEVEL_VALUES = [
        self::LEVEL_LOGIN_VIEW => 1,
        self::LEVEL_VERIFY_VIEW => 2,
        self::LEVEL_REALNAME_VIEW => 3,
        self::LEVEL_OWNER => 99,
    ];
    
    /**
     * 检查用户是否有访问分组的权限
     * @param int $userId 用户ID
     * @param int $groupId 分组ID
     * @param string $requiredLevel 所需权限级别（可选）
     * @return array 返回权限检查结果
     */
    public static function checkGroupAccess($userId, $groupId, $requiredLevel = null)
    {
        try {
            // 获取用户信息
            $user = User::find($userId);
            if (!$user) {
                return [
                    'success' => false,
                    'error_code' => 'USER_NOT_FOUND',
                    'message' => '用户不存在',
                    'has_access' => false,
                    'user_level' => null,
                    'required_level' => $requiredLevel
                ];
            }
            
            // 获取分组信息
            $group = Group::find($groupId);
            if (!$group) {
                return [
                    'success' => false,
                    'error_code' => 'GROUP_NOT_FOUND',
                    'message' => '分组不存在',
                    'has_access' => false,
                    'user_level' => null,
                    'required_level' => $requiredLevel
                ];
            }
            
            // 检查是否为分组所有者
            if ($group->isOwner($userId)) {
                return [
                    'success' => true,
                    'message' => '分组所有者拥有完全访问权限',
                    'has_access' => true,
                    'user_level' => self::LEVEL_OWNER,
                    'required_level' => $requiredLevel,
                    'is_owner' => true
                ];
            }
            
            // 查找用户权限记录
            $permission = GroupPermission::getUserGroupPermission($groupId, $userId);
            if (!$permission) {
                return [
                    'success' => false,
                    'error_code' => 'NO_PERMISSION',
                    'message' => '用户没有访问该分组的权限',
                    'has_access' => false,
                    'user_level' => null,
                    'required_level' => $requiredLevel,
                    'is_owner' => false
                ];
            }
            
            $userLevel = $permission->permission_level;
            
            // 如果没有指定所需权限级别，只要有权限就通过
            if ($requiredLevel === null) {
                // 但仍需检查用户是否满足该权限级别的认证要求
                $authCheck = self::checkUserAuthLevel($user, $userLevel);
                if (!$authCheck['success']) {
                    return array_merge($authCheck, [
                        'user_level' => $userLevel,
                        'required_level' => $requiredLevel,
                        'is_owner' => false
                    ]);
                }
                
                return [
                    'success' => true,
                    'message' => '用户有访问权限',
                    'has_access' => true,
                    'user_level' => $userLevel,
                    'required_level' => $requiredLevel,
                    'is_owner' => false
                ];
            }
            
            // 检查权限级别是否满足要求
            $levelCheck = self::comparePermissionLevels($userLevel, $requiredLevel);
            if (!$levelCheck['sufficient']) {
                return [
                    'success' => false,
                    'error_code' => 'INSUFFICIENT_PERMISSION',
                    'message' => "权限不足，需要 {$levelCheck['required_text']} 权限，当前为 {$levelCheck['user_text']} 权限",
                    'has_access' => false,
                    'user_level' => $userLevel,
                    'required_level' => $requiredLevel,
                    'is_owner' => false
                ];
            }
            
            // 检查用户认证状态是否满足权限级别要求
            $authCheck = self::checkUserAuthLevel($user, $requiredLevel);
            if (!$authCheck['success']) {
                return array_merge($authCheck, [
                    'user_level' => $userLevel,
                    'required_level' => $requiredLevel,
                    'is_owner' => false
                ]);
            }
            
            return [
                'success' => true,
                'message' => '权限验证通过',
                'has_access' => true,
                'user_level' => $userLevel,
                'required_level' => $requiredLevel,
                'is_owner' => false
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error_code' => 'SYSTEM_ERROR',
                'message' => '权限验证失败：' . $e->getMessage(),
                'has_access' => false,
                'user_level' => null,
                'required_level' => $requiredLevel
            ];
        }
    }
    
    /**
     * 比较权限级别
     * @param string $userLevel 用户权限级别
     * @param string $requiredLevel 所需权限级别
     * @return array
     */
    public static function comparePermissionLevels($userLevel, $requiredLevel)
    {
        $userValue = self::LEVEL_VALUES[$userLevel] ?? 0;
        $requiredValue = self::LEVEL_VALUES[$requiredLevel] ?? 0;
        
        $levelTexts = [
            self::LEVEL_LOGIN_VIEW => '登录查看',
            self::LEVEL_VERIFY_VIEW => '验证查看',
            self::LEVEL_REALNAME_VIEW => '实名查看',
            self::LEVEL_OWNER => '所有者',
        ];
        
        return [
            'sufficient' => $userValue >= $requiredValue,
            'user_value' => $userValue,
            'required_value' => $requiredValue,
            'user_text' => $levelTexts[$userLevel] ?? '未知',
            'required_text' => $levelTexts[$requiredLevel] ?? '未知'
        ];
    }
    
    /**
     * 检查用户认证状态是否满足权限级别要求
     * @param User $user 用户对象
     * @param string $requiredLevel 所需权限级别
     * @return array
     */
    public static function checkUserAuthLevel($user, $requiredLevel)
    {
        switch ($requiredLevel) {
            case self::LEVEL_LOGIN_VIEW:
                // 登录查看权限，只要用户已登录即可
                return [
                    'success' => true,
                    'message' => '登录查看权限验证通过'
                ];
                
            case self::LEVEL_VERIFY_VIEW:
                // 验证查看权限，需要额外身份验证
                try {
                    $verifiedAt = session('verified_at');
                    if (!$verifiedAt || (time() - $verifiedAt) > 3600) {
                        return [
                            'success' => false,
                            'error_code' => 'VERIFICATION_REQUIRED',
                            'message' => '需要进行身份验证',
                            'redirect_url' => function_exists('url') ? url('user/verify') : '/user/verify'
                        ];
                    }
                    return [
                        'success' => true,
                        'message' => '验证查看权限验证通过'
                    ];
                } catch (\Exception $e) {
                    // CLI环境下session可能不可用，返回验证要求
                    return [
                        'success' => false,
                        'error_code' => 'VERIFICATION_REQUIRED',
                        'message' => '需要进行身份验证',
                        'redirect_url' => '/user/verify'
                    ];
                }
                
            case self::LEVEL_REALNAME_VIEW:
                // 实名查看权限，需要实名认证
                if (!$user->is_real_name_verified) {
                    return [
                        'success' => false,
                        'error_code' => 'REALNAME_REQUIRED',
                        'message' => '需要完成实名认证',
                        'redirect_url' => function_exists('url') ? url('user/realname-auth') : '/user/realname-auth'
                    ];
                }
                return [
                    'success' => true,
                    'message' => '实名查看权限验证通过'
                ];
                
            case self::LEVEL_OWNER:
                // 所有者权限，无需额外验证
                return [
                    'success' => true,
                    'message' => '所有者权限验证通过'
                ];
                
            default:
                return [
                    'success' => false,
                    'error_code' => 'INVALID_PERMISSION_LEVEL',
                    'message' => '无效的权限级别'
                ];
        }
    }
    
    /**
     * 获取用户可访问的分组列表
     * @param int $userId 用户ID
     * @param string $minLevel 最低权限级别（可选）
     * @return array
     */
    public static function getUserAccessibleGroups($userId, $minLevel = null)
    {
        try {
            $user = User::find($userId);
            if (!$user) {
                return [
                    'success' => false,
                    'error_code' => 'USER_NOT_FOUND',
                    'message' => '用户不存在',
                    'groups' => []
                ];
            }
            
            $accessibleGroups = [];
            
            // 获取用户拥有的分组
            $ownedGroups = Group::where('owner_id', $userId)->select();
            foreach ($ownedGroups as $group) {
                $accessibleGroups[] = [
                    'group' => $group,
                    'access_level' => self::LEVEL_OWNER,
                    'is_owner' => true,
                    'can_access' => true
                ];
            }
            
            // 获取用户被授权的分组
            $permissions = GroupPermission::getUserPermissions($userId, true);
            foreach ($permissions as $permission) {
                // 检查权限级别是否满足最低要求
                if ($minLevel !== null) {
                    $levelCheck = self::comparePermissionLevels($permission->permission_level, $minLevel);
                    if (!$levelCheck['sufficient']) {
                        continue;
                    }
                }
                
                // 检查用户认证状态
                $authCheck = self::checkUserAuthLevel($user, $permission->permission_level);
                
                $accessibleGroups[] = [
                    'group' => $permission->group,
                    'access_level' => $permission->permission_level,
                    'is_owner' => false,
                    'can_access' => $authCheck['success'],
                    'auth_message' => $authCheck['message'],
                    'redirect_url' => $authCheck['redirect_url'] ?? null
                ];
            }
            
            return [
                'success' => true,
                'message' => '获取可访问分组列表成功',
                'groups' => $accessibleGroups
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error_code' => 'SYSTEM_ERROR',
                'message' => '获取分组列表失败：' . $e->getMessage(),
                'groups' => []
            ];
        }
    }
    
    /**
     * 检查用户是否可以管理分组（授权/撤销权限）
     * @param int $userId 用户ID
     * @param int $groupId 分组ID
     * @return array
     */
    public static function canManageGroup($userId, $groupId)
    {
        try {
            $group = Group::find($groupId);
            if (!$group) {
                return [
                    'success' => false,
                    'error_code' => 'GROUP_NOT_FOUND',
                    'message' => '分组不存在',
                    'can_manage' => false
                ];
            }
            
            // 只有分组所有者可以管理分组权限
            if ($group->isOwner($userId)) {
                return [
                    'success' => true,
                    'message' => '用户可以管理该分组',
                    'can_manage' => true,
                    'is_owner' => true
                ];
            }
            
            return [
                'success' => false,
                'error_code' => 'NOT_GROUP_OWNER',
                'message' => '只有分组所有者可以管理分组权限',
                'can_manage' => false,
                'is_owner' => false
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error_code' => 'SYSTEM_ERROR',
                'message' => '权限检查失败：' . $e->getMessage(),
                'can_manage' => false
            ];
        }
    }
    
    /**
     * 批量检查用户对多个分组的访问权限
     * @param int $userId 用户ID
     * @param array $groupIds 分组ID数组
     * @param string $requiredLevel 所需权限级别（可选）
     * @return array
     */
    public static function batchCheckGroupAccess($userId, $groupIds, $requiredLevel = null)
    {
        $results = [];
        
        foreach ($groupIds as $groupId) {
            $results[$groupId] = self::checkGroupAccess($userId, $groupId, $requiredLevel);
        }
        
        return [
            'success' => true,
            'message' => '批量权限检查完成',
            'results' => $results
        ];
    }
    
    /**
     * 获取权限级别选项
     * @return array
     */
    public static function getPermissionLevelOptions()
    {
        return [
            self::LEVEL_LOGIN_VIEW => [
                'value' => self::LEVEL_LOGIN_VIEW,
                'text' => '登录查看',
                'description' => '用户登录后即可查看分组内容',
                'level' => self::LEVEL_VALUES[self::LEVEL_LOGIN_VIEW],
                'auth_required' => '用户登录'
            ],
            self::LEVEL_VERIFY_VIEW => [
                'value' => self::LEVEL_VERIFY_VIEW,
                'text' => '验证查看',
                'description' => '需要额外身份验证才能查看分组内容',
                'level' => self::LEVEL_VALUES[self::LEVEL_VERIFY_VIEW],
                'auth_required' => '用户登录 + 身份验证'
            ],
            self::LEVEL_REALNAME_VIEW => [
                'value' => self::LEVEL_REALNAME_VIEW,
                'text' => '实名查看',
                'description' => '需要实名认证才能查看分组内容',
                'level' => self::LEVEL_VALUES[self::LEVEL_REALNAME_VIEW],
                'auth_required' => '用户登录 + 实名认证'
            ],
        ];
    }
    
    /**
     * 记录权限操作日志
     * @param int $userId 操作用户ID
     * @param string $action 操作类型
     * @param int $groupId 分组ID
     * @param int $targetUserId 目标用户ID（可选）
     * @param array $extra 额外信息（可选）
     * @return bool
     */
    public static function logPermissionAction($userId, $action, $groupId, $targetUserId = null, $extra = [])
    {
        try {
            $logData = [
                'user_id' => $userId,
                'action' => $action,
                'resource_type' => 'group_permission',
                'resource_id' => $groupId,
                'ip_address' => request()->ip(),
                'user_agent' => request()->header('User-Agent'),
                'extra_data' => json_encode(array_merge([
                    'target_user_id' => $targetUserId,
                    'group_id' => $groupId
                ], $extra))
            ];
            
            // 这里可以使用 OperationLog 模型记录日志
            // 暂时返回 true，实际实现时需要调用日志服务
            return true;
            
        } catch (Exception $e) {
            // 日志记录失败不应该影响主要功能
            return false;
        }
    }
}