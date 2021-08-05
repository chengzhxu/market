<?php

namespace App\Http\Base\Services;

use Illuminate\Support\Facades\Redis;
use App\Http\Base\Traits\BaseResponseTrait;

class BaseService
{
    use BaseResponseTrait;

    public function __construct()
    {

    }

    public function getWxAccessToken($appId)
    {
        $url = config('app.pushMsg.host') . config('app.pushMsg.getToken');
        $res = $this->httpYlyGwGet($url, ['appId' => $appId]);
        if (empty($res)) {
            return FALSE;
        }

        $data = json_decode($res, TRUE);
        if (empty($data['data']['accessToken'])) {
            return FALSE;
        }

        return $data['data']['accessToken'];
    }


    function httpYlyGwGet($url, $param, $header = [], $timeOut = 5)
    {
        if ( !empty($param) && is_array($param)) {
            $param = http_build_query($param);
        }

        if ( !empty($param)) {
            $url .= "?" . $param;
        }

        $header = array_merge($header, ['Authorization:' . config("app.pushMsg.auth")]);
        $result = httpCurl($url, '', $header, $timeOut);
        if (empty($result)) {
            \Log::error(['url' => $url, 'param' => $param, 'msg' => '中台微信授权失败']);
        }

        return $result;
    }


    function httpYlyGwPostJson($url, $data, $header = [], $timeOut = 5)
    {
        if (is_array($data)) {
            $data = json_encode($data, JSON_UNESCAPED_UNICODE);
        }

        $header = array_merge($header, [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($data),
            'Authorization:' . config("app.pushMsg.auth")
        ]);
        $result = httpCurl($url, $data, $header, $timeOut, 'post');

        return $result;
    }

    function uploadImageByGw($filename)
    {
        $gwConfig = config("app.pushMsg");
        $url      = $gwConfig['host'] . '/yly-system/v1/oss/upload';
        $param    = ['bucket' => $gwConfig['uploadBucket'], 'type' => $gwConfig['uploadType'], $gwConfig['uploadAppType']];
        $result   = curlFile($url, $param, $filename);

        if (empty($result)) {
            \Log::error(['url' => $url, 'param' => $param, 'msg' => '中台上传图片失败']);

            return FALSE;
        }

        $urlResult = json_decode($result, TRUE);
        if (empty($urlResult['data']['url'])) {
            \Log::error(['url' => $url, 'param' => $param, 'msg' => '中台上传图片失败']);

            return FALSE;
        }

        return $urlResult['data']['url'];
    }

    public function getWeixinMediaId($appId, $url)
    {
        $redisKey = 'market:wxid:' . $appId . ':' . md5($url);
        if (Redis::exists($redisKey)) {
            return Redis::get($redisKey);
        }

        $accessToken = $this->getWxAccessToken($appId);
        $filename    = storage_path(md5($redisKey) . '.jpg');
        $file        = getImg($url, $filename);
        $param       = ['name' => 'media'];
        $url         = 'https://api.weixin.qq.com/cgi-bin/media/upload?access_token=' . $accessToken . '&type=image';
        $materialRes = curlFile($url, $param, $file, ['Content-Type:multipart/form-data']);

        if (is_file($file)) {
            unlink($file);
        }

        if (empty($materialRes)) {
            return FALSE;
        }

        $materialRes = json_decode($materialRes, TRUE);
        if (empty($materialRes['media_id'])) {
            return FALSE;
        }

        Redis::setex($redisKey, 2.5 * 86400, $materialRes['media_id']);

        return $materialRes['media_id'];
    }

    public function getWechatQrcodeUrl($accessToken, $sceneVal, $isTemporary, $expSec = 0)
    {
        $url = "https://api.weixin.qq.com/cgi-bin/qrcode/create?access_token=" . $accessToken;
        if ($isTemporary) {
            if ( !is_int($sceneVal)) {
                $paramData = '{"expire_seconds": ' . $expSec . ', "action_name": "QR_STR_SCENE", "action_info": {"scene": {"scene_str": "' . $sceneVal . '"}}}';
            } else {
                $paramData = '{"expire_seconds": ' . $expSec . ', "action_name": "QR_SCENE", "action_info": {"scene": {"scene_id": "' . $sceneVal . '"}}}';
            }
        } else {
            if ( !is_int($sceneVal)) {
                $paramData = '{"action_name": "QR_LIMIT_STR_SCENE", "action_info": {"scene": {"scene_str": "' . $sceneVal . '"}}}';
            } else {
                $paramData = '{"action_name": "QR_LIMIT_SCENE", "action_info": {"scene": {"scene_id": "' . $sceneVal . '"}}}';
            }
        }

        $ticketRes = httpPostJson($url, $paramData);
        if (empty($ticketRes)) {
            return FALSE;
        }

        $ticketArr = json_decode($ticketRes, TRUE);
        if ( !isset($ticketArr['ticket'])) {
            return FALSE;
        }

        return "https://mp.weixin.qq.com/cgi-bin/showqrcode?ticket=" . $ticketArr['ticket'];
    }

    public function imageWater($imgSrc, $logoSrc, $xPos = 0, $yPos = 0)
    {
        $img  = imagecreatefromstring(file_get_contents($imgSrc));
        $logo = imagecreatefromstring(file_get_contents($logoSrc));
        [$img2x, $img2y] = getimagesize($logoSrc);
        imagecopymerge($img, $logo, $xPos, $yPos, 0, 0, $img2x, $img2y, 100);
        imagejpeg($img, $imgSrc);
        imagedestroy($img);
        imagedestroy($logo);

        return $imgSrc;
    }


    /**
     * 生成普通二维码
     * @param null $data
     * @param string $filePath
     * @param string $fileName
     * @param int $size
     *
     * @return string
     */
    public function createYlyQrCode($data = NULL, $filePath = '', $fileName = '', $size = 4)
    {
        if ( !$data) {
            return '';
        }

        if ( !$filePath) $filePath = storage_path('upload/qr_code/');
        if ( !$fileName) $fileName = md5($data) . '.jpg';

        !file_exists($filePath) && mkdir($filePath, 0777, TRUE);
        $qr_code_file = $filePath . $fileName;

        /* 生成二维码 */
        if ( !file_exists($qr_code_file)) {
            \QRcode::png($data, $qr_code_file, QR_ECLEVEL_L, $size, 1);
        }

        return $qr_code_file;
    }
}
