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
            return false;
        }

        $data = json_decode($res, true);
        if (empty($data['data']['accessToken'])) {
            return false;
        }

        return $data['data']['accessToken'];
    }


    function httpYlyGwGet($url, $param, $header = [], $timeOut = 5)
    {
        if (!empty($param) && is_array($param)) {
            $param = http_build_query($param);
        }

        if (!empty($param)) {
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

        $header     = array_merge($header, [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($data),
            'Authorization:' . config("app.pushMsg.auth")
        ]);
        $result =  httpCurl($url, $data, $header, $timeOut, 'post');
        return $result;
    }

    function uploadImageByGw($filename)
    {
        $gwConfig = config("app.pushMsg");
        $url = $gwConfig['host'] . '/yly-system/v1/oss/upload';
        $param = ['bucket' => $gwConfig['uploadBucket'], 'type' => $gwConfig['uploadType'], $gwConfig['uploadAppType']];
        $result = curlFile($url, $param, $filename);

        if (empty($result)) {
            \Log::error(['url' => $url, 'param' => $param, 'msg' => '中台上传图片失败']);
            return false;
        }

        $urlResult = json_decode($result, true);
        if (empty($urlResult['data']['url'])) {
            \Log::error(['url' => $url, 'param' => $param, 'msg' => '中台上传图片失败']);
            return false;
        }

        return $urlResult['data']['url'];
    }

    public function getWeixinMediaId($appId, $url)
    {
        $redisKey = 'market:wxid:'.$appId.':'.md5($url);
        if (Redis::exists($redisKey)) {
            return Redis::get($redisKey);
        }

        $accessToken = $this->getWxAccessToken($appId);
        $filename = storage_path($redisKey . '.jpg');
        $path = getImg($url, $filename);
        $param = ['name' => 'media'];
        $url = 'https://api.weixin.qq.com/cgi-bin/media/upload?access_token=' . $accessToken . '&type=image';
        $materialRes = curlFile($url, $param, $path, ['Content-Type:multipart/form-data']);

        if (empty($materialRes)) {
            return false;
        }

        $materialRes = json_decode($materialRes, true);
        if (empty($materialRes['media_id'])) {
            return false;
        }

        Redis::setex($redisKey, 2.5 * 86400, $materialRes['media_id']);
        return $materialRes['media_id'];
    }

    public function getWxMediaID($openid, $url, $filename, $redisKey = '')
    {
        if (!empty($redisKey)) {
            $redis = Redis::connection('nhcpb');
            if ($redis->exists($redisKey)) {
                return $redis->get($redisKey);
            }
        }

        $appId = config("app.wxAppId.nhcpb");
        $accessToken = $this->getWxAccessToken($appId);

        $path = getImg($url, $filename);
        $param = ['name' => 'media'];
        $url = 'https://api.weixin.qq.com/cgi-bin/media/upload?access_token=' . $accessToken . '&type=image';
        $materialRes = curlFile($url, $param, $path, ['Content-Type:multipart/form-data']);

        if (empty($materialRes)) {
            return false;
        }

        $materialRes = json_decode($materialRes, true);
        if (empty($materialRes['media_id'])) {
            return false;
        }

        if (!empty($redisKey)) {
            $redis->set($redisKey, $materialRes['media_id'], 2.5 * 86400);  //微信素材，3天有效
        }

        return $materialRes['media_id'];
    }

    public function getWechatQrcodeUrl($accessToken, $sceneVal, $isTemporary, $expSec = 0)
    {
        $url = "https://api.weixin.qq.com/cgi-bin/qrcode/create?access_token=" . $accessToken;
        if ($isTemporary) {
            if (!is_int($sceneVal)) {
                $paramData = '{"expire_seconds": ' . $expSec . ', "action_name": "QR_STR_SCENE", "action_info": {"scene": {"scene_str": "' . $sceneVal . '"}}}';
            } else {
                $paramData = '{"expire_seconds": ' . $expSec . ', "action_name": "QR_SCENE", "action_info": {"scene": {"scene_id": "' . $sceneVal . '"}}}';
            }
        } else {
            if (!is_int($sceneVal)) {
                $paramData = '{"action_name": "QR_LIMIT_STR_SCENE", "action_info": {"scene": {"scene_str": "' . $sceneVal . '"}}}';
            } else {
                $paramData = '{"action_name": "QR_LIMIT_SCENE", "action_info": {"scene": {"scene_id": "' . $sceneVal . '"}}}';
            }
        }

        $ticketRes = httpPostJson($url, $paramData);
        if (empty($ticketRes)) {
            return false;
        }

        $ticketArr = json_decode($ticketRes, true);
        if (!isset($ticketArr['ticket'])) {
            return false;
        }

        return "https://mp.weixin.qq.com/cgi-bin/showqrcode?ticket=" . $ticketArr['ticket'];
    }

    public function imageWater($imgSrc, $logoSrc, $xPos = 0, $yPos = 0)
    {
        $img = imagecreatefromstring(file_get_contents($imgSrc));
        $logo = imagecreatefromstring(file_get_contents($logoSrc));
        list($img2x, $img2y) = getimagesize($logoSrc);
        imagecopymerge($img, $logo, $xPos, $yPos, 0, 0, $img2x, $img2y, 100);
        imagejpeg($img, $imgSrc);
        imagedestroy($img);
        imagedestroy($logo);
        return $imgSrc;
    }
}
