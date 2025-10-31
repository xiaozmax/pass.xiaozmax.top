<?php
namespace app\index\controller;

use app\common\model\Group as GroupModel;
use app\common\model\User;
use think\Controller;
use think\Request;
use think\Db;

/**
 * 分组控制器
 * 需求: 3.1, 3.2, 3.4 - 分组CRUD操作
 */
class Group extends Controller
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
     * 分组列表页面
     * 需求: 3.1 - 查看分组列表
     */
    public function index()
    {
        $userId = session('user_id');
        $keyword = $this->request->param('keyword', '');
        $page = $this->request->param('page', 1);
        
        // 构建查询 - 获取用户拥有的分组
        $query = GroupModel::where('owner_id', $userId);
        
        if (!empty($keyword)) {
            $query->where('name|description', 'like', '%' . $keyword . '%');
        }
        
        // 分页获取分组列表
        $groups = $query->with(['entries'])
                       ->order('created_at desc')
                       ->paginate(15, false, [
                           'query' => $this->request->param()
                       ]);
        
        // 获取统计信息
        $stats = [
            'total' => GroupModel::where('owner_id', $userId)->count(),
            'with_entries' => GroupModel::where('owner_id', $userId)
                                      ->where('id', 'in', function($query) {
                                          $query->name('entries')
                                                ->where('group_id', 'not null')
                                                ->group('group_id')
                                                ->field('group_id');
                                      })->count(),
            'shared' => GroupModel::where('owner_id', $userId)
                                 ->where('id', 'in', function($query) {
                                     $query->name('group_permissions')
                                           ->group('group_id')
                                           ->field('group_id');
                                 })->count()
        ];
        
        $this->assign([
            'groups' => $groups,
            'keyword' => $keyword,
            'stats' => $stats
        ]);
        
        return $this->fetch();
    }
    
    /**
     * 创建分组页面
     * 需求: 3.1 - 创建分组
     */
    public function create()
    {
        // 添加调试信息
        $debugInfo = [
            'controller' => 'Group',
            'action' => 'create',
            'method' => $this->request->method(),
            'url' => $this->request->url(),
            'pathinfo' => $this->request->pathinfo()
        ];
        
        // 获取权限级别选项
        $permissionLevels = GroupModel::getPermissionLevelOptions();
        
        $this->assign([
            'permissionLevels' => $permissionLevels,
            'debugInfo' => $debugInfo
        ]);
        
        return $this->fetch('create');
    }
    
    /**
     * 保存新分组
     * 需求: 3.1 - 创建分组
     */
    public function store()
    {
        if (!$this->request->isPost()) {
            $this->error('请求方式错误');
        }
        
        $userId = session('user_id');
        $data = $this->request->post();
        
        // 验证数据
        $validate = validate('Group');
        if (!$validate->check($data)) {
            $this->error($validate->getError());
        }
        
        // 检查分组名称是否重复
        $existingGroup = GroupModel::where('owner_id', $userId)
                                  ->where('name', $data['name'])
                                  ->find();
        if ($existingGroup) {
            $this->error('分组名称已存在');
        }
        
        // 创建分组
        $group = new GroupModel();
        $group->owner_id = $userId;
        $group->name = $data['name'];
        $group->description = $data['description'] ?? '';
        $group->permission_level = $data['permission_level'] ?? GroupModel::PERMISSION_LOGIN_VIEW;
        
        if ($group->save()) {
            // 记录操作日志
            $this->logOperation('create', 'group', $group->id);
            
            $this->success('分组创建成功', '/group/index');
        } else {
            $this->error('分组创建失败');
        }
    }
    
    /**
     * 编辑分组页面
     * 需求: 3.2 - 编辑分组
     */
    public function edit()
    {
        $id = $this->request->param('id');
        $userId = session('user_id');
        
        $group = GroupModel::where('id', $id)
                          ->where('owner_id', $userId)
                          ->find();
        
        if (!$group) {
            $this->error('分组不存在或无权限访问');
        }
        
        // 获取权限级别选项
        $permissionLevels = GroupModel::getPermissionLevelOptions();
        
        $this->assign([
            'group' => $group,
            'permissionLevels' => $permissionLevels
        ]);
        
        return $this->fetch('edit');
    }
    
    /**
     * 更新分组
     * 需求: 3.2 - 编辑分组
     */
    public function update()
    {
        if (!$this->request->isPost()) {
            $this->error('请求方式错误');
        }
        
        $id = $this->request->param('id');
        $userId = session('user_id');
        $data = $this->request->post();
        
        $group = GroupModel::where('id', $id)
                          ->where('owner_id', $userId)
                          ->find();
        
        if (!$group) {
            $this->error('分组不存在或无权限访问');
        }
        
        // 验证数据
        $validate = validate('Group');
        if (!$validate->check($data)) {
            $this->error($validate->getError());
        }
        
        // 检查分组名称是否重复（排除当前分组）
        $existingGroup = GroupModel::where('owner_id', $userId)
                                  ->where('name', $data['name'])
                                  ->where('id', '<>', $id)
                                  ->find();
        if ($existingGroup) {
            $this->error('分组名称已存在');
        }
        
        // 更新分组
        $group->name = $data['name'];
        $group->description = $data['description'] ?? '';
        $group->permission_level = $data['permission_level'] ?? GroupModel::PERMISSION_LOGIN_VIEW;
        
        if ($group->save()) {
            // 记录操作日志
            $this->logOperation('update', 'group', $group->id);
            
            $this->success('分组更新成功', 'group/index');
        } else {
            $this->error('分组更新失败');
        }
    }
    
    /**
     * 查看分组详情
     * 需求: 3.3 - 查看分组内容
     */
    public function view()
    {
        $id = $this->request->param('id');
        $userId = session('user_id');
        
        $group = GroupModel::where('id', $id)->find();
        
        if (!$group) {
            $this->error('分组不存在');
        }
        
        // 检查访问权限
        $accessLevel = $group->checkUserAccess($userId);
        if (!$accessLevel) {
            $this->error('无权限访问此分组');
        }
        
        // 获取分组内的密码条目
        $entries = $group->entries()
                        ->with(['user'])
                        ->order('created_at desc')
                        ->select();
        
        // 获取授权用户列表（仅分组所有者可见）
        $authorizedUsers = [];
        if ($group->isOwner($userId)) {
            $authorizedUsers = $group->getAuthorizedUsers();
        }
        
        // 记录查看日志
        $this->logOperation('view', 'group', $group->id);
        
        $this->assign([
            'group' => $group,
            'entries' => $entries,
            'authorizedUsers' => $authorizedUsers,
            'accessLevel' => $accessLevel,
            'isOwner' => $group->isOwner($userId)
        ]);
        
        return $this->fetch('view');
    }
    
    /**
     * 删除分组
     * 需求: 3.4 - 删除分组
     */
    public function delete()
    {
        $id = $this->request->param('id');
        $userId = session('user_id');
        
        $group = GroupModel::where('id', $id)
                          ->where('owner_id', $userId)
                          ->find();
        
        if (!$group) {
            $this->error('分组不存在或无权限访问');
        }
        
        // 检查分组是否包含密码条目
        $entryCount = $group->entries()->count();
        if ($entryCount > 0) {
            $this->error("分组中还有 {$entryCount} 个密码条目，请先移动或删除这些条目");
        }
        
        // 开始事务
        Db::startTrans();
        try {
            // 删除分组权限记录
            $group->permissions()->delete();
            
            // 删除分组
            $group->delete();
            
            // 记录操作日志
            $this->logOperation('delete', 'group', $id);
            
            Db::commit();
            $this->success('分组删除成功');
        } catch (\Exception $e) {
            Db::rollback();
            $this->error('分组删除失败: ' . $e->getMessage());
        }
    }
    
    /**
     * 分组授权管理页面
     * 需求: 4.4 - 分组授权管理
     */
    public function authorize()
    {
        $id = $this->request->param('id');
        $userId = session('user_id');
        
        $group = GroupModel::where('id', $id)
                          ->where('owner_id', $userId)
                          ->find();
        
        if (!$group) {
            $this->error('分组不存在或无权限访问');
        }
        
        // 获取已授权用户列表
        $authorizedUsers = $group->getAuthorizedUsers();
        
        // 获取权限级别选项
        $permissionLevels = GroupModel::getPermissionLevelOptions();
        
        $this->assign([
            'group' => $group,
            'authorizedUsers' => $authorizedUsers,
            'permissionLevels' => $permissionLevels
        ]);
        
        return $this->fetch('authorize');
    }
    
    /**
     * 分组权限设置页面
     * 需求: 4.1, 4.2, 4.3 - 分组权限设置功能
     */
    public function permissions()
    {
        $id = $this->request->param('id');
        $userId = session('user_id');
        
        $group = GroupModel::where('id', $id)
                          ->where('owner_id', $userId)
                          ->find();
        
        if (!$group) {
            $this->error('分组不存在或无权限访问');
        }
        
        // 获取已授权用户列表
        $authorizedUsers = $group->getAuthorizedUsers();
        
        // 获取权限级别选项
        $permissionLevels = GroupModel::getPermissionLevelOptions();
        
        // 获取权限级别详细信息
        $permissionDetails = [
            GroupModel::PERMISSION_LOGIN_VIEW => [
                'name' => '登录查看',
                'description' => '用户登录后即可查看分组内容',
                'icon' => 'fa-sign-in',
                'color' => 'success',
                'level' => 1,
                'requirements' => ['用户已登录系统']
            ],
            GroupModel::PERMISSION_VERIFY_VIEW => [
                'name' => '验证查看',
                'description' => '需要额外身份验证才能查看分组内容',
                'icon' => 'fa-shield',
                'color' => 'warning',
                'level' => 2,
                'requirements' => ['用户已登录系统', '通过额外身份验证']
            ],
            GroupModel::PERMISSION_REALNAME_VIEW => [
                'name' => '实名查看',
                'description' => '需要完成实名认证才能查看分组内容',
                'icon' => 'fa-id-card',
                'color' => 'danger',
                'level' => 3,
                'requirements' => ['用户已登录系统', '完成实名认证', '通过人脸识别验证']
            ]
        ];
        
        $this->assign([
            'group' => $group,
            'authorizedUsers' => $authorizedUsers,
            'permissionLevels' => $permissionLevels,
            'permissionDetails' => $permissionDetails
        ]);
        
        return $this->fetch('permissions');
    }
    
    /**
     * 搜索用户（AJAX）
     * 需求: 4.4 - 用户搜索功能
     */
    public function searchUsers()
    {
        if (!$this->request->isAjax()) {
            $this->error('请求方式错误');
        }
        
        $keyword = $this->request->param('keyword', '');
        $groupId = $this->request->param('group_id');
        $userId = session('user_id');
        
        if (empty($keyword)) {
            return json(['success' => false, 'message' => '搜索关键词不能为空']);
        }
        
        // 验证分组权限
        $group = GroupModel::where('id', $groupId)
                          ->where('owner_id', $userId)
                          ->find();
        
        if (!$group) {
            return json(['success' => false, 'message' => '分组不存在或无权限']);
        }
        
        // 搜索用户（排除当前用户和已授权用户）
        $excludeUserIds = [$userId]; // 排除当前用户
        
        // 获取已授权用户ID
        $authorizedUserIds = $group->permissions()
                                  ->column('user_id');
        $excludeUserIds = array_merge($excludeUserIds, $authorizedUserIds);
        
        $users = User::where('username|email|real_name', 'like', '%' . $keyword . '%')
                    ->where('id', 'not in', $excludeUserIds)
                    ->limit(10)
                    ->field('id,username,email,real_name,is_real_name_verified')
                    ->select();
        
        return json([
            'success' => true,
            'users' => $users
        ]);
    }
    
    /**
     * 授予用户权限
     * 需求: 4.4 - 授权用户访问
     */
    public function grantAccess()
    {
        if (!$this->request->isPost()) {
            $this->error('请求方式错误');
        }
        
        $groupId = $this->request->param('group_id');
        $targetUserId = $this->request->param('user_id');
        $permissionLevel = $this->request->param('permission_level');
        $userId = session('user_id');
        
        // 验证分组权限
        $group = GroupModel::where('id', $groupId)
                          ->where('owner_id', $userId)
                          ->find();
        
        if (!$group) {
            $this->error('分组不存在或无权限');
        }
        
        // 验证目标用户
        $targetUser = User::where('id', $targetUserId)->find();
        if (!$targetUser) {
            $this->error('目标用户不存在');
        }
        
        // 授予权限
        if ($group->grantUserAccess($targetUserId, $permissionLevel, $userId)) {
            // 记录操作日志
            $this->logOperation('grant_access', 'group', $groupId, [
                'target_user_id' => $targetUserId,
                'permission_level' => $permissionLevel
            ]);
            
            $this->success('授权成功');
        } else {
            $this->error('授权失败');
        }
    }
    
    /**
     * 撤销用户权限
     * 需求: 4.4 - 撤销用户权限
     */
    public function revokeAccess()
    {
        if (!$this->request->isPost()) {
            $this->error('请求方式错误');
        }
        
        $groupId = $this->request->param('group_id');
        $targetUserId = $this->request->param('user_id');
        $userId = session('user_id');
        
        // 验证分组权限
        $group = GroupModel::where('id', $groupId)
                          ->where('owner_id', $userId)
                          ->find();
        
        if (!$group) {
            $this->error('分组不存在或无权限');
        }
        
        // 撤销权限
        if ($group->revokeUserAccess($targetUserId)) {
            // 记录操作日志
            $this->logOperation('revoke_access', 'group', $groupId, [
                'target_user_id' => $targetUserId
            ]);
            
            $this->success('权限撤销成功');
        } else {
            $this->error('权限撤销失败');
        }
    }
    
    /**
     * 更新分组权限级别设置
     * 需求: 4.1, 4.2, 4.3 - 分组权限级别设置
     */
    public function updatePermissionLevel()
    {
        if (!$this->request->isPost()) {
            $this->error('请求方式错误');
        }
        
        $groupId = $this->request->param('group_id');
        $permissionLevel = $this->request->param('permission_level');
        $userId = session('user_id');
        
        // 验证分组权限
        $group = GroupModel::where('id', $groupId)
                          ->where('owner_id', $userId)
                          ->find();
        
        if (!$group) {
            $this->error('分组不存在或无权限');
        }
        
        // 验证权限级别
        $validLevels = [
            GroupModel::PERMISSION_LOGIN_VIEW,
            GroupModel::PERMISSION_VERIFY_VIEW,
            GroupModel::PERMISSION_REALNAME_VIEW
        ];
        
        if (!in_array($permissionLevel, $validLevels)) {
            $this->error('无效的权限级别');
        }
        
        // 更新分组默认权限级别
        $group->permission_level = $permissionLevel;
        
        if ($group->save()) {
            // 记录操作日志
            $this->logOperation('update_permission_level', 'group', $groupId, [
                'new_permission_level' => $permissionLevel
            ]);
            
            $this->success('分组权限级别更新成功');
        } else {
            $this->error('分组权限级别更新失败');
        }
    }
    
    /**
     * 批量设置用户权限
     * 需求: 4.1, 4.2, 4.3 - 批量权限设置
     */
    public function batchSetPermissions()
    {
        if (!$this->request->isPost()) {
            $this->error('请求方式错误');
        }
        
        $groupId = $this->request->param('group_id');
        $userIds = $this->request->param('user_ids', []);
        $permissionLevel = $this->request->param('permission_level');
        $userId = session('user_id');
        
        if (empty($userIds) || !is_array($userIds)) {
            $this->error('请选择要设置权限的用户');
        }
        
        // 验证分组权限
        $group = GroupModel::where('id', $groupId)
                          ->where('owner_id', $userId)
                          ->find();
        
        if (!$group) {
            $this->error('分组不存在或无权限');
        }
        
        // 验证权限级别
        $validLevels = [
            GroupModel::PERMISSION_LOGIN_VIEW,
            GroupModel::PERMISSION_VERIFY_VIEW,
            GroupModel::PERMISSION_REALNAME_VIEW
        ];
        
        if (!in_array($permissionLevel, $validLevels)) {
            $this->error('无效的权限级别');
        }
        
        // 开始事务
        Db::startTrans();
        try {
            $successCount = 0;
            foreach ($userIds as $targetUserId) {
                // 验证目标用户存在
                $targetUser = User::where('id', $targetUserId)->find();
                if (!$targetUser) {
                    continue;
                }
                
                // 设置权限
                if ($group->grantUserAccess($targetUserId, $permissionLevel, $userId)) {
                    $successCount++;
                }
            }
            
            if ($successCount > 0) {
                // 记录操作日志
                $this->logOperation('batch_set_permissions', 'group', $groupId, [
                    'user_ids' => $userIds,
                    'permission_level' => $permissionLevel,
                    'success_count' => $successCount
                ]);
                
                Db::commit();
                $this->success("成功设置 {$successCount} 个用户的权限");
            } else {
                Db::rollback();
                $this->error('权限设置失败');
            }
        } catch (\Exception $e) {
            Db::rollback();
            $this->error('权限设置失败: ' . $e->getMessage());
        }
    }
    
    /**
     * 获取可移入分组的密码条目（AJAX）
     * 需求: 3.2 - 密码条目分组分配
     */
    public function getAvailableEntries()
    {
        if (!$this->request->isAjax()) {
            $this->error('请求方式错误');
        }
        
        $groupId = $this->request->param('group_id');
        $userId = session('user_id');
        
        // 验证分组权限
        $group = GroupModel::where('id', $groupId)
                          ->where('owner_id', $userId)
                          ->find();
        
        if (!$group) {
            return json(['success' => false, 'message' => '分组不存在或无权限']);
        }
        
        // 获取用户的未分组或其他分组的密码条目
        $entries = Db::name('entries')
                    ->where('user_id', $userId)
                    ->where(function($query) use ($groupId) {
                        $query->whereNull('group_id')
                              ->whereOr('group_id', '<>', $groupId);
                    })
                    ->field('id,site_name,site_url,username')
                    ->order('created_at desc')
                    ->select();
        
        return json([
            'success' => true,
            'entries' => $entries
        ]);
    }
    
    /**
     * 将密码条目移入分组
     * 需求: 3.2 - 密码条目分组分配
     */
    public function moveEntriesToGroup()
    {
        if (!$this->request->isPost()) {
            $this->error('请求方式错误');
        }
        
        $groupId = $this->request->param('group_id');
        $entryIds = $this->request->param('entry_ids', []);
        $userId = session('user_id');
        
        if (empty($entryIds) || !is_array($entryIds)) {
            $this->error('请选择要移入的条目');
        }
        
        // 验证分组权限
        $group = GroupModel::where('id', $groupId)
                          ->where('owner_id', $userId)
                          ->find();
        
        if (!$group) {
            $this->error('分组不存在或无权限');
        }
        
        // 验证条目所有权并更新分组
        $count = Db::name('entries')
                   ->where('id', 'in', $entryIds)
                   ->where('user_id', $userId)
                   ->update(['group_id' => $groupId]);
        
        if ($count > 0) {
            // 记录操作日志
            $this->logOperation('move_to_group', 'entry', implode(',', $entryIds), [
                'group_id' => $groupId,
                'count' => $count
            ]);
            
            $this->success("成功移入 {$count} 个密码条目");
        } else {
            $this->error('移入失败，请检查条目权限');
        }
    }
    
    /**
     * 从分组中移出密码条目
     * 需求: 3.2 - 密码条目分组管理
     */
    public function removeFromGroup()
    {
        if (!$this->request->isPost()) {
            $this->error('请求方式错误');
        }
        
        $entryId = $this->request->param('entry_id');
        $groupId = $this->request->param('group_id');
        $userId = session('user_id');
        
        // 验证分组权限
        $group = GroupModel::where('id', $groupId)
                          ->where('owner_id', $userId)
                          ->find();
        
        if (!$group) {
            $this->error('分组不存在或无权限');
        }
        
        // 验证条目所有权并移出分组
        $count = Db::name('entries')
                   ->where('id', $entryId)
                   ->where('user_id', $userId)
                   ->where('group_id', $groupId)
                   ->update(['group_id' => null]);
        
        if ($count > 0) {
            // 记录操作日志
            $this->logOperation('remove_from_group', 'entry', $entryId, [
                'group_id' => $groupId
            ]);
            
            $this->success('密码条目已从分组中移出');
        } else {
            $this->error('移出失败，请检查条目权限');
        }
    }
    
    /**
     * 记录操作日志
     * @param string $action 操作类型
     * @param string $resourceType 资源类型
     * @param mixed $resourceId 资源ID
     * @param array $extra 额外信息
     */
    private function logOperation($action, $resourceType, $resourceId, $extra = [])
    {
        try {
            $logData = [
                'user_id' => session('user_id'),
                'action' => $action,
                'resource_type' => $resourceType,
                'resource_id' => $resourceId,
                'ip_address' => $this->request->ip(),
                'user_agent' => $this->request->header('User-Agent'),
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            // 如果有额外信息，序列化存储
            if (!empty($extra)) {
                $logData['extra_data'] = json_encode($extra);
            }
            
            Db::name('operation_logs')->insert($logData);
        } catch (\Exception $e) {
            // 日志记录失败不影响主要功能
        }
    }
}