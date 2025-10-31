<?php
namespace app\common\model;

use think\Model;

/**
 * 基础模型类
 */
class BaseModel extends Model
{
    // 自动写入时间戳
    protected $autoWriteTimestamp = true;
    
    // 时间字段格式
    protected $dateFormat = 'Y-m-d H:i:s';
    
    /**
     * 创建时间字段
     */
    protected $createTime = 'created_at';
    
    /**
     * 更新时间字段
     */
    protected $updateTime = 'updated_at';

    /**
     * 获取器 - 格式化创建时间
     */
    public function getCreatedAtAttr($value)
    {
        if (empty($value) || $value === '0000-00-00 00:00:00') {
            return null;
        }
        return date('Y-m-d H:i:s', strtotime($value));
    }

    /**
     * 获取器 - 格式化更新时间
     */
    public function getUpdatedAtAttr($value)
    {
        if (empty($value) || $value === '0000-00-00 00:00:00') {
            return null;
        }
        return date('Y-m-d H:i:s', strtotime($value));
    }
}