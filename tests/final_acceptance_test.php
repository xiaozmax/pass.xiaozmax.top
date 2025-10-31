<?php
/**
 * 最终系统验收测试运行器
 * 整合功能、安全性和性能测试的完整验收测试
 * 
 * 这是任务 10.4 的实现：执行完整的功能验收测试和安全性、性能验收测试
 */

// 设置错误报告
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
ini_set('display_errors', 1);

// 设置时区
date_default_timezone_set