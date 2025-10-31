<?php
// +----------------------------------------------------------------------
// | ThinkPHP [ WE CAN DO IT JUST THINK ]
// +----------------------------------------------------------------------
// | Copyright (c) 2006-2016 http://thinkphp.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: 流年 <liu21st@gmail.com>
// +----------------------------------------------------------------------

// 应用公共文件

/**
 * 密码加密
 * @param string $password
 * @return string
 */
function password_hash_custom($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * 密码验证
 * @param string $password
 * @param string $hash
 * @return bool
 */
function password_verify_custom($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * 生成随机字符串
 * @param int $length
 * @return string
 */
function generate_random_string($length = 32) {
    return bin2hex(random_bytes($length / 2));
}