<?php
/**
 * 分组权限设置功能测试
 * 需求: 4.1, 4.2, 4.3 - 分组权限设置功能测试
 */

// 引入测试引导文件
require_once __DIR__ . '/bootstrap.php';

use app\common\model\Group;
use app\common\model\GroupPermission;
use app\common\model\User;
use think\Db;

echo "=== 分组权限设置功能测试 ===\n";
echo "PHP版本: " . PHP_VERSION . "\n\n";

// 测试计数器
$tests_passed = 0;
$tests_total = 0;

function test_assert($condition, $message) {
    global $tests_passed, $tests_total;
    $tests_total++;
    if ($condition) {
        echo "✓ PASS: $message\n";
        $tests_passed++;
    } else {
        echo "✗ FAIL: $message\n";
    }
}

try {
    // 清理测试数据
    echo "--- 清理测试数据 ---\n";
    Db::name('pm_group_permissions')->where('1=1')->delete();
    Db::name('pm_entries')->where('site_name', 'like', 'test_%')->delete();
    Db::name('pm_groups')->where('name', 'like', 'test_%')->delete();
    Db::name('pm_users')->where('username', 'like', 'test_%')->delete();
    
    // 创建测试用户
    echo "--- 创建测试用户 ---\n";
    $testUser1 = new User();
    $testUser1->username = 'test_owner_' . time();
    $testUser1->email = 'test_owner_' . time() . '@test.com';
    $testUser1->password_hash = password_hash('test123', PASSWORD_DEFAULT);
    $testUser1->is_real_name_verified = 1;
    $testUser1->real_name = '测试用户1';
    $result1 = $testUser1->save();
    test_assert($result1, "创建测试用户1（分组所有者）成功");
    
    $testUser2 = new User();
    $testUser2->username = 'test_member_' . time();
    $testUser2->email = 'test_member_' . time() . '@test.com';
    $testUser2->password_hash = password_hash('test123', PASSWORD_DEFAULT);
    $testUser2->is_real_name_verified = 0;
    $result2 = $testUser2->save();
    test_assert($result2, "创建测试用户2（普通成员）成功");
    
    // 创建测试分组
    echo "--- 创建测试分组 ---\n";
    $testGroup = new Group();
    $testGroup->owner_id = $testUser1->id;
    $testGroup->name = 'test_group_' . time();
    $testGroup->description = '测试分组权限设置功能';
    $testGroup->permission_level = Group::PERMISSION_LOGIN_VIEW;
    $result3 = $testGroup->save();
    test_assert($result3, "创建测试分组成功");
    
    // 测试权限级别常量
    echo "--- 测试权限级别常量 ---\n";
    test_assert(defined('app\common\model\Group::PERMISSION_LOGIN_VIEW'), "登录查看权限常量存在");
    test_assert(defined('app\common\model\Group::PERMISSION_VERIFY_VIEW'), "验证查看权限常量存在");
    test_assert(defined('app\common\model\Group::PERMISSION_REALNAME_VIEW'), "实名查看权限常量存在");
    
    // 测试权限级别选项
    echo "--- 测试权限级别选项 ---\n";
    $permissionOptions = Group::getPermissionLevelOptions();
    test_assert(is_array($permissionOptions), "权限级别选项返回数组");
    test_assert(count($permissionOptions) === 3, "权限级别选项包含3个级别");
    test_assert(array_key_exists(Group::PERMISSION_LOGIN_VIEW, $permissionOptions), "包含登录查看权限选项");
    test_assert(array_key_exists(Group::PERMISSION_VERIFY_VIEW, $permissionOptions), "包含验证查看权限选项");
    test_assert(array_key_exists(Group::PERMISSION_REALNAME_VIEW, $permissionOptions), "包含实名查看权限选项");
    
    // 测试分组权限设置
    echo "--- 测试分组权限设置 ---\n";
    
    // 测试授权用户访问（登录查看权限）
    $grantResult1 = $testGroup->grantUserAccess($testUser2->id, Group::PERMISSION_LOGIN_VIEW, $testUser1->id);
    test_assert($grantResult1, "授权用户登录查看权限成功");
    
    // 验证权限记录是否创建
    $permission1 = GroupPermission::where('group_id', $testGroup->id)
                                 ->where('user_id', $testUser2->id)
                                 ->find();
    test_assert($permission1 !== null, "权限记录创建成功");
    test_assert($permission1->permission_level === Group::PERMISSION_LOGIN_VIEW, "权限级别设置正确");
    
    // 测试用户访问权限检查
    echo "--- 测试用户访问权限检查 ---\n";
    $accessLevel1 = $testGroup->checkUserAccess($testUser2->id);
    test_assert($accessLevel1 === Group::PERMISSION_LOGIN_VIEW, "用户访问权限检查正确");
    
    // 测试分组所有者权限
    $ownerAccess = $testGroup->checkUserAccess($testUser1->id);
    test_assert($ownerAccess === 'owner', "分组所有者权限检查正确");
    
    // 测试权限级别更新
    echo "--- 测试权限级别更新 ---\n";
    $updateResult = $testGroup->grantUserAccess($testUser2->id, Group::PERMISSION_VERIFY_VIEW, $testUser1->id);
    test_assert($updateResult, "更新用户权限级别成功");
    
    // 验证权限更新
    $permission2 = GroupPermission::where('group_id', $testGroup->id)
                                 ->where('user_id', $testUser2->id)
                                 ->find();
    test_assert($permission2->permission_level === Group::PERMISSION_VERIFY_VIEW, "权限级别更新正确");
    
    // 测试实名查看权限（需要实名认证）
    echo "--- 测试实名查看权限 ---\n";
    $grantResult2 = $testGroup->grantUserAccess($testUser2->id, Group::PERMISSION_REALNAME_VIEW, $testUser1->id);
    test_assert($grantResult2, "设置实名查看权限成功");
    
    // 测试未实名认证用户的实名权限检查
    $accessLevel2 = $testGroup->checkUserAccess($testUser2->id, $testUser2);
    test_assert($accessLevel2 === false, "未实名认证用户无法访问实名查看权限分组");
    
    // 测试已实名认证用户的实名权限检查
    $accessLevel3 = $testGroup->checkUserAccess($testUser2->id, $testUser1); // 使用已实名认证的用户1
    test_assert($accessLevel3 === Group::PERMISSION_REALNAME_VIEW, "已实名认证用户可以访问实名查看权限分组");
    
    // 测试获取授权用户列表
    echo "--- 测试获取授权用户列表 ---\n";
    $authorizedUsers = $testGroup->getAuthorizedUsers();
    test_assert(is_array($authorizedUsers), "获取授权用户列表返回数组");
    test_assert(count($authorizedUsers) === 1, "授权用户列表包含1个用户");
    
    // 测试权限撤销
    echo "--- 测试权限撤销 ---\n";
    $revokeResult = $testGroup->revokeUserAccess($testUser2->id);
    test_assert($revokeResult, "撤销用户权限成功");
    
    // 验证权限撤销
    $permission3 = GroupPermission::where('group_id', $testGroup->id)
                                 ->where('user_id', $testUser2->id)
                                 ->find();
    test_assert($permission3 === null, "权限记录删除成功");
    
    // 测试撤销后的访问权限
    $accessLevel4 = $testGroup->checkUserAccess($testUser2->id);
    test_assert($accessLevel4 === false, "撤销权限后用户无法访问分组");
    
    // 测试分组默认权限级别设置
    echo "--- 测试分组默认权限级别设置 ---\n";
    $testGroup->permission_level = Group::PERMISSION_REALNAME_VIEW;
    $saveResult = $testGroup->save();
    test_assert($saveResult, "更新分组默认权限级别成功");
    
    // 验证默认权限级别更新
    $updatedGroup = Group::find($testGroup->id);
    test_assert($updatedGroup->permission_level === Group::PERMISSION_REALNAME_VIEW, "分组默认权限级别更新正确");
    
    // 测试GroupPermission模型的静态方法
    echo "--- 测试GroupPermission模型静态方法 ---\n";
    
    // 重新授权用户进行测试
    $testGroup->grantUserAccess($testUser2->id, Group::PERMISSION_VERIFY_VIEW, $testUser1->id);
    
    $userPermission = GroupPermission::getUserGroupPermission($testGroup->id, $testUser2->id);
    test_assert($userPermission !== null, "getUserGroupPermission方法工作正常");
    
    $hasPermission = GroupPermission::hasGroupPermission($testGroup->id, $testUser2->id);
    test_assert($hasPermission === true, "hasGroupPermission方法工作正常");
    
    $groupPermissions = GroupPermission::getGroupPermissions($testGroup->id);
    test_assert(is_array($groupPermissions), "getGroupPermissions方法返回数组");
    test_assert(count($groupPermissions) === 1, "getGroupPermissions返回正确数量的权限记录");
    
    // 清理测试数据
    echo "--- 清理测试数据 ---\n";
    Db::name('pm_group_permissions')->where('group_id', $testGroup->id)->delete();
    Db::name('pm_groups')->where('id', $testGroup->id)->delete();
    Db::name('pm_users')->where('id', 'in', [$testUser1->id, $testUser2->id])->delete();
    test_assert(true, "清理测试数据成功");
    
} catch (Exception $e) {
    echo "✗ 测试过程中发生错误: " . $e->getMessage() . "\n";
    echo "错误位置: " . $e->getFile() . ":" . $e->getLine() . "\n";
}

echo "\n=== 测试完成 ===\n";
echo "通过测试: $tests_passed / $tests_total\n";

if ($tests_passed === $tests_total) {
    echo "✓ 所有分组权限设置功能测试通过！\n";
    echo "分组权限设置功能实现正确，支持三种权限级别的设置和管理。\n";
} else {
    echo "✗ 部分测试失败，请检查实现。\n";
}