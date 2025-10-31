<?php
namespace app\index\validate;

use think\Validate;

/**
 * 密码条目验证器
 * 需求: 2.1, 2.2 - 密码条目数据验证
 */
class Entry extends Validate
{
    /**
     * 验证规则
     */
    protected $rule = [
        'site_name' => 'require|length:1,100',
        'site_url' => 'url|length:0,255',
        'username' => 'require|length:1,100',
        'password' => 'require|length:1,255',
        'notes' => 'length:0,1000',
        'group_id' => 'integer|egt:0'
    ];
    
    /**
     * 验证消息
     */
    protected $message = [
        'site_name.require' => '网站名称不能为空',
        'site_name.length' => '网站名称长度必须在1-100个字符之间',
        'site_url.url' => '网站URL格式不正确',
        'site_url.length' => '网站URL长度不能超过255个字符',
        'username.require' => '用户名不能为空',
        'username.length' => '用户名长度必须在1-100个字符之间',
        'password.require' => '密码不能为空',
        'password.length' => '密码长度必须在1-255个字符之间',
        'notes.length' => '备注长度不能超过1000个字符',
        'group_id.integer' => '分组ID必须为整数',
        'group_id.egt' => '分组ID必须大于等于0'
    ];
    
    /**
     * 验证场景
     */
    protected $scene = [
        'create' => ['site_name', 'site_url', 'username', 'password', 'notes', 'group_id'],
        'update' => ['site_name', 'site_url', 'username', 'notes', 'group_id'],
        'update_with_password' => ['site_name', 'site_url', 'username', 'password', 'notes', 'group_id']
    ];
}