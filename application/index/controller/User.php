<?php
namespace app\index\controller;

use app\common\model\User as UserModel;
use app\common\service\SessionService;
use app\common\service\TencentAuthService;
use app\common\service\SecurityMonitorService;
use app\common\service\AlertService;
use app\common\service\LogService;
use think\Controller;
use think\Request;
use think\Session;
use think\Validate;
use think\Config;

/**
 * 用户控制器
 * 需求: 1.1 - 用户注册和登录功能
 */
class User extends Controller
{
    /**
     * 会话超时时间（秒）
     */
    const SESSION_TIMEOUT = 7200; // 2小时
    
    /**
     * 构造函数 - 检查会话状态
     */
    public function __construct()
    {
        parent::__construct();
        $this->checkSessionTimeout();
    }
    
    /**
     * 检查会话超时
     */
    private function checkSessionTimeout()
    {
        $loginTime = Session::get('login_time');
        $userId = Session::get('user_id');
        
        if ($userId && $loginTime) {
            // 检查是否超时
            if (time() - $loginTime > self::SESSION_TIMEOUT) {
                $this->logout();
                return;
            }
            
            // 更新最后活动时间
            Session::set('last_activity', time());
        }
    }
    
    /**
     * 更新会话活动时间
     */
    private function updateSessionActivity()
    {
        if (Session::has('user_id')) {
            Session::set('last_activity', time());
        }
    }
    /**
     * 用户注册页面
     * @return mixed
     */
    public function register()
    {
        return $this->fetch('register');
    }
    
    /**
     * 处理用户注册
     * @param Request $request
     * @return mixed
     */
    public function doRegister(Request $request)
    {
        // 详细调试信息
        trace('=== 开始注册流程 ===', 'info');
        trace('请求方法: ' . $request->method(), 'info');
        trace('请求URL: ' . $request->url(), 'info');
        trace('请求头: ' . json_encode($request->header()), 'info');
        
        if (!$request->isPost()) {
            trace('请求方式错误，不是POST', 'error');
            return $this->error('请求方式错误');
        }
        
        $data = $request->post();
        trace('POST数据: ' . json_encode($data), 'info');
        
        // 验证输入数据
        $validate = new Validate([
            'username' => 'require|length:3,50|alphaNum|unique:users',
            'email' => 'require|email|unique:users',
            'password' => 'require|length:6,50',
            'confirm_password' => 'require|confirm:password',
        ], [
            'username.require' => '用户名不能为空',
            'username.length' => '用户名长度必须在3-50个字符之间',
            'username.alphaNum' => '用户名只能包含字母和数字',
            'username.unique' => '用户名已存在',
            'email.require' => '邮箱不能为空',
            'email.email' => '邮箱格式不正确',
            'email.unique' => '邮箱已存在',
            'password.require' => '密码不能为空',
            'password.length' => '密码长度必须在6-50个字符之间',
            'confirm_password.require' => '确认密码不能为空',
            'confirm_password.confirm' => '两次输入的密码不一致',
        ]);
        
        if (!$validate->check($data)) {
            return $this->error($validate->getError());
        }
        
        try {
            // 调试信息
            trace('开始创建用户，数据：' . json_encode($data), 'info');
            
            // 创建用户
            $user = new UserModel();
            $userData = [
                'username' => $data['username'],
                'email' => $data['email'],
                'password_hash' => $data['password'], // 模型会自动哈希
            ];
            
            trace('准备保存的用户数据：' . json_encode($userData), 'info');
            
            $result = $user->save($userData);

            trace('保存结果：' . ($result ? '成功' : '失败'), 'info');
            
            if ($result) {
                try {
                    $userId = $user->id;
                    trace('用户创建成功，ID：' . $userId, 'info');
                } catch (\Exception $e) {
                    trace('获取用户ID时异常：' . $e->getMessage(), 'error');
                }
                
                // 注册成功，返回成功页面
                $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>注册成功</title>
    <meta http-equiv="refresh" content="3;url=/auth/login">
</head>
<body>
    <div style="text-align:center; margin-top:100px;">
        <h2>注册成功！</h2>
        <p>您的账户已创建成功，3秒后自动跳转到登录页面...</p>
        <p><a href="/auth/login">立即登录</a></p>
    </div>
</body>
</html>';
                return response($html);
            } else {
                // 获取详细的错误信息
                $error = $user->getError();
                trace('用户创建失败，错误：' . ($error ?: '无错误信息'), 'error');
                
                // 获取数据库错误信息
                $dbError = db()->getError();
                trace('数据库错误：' . ($dbError ?: '无数据库错误'), 'error');
                
                // 获取最后执行的SQL
                $lastSql = db()->getLastSql();
                trace('最后执行的SQL：' . $lastSql, 'error');
                
                if ($error) {
                    return $this->error('注册失败a：' . $error);
                } else if ($dbError) {
                    return $this->error('注册失败b：' . $dbError);
                } else {
                    return $this->error('注册失败，数据保存失败，请检查数据库连接和表结构');
                }
            }
            
        } catch (\Exception $e) {
            trace('用户创建异常：' . $e->getMessage(), 'error');
            error_log(json_encode($e->getMessage()));
            return $this->error('注册失败c：' . $e->getMessage());
        }
    }
    
    /**
     * 用户登录页面
     * @return mixed
     */
    public function login()
    {
        // 如果已登录，跳转到首页
        if (Session::has('user_id')) {
            return $this->redirect('/dashboard');
        }
        
        return $this->fetch('login');
    }
    
    /**
     * 处理用户登录
     * @param Request $request
     * @return mixed
     */
    public function doLogin(Request $request)
    {
        if (!$request->isPost()) {
            return $this->error('请求方式错误');
        }
        
        $data = $request->post();
        $ipAddress = $request->ip();
        
        // 验证输入数据
        $validate = new Validate([
            'login' => 'require',
            'password' => 'require',
        ], [
            'login.require' => '用户名或邮箱不能为空',
            'password.require' => '密码不能为空',
        ]);
        
        if (!$validate->check($data)) {
            return $this->error($validate->getError());
        }
        
        try {
            // 查找用户（支持用户名或邮箱登录）
            $user = UserModel::where('username', $data['login'])
                ->whereOr('email', $data['login'])
                ->find();
            
            if (!$user) {
                // 记录登录失败日志
                $this->logUserAction('login_failed', 'system', 0, [
                    'login_attempt' => $data['login'],
                    'reason' => 'user_not_found',
                ]);
                
                // 检测登录异常
                $this->detectLoginAbnormality(0, $ipAddress, false);
                
                return $this->error('用户不存在');
            }
            
            // 验证密码
            if (!$user->verifyPassword($data['password'])) {
                // 记录登录失败日志
                $this->logUserAction('login_failed', 'system', $user->id, [
                    'login_attempt' => $data['login'],
                    'reason' => 'password_incorrect',
                ]);
                
                // 检测登录异常
                $this->detectLoginAbnormality($user->id, $ipAddress, false);
                
                return $this->error('密码错误');
            }
            
            // 设置会话
            $this->setUserSession($user);
            
            // 记录登录成功日志
            $this->logUserAction('login', 'user', $user->id);
            
            // 检测登录异常（成功登录也需要检测，比如异常IP）
            $this->detectLoginAbnormality($user->id, $ipAddress, true);
            
            // 登录成功，返回成功页面
            $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>登录成功</title>
    <meta http-equiv="refresh" content="2;url=/dashboard">
</head>
<body>
    <div style="text-align:center; margin-top:100px;">
        <h2>登录成功！</h2>
        <p>欢迎回来，2秒后自动跳转到仪表板...</p>
        <p><a href="/dashboard">立即进入</a></p>
    </div>
</body>
</html>';
            return response($html);
            
        } catch (\Exception $e) {
            return $this->error('登录失败：' . $e->getMessage());
        }
    }
    
    /**
     * 用户登出
     * @return mixed
     */
    public function logout()
    {
        $userId = Session::get('user_id');
        
        // 记录登出日志
        if ($userId) {
            $this->logUserAction('logout', 'user', $userId);
        }
        
        // 清除会话
        Session::clear();
        
        // 退出登录成功，返回成功页面
        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>退出登录</title>
    <meta http-equiv="refresh" content="2;url=/auth/login">
</head>
<body>
    <div style="text-align:center; margin-top:100px;">
        <h2>已退出登录</h2>
        <p>您已安全退出，2秒后自动跳转到登录页面...</p>
        <p><a href="/auth/login">立即登录</a></p>
    </div>
</body>
</html>';
        return response($html);
    }
    
    /**
     * 设置用户会话
     * @param UserModel $user
     */
    private function setUserSession($user)
    {
        Session::set('user_id', $user->id);
        Session::set('username', $user->username);
        Session::set('email', $user->email);
        Session::set('real_name', $user->real_name);
        Session::set('is_real_name_verified', $user->is_real_name_verified);
        Session::set('is_face_verified', $user->is_face_verified);
        Session::set('login_time', time());
        Session::set('last_activity', time());
        Session::set('login_ip', $this->request->ip());
        Session::set('user_agent', $this->request->header('User-Agent'));
    }
    
    /**
     * 检查用户是否已登录
     * @return bool
     */
    public function isLoggedIn()
    {
        return Session::has('user_id') && Session::get('user_id') > 0;
    }
    
    /**
     * 获取当前登录用户
     * @return UserModel|null
     */
    public function getCurrentUser()
    {
        $userId = Session::get('user_id');
        if ($userId) {
            return UserModel::get($userId);
        }
        return null;
    }
    
    /**
     * 记录用户操作日志
     * @param string $action
     * @param string $resourceType
     * @param int $resourceId
     
    private function logUserAction($action, $resourceType, $resourceId = null)
    {
        try {
            $logData = [
                'user_id' => Session::get('user_id', 0),
                'action' => $action,
                'resource_type' => $resourceType,
                'resource_id' => $resourceId,
                'ip_address' => $this->request->ip(),
                'user_agent' => $this->request->header('User-Agent'),
            ];
            
            // 这里应该调用日志服务，暂时先注释
            // LogService::record($logData);
            
        } catch (\Exception $e) {
            // 日志记录失败不应影响主要功能
            trace('日志记录失败: ' . $e->getMessage(), 'error');
        }
    }*/
    
    /**
     * 用户资料页面
     * @return mixed
     */
    public function profile()
    {
        $userId = Session::get('user_id');
        if (!$userId) {
            return $this->redirect('/auth/login');
        }
        
        $user = UserModel::get($userId);
        if (!$user) {
            return $this->error('用户不存在');
        }
        
        $this->assign('user', $user);
        return $this->fetch();
    }
    
    /**
     * 更新用户资料
     * @param Request $request
     * @return mixed
     */
    public function updateProfile(Request $request)
    {
        $userId = Session::get('user_id');
        if (!$userId) {
            return $this->error('请先登录');
        }
        
        if (!$request->isPost()) {
            return $this->error('请求方式错误');
        }
        
        $data = $request->post();
        
        // 验证输入数据
        $validate = new Validate([
            'email' => 'email|unique:users,email,' . $userId,
            'real_name' => 'length:2,50|chs',
        ], [
            'email.email' => '邮箱格式不正确',
            'email.unique' => '邮箱已存在',
            'real_name.length' => '真实姓名长度必须在2-50个字符之间',
            'real_name.chs' => '真实姓名只能包含中文字符',
        ]);
        
        if (!$validate->check($data)) {
            return $this->error($validate->getError());
        }
        
        try {
            $user = UserModel::get($userId);
            if (!$user) {
                return $this->error('用户不存在');
            }
            
            // 只更新允许的字段
            $updateData = [];
            if (isset($data['email']) && !empty($data['email'])) {
                $updateData['email'] = $data['email'];
            }
            if (isset($data['real_name']) && !empty($data['real_name'])) {
                $updateData['real_name'] = $data['real_name'];
            }
            
            if (!empty($updateData)) {
                $result = $user->save($updateData);
                if ($result) {
                    // 更新会话中的邮箱
                    if (isset($updateData['email'])) {
                        Session::set('email', $updateData['email']);
                    }
                    // 资料更新成功
                    $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>更新成功</title>
    <meta http-equiv="refresh" content="2;url=/user/profile">
</head>
<body>
    <div style="text-align:center; margin-top:100px;">
        <h2>资料更新成功！</h2>
        <p>您的个人资料已更新，2秒后自动返回...</p>
        <p><a href="/user/profile">返回个人资料</a></p>
    </div>
</body>
</html>';
                    return response($html);
                } else {
                    return $this->error('资料更新失败');
                }
            } else {
                return $this->error('没有需要更新的数据');
            }
            
        } catch (\Exception $e) {
            return $this->error('更新失败：' . $e->getMessage());
        }
    }
    
    /**
     * 检查会话状态 (AJAX)
     * @return mixed
     */
    public function checkSession()
    {
        $status = SessionService::checkSessionStatus();
        return json([
            'success' => true,
            'data' => $status
        ]);
    }
    
    /**
     * 延长会话 (AJAX)
     * @return mixed
     */
    public function extendSession()
    {
        $result = SessionService::extendSession();
        
        if ($result) {
            return json([
                'success' => true,
                'message' => '会话已延长',
                'data' => SessionService::getSessionInfo()
            ]);
        } else {
            return json([
                'success' => false,
                'message' => '会话延长失败，请重新登录'
            ], 401);
        }
    }
    
    /**
     * 获取会话信息 (AJAX)
     * @return mixed
     */
    public function getSessionInfo()
    {
        $sessionInfo = SessionService::getSessionInfo();
        
        if ($sessionInfo) {
            return json([
                'success' => true,
                'data' => $sessionInfo
            ]);
        } else {
            return json([
                'success' => false,
                'message' => '用户未登录'
            ], 401);
        }
    }
    
    /**
     * 实名认证页面
     * @return mixed
     */
    public function realNameAuth()
    {
        $userId = Session::get('user_id');
        if (!$userId) {
            return $this->redirect('/auth/login');
        }
        
        $user = UserModel::get($userId);
        if (!$user) {
            return $this->error('用户不存在');
        }
        
        // 如果已经实名认证，跳转到个人资料页面
        if ($user->is_real_name_verified) {
            return $this->redirect('/user/profile')->with('info', '您已完成实名认证');
        }
        
        $this->assign('user', $user);
        return $this->fetch();
    }
    
    /**
     * 处理实名认证
     * @param Request $request
     * @return mixed
     */
    public function doRealNameAuth(Request $request)
    {
        $userId = Session::get('user_id');
        if (!$userId) {
            return $this->error('请先登录');
        }
        
        if (!$request->isPost()) {
            return $this->error('请求方式错误');
        }
        
        $data = $request->post();
        
        // 验证输入数据
        $validate = new Validate([
            'real_name' => 'require|length:2,50|chs',
            'id_card_number' => 'require|length:15,18|alphaNum',
            'id_card_front' => 'require',
            'id_card_back' => 'require',
        ], [
            'real_name.require' => '真实姓名不能为空',
            'real_name.length' => '真实姓名长度必须在2-50个字符之间',
            'real_name.chs' => '真实姓名只能包含中文字符',
            'id_card_number.require' => '身份证号码不能为空',
            'id_card_number.length' => '身份证号码长度不正确',
            'id_card_number.alphaNum' => '身份证号码格式不正确',
            'id_card_front.require' => '请上传身份证正面照片',
            'id_card_back.require' => '请上传身份证反面照片',
        ]);
        
        if (!$validate->check($data)) {
            return $this->error($validate->getError());
        }
        
        try {
            $tencentAuth = new TencentAuthService();
            
            // 身份证正面OCR识别
            $frontResult = $tencentAuth->idCardOCR($data['id_card_front'], 'FRONT');
            if (!$frontResult['success']) {
                return $this->error('身份证正面识别失败: ' . $frontResult['message']);
            }
            
            // 身份证反面OCR识别
            $backResult = $tencentAuth->idCardOCR($data['id_card_back'], 'BACK');
            if (!$backResult['success']) {
                return $this->error('身份证反面识别失败: ' . $backResult['message']);
            }
            
            // 验证OCR结果与用户输入是否一致
            $ocrName = $frontResult['data']['name'];
            $ocrIdNumber = $frontResult['data']['id_number'];
            
            if ($ocrName !== $data['real_name'] || $ocrIdNumber !== $data['id_card_number']) {
                return $this->error('身份证信息与输入信息不符，请检查后重试');
            }
            
            // 调用实名认证API
            $authResult = $tencentAuth->realNameAuth($data['real_name'], $data['id_card_number']);
            if (!$authResult['success']) {
                return $this->error('实名认证失败: ' . $authResult['message']);
            }
            
            if (!$authResult['data']['verified']) {
                return $this->error('实名认证未通过: ' . $authResult['data']['description']);
            }
            
            // 更新用户信息
            $user = UserModel::get($userId);
            $updateData = [
                'real_name' => $data['real_name'],
                'id_card_number' => $data['id_card_number'],
                'is_real_name_verified' => true,
                'tencent_verify_token' => $authResult['data']['verify_token']
            ];
            
            $result = $user->save($updateData);
            
            if ($result) {
                // 更新会话信息
                Session::set('real_name', $data['real_name']);
                Session::set('is_real_name_verified', true);
                
                // 记录操作日志
                $this->logUserAction('real_name_auth', 'user', $userId);
                
                // 实名认证成功
                $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>实名认证成功</title>
    <meta http-equiv="refresh" content="3;url=/user/profile">
</head>
<body>
    <div style="text-align:center; margin-top:100px;">
        <h2>实名认证成功！</h2>
        <p>您的身份信息已通过验证，3秒后自动返回个人资料页面...</p>
        <p><a href="/user/profile">返回个人资料</a></p>
    </div>
</body>
</html>';
                return response($html);
            } else {
                return $this->error('认证信息保存失败');
            }
            
        } catch (\Exception $e) {
            return $this->error('实名认证失败：' . $e->getMessage());
        }
    }
    
    /**
     * 人脸认证页面
     * @return mixed
     */
    public function faceAuth()
    {
        $userId = Session::get('user_id');
        if (!$userId) {
            return $this->redirect('/auth/login');
        }
        
        $user = UserModel::get($userId);
        if (!$user) {
            return $this->error('用户不存在');
        }
        
        // 检查是否已完成实名认证
        if (!$user->is_real_name_verified) {
            return $this->redirect('/user/realname-auth')->with('error', '请先完成实名认证');
        }
        
        // 如果已经人脸认证，跳转到个人资料页面
        if ($user->is_face_verified) {
            return $this->redirect('/user/profile')->with('info', '您已完成人脸认证');
        }
        
        $this->assign('user', $user);
        return $this->fetch();
    }
    
    /**
     * 处理人脸认证
     * @param Request $request
     * @return mixed
     */
    public function doFaceAuth(Request $request)
    {
        $userId = Session::get('user_id');
        if (!$userId) {
            return $this->error('请先登录');
        }
        
        if (!$request->isPost()) {
            return $this->error('请求方式错误');
        }
        
        $data = $request->post();
        
        // 验证输入数据
        $validate = new Validate([
            'face_image' => 'require',
        ], [
            'face_image.require' => '请上传人脸照片',
        ]);
        
        if (!$validate->check($data)) {
            return $this->error($validate->getError());
        }
        
        try {
            $user = UserModel::get($userId);
            if (!$user || !$user->is_real_name_verified) {
                return $this->error('请先完成实名认证');
            }
            
            $tencentAuth = new TencentAuthService();
            
            // 人脸识别验证
            $faceResult = $tencentAuth->faceVerify(
                $data['face_image'],
                $user->real_name,
                $user->id_card_number
            );
            
            if (!$faceResult['success']) {
                return $this->error('人脸识别失败: ' . $faceResult['message']);
            }
            
            if (!$faceResult['data']['verified']) {
                return $this->error('人脸识别未通过，相似度: ' . $faceResult['data']['similarity'] . '%');
            }
            
            // 上传头像
            $avatarResult = $tencentAuth->uploadAvatar($data['face_image'], $userId);
            
            // 更新用户信息
            $updateData = [
                'is_face_verified' => true,
            ];
            
            if ($avatarResult['success']) {
                $updateData['avatar_image_path'] = $avatarResult['data']['file_name'];
            }
            
            $result = $user->save($updateData);
            
            if ($result) {
                // 更新会话信息
                Session::set('is_face_verified', true);
                
                // 记录操作日志
                $this->logUserAction('face_auth', 'user', $userId);
                
                // 人脸认证成功
                $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>人脸认证成功</title>
    <meta http-equiv="refresh" content="3;url=/user/profile">
</head>
<body>
    <div style="text-align:center; margin-top:100px;">
        <h2>人脸认证成功！</h2>
        <p>您的人脸信息已通过验证，3秒后自动返回个人资料页面...</p>
        <p><a href="/user/profile">返回个人资料</a></p>
    </div>
</body>
</html>';
                return response($html);
            } else {
                return $this->error('认证信息保存失败');
            }
            
        } catch (\Exception $e) {
            return $this->error('人脸认证失败：' . $e->getMessage());
        }
    }
    
    /**
     * 上传头像
     * @param Request $request
     * @return mixed
     */
    public function uploadAvatar(Request $request)
    {
        $userId = Session::get('user_id');
        if (!$userId) {
            return json([
                'success' => false,
                'message' => '请先登录'
            ], 401);
        }
        
        if (!$request->isPost()) {
            return json([
                'success' => false,
                'message' => '请求方式错误'
            ]);
        }
        
        $data = $request->post();
        
        if (empty($data['avatar_image'])) {
            return json([
                'success' => false,
                'message' => '请选择头像图片'
            ]);
        }
        
        try {
            $tencentAuth = new TencentAuthService();
            $result = $tencentAuth->uploadAvatar($data['avatar_image'], $userId);
            
            if ($result['success']) {
                // 更新用户头像路径
                $user = UserModel::get($userId);
                if ($user) {
                    $user->save(['avatar_image_path' => $result['data']['file_name']]);
                }
                
                return json([
                    'success' => true,
                    'message' => '头像上传成功',
                    'data' => $result['data']
                ]);
            } else {
                return json([
                    'success' => false,
                    'message' => $result['message']
                ]);
            }
            
        } catch (\Exception $e) {
            return json([
                'success' => false,
                'message' => '头像上传失败：' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * 检测登录异常
     * @param int $userId 用户ID
     * @param string $ipAddress IP地址
     * @param bool $loginSuccess 登录是否成功
     */
    private function detectLoginAbnormality($userId, $ipAddress, $loginSuccess)
    {
        try {
            $securityMonitor = SecurityMonitorService::getInstance();
            $alertService = AlertService::getInstance();
            
            // 检测登录异常
            $abnormalityDetected = $securityMonitor->detectLoginAbnormality($userId, $ipAddress, $loginSuccess);
            
            if ($abnormalityDetected) {
                // 如果检测到异常，AlertService会自动处理警报
                // 这里可以添加额外的处理逻辑，比如通知用户
            }
            
        } catch (\Exception $e) {
            error_log('Login abnormality detection error: ' . $e->getMessage());
        }
    }
    
    /**
     * 记录用户操作日志
     * @param string $action 操作类型
     * @param string $resourceType 资源类型
     * @param int $resourceId 资源ID
     * @param array $details 详细信息
     */
    private function logUserAction($action, $resourceType, $resourceId, $details = [])
    {
        try {
            $userId = Session::get('user_id', 0);
            if ($resourceType === 'user' && $resourceId > 0) {
                $userId = $resourceId;
            }
            
            LogService::getInstance()->log(
                $userId,
                $action,
                $resourceType,
                $resourceId,
                $details
            );
            
        } catch (\Exception $e) {
            error_log('User action logging error: ' . $e->getMessage());
        }
    }
}