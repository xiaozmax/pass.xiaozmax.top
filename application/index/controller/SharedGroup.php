<?php
namespace app\index\controller;

use app\common\model\Group;
use app\common\model\GroupPermission;
use app\common\model\User;
use app\common\service\PermissionService;
use app\http\middleware\Permission as PermissionMiddleware;
use think\Controller;

/**
 * 共享分组访问控制器
 * 需求: 5.1, 5.2, 5.3, 5.4 - 共享分组访问功能
 */
class SharedGroup extends Controller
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
     * 共享分组列表页面
     * 需求: 5.1 - 显示用户可访问的共享分组
     */
    public function index()
    {
        $userId = session('user_id');
        $keyword = $this->request->param('keyword', '');
        $permissionLevel = $this->request->param('permission_level', '');
        $page = $this->request->param('page', 1);
        
        // 获取用户可访问的分组
        $accessibleGroupsResult = PermissionService::getUserAccessibleGroups($userId);
        
        if (!$accessibleGroupsResult['success']) {
            $this->error($accessibleGroupsResult['message']);
        }
        
        $accessibleGroups = $accessibleGroupsResult['groups'];
        
        // 过滤掉用户拥有的分组，只显示被授权的分组
        $sharedGroups = array_filter($accessibleGroups, function($item) {
            return !$item['is_owner'];
        });
        
        // 应用搜索过滤
        if (!empty($keyword)) {
            $sharedGroups = array_filter($sharedGroups, function($item) use ($keyword) {
                $group = $item['group'];
                return stripos($group->name, $keyword) !== false || 
                       stripos($group->description, $keyword) !== false;
            });
        }
        
        // 应用权限级别过滤
        if (!empty($permissionLevel)) {
            $sharedGroups = array_filter($sharedGroups, function($item) use ($permissionLevel) {
                return $item['access_level'] === $permissionLevel;
            });
        }
        
        // 分页处理（手动分页）
        $total = count($sharedGroups);
        $perPage = 10;
        $offset = ($page - 1) * $perPage;
        $sharedGroups = array_slice($sharedGroups, $offset, $perPage);
        
        // 统计信息
        $stats = [
            'total' => $total,
            'accessible' => count(array_filter($accessibleGroupsResult['groups'], function($item) {
                return !$item['is_owner'] && $item['can_access'];
            })),
            'need_auth' => count(array_filter($accessibleGroupsResult['groups'], function($item) {
                return !$item['is_owner'] && !$item['can_access'];
            })),
            'by_level' => [
                'login_view' => count(array_filter($accessibleGroupsResult['groups'], function($item) {
                    return !$item['is_owner'] && $item['access_level'] === 'login_view';
                })),
                'verify_view' => count(array_filter($accessibleGroupsResult['groups'], function($item) {
                    return !$item['is_owner'] && $item['access_level'] === 'verify_view';
                })),
                'realname_view' => count(array_filter($accessibleGroupsResult['groups'], function($item) {
                    return !$item['is_owner'] && $item['access_level'] === 'realname_view';
                }))
            ]
        ];
        
        // 获取权限级别选项
        $permissionLevels = PermissionService::getPermissionLevelOptions();
        
        $this->assign([
            'sharedGroups' => $sharedGroups,
            'keyword' => $keyword,
            'permissionLevel' => $permissionLevel,
            'stats' => $stats,
            'permissionLevels' => $permissionLevels,
            'currentPage' => $page,
            'totalPages' => ceil($total / $perPage)
        ]);
        
        return $this->fetch();
    }
    
    /**
     * 查看共享分组详情
     * 需求: 5.1, 5.2, 5.3, 5.4 - 根据权限级别访问分组内容
     */
    public function view()
    {
        $groupId = $this->request->param('id');
        $userId = session('user_id');
        
        if (!$groupId) {
            $this->error('分组ID不能为空');
        }
        
        // 检查分组访问权限
        $accessCheck = PermissionService::checkGroupAccess($userId, $groupId);
        
        if (!$accessCheck['success'] || !$accessCheck['has_access']) {
            // 如果有重定向URL，进行重定向
            if (isset($accessCheck['redirect_url'])) {
                $this->redirect($accessCheck['redirect_url']);
            }
            $this->error($accessCheck['message'] ?? '无权限访问该分组');
        }
        
        // 获取分组信息
        $group = Group::with(['owner', 'entries' => function($query) {
                        $query->order('created_at desc');
                    }])
                    ->find($groupId);
        
        if (!$group) {
            $this->error('分组不存在');
        }
        
        // 获取用户权限信息
        $userPermission = null;
        if (!$accessCheck['is_owner']) {
            $userPermission = GroupPermission::getUserGroupPermission($groupId, $userId);
        }
        
        // 记录访问日志
        PermissionService::logPermissionAction($userId, 'view_shared_group', $groupId, null, [
            'access_level' => $accessCheck['user_level'],
            'is_owner' => $accessCheck['is_owner']
        ]);
        
        $this->assign([
            'group' => $group,
            'accessCheck' => $accessCheck,
            'userPermission' => $userPermission,
            'permissionLevels' => PermissionService::getPermissionLevelOptions()
        ]);
        
        return $this->fetch();
    }
    
    /**
     * 查看共享分组中的密码条目详情
     * 需求: 5.1, 5.2, 5.3, 5.4 - 根据权限级别查看密码条目
     */
    public function viewEntry()
    {
        $entryId = $this->request->param('entry_id');
        $groupId = $this->request->param('group_id');
        $userId = session('user_id');
        
        if (!$entryId || !$groupId) {
            return json(['success' => false, 'message' => '参数不完整']);
        }
        
        // 检查分组访问权限
        $accessCheck = PermissionService::checkGroupAccess($userId, $groupId);
        
        if (!$accessCheck['success'] || !$accessCheck['has_access']) {
            return json([
                'success' => false,
                'message' => $accessCheck['message'] ?? '无权限访问该分组',
                'redirect_url' => $accessCheck['redirect_url'] ?? null
            ]);
        }
        
        // 获取密码条目
        $entry = \app\common\model\Entry::where('id', $entryId)
                                       ->where('group_id', $groupId)
                                       ->find();
        
        if (!$entry) {
            return json(['success' => false, 'message' => '密码条目不存在']);
        }
        
        // 解密密码
        try {
            $encryptionService = new \app\common\service\EncryptionService();
            $decryptedPassword = $encryptionService->decrypt($entry->password_encrypted);
        } catch (\Exception $e) {
            return json(['success' => false, 'message' => '密码解密失败']);
        }
        
        // 记录查看日志
        PermissionService::logPermissionAction($userId, 'view_shared_entry', $groupId, null, [
            'entry_id' => $entryId,
            'access_level' => $accessCheck['user_level']
        ]);
        
        return json([
            'success' => true,
            'entry' => [
                'id' => $entry->id,
                'site_name' => $entry->site_name,
                'site_url' => $entry->site_url,
                'username' => $entry->username,
                'password' => $decryptedPassword,
                'notes' => $entry->notes,
                'created_at' => $entry->created_at->format('Y-m-d H:i:s'),
                'updated_at' => $entry->updated_at->format('Y-m-d H:i:s')
            ],
            'access_info' => [
                'level' => $accessCheck['user_level'],
                'is_owner' => $accessCheck['is_owner']
            ]
        ]);
    }
    
    /**
     * 身份验证页面（用于verify_view权限级别）
     * 需求: 5.2 - 额外身份验证
     */
    public function verify()
    {
        $groupId = $this->request->param('group_id');
        $returnUrl = $this->request->param('return_url', '');
        
        if (!$groupId) {
            $this->error('分组ID不能为空');
        }
        
        // 检查用户是否有该分组的verify_view权限
        $userId = session('user_id');
        $permission = GroupPermission::getUserGroupPermission($groupId, $userId);
        
        if (!$permission || $permission->permission_level !== 'verify_view') {
            $this->error('无需进行身份验证或权限不足');
        }
        
        $group = Group::find($groupId);
        if (!$group) {
            $this->error('分组不存在');
        }
        
        $this->assign([
            'group' => $group,
            'returnUrl' => $returnUrl
        ]);
        
        return $this->fetch();
    }
    
    /**
     * 处理身份验证
     * 需求: 5.2 - 额外身份验证处理
     */
    public function doVerify()
    {
        if (!$this->request->isPost()) {
            return json(['success' => false, 'message' => '请求方式错误']);
        }
        
        $groupId = $this->request->param('group_id');
        $password = $this->request->param('password');
        $returnUrl = $this->request->param('return_url', '');
        $userId = session('user_id');
        
        if (!$groupId || !$password) {
            return json(['success' => false, 'message' => '参数不完整']);
        }
        
        // 验证用户密码
        $user = User::find($userId);
        if (!$user || !password_verify($password, $user->password_hash)) {
            return json(['success' => false, 'message' => '密码验证失败']);
        }
        
        // 检查用户是否有该分组的verify_view权限
        $permission = GroupPermission::getUserGroupPermission($groupId, $userId);
        if (!$permission || $permission->permission_level !== 'verify_view') {
            return json(['success' => false, 'message' => '权限验证失败']);
        }
        
        // 设置验证状态（1小时有效）
        session('verified_at', time());
        session('verified_for_group_' . $groupId, time());
        
        // 记录验证日志
        PermissionService::logPermissionAction($userId, 'verify_for_group', $groupId, null, [
            'verification_time' => date('Y-m-d H:i:s')
        ]);
        
        $redirectUrl = $returnUrl ?: url('shared_group/view', ['id' => $groupId]);
        
        return json([
            'success' => true,
            'message' => '身份验证成功',
            'redirect_url' => $redirectUrl
        ]);
    }
    
    /**
     * 实名认证提示页面
     * 需求: 5.3 - 实名认证要求
     */
    public function realnameRequired()
    {
        $groupId = $this->request->param('group_id');
        $returnUrl = $this->request->param('return_url', '');
        
        if (!$groupId) {
            $this->error('分组ID不能为空');
        }
        
        // 检查用户是否有该分组的realname_view权限
        $userId = session('user_id');
        $permission = GroupPermission::getUserGroupPermission($groupId, $userId);
        
        if (!$permission || $permission->permission_level !== 'realname_view') {
            $this->error('无需进行实名认证或权限不足');
        }
        
        $group = Group::find($groupId);
        if (!$group) {
            $this->error('分组不存在');
        }
        
        $user = User::find($userId);
        
        $this->assign([
            'group' => $group,
            'user' => $user,
            'returnUrl' => $returnUrl
        ]);
        
        return $this->fetch();
    }
    
    /**
     * 获取用户的共享分组统计信息（AJAX）
     */
    public function getStats()
    {
        if (!$this->request->isAjax()) {
            return json(['success' => false, 'message' => '请求方式错误']);
        }
        
        $userId = session('user_id');
        
        // 获取用户可访问的分组
        $accessibleGroupsResult = PermissionService::getUserAccessibleGroups($userId);
        
        if (!$accessibleGroupsResult['success']) {
            return json(['success' => false, 'message' => $accessibleGroupsResult['message']]);
        }
        
        $accessibleGroups = $accessibleGroupsResult['groups'];
        
        // 统计信息
        $stats = [
            'total_shared' => count(array_filter($accessibleGroups, function($item) {
                return !$item['is_owner'];
            })),
            'accessible_now' => count(array_filter($accessibleGroups, function($item) {
                return !$item['is_owner'] && $item['can_access'];
            })),
            'need_verification' => count(array_filter($accessibleGroups, function($item) {
                return !$item['is_owner'] && !$item['can_access'];
            })),
            'by_level' => [
                'login_view' => count(array_filter($accessibleGroups, function($item) {
                    return !$item['is_owner'] && $item['access_level'] === 'login_view';
                })),
                'verify_view' => count(array_filter($accessibleGroups, function($item) {
                    return !$item['is_owner'] && $item['access_level'] === 'verify_view';
                })),
                'realname_view' => count(array_filter($accessibleGroups, function($item) {
                    return !$item['is_owner'] && $item['access_level'] === 'realname_view';
                }))
            ],
            'total_entries' => 0
        ];
        
        // 计算可访问的密码条目总数
        foreach ($accessibleGroups as $item) {
            if (!$item['is_owner'] && $item['can_access']) {
                $stats['total_entries'] += $item['group']->entry_count ?? 0;
            }
        }
        
        return json([
            'success' => true,
            'stats' => $stats
        ]);
    }
    
    /**
     * 检查分组访问状态（AJAX）
     */
    public function checkAccess()
    {
        if (!$this->request->isAjax()) {
            return json(['success' => false, 'message' => '请求方式错误']);
        }
        
        $groupId = $this->request->param('group_id');
        $userId = session('user_id');
        
        if (!$groupId) {
            return json(['success' => false, 'message' => '分组ID不能为空']);
        }
        
        // 检查分组访问权限
        $accessCheck = PermissionService::checkGroupAccess($userId, $groupId);
        
        return json([
            'success' => true,
            'access_check' => $accessCheck
        ]);
    }
    
    /**
     * 快速访问分组（处理权限验证后的重定向）
     */
    public function quickAccess()
    {
        $groupId = $this->request->param('id');
        $userId = session('user_id');
        
        if (!$groupId) {
            $this->error('分组ID不能为空');
        }
        
        // 检查分组访问权限
        $accessCheck = PermissionService::checkGroupAccess($userId, $groupId);
        
        if (!$accessCheck['success']) {
            $this->error($accessCheck['message']);
        }
        
        if (!$accessCheck['has_access']) {
            // 根据错误类型进行相应的重定向
            switch ($accessCheck['error_code']) {
                case 'VERIFICATION_REQUIRED':
                    $this->redirect('shared_group/verify', [
                        'group_id' => $groupId,
                        'return_url' => url('shared_group/view', ['id' => $groupId])
                    ]);
                    break;
                    
                case 'REALNAME_REQUIRED':
                    $this->redirect('shared_group/realname_required', [
                        'group_id' => $groupId,
                        'return_url' => url('shared_group/view', ['id' => $groupId])
                    ]);
                    break;
                    
                default:
                    $this->error($accessCheck['message']);
            }
        }
        
        // 有权限，直接跳转到分组详情页
        $this->redirect('shared_group/view', ['id' => $groupId]);
    }
}