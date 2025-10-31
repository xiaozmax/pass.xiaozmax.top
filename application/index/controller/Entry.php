<?php
namespace app\index\controller;

use app\common\model\Entry as EntryModel;
use app\common\model\Group;
use app\common\service\EncryptionService;
use think\Controller;
use think\Request;
use think\Db;

/**
 * 密码条目控制器
 * 需求: 2.1, 2.2, 2.3, 2.4 - 密码条目CRUD操作
 */
class Entry extends Controller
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
     * 密码条目列表页面
     * 需求: 2.4 - 查看密码条目列表
     */
    public function index()
    {
        $userId = session('user_id');
        $keyword = $this->request->param('keyword', '');
        $groupId = $this->request->param('group_id', '');
        $page = $this->request->param('page', 1);
        
        // 构建查询
        $query = EntryModel::search($keyword, $userId, $groupId === '' ? null : $groupId);
        
        // 分页
        $entries = $query->with(['group'])->paginate(15, false, [
            'query' => $this->request->param()
        ]);
        
        // 获取用户的分组列表
        $groups = Group::where('owner_id', $userId)->select();
        
        // 获取统计信息
        $stats = EntryModel::getUserStats($userId);
        
        $this->assign([
            'entries' => $entries,
            'groups' => $groups,
            'keyword' => $keyword,
            'group_id' => $groupId,
            'stats' => $stats
        ]);
        
        return $this->fetch();
    }
    
    /**
     * 创建密码条目页面
     * 需求: 2.1 - 创建密码条目
     */
    public function create()
    {
        // 添加调试信息
        $debugInfo = [
            'controller' => 'Entry',
            'action' => 'create',
            'method' => $this->request->method(),
            'url' => $this->request->url(),
            'pathinfo' => $this->request->pathinfo()
        ];
        
        $userId = session('user_id');
        
        // 获取用户的分组列表
        $groups = Group::where('owner_id', $userId)->select();
        
        $this->assign([
            'groups' => $groups,
            'debugInfo' => $debugInfo
        ]);
        
        return $this->fetch('create');
    }
    
    /**
     * 保存新密码条目
     * 需求: 2.1 - 创建密码条目
     */
    public function store()
    {
        if (!$this->request->isPost()) {
            $this->error('请求方式错误');
        }
        
        $userId = session('user_id');
        $data = $this->request->post();
        
        // 验证数据
        $validate = validate('Entry');
        if (!$validate->check($data)) {
            $this->error($validate->getError());
        }
        
        // 创建条目
        $entry = new EntryModel();
        $entry->user_id = $userId;
        $entry->group_id = $data['group_id'] ?: null;
        $entry->site_name = $data['site_name'];
        $entry->site_url = $data['site_url'];
        $entry->username = $data['username'];
        $entry->notes = $data['notes'] ?? '';
        
        // 加密密码
        $encryptionService = new EncryptionService();
        $encryptedPassword = $encryptionService->encrypt($data['password']);
        if ($encryptedPassword === false) {
            $this->error('密码加密失败');
        }
        
        $entry->password_encrypted = $encryptedPassword;
        
        if ($entry->save()) {
            // 记录操作日志
            $this->logOperation('create', 'entry', $entry->id);
            
            $this->success('密码条目创建成功', '/entry/index');
        } else {
            $this->error('密码条目创建失败');
        }
    }
    
    /**
     * 编辑密码条目页面
     * 需求: 2.2 - 编辑密码条目
     */
    public function edit()
    {
        $id = $this->request->param('id');
        $userId = session('user_id');
        
        $entry = EntryModel::where('id', $id)
                          ->where('user_id', $userId)
                          ->find();
        
        if (!$entry) {
            $this->error('密码条目不存在或无权限访问');
        }
        
        // 获取用户的分组列表
        $groups = Group::where('owner_id', $userId)->select();
        
        // 解密密码用于编辑
        $encryptionService = new EncryptionService();
        $decryptedPassword = $encryptionService->decrypt($entry->password_encrypted);
        
        $this->assign([
            'entry' => $entry,
            'groups' => $groups,
            'decrypted_password' => $decryptedPassword
        ]);
        
        return $this->fetch('edit');
    }
    
    /**
     * 更新密码条目
     * 需求: 2.2 - 编辑密码条目
     */
    public function update()
    {
        if (!$this->request->isPost()) {
            $this->error('请求方式错误');
        }
        
        $id = $this->request->param('id');
        $userId = session('user_id');
        $data = $this->request->post();
        
        $entry = EntryModel::where('id', $id)
                          ->where('user_id', $userId)
                          ->find();
        
        if (!$entry) {
            $this->error('密码条目不存在或无权限访问');
        }
        
        // 验证数据
        $validate = validate('Entry');
        if (!$validate->check($data)) {
            $this->error($validate->getError());
        }
        
        // 更新条目
        $entry->group_id = $data['group_id'] ?: null;
        $entry->site_name = $data['site_name'];
        $entry->site_url = $data['site_url'];
        $entry->username = $data['username'];
        $entry->notes = $data['notes'] ?? '';
        
        // 如果密码有变化，重新加密
        if (!empty($data['password'])) {
            $encryptionService = new EncryptionService();
            $encryptedPassword = $encryptionService->encrypt($data['password']);
            if ($encryptedPassword === false) {
                $this->error('密码加密失败');
            }
            $entry->password_encrypted = $encryptedPassword;
        }
        
        if ($entry->save()) {
            // 记录操作日志
            $this->logOperation('update', 'entry', $entry->id);
            
            $this->success('密码条目更新成功', '/entry/index');
        } else {
            $this->error('密码条目更新失败');
        }
    }
    
    /**
     * 查看密码条目详情
     * 需求: 2.4 - 查看密码条目
     */
    public function view()
    {
        $id = $this->request->param('id');
        $userId = session('user_id');
        
        $entry = EntryModel::where('id', $id)->with(['group'])->find();
        
        if (!$entry) {
            $this->error('密码条目不存在');
        }
        
        // 检查访问权限
        if (!$entry->checkUserAccess($userId)) {
            $this->error('无权限访问此密码条目');
        }
        
        // 解密密码
        $encryptionService = new EncryptionService();
        $decryptedPassword = $encryptionService->decrypt($entry->password_encrypted);
        
        // 记录查看日志
        $this->logOperation('view', 'entry', $entry->id);
        
        $this->assign([
            'entry' => $entry,
            'decrypted_password' => $decryptedPassword
        ]);
        
        return $this->fetch('view');
    }
    
    /**
     * 删除密码条目
     * 需求: 2.3 - 删除密码条目
     */
    public function delete()
    {
        $id = $this->request->param('id');
        $userId = session('user_id');
        
        $entry = EntryModel::where('id', $id)
                          ->where('user_id', $userId)
                          ->find();
        
        if (!$entry) {
            $this->error('密码条目不存在或无权限访问');
        }
        
        if ($entry->delete()) {
            // 记录操作日志
            $this->logOperation('delete', 'entry', $id);
            
            $this->success('密码条目删除成功');
        } else {
            $this->error('密码条目删除失败');
        }
    }
    
    /**
     * 获取密码（AJAX）
     * 需求: 2.4 - 安全查看密码
     */
    public function getPassword()
    {
        if (!$this->request->isAjax() && !$this->request->isPost()) {
            $this->error('请求方式错误');
        }
        
        $id = $this->request->param('id');
        $userId = session('user_id');
        
        $entry = EntryModel::where('id', $id)->find();
        
        if (!$entry) {
            return json(['success' => false, 'message' => '密码条目不存在']);
        }
        
        // 检查访问权限
        if (!$entry->checkUserAccess($userId)) {
            return json(['success' => false, 'message' => '无权限访问此密码条目']);
        }
        
        // 解密密码
        $encryptionService = new EncryptionService();
        $decryptedPassword = $encryptionService->decrypt($entry->password_encrypted);
        
        if ($decryptedPassword === false) {
            return json(['success' => false, 'message' => '密码解密失败']);
        }
        
        // 记录查看密码日志
        $this->logOperation('view_password', 'entry', $entry->id);
        
        return json([
            'success' => true,
            'password' => $decryptedPassword
        ]);
    }
    
    /**
     * 批量操作
     * 需求: 2.4 - 批量管理密码条目
     */
    public function batchAction()
    {
        if (!$this->request->isPost()) {
            $this->error('请求方式错误');
        }
        
        $action = $this->request->param('action');
        $entryIds = $this->request->param('entry_ids', []);
        $userId = session('user_id');
        
        if (empty($entryIds) || !is_array($entryIds)) {
            $this->error('请选择要操作的条目');
        }
        
        switch ($action) {
            case 'move_to_group':
                $groupId = $this->request->param('group_id');
                if (EntryModel::batchMoveToGroup($entryIds, $groupId, $userId)) {
                    $this->logOperation('batch_move', 'entry', implode(',', $entryIds));
                    $this->success('批量移动成功');
                } else {
                    $this->error('批量移动失败');
                }
                break;
                
            case 'delete':
                $count = EntryModel::where('id', 'in', $entryIds)
                                  ->where('user_id', $userId)
                                  ->delete();
                if ($count > 0) {
                    $this->logOperation('batch_delete', 'entry', implode(',', $entryIds));
                    $this->success("成功删除 {$count} 个条目");
                } else {
                    $this->error('删除失败');
                }
                break;
                
            default:
                $this->error('不支持的操作');
        }
    }
    
    /**
     * 从分组中移出条目（AJAX）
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
        
        $entry = EntryModel::where('id', $entryId)
                          ->where('user_id', $userId)
                          ->find();
        
        if (!$entry) {
            $this->error('密码条目不存在或无权限访问');
        }
        
        // 验证条目确实在指定分组中
        if ($entry->group_id != $groupId) {
            $this->error('条目不在指定分组中');
        }
        
        // 移出分组
        $entry->group_id = null;
        if ($entry->save()) {
            // 记录操作日志
            $this->logOperation('remove_from_group', 'entry', $entry->id);
            
            $this->success('密码条目已从分组中移出');
        } else {
            $this->error('移出失败');
        }
    }
    
    /**
     * 记录操作日志
     * @param string $action 操作类型
     * @param string $resourceType 资源类型
     * @param mixed $resourceId 资源ID
     */
    private function logOperation($action, $resourceType, $resourceId)
    {
        try {
            Db::name('operation_logs')->insert([
                'user_id' => session('user_id'),
                'action' => $action,
                'resource_type' => $resourceType,
                'resource_id' => $resourceId,
                'ip_address' => $this->request->ip(),
                'user_agent' => $this->request->header('User-Agent'),
                'created_at' => date('Y-m-d H:i:s')
            ]);
        } catch (\Exception $e) {
            // 日志记录失败不影响主要功能
        }
    }
}