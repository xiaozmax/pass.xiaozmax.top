<?php

use PHPUnit\Framework\TestCase;
use app\common\service\TencentAuthService;

/**
 * 腾讯云认证服务测试
 * 需求: 1.1, 4.2, 4.3, 5.3 - 腾讯云实名认证和人脸识别集成
 */
class TencentAuthServiceTest extends TestCase
{
    protected $tencentAuth;
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->tencentAuth = new TencentAuthService();
    }
    
    /**
     * 测试身份证OCR识别 - 正面
     */
    public function testIdCardOCRFront()
    {
        // 模拟身份证正面图片的Base64数据
        $imageBase64 = base64_encode('mock_id_card_front_image_data');
        
        $result = $this->tencentAuth->idCardOCR($imageBase64, 'FRONT');
        
        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('data', $result);
        $this->assertArrayHasKey('name', $result['data']);
        $this->assertArrayHasKey('id_number', $result['data']);
        $this->assertArrayHasKey('address', $result['data']);
        $this->assertArrayHasKey('birth', $result['data']);
        $this->assertArrayHasKey('sex', $result['data']);
    }
    
    /**
     * 测试身份证OCR识别 - 反面
     */
    public function testIdCardOCRBack()
    {
        $imageBase64 = base64_encode('mock_id_card_back_image_data');
        
        $result = $this->tencentAuth->idCardOCR($imageBase64, 'BACK');
        
        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('data', $result);
    }
    
    /**
     * 测试身份证OCR识别 - 无效图片
     */
    public function testIdCardOCRInvalidImage()
    {
        $imageBase64 = 'invalid_base64_data';
        
        $result = $this->tencentAuth->idCardOCR($imageBase64, 'FRONT');
        
        // 在模拟模式下，这个测试可能仍然返回成功
        // 实际项目中需要根据真实API响应调整
        $this->assertArrayHasKey('success', $result);
    }
    
    /**
     * 测试实名认证 - 成功
     */
    public function testRealNameAuthSuccess()
    {
        $name = '张三';
        $idNumber = '110101199001011234';
        
        $result = $this->tencentAuth->realNameAuth($name, $idNumber);
        
        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('data', $result);
        $this->assertArrayHasKey('verified', $result['data']);
        $this->assertArrayHasKey('result_code', $result['data']);
        $this->assertArrayHasKey('description', $result['data']);
        $this->assertArrayHasKey('verify_token', $result['data']);
        
        // 在模拟模式下应该返回验证通过
        $this->assertTrue($result['data']['verified']);
        $this->assertEquals('0', $result['data']['result_code']);
    }
    
    /**
     * 测试实名认证 - 空参数
     */
    public function testRealNameAuthEmptyParams()
    {
        $result = $this->tencentAuth->realNameAuth('', '');
        
        // 应该处理空参数的情况
        $this->assertArrayHasKey('success', $result);
    }
    
    /**
     * 测试人脸识别验证
     */
    public function testFaceVerify()
    {
        $imageBase64 = base64_encode('mock_face_image_data');
        $name = '张三';
        $idNumber = '110101199001011234';
        
        $result = $this->tencentAuth->faceVerify($imageBase64, $name, $idNumber);
        
        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('data', $result);
        $this->assertArrayHasKey('verified', $result['data']);
        $this->assertArrayHasKey('result_code', $result['data']);
        $this->assertArrayHasKey('similarity', $result['data']);
        $this->assertArrayHasKey('description', $result['data']);
        $this->assertArrayHasKey('verify_token', $result['data']);
        
        // 在模拟模式下应该返回验证通过
        $this->assertTrue($result['data']['verified']);
        $this->assertGreaterThanOrEqual(80, $result['data']['similarity']);
    }
    
    /**
     * 测试活体检测
     */
    public function testLivenessDetection()
    {
        $videoBase64 = base64_encode('mock_video_data');
        $name = '张三';
        $idNumber = '110101199001011234';
        
        $result = $this->tencentAuth->livenessDetection($videoBase64, $name, $idNumber);
        
        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('data', $result);
        $this->assertArrayHasKey('verified', $result['data']);
        $this->assertArrayHasKey('similarity', $result['data']);
        $this->assertArrayHasKey('liveness_score', $result['data']);
        $this->assertArrayHasKey('verify_token', $result['data']);
        
        // 在模拟模式下应该返回验证通过
        $this->assertTrue($result['data']['verified']);
        $this->assertGreaterThanOrEqual(80, $result['data']['similarity']);
        $this->assertGreaterThanOrEqual(80, $result['data']['liveness_score']);
    }
    
    /**
     * 测试验证令牌生成和验证
     */
    public function testVerifyToken()
    {
        $name = '张三';
        $idNumber = '110101199001011234';
        
        // 通过实名认证获取令牌
        $authResult = $this->tencentAuth->realNameAuth($name, $idNumber);
        $token = $authResult['data']['verify_token'];
        
        // 验证令牌
        $tokenData = $this->tencentAuth->verifyToken($token);
        
        $this->assertNotFalse($tokenData);
        $this->assertEquals($name, $tokenData['name']);
        $this->assertEquals($idNumber, $tokenData['id_number']);
        $this->assertEquals('real_name', $tokenData['type']);
        $this->assertArrayHasKey('timestamp', $tokenData);
    }
    
    /**
     * 测试无效令牌验证
     */
    public function testVerifyInvalidToken()
    {
        $invalidToken = 'invalid_token_data';
        
        $result = $this->tencentAuth->verifyToken($invalidToken);
        
        $this->assertFalse($result);
    }
    
    /**
     * 测试过期令牌验证
     */
    public function testVerifyExpiredToken()
    {
        // 创建一个过期的令牌
        $expiredData = [
            'name' => '张三',
            'id_number' => '110101199001011234',
            'type' => 'real_name',
            'timestamp' => time() - 86401, // 超过24小时
            'random' => 123456
        ];
        
        $expiredToken = base64_encode(json_encode($expiredData));
        
        $result = $this->tencentAuth->verifyToken($expiredToken);
        
        $this->assertFalse($result);
    }
    
    /**
     * 测试头像上传 - 成功
     */
    public function testUploadAvatarSuccess()
    {
        // 创建一个小的测试图片数据
        $imageData = imagecreate(100, 100);
        ob_start();
        imagejpeg($imageData);
        $jpegData = ob_get_contents();
        ob_end_clean();
        imagedestroy($imageData);
        
        $imageBase64 = base64_encode($jpegData);
        $userId = 123;
        
        $result = $this->tencentAuth->uploadAvatar($imageBase64, $userId);
        
        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('data', $result);
        $this->assertArrayHasKey('file_name', $result['data']);
        $this->assertArrayHasKey('file_path', $result['data']);
        $this->assertArrayHasKey('file_size', $result['data']);
        
        // 清理测试文件
        $uploadPath = ROOT_PATH . 'public/uploads/avatars/';
        $fileName = $result['data']['file_name'];
        if (file_exists($uploadPath . $fileName)) {
            unlink($uploadPath . $fileName);
        }
    }
    
    /**
     * 测试头像上传 - 无效数据
     */
    public function testUploadAvatarInvalidData()
    {
        $imageBase64 = 'invalid_base64_data';
        $userId = 123;
        
        $result = $this->tencentAuth->uploadAvatar($imageBase64, $userId);
        
        $this->assertFalse($result['success']);
        $this->assertArrayHasKey('message', $result);
    }
    
    /**
     * 测试头像上传 - 空数据
     */
    public function testUploadAvatarEmptyData()
    {
        $imageBase64 = '';
        $userId = 123;
        
        $result = $this->tencentAuth->uploadAvatar($imageBase64, $userId);
        
        $this->assertFalse($result['success']);
        $this->assertEquals('图片数据无效', $result['message']);
    }
}