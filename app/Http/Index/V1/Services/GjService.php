<?php

namespace App\Http\Index\V1\Services;

use Illuminate\Support\Facades\Redis;

class GjService
{
    private $cgmConfig;
    private $redisTokenKey = 'market:cgm:auth:token';

    public function __construct()
    {
        $this->cgmConfig = config('app.cgm_config');
    }

    public function auth()
    {
        $accessToken = Redis::get($this->redisTokenKey);
        if ($accessToken) return $accessToken;

        $appKey = $this->cgmConfig['gjAppKey'];
        $secret = $this->cgmConfig['secret'];
        $host   = $this->cgmConfig['gjHost'];
        $route  = $this->cgmConfig['gjAuthRoute'];

        if ( !$appKey || !$secret || !$host || !$route) return NULL;

        $data   = ['appKey' => $appKey, 'secret' => $secret];
        $result = httpPostJson($host . $route, $data);
        if ( !$result) return NULL;

        $result = json_decode($result, TRUE);
        if (empty($result) || $result['code'] != 200 || empty($result['data'])) return NULL;

        $data        = $result['data'];
        $accessToken = !empty($data['access_token']) ? $data['access_token'] : NULL;
        $expiresIn   = !empty($data['expires_in']) ? $data['expires_in'] : NULL;

        if ( !$accessToken) return NULL;

        $expire = $expiresIn ? intval($expiresIn / 1000) - time() : 300;
        Redis::setex($this->redisTokenKey, $expire, $accessToken);

        return $accessToken;
    }

    public function getDeviceList($bizId = 0)
    {
        if ( !$bizId) return [];

        $accessToken = $this->auth();

        if ( !$accessToken) return [];

        $host   = $this->cgmConfig['gjHost'];
        $route  = $this->cgmConfig['gjGetDeviceRoute'];
        $data   = [
            'bizId'    => $bizId,
            'pageNum'  => 1,
            'pageSize' => 30
        ];
        $header = [
            'Version: 1.0',
            'Timestamp: ' . microtime(TRUE) * 1000,
            'Authorization: ' . $accessToken
        ];

        $result = httpGet($host . $route, $data, $header);
        if ( !$result) return [];

        $result = json_decode($result, TRUE);
        if (empty($result) || $result['code'] != 200 || empty($result['data'])) return [];

//        $data = json_decode($result['data'], TRUE);

        return !empty($result['data']['records']) ? $result['data']['records'] : [];
    }
}
