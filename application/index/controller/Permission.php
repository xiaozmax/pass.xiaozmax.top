<?php
namespace app\index\controller;

use app\common\model\Group;
use app\common\model\GroupPermission;
use app\common\model\User;
use app\common\service\PermissionService;
use think\Controller;
use think\Db;

/**
 * 权限管理控制器
 * 需求: 4.4 - 分组授权管理功能
 */
class Permission extends Controller
{
    /**
     * 初始化
     */
    protected function _initialize()
    {
        parent::_initialize();
        
        // 检查用户登录状态
        if (!session('user_id')) {
            $this->redirect('auth/login');
        }
    }
    
    /**
     * 分组授权管理主页面
     * 需求: 4.4 - 分组授权管理界面
     */
    public function index()
    {
        $userId = session('user_id');
        $keyword = $this->request->param('keyword', '');
        $page = $this->request->param('page', 1);
        
        // 获取用户拥有的分组
        $query = Group::where('owner_id', $userId);
        
        if (!empty($keyword)) {
            $query->where('name|description', 'like', '%' . $keyword . '%');
        }
        
        $groups = $query->with(['permissions' => function($query) {
                           $query->with('user');
                       }])
                       ->order('created_at desc')
                       ->paginate(10, false, [
                           'query' => $this->request->param()
                       ]);
        
        // 统计信息
        $stats = [
            'total_groups' => Group::where('owner_id', $userId)->count(),
            'shared_groups' => Group::where('owner_id', $userId)
                                   ->where('id', 'in', function($query) {
                                       $query->name('group_permissions')
                                             ->group('group_id')
                                             ->field('group_id');
                                   })->count(),
            'total_permissions' => GroupPermission::where('granted_by', $userId)->count(),
            'active_users' => GroupPermission::where('granted_by', $userId)
                                            ->group('user_id')
                                            ->count()
        ];
        
        $this->assign([
            'groups' => $groups,
            'keyword' => $keyword,
            'stats' => $stats
        ]);
        
        return $this->fetch();
    }
    
    /**
     * 分组权限详情页面
     * 需求: 4.4 - 查看分组权限详情
     */
    public function groupDetail()
    {
        $groupId = $this->request->param('id');
        $userId = session('user_id');
        
        // 检查分组管理权限
        $manageCheck = PermissionService::canManageGroup($userId, $groupId);
        if (!$manageCheck['success'] || !$manageCheck['can_manage']) {
            $this->error($manageCheck['message'] ?? '无权限管理该分组');
        }
        
        $group = Group::with(['permissions' => function($query) {
                        $query->with(['user', 'grantedByUser']);
                    }])
                    ->find($groupId);
        
        if (!$group) {
            $this->error('分组不存在');
        }
        
        // 获取权限级别选项
        $permissionLevels = PermissionService::getPermissionLevelOptions();
        
        // 统计信息
        $permissionStats = [
            'total' => $group->permissions->count(),
            'login_view' => $group->permissions->where('permission_level', 'login_view')->count(),
            'verify_view' => $group->permissions->where('permission_level', 'verify_view')->count(),
            'realname_view' => $group->permissions->where('permission_level', 'realname_view')->count(),
        ];
        
        $this->assign([
            'group' => $group,
            'permissionLevels' => $permissionLevels,
            'permissionStats' => $permissionStats
        ]);
        
        return $this->fetch();
    }
    
    /**
     * 用户搜索接口（AJAX）
     * 需求: 4.4 - 用户搜索功能
     */
    public function searchUsers()
    {
        if (!$this->request->isAjax()) {
            return json(['success' => false, 'message' => '请求方式错误']);
        }
        
        $keyword = trim($this->request->param('keyword', ''));
        $groupId = $this->request->param('group_id');
        $userId = session('user_id');
        $limit = $this->request->param('limit', 10);
        
        if (empty($keyword)) {
            return json(['success' => false, 'message' => '搜索关键词不能为空']);
        }
        
        if (strlen($keyword) < 2) {
            return json(['success' => false, 'message' => '搜索关键词至少需要2个字符']);
        }
        
        // 验证分组管理权限
        $manageCheck = PermissionService::canManageGroup($userId, $groupId);
        if (!$manageCheck['success'] || !$manageCheck['can_manage']) {
            return json(['success' => false, 'message' => '无权限管理该分组']);
        }
        
        // 获取已授权用户ID列表
        $excludeUserIds = [$userId]; // 排除当前用户
        $authorizedUserIds = GroupPermission::where('group_id', $groupId)->column('user_id');
        $excludeUserIds = array_merge($excludeUserIds, $authorizedUserIds);
        
        // 搜索用户
        $users = User::where(function($query) use ($keyword) {
                        $query->where('username', 'like', '%' . $keyword . '%')
                              ->whereOr('email', 'like', '%' . $keyword . '%')
                              ->whereOr('real_name', 'like', '%' . $keyword . '%');
                    })
                    ->where('id', 'not in', $excludeUserIds)
                    ->limit($limit)
                    ->field('id,username,email,real_name,is_real_name_verified,is_face_verified,created_at')
                    ->order('created_at desc')
                    ->select();
        
        // 格式化用户数据
        $formattedUsers = [];
        foreach ($users as $user) {
            $formattedUsers[] = [
                'id' => $user->id,
                'username' => $user->username,
                'email' => $user->email,
                'real_name' => $user->real_name ?: '未设置',
                'display_name' => $user->real_name ?: $user->username,
                'is_real_name_verified' => $user->is_real_name_verified,
                'is_face_verified' => $user->is_face_verified,
                'verification_status' => $this->getUserVerificationStatus($user),
                'created_at' => $user->created_at->format('Y-m-d')
            ];
        }
        
        return json([
            'success' => true,
            'users' => $formattedUsers,
            'total' => count($formattedUsers)
        ]);
    }
    
    /**
     * 授予用户权限
     * 需求: 4.4 - 权限授予功能
     */
    public function grantPermission()
    {
        if (!$this->request->isPost()) {
            return json(['success' => false, 'message' => '请求方式错误']);
        }
        
        $groupId = $this->request->param('group_id');
        $targetUserId = $this->request->param('user_id');
        $permissionLevel = $this->request->param('permission_level');
        $userId = session('user_id');
        
        // 验证参数
        if (!$groupId || !$targetUserId || !$permissionLevel) {
            return json(['success' => false, 'message' => '参数不完整']);
        }
        
        // 验证分组管理权限
        $manageCheck = PermissionService::canManageGroup($userId, $groupId);
        if (!$manageCheck['success'] || !$manageCheck['can_manage']) {
            return json(['success' => false, 'message' => $manageCheck['message'] ?? '无权限管理该分组']);
        }
        
        // 验证目标用户
        $targetUser = User::find($targetUserId);
        if (!$targetUser) {
            return json(['success' => false, 'message' => '目标用户不存在']);
        }
        
        // 验证权限级别
        $validLevels = array_keys(PermissionService::getPermissionLevelOptions());
        if (!in_array($permissionLevel, $validLevels)) {
            return json(['success' => false, 'message' => '无效的权限级别']);
        }
        
        // 检查是否已存在权限
        $existingPermission = GroupPermission::getUserGroupPermission($groupId, $targetUserId);
        if ($existingPermission) {
            return json(['success' => false, 'message' => '用户已有该分组权限，请先撤销后重新授权']);
        }
        
        // 开始事务
        Db::startTrans();
        try {
            // 创建权限记录
            $permission = new GroupPermission();
            $permission->group_id = $groupId;
            $permission->user_id = $targetUserId;
            $permission->permission_level = $permissionLevel;
            $permission->granted_by = $userId;
            
            if ($permission->save()) {
                // 记录操作日志
                PermissionService::logPermissionAction($userId, 'grant_permission', $groupId, $targetUserId, [
                    'permission_level' => $permissionLevel
                ]);
                
                Db::commit();
                
                return json([
                    'success' => true,
                    'message' => '权限授予成功',
                    'data' => [
                        'permission_id' => $permission->id,
                        'user' => $targetUser->toArray(),
                        'permission_level' => $permissionLevel,
                        'permission_text' => PermissionService::getPermissionLevelOptions()[$permissionLevel]['text']
                    ]
                ]);
            } else {
                Db::rollback();
                return json(['success' => false, 'message' => '权限授予失败']);
            }
        } catch (\Exception $e) {
            Db::rollback();
            return json(['success' => false, 'message' => '权限授予失败：' . $e->getMessage()]);
        }
    }
    
    /**
     * 撤销用户权限
     * 需求: 4.4 - 权限撤销功能
     */
    public function revokePermission()
    {
        if (!$this->request->isPost()) {
            return json(['success' => false, 'message' => '请求方式错误']);
        }
        
        $groupId = $this->request->param('group_id');
        $targetUserId = $this->request->param('user_id');
        $userId = session('user_id');
        
        // 验证参数
        if (!$groupId || !$targetUserId) {
            return json(['success' => false, 'message' => '参数不完整']);
        }
        
        // 验证分组管理权限
        $manageCheck = PermissionService::canManageGroup($userId, $groupId);
        if (!$manageCheck['success'] || !$manageCheck['can_manage']) {
            return json(['success' => false, 'message' => $manageCheck['message'] ?? '无权限管理该分组']);
        }
        
        // 查找权限记录
        $permission = GroupPermission::getUserGroupPermission($groupId, $targetUserId);
        if (!$permission) {
            return json(['success' => false, 'message' => '权限记录不存在']);
        }
        
        // 开始事务
        Db::startTrans();
        try {
            // 删除权限记录
            if ($permission->delete()) {
                // 记录操作日志
                PermissionService::logPermissionAction($userId, 'revoke_permission', $groupId, $targetUserId, [
                    'revoked_permission_level' => $permission->permission_level
                ]);
                
                Db::commit();
                
                return json([
                    'success' => true,
                    'message' => '权限撤销成功'
                ]);
            } else {
                Db::rollback();
                return json(['success' => false, 'message' => '权限撤销失败']);
            }
        } catch (\Exception $e) {
            Db::rollback();
            return json(['success' => false, 'message' => '权限撤销失败：' . $e->getMessage()]);
        }
    }
    
    /**
     * 更新用户权限级别
     * 需求: 4.4 - 权限级别修改功能
     */
    public function updatePermission()
    {
        if (!$this->request->isPost()) {
            return json(['success' => false, 'message' => '请求方式错误']);
        }
        
        $groupId = $this->request->param('group_id');
        $targetUserId = $this->request->param('user_id');
        $newPermissionLevel = $this->request->param('permission_level');
        $userId = session('user_id');
        
        // 验证参数
        if (!$groupId || !$targetUserId || !$newPermissionLevel) {
            return json(['success' => false, 'message' => '参数不完整']);
        }
        
        // 验证分组管理权限
        $manageCheck = PermissionService::canManageGroup($userId, $groupId);
        if (!$manageCheck['success'] || !$manageCheck['can_manage']) {
            return json(['success' => false, 'message' => $manageCheck['message'] ?? '无权限管理该分组']);
        }
        
        // 验证权限级别
        $validLevels = array_keys(PermissionService::getPermissionLevelOptions());
        if (!in_array($newPermissionLevel, $validLevels)) {
            return json(['success' => false, 'message' => '无效的权限级别']);
        }
        
        // 查找权限记录
        $permission = GroupPermission::getUserGroupPermission($groupId, $targetUserId);
        if (!$permission) {
            return json(['success' => false, 'message' => '权限记录不存在']);
        }
        
        $oldPermissionLevel = $permission->permission_level;
        
        // 如果权限级别没有变化
        if ($oldPermissionLevel === $newPermissionLevel) {
            return json(['success' => true, 'message' => '权限级别未发生变化']);
        }
        
        // 开始事务
        Db::startTrans();
        try {
            // 更新权限级别
            $permission->permission_level = $newPermissionLevel;
            $permission->granted_by = $userId; // 更新授权者
            
            if ($permission->save()) {
                // 记录操作日志
                PermissionService::logPermissionAction($userId, 'update_permission', $groupId, $targetUserId, [
                    'old_permission_level' => $oldPermissionLevel,
                    'new_permission_level' => $newPermissionLevel
                ]);
                
                Db::commit();
                
                return json([
                    'success' => true,
                    'message' => '权限级别更新成功',
                    'data' => [
                        'old_level' => $oldPermissionLevel,
                        'new_level' => $newPermissionLevel,
                        'permission_text' => PermissionService::getPermissionLevelOptions()[$newPermissionLevel]['text']
                    ]
                ]);
            } else {
                Db::rollback();
                return json(['success' => false, 'message' => '权限级别更新失败']);
            }
        } catch (\Exception $e) {
            Db::rollback();
            return json(['success' => false, 'message' => '权限级别更新失败：' . $e->getMessage()]);
        }
    }
    
    /**
     * 批量授权用户
     * 需求: 4.4 - 批量权限授予功能
     */
    public function batchGrantPermissions()
    {
        if (!$this->request->isPost()) {
            return json(['success' => false, 'message' => '请求方式错误']);
        }
        
        $groupId = $this->request->param('group_id');
        $userIds = $this->request->param('user_ids', []);
        $permissionLevel = $this->request->param('permission_level');
        $userId = session('user_id');
        
        // 验证参数
        if (!$groupId || empty($userIds) || !is_array($userIds) || !$permissionLevel) {
            return json(['success' => false, 'message' => '参数不完整']);
        }
        
        // 验证分组管理权限
        $manageCheck = PermissionService::canManageGroup($userId, $groupId);
        if (!$manageCheck['success'] || !$manageCheck['can_manage']) {
            return json(['success' => false, 'message' => $manageCheck['message'] ?? '无权限管理该分组']);
        }
        
        // 验证权限级别
        $validLevels = array_keys(PermissionService::getPermissionLevelOptions());
        if (!in_array($permissionLevel, $validLevels)) {
            return json(['success' => false, 'message' => '无效的权限级别']);
        }
        
        // 开始事务
        Db::startTrans();
        try {
            $successCount = 0;
            $failedUsers = [];
            
            foreach ($userIds as $targetUserId) {
                // 验证目标用户
                $targetUser = User::find($targetUserId);
                if (!$targetUser) {
                    $failedUsers[] = "用户ID {$targetUserId} 不存在";
                    continue;
                }
                
                // 检查是否已存在权限
                $existingPermission = GroupPermission::getUserGroupPermission($groupId, $targetUserId);
                if ($existingPermission) {
                    $failedUsers[] = "用户 {$targetUser->username} 已有权限";
                    continue;
                }
                
                // 创建权限记录
                $permission = new GroupPermission();
                $permission->group_id = $groupId;
                $permission->user_id = $targetUserId;
                $permission->permission_level = $permissionLevel;
                $permission->granted_by = $userId;
                
                if ($permission->save()) {
                    $successCount++;
                } else {
                    $failedUsers[] = "用户 {$targetUser->username} 权限创建失败";
                }
            }
            
            if ($successCount > 0) {
                // 记录操作日志
                PermissionService::logPermissionAction($userId, 'batch_grant_permissions', $groupId, null, [
                    'user_ids' => $userIds,
                    'permission_level' => $permissionLevel,
                    'success_count' => $successCount,
                    'failed_count' => count($failedUsers)
                ]);
                
                Db::commit();
                
                $message = "成功授权 {$successCount} 个用户";
                if (!empty($failedUsers)) {
                    $message .= "，失败 " . count($failedUsers) . " 个";
                }
                
                return json([
                    'success' => true,
                    'message' => $message,
                    'data' => [
                        'success_count' => $successCount,
                        'failed_count' => count($failedUsers),
                        'failed_users' => $failedUsers
                    ]
                ]);
            } else {
                Db::rollback();
                return json([
                    'success' => false,
                    'message' => '批量授权失败',
                    'data' => [
                        'failed_users' => $failedUsers
                    ]
                ]);
            }
        } catch (\Exception $e) {
            Db::rollback();
            return json(['success' => false, 'message' => '批量授权失败：' . $e->getMessage()]);
        }
    }
    
    /**
     * 获取权限级别选项（AJAX）
     */
    public function getPermissionLevels()
    {
        if (!$this->request->isAjax()) {
            return json(['success' => false, 'message' => '请求方式错误']);
        }
        
        $levels = PermissionService::getPermissionLevelOptions();
        
        return json([
            'success' => true,
            'levels' => $levels
        ]);
    }
    
    /**
     * 获取分组权限统计信息（AJAX）
     */
    public function getGroupStats()
    {
        if (!$this->request->isAjax()) {
            return json(['success' => false, 'message' => '请求方式错误']);
        }
        
        $groupId = $this->request->param('group_id');
        $userId = session('user_id');
        
        // 验证分组管理权限
        $manageCheck = PermissionService::canManageGroup($userId, $groupId);
        if (!$manageCheck['success'] || !$manageCheck['can_manage']) {
            return json(['success' => false, 'message' => $manageCheck['message'] ?? '无权限管理该分组']);
        }
        
        // 获取统计信息
        $stats = [
            'total_permissions' => GroupPermission::where('group_id', $groupId)->count(),
            'login_view_count' => GroupPermission::where('group_id', $groupId)
                                                ->where('permission_level', 'login_view')
                                                ->count(),
            'verify_view_count' => GroupPermission::where('group_id', $groupId)
                                                 ->where('permission_level', 'verify_view')
                                                 ->count(),
            'realname_view_count' => GroupPermission::where('group_id', $groupId)
                                                   ->where('permission_level', 'realname_view')
                                                   ->count(),
            'recent_grants' => GroupPermission::where('group_id', $groupId)
                                             ->where('granted_at', '>=', date('Y-m-d H:i:s', strtotime('-7 days')))
                                             ->count()
        ];
        
        return json([
            'success' => true,
            'stats' => $stats
        ]);
    }
    
    /**
     * 获取用户验证状态
     * @param User $user
     * @return array
     */
    private function getUserVerificationStatus($user)
    {
        $status = [
            'level' => 'basic',
            'text' => '基础用户',
            'color' => 'secondary',
            'badges' => []
        ];
        
        if ($user->is_real_name_verified) {
            $status['level'] = 'verified';
            $status['text'] = '已实名认证';
            $status['color'] = 'success';
            $status['badges'][] = '实名认证';
        }
        
        if ($user->is_face_verified) {
            $status['level'] = 'face_verified';
            $status['text'] = '已人脸认证';
            $status['color'] = 'primary';
            $status['badges'][] = '人脸认证';
        }
        
        return $status;
    }
}