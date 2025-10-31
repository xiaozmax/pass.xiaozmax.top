<?php
namespace app\index\validate;

use think\Validate;

/**
 * 分组验证器
 * 需求: 3.1, 3.2 - 分组数据验证
 */
class Group extends Validate
{
    /**
     * 验证规则
     */
    protected $rule = [
        'name' => 'require|length:1,100',
        'description' => 'length:0,500',
        'permission_level' => 'in:login_view,verify_view,realname_view'
    ];
    
    /**
     * 验证消息
     */
    protected $message = [
        'name.require' => '分组名称不能为空',
        'name.length' => '分组名称长度必须在1-100个字符之间',
        'description.length' => '分组描述长度不能超过500个字符',
        'permission_level.in' => '权限级别必须为login_view、verify_view或realname_view'
    ];
    
    /**
     * 验证场景
     */
    protected $scene = [
        'create' => ['name', 'description', 'permission_level'],
        'update' => ['name', 'description', 'permission_level']
    ];
}