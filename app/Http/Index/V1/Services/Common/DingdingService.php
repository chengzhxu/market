<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  DingdingService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/2/5 13:57
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\Common;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use App\Http\Index\V1\Models\Asset\DingdingModel;

class DingdingService
{
    private $config;

    public function __construct($config = [])
    {
        $this->config = !empty($config) ? $config : config('yly.DingdingConfig');
    }


    /**
     * 请求钉钉平台接口
     * @params $apiurl
     * @params $params
     * @params string $apiVersion
     * @return array|bool|string
     */
    private function request($apiurl, $params, $requestType = 'post', $diyHeaer = [])
    {
        if (strpos($apiurl, 'http') === FALSE) {
            $apiurl = 'https://oapi.dingtalk.com' . $apiurl;
        }

        if ($requestType == 'get') {
            if ( !empty($params) && is_array($params)) {
                $params = http_build_query($params);
            }

            if ( !empty($params)) {
                $apiurl .= "?" . $params;
            }

            return httpCurl($apiurl, '', $diyHeaer);
        }

        return httpPostJson($apiurl, $params, $diyHeaer);
    }

    public function gettoken()
    {
        $cacheKey = 'market:DingdingToken:' . $this->config['appkey'];
        if (Redis::exists($cacheKey)) {
            return Redis::get($cacheKey);
        }

        $params = [
            'appkey'    => $this->config['appkey'],
            'appsecret' => $this->config['appsecret']
        ];

        $result = $this->request('/gettoken', $params, 'get');
        $result = json_decode($result, TRUE);
        if ( !empty($result) && $result['errcode'] == 0) {
            Redis::setex($cacheKey, 3600, $result['access_token']);
        }

        return $result;
    }

    /**
     * 获取审批实例ID列表
     * @param $params
     * @return array|bool|mixed|string
     */
    public function getProcessinstancelist($params)
    {
        $data = [
            'process_code' => $params['process_code'],
            'start_time'   => $params['start_time'],
            'cursor'       => $params['cursor']
        ];

        $url    = "/topapi/processinstance/listids?access_token=" . $this->gettoken();
        $result = $this->request($url, $data);
        $result = '{"errcode":0,"errmsg":"ok","result":{"list":["77c9cdf3-d2c9-4ddc-a4fd-8b2d54007537","53de5db8-5900-466a-9f2c-acc2807f5b7c"]},"request_id":"4zlu3y040yxp"}';
        $result = json_decode($result, TRUE);
        if (empty($result) || $result['errcode'] != 0) {
            return [];
        }

        return $result['result'];
    }

    /**
     * 获取审批实例详情
     * @param $params
     * @return array|bool|mixed|string
     */
    public function getProcessinstanceItem($process_code)
    {
        $data = ['process_instance_id' => $process_code];

        $url    = "/topapi/processinstance/get?access_token=" . $this->gettoken();
        $result = $this->request($url, $data);
        $result = json_decode($result, TRUE);
        if (empty($result) || $result['errcode'] != 0) {
            return [];
        }

        return $result;
    }

}