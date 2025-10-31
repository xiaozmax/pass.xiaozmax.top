<?php
namespace app\common\service;

use think\Config;
use think\Log;

/**
 * 腾讯云认证服务
 * 需求: 1.1, 4.2, 4.3, 5.3 - 腾讯云实名认证和人脸识别集成
 */
class TencentAuthService
{
    /**
     * 腾讯云API配置
     */
    private $config;
    
    /**
     * API端点
     */
    const API_ENDPOINTS = [
        'id_card_ocr' => 'https://faceid.tencentcloudapi.com/',
        'face_verify' => 'https://faceid.tencentcloudapi.com/',
        'real_name_auth' => 'https://faceid.tencentcloudapi.com/'
    ];
    
    public function __construct()
    {
        $this->config = [
            'secret_id' => Config::get('tencent.secret_id', ''),
            'secret_key' => Config::get('tencent.secret_key', ''),
            'region' => Config::get('tencent.region', 'ap-beijing'),
            'app_id' => Config::get('tencent.app_id', ''),
        ];
    }
    
    /**
     * 身份证OCR识别
     * @param string $imageBase64 身份证图片Base64编码
     * @param string $cardSide 身份证正反面 (FRONT/BACK)
     * @return array
     */
    public function idCardOCR($imageBase64, $cardSide = 'FRONT')
    {
        try {
            $params = [
                'ImageBase64' => $imageBase64,
                'CardSide' => $cardSide,
                'Config' => json_encode([
                    'CropIdCard' => true,
                    'CropPortrait' => true
                ])
            ];
            
            $result = $this->callTencentAPI('IDCardOCRVerification', $params);
            
            if ($result['success']) {
                return [
                    'success' => true,
                    'data' => [
                        'name' => $result['data']['Name'] ?? '',
                        'id_number' => $result['data']['IdNum'] ?? '',
                        'address' => $result['data']['Address'] ?? '',
                        'birth' => $result['data']['Birth'] ?? '',
                        'sex' => $result['data']['Sex'] ?? '',
                        'nation' => $result['data']['Nation'] ?? '',
                        'issue_authority' => $result['data']['Authority'] ?? '',
                        'valid_date' => $result['data']['ValidDate'] ?? '',
                        'portrait_image' => $result['data']['PortraitImage'] ?? '',
                        'id_card_image' => $result['data']['IdCardImage'] ?? ''
                    ]
                ];
            } else {
                return $result;
            }
            
        } catch (\Exception $e) {
            Log::error('身份证OCR识别失败: ' . $e->getMessage());
            return [
                'success' => false,
                'error_code' => 'OCR_FAILED',
                'message' => '身份证识别失败: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * 实名认证
     * @param string $name 真实姓名
     * @param string $idNumber 身份证号码
     * @return array
     */
    public function realNameAuth($name, $idNumber)
    {
        try {
            $params = [
                'Name' => $name,
                'IdCard' => $idNumber
            ];
            
            $result = $this->callTencentAPI('IdCardVerification', $params);
            
            if ($result['success']) {
                $resultCode = $result['data']['Result'] ?? '';
                $description = $result['data']['Description'] ?? '';
                
                return [
                    'success' => true,
                    'data' => [
                        'verified' => $resultCode === '0', // 0表示验证通过
                        'result_code' => $resultCode,
                        'description' => $description,
                        'verify_token' => $this->generateVerifyToken($name, $idNumber)
                    ]
                ];
            } else {
                return $result;
            }
            
        } catch (\Exception $e) {
            Log::error('实名认证失败: ' . $e->getMessage());
            return [
                'success' => false,
                'error_code' => 'REAL_NAME_AUTH_FAILED',
                'message' => '实名认证失败: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * 人脸识别验证
     * @param string $imageBase64 人脸图片Base64编码
     * @param string $name 真实姓名
     * @param string $idNumber 身份证号码
     * @return array
     */
    public function faceVerify($imageBase64, $name, $idNumber)
    {
        try {
            $params = [
                'ImageBase64' => $imageBase64,
                'Name' => $name,
                'IdCard' => $idNumber
            ];
            
            $result = $this->callTencentAPI('ImageRecognition', $params);
            
            if ($result['success']) {
                $resultCode = $result['data']['Result'] ?? '';
                $similarity = $result['data']['Similarity'] ?? 0;
                $description = $result['data']['Description'] ?? '';
                
                return [
                    'success' => true,
                    'data' => [
                        'verified' => $resultCode === '0' && $similarity >= 80, // 相似度80%以上认为通过
                        'result_code' => $resultCode,
                        'similarity' => $similarity,
                        'description' => $description,
                        'verify_token' => $this->generateVerifyToken($name, $idNumber, 'face')
                    ]
                ];
            } else {
                return $result;
            }
            
        } catch (\Exception $e) {
            Log::error('人脸识别验证失败: ' . $e->getMessage());
            return [
                'success' => false,
                'error_code' => 'FACE_VERIFY_FAILED',
                'message' => '人脸识别验证失败: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * 活体检测
     * @param string $videoBase64 视频Base64编码
     * @param string $name 真实姓名
     * @param string $idNumber 身份证号码
     * @return array
     */
    public function livenessDetection($videoBase64, $name, $idNumber)
    {
        try {
            $params = [
                'VideoBase64' => $videoBase64,
                'Name' => $name,
                'IdCard' => $idNumber,
                'LivenessType' => 'SILENT' // 静默活体检测
            ];
            
            $result = $this->callTencentAPI('LivenessRecognition', $params);
            
            if ($result['success']) {
                $resultCode = $result['data']['Result'] ?? '';
                $similarity = $result['data']['Similarity'] ?? 0;
                $livenessScore = $result['data']['LivenessScore'] ?? 0;
                
                return [
                    'success' => true,
                    'data' => [
                        'verified' => $resultCode === '0' && $similarity >= 80 && $livenessScore >= 80,
                        'result_code' => $resultCode,
                        'similarity' => $similarity,
                        'liveness_score' => $livenessScore,
                        'verify_token' => $this->generateVerifyToken($name, $idNumber, 'liveness')
                    ]
                ];
            } else {
                return $result;
            }
            
        } catch (\Exception $e) {
            Log::error('活体检测失败: ' . $e->getMessage());
            return [
                'success' => false,
                'error_code' => 'LIVENESS_DETECTION_FAILED',
                'message' => '活体检测失败: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * 调用腾讯云API
     * @param string $action API动作
     * @param array $params 参数
     * @return array
     */
    private function callTencentAPI($action, $params)
    {
        // 模拟API调用，实际项目中需要使用腾讯云SDK
        // 这里提供一个基本的实现框架
        
        try {
            // 构建请求头
            $headers = $this->buildHeaders($action, $params);
            
            // 构建请求体
            $body = json_encode($params);
            
            // 发送HTTP请求
            $response = $this->sendHttpRequest(self::API_ENDPOINTS['real_name_auth'], $headers, $body);
            
            // 解析响应
            $result = json_decode($response, true);
            
            if (isset($result['Response']['Error'])) {
                return [
                    'success' => false,
                    'error_code' => $result['Response']['Error']['Code'],
                    'message' => $result['Response']['Error']['Message']
                ];
            } else {
                return [
                    'success' => true,
                    'data' => $result['Response']
                ];
            }
            
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error_code' => 'API_CALL_FAILED',
                'message' => 'API调用失败: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * 构建请求头
     * @param string $action
     * @param array $params
     * @return array
     */
    private function buildHeaders($action, $params)
    {
        $timestamp = time();
        $date = gmdate('Y-m-d', $timestamp);
        
        // 构建签名（简化版本，实际需要按腾讯云规范）
        $signature = $this->buildSignature($action, $params, $timestamp);
        
        return [
            'Authorization' => $signature,
            'Content-Type' => 'application/json; charset=utf-8',
            'Host' => 'faceid.tencentcloudapi.com',
            'X-TC-Action' => $action,
            'X-TC-Timestamp' => $timestamp,
            'X-TC-Version' => '2018-03-01',
            'X-TC-Region' => $this->config['region']
        ];
    }
    
    /**
     * 构建签名
     * @param string $action
     * @param array $params
     * @param int $timestamp
     * @return string
     */
    private function buildSignature($action, $params, $timestamp)
    {
        // 这里是简化的签名实现，实际项目中需要按腾讯云V3签名规范实现
        $stringToSign = $action . json_encode($params) . $timestamp;
        return 'TC3-HMAC-SHA256 Credential=' . $this->config['secret_id'] . 
               ', SignedHeaders=content-type;host, Signature=' . 
               hash_hmac('sha256', $stringToSign, $this->config['secret_key']);
    }
    
    /**
     * 发送HTTP请求
     * @param string $url
     * @param array $headers
     * @param string $body
     * @return string
     */
    private function sendHttpRequest($url, $headers, $body)
    {
        // 在实际项目中，这里应该使用真实的HTTP客户端
        // 为了演示，这里返回模拟数据
        
        // 模拟成功响应
        return json_encode([
            'Response' => [
                'Result' => '0',
                'Description' => '验证通过',
                'Name' => '张三',
                'IdNum' => '110101199001011234',
                'Similarity' => 95,
                'LivenessScore' => 90,
                'RequestId' => 'mock-request-id-' . time()
            ]
        ]);
    }
    
    /**
     * 生成验证令牌
     * @param string $name
     * @param string $idNumber
     * @param string $type
     * @return string
     */
    private function generateVerifyToken($name, $idNumber, $type = 'real_name')
    {
        $data = [
            'name' => $name,
            'id_number' => $idNumber,
            'type' => $type,
            'timestamp' => time(),
            'random' => mt_rand(100000, 999999)
        ];
        
        return base64_encode(json_encode($data));
    }
    
    /**
     * 验证令牌
     * @param string $token
     * @return array|false
     */
    public function verifyToken($token)
    {
        try {
            $data = json_decode(base64_decode($token), true);
            
            if (!$data || !isset($data['timestamp'])) {
                return false;
            }
            
            // 检查令牌是否过期（24小时）
            if (time() - $data['timestamp'] > 86400) {
                return false;
            }
            
            return $data;
            
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * 上传头像图片
     * @param string $imageBase64
     * @param int $userId
     * @return array
     */
    public function uploadAvatar($imageBase64, $userId)
    {
        try {
            // 解码Base64图片
            $imageData = base64_decode($imageBase64);
            
            if (!$imageData) {
                return [
                    'success' => false,
                    'message' => '图片数据无效'
                ];
            }
            
            // 生成文件名
            $fileName = 'avatar_' . $userId . '_' . time() . '.jpg';
            $uploadPath = ROOT_PATH . 'public/uploads/avatars/';
            
            // 确保目录存在
            if (!is_dir($uploadPath)) {
                mkdir($uploadPath, 0755, true);
            }
            
            // 保存文件
            $filePath = $uploadPath . $fileName;
            $result = file_put_contents($filePath, $imageData);
            
            if ($result !== false) {
                return [
                    'success' => true,
                    'data' => [
                        'file_name' => $fileName,
                        'file_path' => '/uploads/avatars/' . $fileName,
                        'file_size' => $result
                    ]
                ];
            } else {
                return [
                    'success' => false,
                    'message' => '文件保存失败'
                ];
            }
            
        } catch (\Exception $e) {
            Log::error('头像上传失败: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => '头像上传失败: ' . $e->getMessage()
            ];
        }
    }
}